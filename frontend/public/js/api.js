(function () {
  'use strict';

  const baseMeta = document.querySelector('meta[name="base-url"]');
  const BASE_URL = baseMeta ? baseMeta.content : '';

  let strings = {};
  try {
    strings = JSON.parse(document.getElementById('i18n').textContent) || {};
  } catch (error) {

  }

  function t(text, params = {}) {
    let out = Object.prototype.hasOwnProperty.call(strings, text) ? strings[text] : text;
    for (const [key, value] of Object.entries(params)) {
      out = out.split('{' + key + '}').join(String(value));
    }
    return out;
  }

  class ApiError extends Error {
    constructor(message, status, fields) {
      super(message);
      this.status = status;
      this.fields = fields || {};
    }
  }

  async function request(name, method = 'GET', body = undefined) {
    const options = {
      method: method,
      headers: { Accept: 'application/json' },
      credentials: 'same-origin'
    };

    if (body instanceof FormData) {
      options.body = body;
    } else if (body !== undefined) {
      options.headers['Content-Type'] = 'application/json';
      options.body = JSON.stringify(body);
    }

    let response;
    try {
      response = await fetch(BASE_URL + '/api/' + name + '.php', options);
    } catch (error) {
      throw new ApiError(t('Network error. Check your connection and try again.'), 0);
    }

    let answer = null;
    try {
      answer = await response.json();
    } catch (error) {

    }

    if (!response.ok || !answer || answer.ok === false) {
      const message = (answer && answer.error) || t('Something went wrong. Try again.');
      throw new ApiError(message, response.status, answer && answer.fields);
    }
    return answer.data;
  }

  function setFieldError(input, message) {
    const field = input.closest('.field');
    if (!field) return;

    let box = field.querySelector('.field__error');
    if (!box) {
      box = document.createElement('div');
      box.className = 'field__error';
      box.id = (input.id || input.name) + '-error';
      field.appendChild(box);
      input.setAttribute('aria-describedby', box.id);
    }

    box.textContent = message;
    box.hidden = !message;
    if (message) {
      input.setAttribute('aria-invalid', 'true');
    } else {
      input.removeAttribute('aria-invalid');
    }
  }

  function showFieldErrors(form, fields) {
    let first = null;
    for (const [name, message] of Object.entries(fields || {})) {
      const input = form.elements[name];
      if (!input || !input.closest) continue;
      setFieldError(input, message);
      if (!first) first = input;
    }
    return first;
  }

  window.BASE_URL = BASE_URL;
  window.t = t;
  window.Api = {
    ApiError: ApiError,
    get: (name) => request(name),
    post: (name, body) => request(name, 'POST', body)
  };
  window.FormUi = { setFieldError: setFieldError, showFieldErrors: showFieldErrors };
})();
