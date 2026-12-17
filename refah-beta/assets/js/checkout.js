(function ($) {
  'use strict';

  const cfg = window.rfbCheckout || {};
  const $root = $('#rfb-checkout');
  if (!$root.length) return;

  let internalId = '';
  let timer = null;

  function setStatus(msg, ok) {
    $root.find('.rfb-status').text(msg || '').toggleClass('is-error', !ok);
  }

  function post(action, data) {
    return $.post(cfg.ajaxUrl, Object.assign({ action, nonce: cfg.nonce }, data));
  }

  $root.on('click', '.rfb-btn-inquiry', function () {
    const national = $('#rfb_national_code').val();
    setStatus(cfg.i18n.loading, true);
    post('rfb_credit_inquiry', { national_code: national })
      .done(function (res) {
        if (!res.success) {
          setStatus(res.message, false);
          return;
        }
        $root.find('.rfb-credit-result').text(
          cfg.i18n.credit.replace('%s', res.credit)
        );
        $root.find('.rfb-installments-row, .rfb-month-row, .rfb-actions, .rfb-btn-otp').show();
        post('rfb_valid_months', {}).done(function (m) {
          if (m.success && m.months) {
            const $sel = $('#rfb_start_month').empty();
            Object.keys(m.months).forEach(function (k) {
              $sel.append($('<option>', { value: k, text: m.months[k] }));
            });
          }
        });
        setStatus('', true);
      })
      .fail(function () {
        setStatus(cfg.i18n.error, false);
      });
  });

  $root.on('click', '.rfb-btn-otp', function () {
    setStatus(cfg.i18n.loading, true);
    post('rfb_request_otp', {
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
        $root.find('.rfb-otp-row, .rfb-btn-consume').show();
        startTimer(res.expires_in || 120);
        setStatus(cfg.i18n.otpSent, true);
      })
      .fail(function () {
        setStatus(cfg.i18n.error, false);
      });
  });

  $root.on('click', '.rfb-btn-consume', function () {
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
        $root.find('.rfb-steps li').removeClass('is-active').last().addClass('is-active');
      })
      .fail(function () {
        setStatus(cfg.i18n.error, false);
      });
  });

  function startTimer(sec) {
    clearInterval(timer);
    const $t = $root.find('.rfb-otp-timer');
    let left = sec;
    timer = setInterval(function () {
      $t.text(left + 's');
      left -= 1;
      if (left < 0) clearInterval(timer);
    }, 1000);
  }
})(jQuery);