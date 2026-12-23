'use strict';

(() => {
  const root = document.querySelector('[data-sample-lead]');
  if (!root) return;
  const trigger = root.querySelector('[data-sample-trigger]');
  const card = root.querySelector('#sample-request');
  const title = card.querySelector('#sample-request-title');
  const formTitle = title.textContent;
  const form = root.querySelector('[data-sample-form]');
  const status = root.querySelector('[data-sample-status]');
  const submit = form.querySelector('button[type="submit"]');
  const close = root.querySelector('[data-sample-close]');
  let previousBody, requestId;

  trigger.addEventListener('click', () => {
    if (form.hidden) {
      title.textContent = formTitle;
      form.hidden = false;
      status.hidden = true;
    }
    card.showModal();
  });
  close.addEventListener('click', () => card.close());

  function showStatus(message, failed = false) {
    status.textContent = message;
    status.classList.toggle('sample-lead-error', failed);
    status.hidden = false;
  }

  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (submit.disabled) return;
    const fields = Object.fromEntries(new FormData(form));
    const body = JSON.stringify(fields);
    if (previousBody !== body || !requestId) {
      requestId = Array.from(crypto.getRandomValues(new Uint8Array(16)), byte => byte.toString(16).padStart(2, '0')).join('');
      previousBody = body;
    }
    submit.disabled = true;
    submit.textContent = 'Submitting…';
    status.hidden = true;
    try {
      const response = await fetch(form.action, {
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({...fields, request_id: requestId})
      });
      const result = await response.json();
      if (response.status === 409) requestId = undefined;
      if (!response.ok || !result.ok) throw new Error(result.error || 'Please try again.');
      previousBody = requestId = undefined;
      form.reset();
      form.hidden = true;
      title.textContent = 'Request Received';
      showStatus('Thanks for your submission! We will be in touch within 24 hours.\n' +
        'For a faster response, please contact us directly via WhatsApp.');
      if (card.open) close.focus();
    } catch (error) {
      showStatus(error instanceof SyntaxError || error instanceof TypeError ? 'We could not save your request. Please try again.' : error.message, true);
    } finally {
      submit.disabled = false;
      submit.textContent = 'Submit Request';
    }
  });
})();
