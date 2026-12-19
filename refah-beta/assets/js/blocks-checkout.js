( function () {
	'use strict';

	const settings = window.wc.wcSettings.getSetting( 'refah_beta_data', {} );
	const { registerPaymentMethod } = window.wc.wcBlocksRegistry;
	const { createElement, useState, useEffect, useCallback, Fragment } = window.wp.element;

	function post( action, data ) {
		const body = new URLSearchParams(
			Object.assign( { action, nonce: settings.nonce }, data )
		);
		return window.fetch( settings.ajaxUrl, { method: 'POST', body } ).then( ( r ) =>
			r.json()
		);
	}

	function RefahBetaContent() {
		const choices = settings.installmentChoices || [ 12 ];
		const defaultInst =
			choices.indexOf( settings.defaultInstallments ) >= 0
				? String( settings.defaultInstallments )
				: String( choices[ 0 ] );

		const [ modalOpen, setModalOpen ] = useState( true );
		const [ step, setStep ] = useState( 1 );
		const [ status, setStatus ] = useState( '' );
		const [ statusOk, setStatusOk ] = useState( true );
		const [ inquiryHtml, setInquiryHtml ] = useState( '' );
		const [ inquiryOk, setInquiryOk ] = useState( false );
		const [ months, setMonths ] = useState( {} );
		const [ internalId, setInternalId ] = useState( '' );
		const [ national, setNational ] = useState( '' );
		const [ installments, setInstallments ] = useState( defaultInst );
		const [ startMonth, setStartMonth ] = useState( '' );
		const [ otp, setOtp ] = useState( '' );
		const [ timer, setTimer ] = useState( 0 );
		const [ ready, setReady ] = useState( false );

		useEffect( function () {
			window.rfbPaymentReady = ready;
		}, [ ready ] );

		useEffect( function () {
			setModalOpen( true );
			setStep( 1 );
			setReady( false );
			window.rfbPaymentReady = false;
		}, [] );

		useEffect( function () {
			if ( timer <= 0 ) {
				return undefined;
			}
			const id = setInterval( function () {
				setTimer( function ( t ) {
					return t > 0 ? t - 1 : 0;
				} );
			}, 1000 );
			return function () {
				clearInterval( id );
			};
		}, [ timer ] );

		const onPaymentSetup = useCallback( function () {
			if ( ! ready ) {
				return {
					type: 'error',
					message: settings.i18n.completeOtp,
				};
			}
			return { type: 'success' };
		}, [ ready ] );

		useEffect( function () {
			if ( typeof window.wc?.wcBlocksData?.usePaymentMethodInterface !== 'function' ) {
				return undefined;
			}
			const iface = window.wc.wcBlocksData.usePaymentMethodInterface();
			if ( iface && typeof iface.onPaymentSetup === 'function' ) {
				return iface.onPaymentSetup( onPaymentSetup );
			}
			return undefined;
		}, [ onPaymentSetup ] );

		useEffect( function () {
			const registry = window.wc?.blocksCheckout;
			if ( registry && typeof registry.registerCheckoutFilters === 'function' ) {
				registry.registerCheckoutFilters( 'refah-beta', {
					onPaymentSetup: onPaymentSetup,
				} );
			}
		}, [ onPaymentSetup ] );

		const setMsg = function ( msg, ok ) {
			setStatus( msg || '' );
			setStatusOk( !! ok || ! msg );
		};

		const loadMonths = function () {
			return post( 'rfb_valid_months', {} ).then( function ( m ) {
				if ( m && m.success && m.months ) {
					setMonths( m.months );
					const keys = Object.keys( m.months );
					if ( keys.length ) {
						setStartMonth( keys[ 0 ] );
					}
				}
			} );
		};

		const inquiry = function () {
			setMsg( settings.i18n.loading, true );
			setInquiryOk( false );
			post( 'rfb_credit_inquiry', { national_code: national } ).then( function ( res ) {
				if ( ! res.success ) {
					setInquiryHtml( res.message );
					setMsg( '', true );
					return;
				}
				setInquiryOk( true );
				setInquiryHtml( ( settings.i18n.credit || '' ).replace( '%s', res.credit ) );
				setMsg( '', true );
				return loadMonths();
			} );
		};

		const requestOtp = function () {
			setMsg( settings.i18n.loading, true );
			return post( 'rfb_request_otp', {
				national_code: national,
				installments: installments,
				start_month: startMonth,
			} ).then( function ( res ) {
				if ( ! res.success ) {
					setMsg( res.message, false );
					return;
				}
				setInternalId( res.internal_id );
				setTimer( res.expires_in || 120 );
				setMsg( settings.i18n.otpSent, true );
			} );
		};

		const goStep2 = function () {
			if ( ! inquiryOk ) {
				setMsg( settings.i18n.completeInquiry, false );
				return;
			}
			setStep( 2 );
			requestOtp();
		};

		const consume = function () {
			setMsg( settings.i18n.loading, true );
			post( 'rfb_consume_credit', {
				national_code: national,
				otp: otp,
				internal_id: internalId,
				installments: installments,
				start_month: startMonth,
			} ).then( function ( res ) {
				if ( ! res.success ) {
					setMsg( res.message, false );
					setReady( false );
					return;
				}
				setReady( true );
				setMsg( settings.i18n.ready, true );
				setModalOpen( false );
				const btn = document.querySelector( '.wc-block-components-checkout-place-order-button' );
				if ( btn ) {
					setTimeout( function () {
						btn.click();
					}, 400 );
				}
			} );
		};

		const monthOptions = Object.keys( months ).map( function ( key ) {
			return createElement(
				'option',
				{ key: key, value: key },
				months[ key ]
			);
		} );

		const instOptions = choices.map( function ( n ) {
			return createElement(
				'option',
				{ key: n, value: String( n ) },
				n + ' قسط'
			);
		} );

		const modal = modalOpen
			? createElement(
					'div',
					{
						className: 'rfb-modal is-open',
						role: 'dialog',
						'aria-modal': 'true',
					},
					createElement( 'div', {
						className: 'rfb-modal__backdrop',
						onClick: function () {
							setModalOpen( false );
						},
					} ),
					createElement(
						'div',
						{ className: 'rfb-modal__panel' },
						createElement(
							'header',
							{ className: 'rfb-modal__head' },
							createElement(
								'button',
								{
									type: 'button',
									className: 'rfb-modal__close',
									onClick: function () {
										setModalOpen( false );
									},
								},
								'×'
							),
							createElement(
								'div',
								{ className: 'rfb-modal__brand' },
								createElement( 'span', { className: 'rfb-modal__logo' } ),
								createElement(
									'div',
									null,
									createElement( 'h2', null, settings.title || 'رفاه بتا' ),
									createElement( 'p', { className: 'rfb-modal__subtitle' }, settings.i18n.subtitle )
								)
							),
							createElement(
								'ul',
								{ className: 'rfb-modal__steps' },
								createElement(
									'li',
									{ className: step === 1 ? 'is-active' : '', 'data-step': '1' },
									settings.i18n.stepInquiry
								),
								createElement(
									'li',
									{ className: step === 2 ? 'is-active' : '', 'data-step': '2' },
									settings.i18n.stepOtp
								)
							)
						),
						createElement(
							'div',
							{ className: 'rfb-modal__body' },
							step === 1
								? createElement(
										Fragment,
										null,
										createElement(
											'label',
											{ className: 'rfb-field' },
											createElement( 'span', null, settings.i18n.nationalCode ),
											createElement( 'input', {
												type: 'text',
												maxLength: 10,
												value: national,
												onChange: function ( e ) {
													setNational( e.target.value );
												},
											} )
										),
										createElement(
											'label',
											{ className: 'rfb-field' },
											createElement( 'span', null, settings.i18n.installments ),
											createElement(
												'select',
												{
													value: installments,
													onChange: function ( e ) {
														setInstallments( e.target.value );
													},
												},
												instOptions
											)
										),
										monthOptions.length
											? createElement(
													'label',
													{ className: 'rfb-field rfb-field--month' },
													createElement( 'span', null, settings.i18n.startMonth ),
													createElement(
														'select',
														{
															value: startMonth,
															onChange: function ( e ) {
																setStartMonth( e.target.value );
															},
														},
														monthOptions
													)
											  )
											: null,
										inquiryHtml
											? createElement(
													'div',
													{
														className:
															'rfb-inquiry-result' +
															( inquiryOk ? '' : ' is-error' ),
													},
													inquiryHtml
											  )
											: null,
										createElement(
											'div',
											{ className: 'rfb-modal__actions' },
											createElement(
												'button',
												{
													type: 'button',
													className: 'rfb-btn rfb-btn--primary',
													onClick: inquiry,
												},
												settings.i18n.inquiry
											),
											inquiryOk
												? createElement(
														'button',
														{
															type: 'button',
															className: 'rfb-btn rfb-btn--accent',
															onClick: goStep2,
														},
														settings.i18n.continueOrder
												  )
												: null
										)
								  )
								: createElement(
										Fragment,
										null,
										createElement( 'p', { className: 'rfb-step-intro' }, settings.i18n.otpHint ),
										createElement(
											'label',
											{ className: 'rfb-field' },
											createElement( 'span', null, settings.i18n.otp ),
											createElement( 'input', {
												type: 'text',
												maxLength: 8,
												value: otp,
												onChange: function ( e ) {
													setOtp( e.target.value );
												},
											} )
										),
										createElement(
											'p',
											{ className: 'rfb-otp-meta' },
											timer > 0
												? createElement(
														'span',
														{ className: 'rfb-otp-timer' },
														timer + ' ' + settings.i18n.seconds
												  )
												: createElement(
														'button',
														{
															type: 'button',
															className: 'rfb-link',
															onClick: requestOtp,
														},
														settings.i18n.resendOtp
												  )
										),
										createElement(
											'div',
											{ className: 'rfb-modal__actions' },
											createElement(
												'button',
												{
													type: 'button',
													className: 'rfb-btn rfb-btn--ghost',
													onClick: function () {
														setStep( 1 );
													},
												},
												settings.i18n.back
											),
											createElement(
												'button',
												{
													type: 'button',
													className: 'rfb-btn rfb-btn--primary',
													onClick: consume,
												},
												settings.i18n.finishPurchase
											)
										)
								  ),
							status
								? createElement(
										'p',
										{ className: 'rfb-status ' + ( statusOk ? 'is-ok' : 'is-error' ) },
										status
								  )
								: null
						)
					)
			  )
			: null;

		return createElement(
			'div',
			{ className: 'rfb-checkout rfb-checkout--compact rfb-checkout--blocks-host', dir: 'rtl' },
			createElement(
				'div',
				{ className: 'rfb-gateway-card' },
				createElement( 'div', { className: 'rfb-gateway-card__icon' } ),
				createElement(
					'div',
					{ className: 'rfb-gateway-card__text' },
					createElement( 'strong', null, settings.i18n.gatewayTitle ),
					createElement( 'span', null, settings.i18n.gatewayHint )
				),
				createElement(
					'button',
					{
						type: 'button',
						className: 'rfb-btn rfb-btn--primary rfb-open-modal',
						onClick: function () {
							setModalOpen( true );
						},
					},
					settings.i18n.openModal
				)
			),
			ready
				? createElement(
						'p',
						{ className: 'rfb-checkout-status is-ok' },
						settings.i18n.ready
				  )
				: null,
			modal
		);
	}

	registerPaymentMethod( {
		name: 'refah_beta',
		label: createElement( 'span', null, settings.title || 'رفاه بتا' ),
		content: createElement( RefahBetaContent ),
		edit: createElement( RefahBetaContent ),
		canMakePayment: function () {
			return true;
		},
		ariaLabel: settings.title || 'رفاه بتا',
		supports: { features: settings.supports || [ 'products' ] },
		onPaymentSetup: function () {
			if ( ! window.rfbPaymentReady ) {
				return {
					type: 'error',
					message: settings.i18n.completeOtp,
				};
			}
			return { type: 'success' };
		},
	} );
} )();