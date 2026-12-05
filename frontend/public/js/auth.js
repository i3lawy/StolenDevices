(function () {
  'use strict';

  const MOBILE = /^05[0-9]{8}$/;
  const NATIONAL_ID = /^[12][0-9]{9}$/;
  const MAX_FILE_BYTES = 5 * 1024 * 1024;

  const setFieldError = FormUi.setFieldError;

  function digits(value) {
    return value.replace(/[\s-]/g, '');
  }

  function isShopOwner(form) {
    return Boolean(form.elements.role) && form.elements.role.value === 'shop_owner';
  }

  function checkCrFile(value, form) {
    if (!isShopOwner(form)) return '';
    const file = form.elements.cr_document.files[0];
    if (!file) return t('Attach your Commercial Registration (CR) document.');
    if (!/\.(pdf|jpe?g)$/i.test(file.name)) return t('The file must be a PDF or JPG.');
    if (file.size > MAX_FILE_BYTES) return t('The file must be 5 MB or smaller.');
    return '';
  }

  function checkPassword(value) {
    if (value.length < 8) return t('Use at least 8 characters.');
    if (value.length > 72) return t('Use 72 characters or fewer.');
    return '';
  }

  function checkPasswordConfirm(value, form) {
    return value && value === form.elements.password.value ? '' : t("Passwords don't match.");
  }

  const SIGNIN_RULES = {
    mobile: (value) => (MOBILE.test(digits(value)) ? '' : t('Enter a mobile number like 05XXXXXXXX.')),
    password: (value) => (value ? '' : t('Enter your password.'))
  };

  const REGISTER_RULES = {
    cr_document: checkCrFile,
    full_name: (value) => (value.trim().length >= 3 ? '' : t('Enter your full name.')),
    national_id: (value) => (NATIONAL_ID.test(digits(value)) ? '' : t('National ID or Iqama is 10 digits starting with 1 or 2.')),
    mobile: (value) => (MOBILE.test(digits(value)) ? '' : t('Enter a mobile number like 05XXXXXXXX.')),
    password: checkPassword,
    password_confirm: checkPasswordConfirm,
    terms: (value, form) => (form.elements.terms.checked ? '' : t('Agree to the Terms and Privacy notice to continue.'))
  };

  const RESET_RULES = {
    password: checkPassword,
    password_confirm: checkPasswordConfirm
  };

  function validate(form, rules) {
    let firstInvalid = null;
    for (const [name, rule] of Object.entries(rules)) {
      const input = form.elements[name];
      if (!input) continue;
      const message = rule(input.value, form);
      setFieldError(input, message);
      if (message && !firstInvalid) firstInvalid = input;
    }
    return firstInvalid;
  }

  function collect(form) {
    const data = {};
    let fileInput = null;

    for (const element of form.elements) {
      if (!element.name) continue;
      if (element.type === 'radio' && !element.checked) continue;

      if (element.type === 'file') {

        if (element.files[0] && !element.closest('[hidden]')) fileInput = element;
      } else if (element.type === 'checkbox') {
        data[element.name] = element.checked;
      } else if (element.type === 'password') {
        data[element.name] = element.value;
      } else if (element.name === 'mobile' || element.name === 'national_id') {
        data[element.name] = digits(element.value);
      } else {
        data[element.name] = element.value.trim();
      }
    }
    delete data.password_confirm;

    if (!fileInput) return data;

    const body = new FormData();
    for (const [key, value] of Object.entries(data)) {
      if (value === true) body.append(key, '1');
      else if (value === false) body.append(key, '0');
      else body.append(key, value);
    }
    body.append(fileInput.name, fileInput.files[0]);
    return body;
  }

  function setupForm(form, rules, endpoint, labels) {
    if (!form) return;

    const button = form.querySelector('button[type="submit"]');
    const buttonLabel = button.querySelector('[data-label]');
    const formError = form.querySelector('.form__error');
    const crField = form.querySelector('#cr-field');
    let triedOnce = false;

    form.addEventListener('change', (event) => {

      if (event.target.name === 'role' && crField) {
        crField.hidden = !isShopOwner(form);
        if (crField.hidden) setFieldError(form.elements.cr_document, '');
      }
      if (triedOnce && event.target.type === 'file' && rules[event.target.name]) {
        setFieldError(event.target, rules[event.target.name](event.target.value, form));
      }
    });

    form.addEventListener('input', (event) => {
      const rule = rules[event.target.name];
      if (!triedOnce || !rule || event.target.type === 'file') return;

      setFieldError(event.target, rule(event.target.value, form));
      if (event.target.name === 'password' && rules.password_confirm && form.elements.password_confirm.value) {
        const confirm = form.elements.password_confirm;
        setFieldError(confirm, rules.password_confirm(confirm.value, form));
      }
    });

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (button.disabled) return;
      triedOnce = true;
      formError.hidden = true;

      const invalid = validate(form, rules);
      if (invalid) {
        invalid.focus();
        return;
      }

      button.disabled = true;
      buttonLabel.textContent = labels.busy;
      try {
        const result = await Api.post(endpoint, collect(form));
        window.location.assign((result && result.redirect) || '/');
        return;
      } catch (error) {

        const first = FormUi.showFieldErrors(form, error.fields);
        formError.textContent = error.message;
        formError.hidden = false;
        if (first) first.focus();
      }
      button.disabled = false;
      buttonLabel.textContent = labels.idle;
    });
  }

  const signinForm = document.getElementById('signin-form');
  const registerForm = document.getElementById('register-form');
  const inviteForm = document.getElementById('invite-form');
  const resetForm = document.getElementById('reset-form');

  setupForm(signinForm, SIGNIN_RULES, 'login', { idle: t('Sign in'), busy: t('Signing in…') });
  setupForm(registerForm, REGISTER_RULES, 'register', { idle: t('Create account'), busy: t('Creating account…') });
  setupForm(inviteForm, REGISTER_RULES, 'accept-invite', { idle: t('Create account'), busy: t('Creating account…') });
  setupForm(resetForm, RESET_RULES, 'reset-password', { idle: t('Save new password'), busy: t('Saving…') });

  const singleForm = inviteForm || resetForm;
  if (singleForm) {
    singleForm.querySelector('input:not([type="hidden"])').focus();
  } else {

    const onRegisterPage = window.location.pathname.endsWith('/register.php');
    const target = onRegisterPage ? registerForm : signinForm;
    if (target) {
      if (onRegisterPage) target.closest('.card').scrollIntoView({ block: 'center' });
      target.querySelector('input:not([type="radio"])').focus({ preventScroll: true });
    }
  }
})();
