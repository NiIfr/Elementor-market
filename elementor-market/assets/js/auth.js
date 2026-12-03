(function () {
  'use strict';

  function ready(fn) {
    if (document.readyState !== 'loading') fn();
    else document.addEventListener('DOMContentLoaded', fn);
  }

  ready(function () {
    var root = document.querySelector('[data-em-auth]');
    if (!root || typeof emAuth === 'undefined') return;

    var stepId = root.querySelector('[data-auth-step="identifier"]');
    var stepCode = root.querySelector('[data-auth-step="code"]');
    var alertEl = root.querySelector('[data-auth-alert]');
    var hintEl = root.querySelector('[data-auth-hint]');
    var idInput = root.querySelector('#em-auth-identifier');
    var codeInput = root.querySelector('#em-auth-code');
    var btnId = root.querySelector('[data-auth-submit-id]');
    var btnCode = root.querySelector('[data-auth-submit-code]');
    var btnBack = root.querySelector('[data-auth-back]');
    var btnResend = root.querySelector('[data-auth-resend]');

    var state = {
      identifier: '',
      busy: false,
      resendAt: 0,
    };

    function showAlert(message, type) {
      if (!alertEl) return;
      if (!message) {
        alertEl.hidden = true;
        alertEl.textContent = '';
        alertEl.className = 'em-auth-otp__alert';
        return;
      }
      alertEl.hidden = false;
      alertEl.textContent = message;
      alertEl.className = 'em-auth-otp__alert is-' + (type || 'error');
    }

    function setStep(name) {
      if (stepId) {
        stepId.hidden = name !== 'identifier';
        stepId.classList.toggle('is-active', name === 'identifier');
      }
      if (stepCode) {
        stepCode.hidden = name !== 'code';
        stepCode.classList.toggle('is-active', name === 'code');
      }
      if (name === 'code' && codeInput) {
        codeInput.value = '';
        codeInput.focus();
      } else if (name === 'identifier' && idInput) {
        idInput.focus();
      }
    }

    function setBusy(busy, which) {
      state.busy = busy;
      if (btnId) btnId.disabled = busy;
      if (btnCode) btnCode.disabled = busy;
      if (btnResend) btnResend.disabled = busy || Date.now() < state.resendAt;
      if (busy && which === 'id' && btnId) btnId.textContent = emAuth.i18n.sending;
      if (busy && which === 'code' && btnCode) btnCode.textContent = emAuth.i18n.verifying;
      if (!busy) {
        if (btnId) btnId.textContent = btnId.getAttribute('data-label') || 'دریافت کد تأیید';
        if (btnCode) btnCode.textContent = btnCode.getAttribute('data-label') || 'ورود به حساب';
      }
    }

    if (btnId) btnId.setAttribute('data-label', btnId.textContent);
    if (btnCode) btnCode.setAttribute('data-label', btnCode.textContent);

    function post(action, data) {
      var body = new FormData();
      body.append('action', action);
      body.append('nonce', emAuth.nonce);
      Object.keys(data).forEach(function (k) {
        body.append(k, data[k]);
      });
      return fetch(emAuth.ajaxUrl, {
        method: 'POST',
        credentials: 'same-origin',
        body: body,
      }).then(function (r) {
        return r.json();
      });
    }

    function startResendCooldown(seconds) {
      state.resendAt = Date.now() + (seconds || 45) * 1000;
      function tick() {
        if (!btnResend) return;
        var left = Math.ceil((state.resendAt - Date.now()) / 1000);
        if (left <= 0) {
          btnResend.disabled = state.busy;
          btnResend.textContent = emAuth.i18n.resend;
          return;
        }
        btnResend.disabled = true;
        btnResend.textContent = emAuth.i18n.resend + ' (' + left + ')';
        setTimeout(tick, 250);
      }
      tick();
    }

    function sendOtp() {
      if (state.busy) return;
      var identifier = (idInput && idInput.value ? idInput.value : state.identifier).trim();
      if (!identifier) {
        showAlert('ایمیل یا شماره موبایل را وارد کنید.', 'error');
        return;
      }
      setBusy(true, 'id');
      showAlert('', '');
      post('em_auth_send_otp', { identifier: identifier })
        .then(function (res) {
          setBusy(false);
          if (!res || !res.success) {
            showAlert((res && res.data && res.data.message) || emAuth.i18n.error, 'error');
            return;
          }
          state.identifier = (res.data && res.data.value) || identifier;
          if (idInput) idInput.value = state.identifier;
          var mask = (res.data && res.data.mask) || state.identifier;
          if (hintEl) {
            hintEl.textContent = (res.data.message || '') + ' (' + mask + ')';
          }
          if (res.data && res.data.debug_code) {
            showAlert('حالت توسعه — کد: ' + res.data.debug_code, 'success');
          } else {
            showAlert(res.data.message || '', 'success');
          }
          setStep('code');
          startResendCooldown(45);
        })
        .catch(function () {
          setBusy(false);
          showAlert(emAuth.i18n.error, 'error');
        });
    }

    function verifyOtp() {
      if (state.busy) return;
      var code = codeInput ? codeInput.value.trim() : '';
      if (!code) {
        showAlert('کد تأیید را وارد کنید.', 'error');
        return;
      }
      setBusy(true, 'code');
      showAlert('', '');
      post('em_auth_verify_otp', {
        identifier: state.identifier || (idInput ? idInput.value : ''),
        code: code,
        redirect_to: emAuth.redirectTo || '',
      })
        .then(function (res) {
          if (!res || !res.success) {
            setBusy(false);
            showAlert((res && res.data && res.data.message) || emAuth.i18n.error, 'error');
            return;
          }
          showAlert(res.data.message || 'ورود موفقیت‌آمیز بود.', 'success');
          window.location.href = (res.data && res.data.redirect) || emAuth.redirectTo || '/';
        })
        .catch(function () {
          setBusy(false);
          showAlert(emAuth.i18n.error, 'error');
        });
    }

    if (stepId) {
      stepId.addEventListener('submit', function (e) {
        e.preventDefault();
        sendOtp();
      });
    }
    if (stepCode) {
      stepCode.addEventListener('submit', function (e) {
        e.preventDefault();
        verifyOtp();
      });
    }
    if (btnBack) {
      btnBack.addEventListener('click', function () {
        showAlert('', '');
        setStep('identifier');
      });
    }
    if (btnResend) {
      btnResend.addEventListener('click', function () {
        if (Date.now() < state.resendAt || state.busy) return;
        sendOtp();
      });
    }
  });
})();
