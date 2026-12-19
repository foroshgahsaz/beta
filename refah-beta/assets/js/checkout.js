(function ($) {
  'use strict';

  const cfg = window.rfbCheckout || {};
  const $root = $('#rfb-checkout');
  const $modal = $('#rfb-modal');
  if (!$root.length || !$modal.length) {
    return;
  }

  let internalId = '';
  let timer = null;
  let inquiryOk = false;
  let currentStep = 1;

  function isBetaSelected() {
    const $checked = $('input[name="payment_method"]:checked');
    return $checked.length && $checked.val() === 'refah_beta';
  }

  function setStatus(msg, ok) {
    $modal.find('.rfb-status').text(msg || '').toggleClass('is-error', !ok).toggleClass('is-ok', !!ok && !!msg);
  }

  function setOuterStatus(msg, ok) {
    $root.find('.rfb-checkout-status').text(msg || '').toggleClass('is-error', !ok).toggleClass('is-ok', !!ok && !!msg);
  }

  function post(action, data) {
    return $.post(cfg.ajaxUrl, Object.assign({ action, nonce: cfg.nonce }, data));
  }

  function openModal() {
    if (!isBetaSelected()) {
      return;
    }
    $modal.addClass('is-open').attr('aria-hidden', 'false');
    $('body').addClass('rfb-modal-open');
    if (currentStep === 1) {
      $('#rfb_national_code').trigger('focus');
    }
  }

  function closeModal() {
    $modal.removeClass('is-open').attr('aria-hidden', 'true');
    $('body').removeClass('rfb-modal-open');
  }

  function goStep(step) {
    currentStep = step;
    $modal.find('[data-panel]').prop('hidden', true);
    $modal.find('[data-panel="' + step + '"]').prop('hidden', false);
    $modal.find('.rfb-modal__steps li').removeClass('is-active');
    $modal.find('.rfb-modal__steps li[data-step="' + step + '"]').addClass('is-active');
    setStatus('', true);
  }

  function resetFlow() {
    inquiryOk = false;
    internalId = '';
    window.rfbPaymentReady = false;
    clearInterval(timer);
    $modal.find('.rfb-inquiry-result').prop('hidden', true).empty().removeClass('is-error');
    $modal.find('.rfb-btn-next, .rfb-field--month').hide();
    $modal.find('.rfb-otp-timer').text('');
    $('#rfb_otp').val('');
    goStep(1);
    setOuterStatus('', true);
  }

  function loadMonths() {
    return post('rfb_valid_months', {}).done(function (m) {
      if (m.success && m.months) {
        const $sel = $('#rfb_start_month').empty();
        Object.keys(m.months).forEach(function (k) {
          $sel.append($('<option>', { value: k, text: m.months[k] }));
        });
        if (Object.keys(m.months).length) {
          $modal.find('.rfb-field--month').show();
        }
      }
    });
  }

  function startTimer(sec) {
    clearInterval(timer);
    const $t = $modal.find('.rfb-otp-timer');
    let left = sec;
    $modal.find('.rfb-btn-otp-resend').hide();
    $t.text(left + ' ' + (cfg.i18n.seconds || 'ثانیه'));
    timer = setInterval(function () {
      left -= 1;
      if (left > 0) {
        $t.text(left + ' ' + (cfg.i18n.seconds || 'ثانیه'));
      } else {
        clearInterval(timer);
        $t.text('');
        $modal.find('.rfb-btn-otp-resend').show();
      }
    }, 1000);
  }

  function requestOtp() {
    setStatus(cfg.i18n.loading, true);
    return post('rfb_request_otp', {
      national_code: $('#rfb_national_code').val(),
      installments: $('#rfb_installments').val(),
      start_month: $('#rfb_start_month').val(),
    })
      .done(function (res) {
        if (!res.success) {
          setStatus(res.message, false);
          return;
        }
        internalId = res.internal_id;
        startTimer(res.expires_in || 120);
        setStatus(cfg.i18n.otpSent, true);
      })
      .fail(function () {
        setStatus(cfg.i18n.error, false);
      });
  }

  function placeOrder() {
    const $btn = $('#place_order');
    if ($btn.length) {
      $btn.trigger('click');
      return;
    }
    $('form.checkout').trigger('submit');
  }

  $root.on('click', '.rfb-open-modal', openModal);

  $modal.on('click', '.rfb-modal__close, .rfb-modal__backdrop', function () {
    closeModal();
  });

  $(document).on('keydown.rfb', function (e) {
    if (e.key === 'Escape' && $modal.hasClass('is-open')) {
      closeModal();
    }
  });

  $(document.body).on('change', 'input[name="payment_method"]', function () {
    resetFlow();
    if (isBetaSelected()) {
      openModal();
    } else {
      closeModal();
    }
  });

  $(document.body).on('updated_checkout', function () {
    if (isBetaSelected() && !$modal.hasClass('is-open') && !window.rfbPaymentReady) {
      openModal();
    }
  });

  if (isBetaSelected() && !window.rfbPaymentReady) {
    setTimeout(openModal, 300);
  }

  $modal.on('click', '.rfb-btn-inquiry', function () {
    const national = $('#rfb_national_code').val();
    const $result = $modal.find('.rfb-inquiry-result');
    setStatus(cfg.i18n.loading, true);
    inquiryOk = false;
    $modal.find('.rfb-btn-next').hide();
    post('rfb_credit_inquiry', { national_code: national })
      .done(function (res) {
        if (!res.success) {
          $result.prop('hidden', false).addClass('is-error').text(res.message);
          setStatus('', true);
          return;
        }
        inquiryOk = true;
        $result.prop('hidden', false).removeClass('is-error').html(
          '<strong>' + (cfg.i18n.credit || '').replace('%s', res.credit) + '</strong>'
        );
        loadMonths();
        $modal.find('.rfb-btn-next').show();
        setStatus('', true);
      })
      .fail(function () {
        setStatus(cfg.i18n.error, false);
      });
  });

  $modal.on('click', '.rfb-btn-next', function () {
    if (!inquiryOk) {
      setStatus(cfg.i18n.completeInquiry || 'ابتدا استعلام را انجام دهید.', false);
      return;
    }
    goStep(2);
    requestOtp();
  });

  $modal.on('click', '.rfb-btn-back', function () {
    goStep(1);
  });

  $modal.on('click', '.rfb-btn-otp-resend', function () {
    requestOtp();
  });

  $modal.on('click', '.rfb-btn-consume', function () {
    setStatus(cfg.i18n.loading, true);
    post('rfb_consume_credit', {
      national_code: $('#rfb_national_code').val(),
      otp: $('#rfb_otp').val(),
      internal_id: internalId,
      installments: $('#rfb_installments').val(),
      start_month: $('#rfb_start_month').val(),
    })
      .done(function (res) {
        if (!res.success) {
          setStatus(res.message, false);
          return;
        }
        window.rfbPaymentReady = true;
        setStatus(cfg.i18n.ready, true);
        setOuterStatus(cfg.i18n.ready, true);
        closeModal();
        setTimeout(placeOrder, 400);
      })
      .fail(function () {
        setStatus(cfg.i18n.error, false);
      });
  });
})(jQuery);