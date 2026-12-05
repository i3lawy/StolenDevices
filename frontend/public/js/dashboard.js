(function () {
  'use strict';

  function toast(message) {
    let box = document.getElementById('toast');
    if (!box) {
      box = document.createElement('div');
      box.id = 'toast';
      box.className = 'toast';
      box.setAttribute('role', 'status');
      document.body.appendChild(box);
    }
    box.textContent = message;
    box.hidden = false;

    clearTimeout(toast.timer);
    toast.timer = setTimeout(() => { box.hidden = true; }, 5000);
  }

  function createConfirmDialog() {
    const dialog = document.createElement('dialog');
    dialog.id = 'confirm-dialog';
    dialog.className = 'confirm';
    dialog.setAttribute('aria-labelledby', 'confirm-message');

    const message = document.createElement('p');
    message.id = 'confirm-message';
    message.className = 'confirm__message';

    const actions = document.createElement('div');
    actions.className = 'confirm__actions';

    const cancelButton = document.createElement('button');
    cancelButton.type = 'button';
    cancelButton.className = 'btn btn--ghost btn--sm';
    cancelButton.value = 'cancel';

    const okButton = document.createElement('button');
    okButton.type = 'button';
    okButton.className = 'btn btn--dark btn--sm';
    okButton.value = 'ok';

    actions.append(cancelButton, okButton);
    dialog.append(message, actions);
    document.body.appendChild(dialog);

    for (const button of [cancelButton, okButton]) {
      button.addEventListener('click', () => dialog.close(button.value));
    }
    return dialog;
  }

  function confirmAction(question, okLabel) {
    const dialog = document.getElementById('confirm-dialog') || createConfirmDialog();
    const [cancelButton, okButton] = dialog.querySelectorAll('button');

    dialog.querySelector('.confirm__message').textContent = question;
    cancelButton.textContent = t('Cancel');
    okButton.textContent = okLabel || t('Confirm');
    dialog.returnValue = 'cancel';

    return new Promise((resolve) => {
      dialog.addEventListener('close', () => resolve(dialog.returnValue === 'ok'), { once: true });
      dialog.showModal();
      okButton.focus();
    });
  }

  function formBody(form) {
    if (form.enctype === 'multipart/form-data') {
      return new FormData(form);
    }
    const data = {};
    for (const element of form.elements) {
      if (!element.name) continue;
      if (element.type === 'radio' && !element.checked) continue;
      data[element.name] = element.type === 'checkbox' ? element.checked : element.value;
    }
    return data;
  }

  function findResultBox(form) {
    if (!form.dataset.result) return null;
    if (form.dataset.resultTarget) return document.querySelector(form.dataset.resultTarget);
    return form.querySelector('[data-result-box]');
  }

  function showResult(box, value, name) {
    box.querySelector('[data-result-value]').value = value;
    const nameElement = box.querySelector('[data-result-name]');
    if (nameElement) nameElement.textContent = name || '';
    box.hidden = false;
    box.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
  }

  document.addEventListener('submit', async (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.dataset.endpoint) return;
    event.preventDefault();

    const button = form.querySelector('button[type="submit"]');
    if (button && button.disabled) return;

    if (form.dataset.confirm) {
      const confirmed = await confirmAction(form.dataset.confirm, form.dataset.confirmLabel);
      if (!confirmed) return;
    }

    const formError = form.querySelector('.form__error');
    if (formError) formError.hidden = true;
    for (const input of form.querySelectorAll('[aria-invalid="true"]')) {
      FormUi.setFieldError(input, '');
    }

    if (button) button.disabled = true;
    try {
      const result = await Api.post(form.dataset.endpoint, formBody(form));

      const resultBox = findResultBox(form);
      if (resultBox) {
        showResult(resultBox, result[form.dataset.result], result.name);
        if (button) button.disabled = false;
        return;
      }

      window.location.reload();
      return;
    } catch (error) {
      const firstInvalid = FormUi.showFieldErrors(form, error.fields);
      if (formError) {
        formError.textContent = error.message;
        formError.hidden = false;
      } else {
        toast(error.message);
      }
      if (firstInvalid) firstInvalid.focus();
    }
    if (button) button.disabled = false;
  });

  document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-copy]');
    if (!button) return;

    const linkField = button.parentElement.querySelector('[data-result-value]');
    try {
      await navigator.clipboard.writeText(linkField.value);
      toast(button.dataset.copied || linkField.value);
    } catch (error) {
      linkField.select();
    }
  });

  const notice = document.getElementById('toast');
  if (notice) toast(notice.textContent);
})();
