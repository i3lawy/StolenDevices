(function () {
  'use strict';

  const form = document.getElementById('lookup-form');
  if (!form) return;

  const input = document.getElementById('lookup-input');
  const submitButton = document.getElementById('lookup-submit');
  const buttonLabel = document.getElementById('lookup-label');
  const errorBox = document.getElementById('lookup-error');
  const card = document.getElementById('lookup-result');

  function normalize(value) {
    return value.toUpperCase().replace(/[^A-Z0-9]/g, '');
  }

  function showError(message) {
    errorBox.textContent = message;
    errorBox.hidden = false;
    card.hidden = true;
  }

  function setLoading(isLoading) {
    submitButton.disabled = isLoading;
    buttonLabel.textContent = isLoading ? t('Checking…') : t('Check');
  }

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (submitButton.disabled) return;

    const serial = normalize(input.value);
    if (!/^[A-Z0-9]{8,20}$/.test(serial)) {
      showError(t('Enter 8–20 letters or digits.'));
      return;
    }

    errorBox.hidden = true;
    setLoading(true);
    try {
      const result = await Api.post('verify-serial', { serial: serial });
      renderLookupResult(card, result);
      errorBox.hidden = true;
      card.hidden = false;
    } catch (error) {
      showError(error.message);
    } finally {
      setLoading(false);
    }
  });
})();
