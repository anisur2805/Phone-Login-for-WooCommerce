(function () {
  'use strict';

  function normalizePhone(value) {
    return value.replace(/[^0-9+]/g, '').replace(/(?!^)\+/g, '');
  }

  function formatDisplay(value) {
    var digits = value.replace(/\D/g, '');
    if (digits.length >= 11) {
      return digits.replace(/(\d{5})(\d{3})(\d+)/, '$1 $2 $3');
    }
    return digits;
  }

  function isValidPhone(value) {
    var n = normalizePhone(value);
    var digits = n.replace(/\D/g, '');
    return /^\+?[0-9]{10,15}$/.test(n) && digits.length >= 10 && digits.length <= 15;
  }

  function setMessage(form, text, type) {
    var box = form.querySelector('.plwc-message');
    if (!box) return;
    box.textContent = text || '';
    box.classList.remove('error', 'success');
    if (type) box.classList.add(type);
  }

  function syncSubmitState(form) {
    var submit = form.querySelector('.plwc-submit');
    var phone = form.querySelector('input[name="phone"]');
    if (!submit || !phone) return;
    submit.disabled = !isValidPhone(phone.value);
  }

  function setupWooRegisterEmailReplacement() {
    var form = document.querySelector('form.woocommerce-form-register, form.register');
    if (!form) return;

    var emailInput = form.querySelector('#reg_email');
    var phoneInput = form.querySelector('#plwc_phone');
    if (!emailInput || !phoneInput) return;

    var row = emailInput.closest('.form-row');
    if (row) row.style.display = 'none';
    emailInput.required = false;

    var sync = function () {
      var normalized = normalizePhone(phoneInput.value).replace(/\D/g, '');
      if (!normalized) return;
      emailInput.value = normalized + '@phoneuser.local';
    };

    phoneInput.addEventListener('input', sync);
    form.addEventListener('submit', sync);
    sync();
  }

  function serialize(form) {
    var data = new FormData(form);
    data.append('nonce', (window.plwcData && window.plwcData.nonce) || '');
    return data;
  }

  function submitAjax(form) {
    var action = form.getAttribute('data-action');
    var url = (window.plwcData && window.plwcData.ajaxUrl) || '/wp-admin/admin-ajax.php';
    var data = serialize(form);
    data.append('action', action);

    form.classList.add('loading');
    setMessage(form, '', '');

    fetch(url, {
      method: 'POST',
      body: data,
      credentials: 'same-origin'
    }).then(function (res) {
      return res.json();
    }).then(function (json) {
      if (json.success) {
        var redirect = form.getAttribute('data-redirect') || (json.data && json.data.redirect) || '';
        setMessage(form, (json.data && json.data.message) || 'Success', 'success');
        if (redirect) {
          window.location.href = redirect;
        }
      } else {
        setMessage(form, (json.data && json.data.message) || 'Request failed', 'error');
      }
    }).catch(function () {
      setMessage(form, 'Request failed. Please try again.', 'error');
    }).finally(function () {
      form.classList.remove('loading');
      syncSubmitState(form);
    });
  }

  document.querySelectorAll('.plwc-form').forEach(function (form) {
    var phone = form.querySelector('input[name="phone"]');
    if (phone) {
      phone.addEventListener('input', function () {
        phone.value = formatDisplay(normalizePhone(phone.value));
        syncSubmitState(form);
      });
      syncSubmitState(form);
    }

    var toggle = form.querySelector('.plwc-toggle-password');
    if (toggle) {
      toggle.addEventListener('click', function () {
        var pwd = form.querySelector('input[name="password"]');
        if (!pwd) return;
        pwd.type = pwd.type === 'password' ? 'text' : 'password';
      });
    }

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      submitAjax(form);
    });
  });

  setupWooRegisterEmailReplacement();
})();
