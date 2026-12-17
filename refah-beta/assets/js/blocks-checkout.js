( function () {
	'use strict';

	const settings = window.wc.wcSettings.getSetting( 'refah_beta_data', {} );
	const { registerPaymentMethod } = window.wc.wcBlocksRegistry;
	const { createElement, useState, useEffect, useCallback } = window.wp.element;

	function post( action, data ) {
		const body = new URLSearchParams(
			Object.assign( { action, nonce: settings.nonce }, data )
		);
		return window.fetch( settings.ajaxUrl, { method: 'POST', body } ).then( ( r ) =>
			r.json()
		);
	}

	function RefahBetaContent() {
		const [ status, setStatus ] = useState( '' );
		const [ credit, setCredit ] = useState( '' );
		const [ months, setMonths ] = useState( {} );
		const [ internalId, setInternalId ] = useState( '' );
		const [ national, setNational ] = useState( '' );
		const [ installments, setInstallments ] = useState(
			String( settings.defaultInstallments || 12 )
		);
		const [ startMonth, setStartMonth ] = useState( '' );
		const [ otp, setOtp ] = useState( '' );
		const [ timer, setTimer ] = useState( 0 );
		const [ ready, setReady ] = useState( false );

		useEffect( function () {
			window.rfbPaymentReady = ready;
		}, [ ready ] );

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

		const inquiry = function () {
			setStatus( settings.i18n.loading );
			post( 'rfb_credit_inquiry', { national_code: national } ).then( function ( res ) {
				if ( ! res.success ) {
					setStatus( res.message );
					return;
				}
				setCredit(
					( settings.i18n.credit || '' ).replace( '%s', res.credit )
				);
				setStatus( '' );
				return post( 'rfb_valid_months', {} );
			} ).then( function ( m ) {
				if ( m && m.success && m.months ) {
					setMonths( m.months );
					const keys = Object.keys( m.months );
					if ( keys.length ) {
						setStartMonth( keys[ 0 ] );
					}
				}
			} );
		};

		const requestOtp = function () {
			setStatus( settings.i18n.loading );
			post( 'rfb_request_otp', {
				national_code: national,
				installments: installments,
				start_month: startMonth,
			} ).then( function ( res ) {
				if ( ! res.success ) {
					setStatus( res.message );
					return;
				}
				setInternalId( res.internal_id );
				setTimer( res.expires_in || 120 );
				setStatus( settings.i18n.otpSent );
			} );
		};

		const consume = function () {
			setStatus( settings.i18n.loading );
			post( 'rfb_consume_credit', {
				national_code: national,
				otp: otp,
				internal_id: internalId,
				installments: installments,
				start_month: startMonth,
			} ).then( function ( res ) {
				if ( ! res.success ) {
					setStatus( res.message );
					setReady( false );
					return;
				}
				setReady( true );
				setStatus( settings.i18n.ready );
			} );
		};

		const monthOptions = Object.keys( months ).map( function ( key ) {
			return createElement(
				'option',
				{ key: key, value: key },
				months[ key ]
			);
		} );

		return createElement(
			'div',
			{ className: 'rfb-checkout', dir: 'rtl' },
			createElement( 'p', null, settings.description || '' ),
			createElement( 'label', null, settings.i18n.nationalCode ),
			createElement( 'input', {
				type: 'text',
				maxLength: 10,
				value: national,
				onChange: function ( e ) {
					setNational( e.target.value );
				},
			} ),
			credit ? createElement( 'p', { className: 'rfb-credit-result' }, credit ) : null,
			createElement( 'label', null, settings.i18n.installments ),
			createElement( 'input', {
				type: 'number',
				min: 1,
				max: 36,
				value: installments,
				onChange: function ( e ) {
					setInstallments( e.target.value );
				},
			} ),
			monthOptions.length
				? createElement(
						'select',
						{
							value: startMonth,
							onChange: function ( e ) {
								setStartMonth( e.target.value );
							},
						},
						monthOptions
				  )
				: null,
			createElement(
				'button',
				{ type: 'button', className: 'button', onClick: inquiry },
				settings.i18n.inquiry
			),
			createElement(
				'button',
				{ type: 'button', className: 'button', onClick: requestOtp },
				settings.i18n.requestOtp
			),
			createElement( 'label', null, settings.i18n.otp ),
			createElement( 'input', {
				type: 'text',
				value: otp,
				onChange: function ( e ) {
					setOtp( e.target.value );
				},
			} ),
			timer > 0 ? createElement( 'span', null, timer + 's' ) : null,
			createElement(
				'button',
				{ type: 'button', className: 'button alt', onClick: consume },
				settings.i18n.consume
			),
			status ? createElement( 'p', { className: 'rfb-status' }, status ) : null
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