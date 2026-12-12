document.addEventListener('DOMContentLoaded', () => {
  const nav = document.getElementById('mainNav');
  const menu = document.getElementById('mobileMenu');
  menu?.addEventListener('click', () => {
    const open = nav?.classList.toggle('open');
    menu?.setAttribute('aria-expanded', open ? 'true' : 'false');
  });
  nav?.querySelectorAll('.nav-links a').forEach(link => link.addEventListener('click', () => {
    nav.classList.remove('open');
    menu?.setAttribute('aria-expanded', 'false');
  }));
  const clock = document.getElementById('liveClock');
  if (clock) {
    const tick = () => { clock.textContent = new Date().toLocaleString([], {dateStyle:'medium', timeStyle:'medium'}); };
    tick(); setInterval(tick, 1000);
  }

  document.querySelectorAll('.custom-file-input input[type="file"]').forEach(input => {
    const label = input.parentElement?.querySelector('.file-upload-name');
    if (!label) return;

    const updateLabel = () => {
      const fileName = input.files && input.files.length ? input.files[0].name : 'No file selected';
      label.textContent = fileName;
    };

    input.addEventListener('change', updateLabel);
    updateLabel();
    input.form?.addEventListener('reset', () => setTimeout(updateLabel, 0));
  });
});

// Public application uses AJAX so a successful submission stays on the careers page.
(() => {
  const form = document.getElementById('jobApplicationForm');
  const modal = document.getElementById('applicationResultModal');
  if (!form || !modal) return;
  const emailInput = form.querySelector('input[name="email"]');
  const resumeInput = form.querySelector('input[name="resume"]');
  const emailPattern = /^[A-Za-z0-9.!#$%&'*+/=?^_`{|}~-]+@[A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?(?:\.[A-Za-z0-9](?:[A-Za-z0-9-]*[A-Za-z0-9])?)+$/;

  const emailFormatIsValid = value => {
    const [localPart] = value.split('@');
    return value.length <= 255 &&
      localPart.length <= 64 &&
      !localPart.startsWith('.') &&
      !localPart.endsWith('.') &&
      !localPart.includes('..') &&
      emailPattern.test(value);
  };

  const close = () => {
    modal.hidden = true;
    modal.setAttribute('aria-hidden', 'true');
    document.body.classList.remove('modal-open');
  };

  document.getElementById('closeApplicationResult')?.addEventListener('click', close);
  modal.addEventListener('click', event => {
    if (event.target === modal) close();
  });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && !modal.hidden) close();
  });

  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (emailInput) {
      emailInput.value = emailInput.value.trim().toLowerCase();
      emailInput.setCustomValidity(
        emailInput.value !== '' && !emailFormatIsValid(emailInput.value)
          ? 'Please enter a valid email address.'
          : ''
      );
    }
    if (resumeInput instanceof HTMLInputElement) {
      const resume = resumeInput.files?.[0];
      const maxBytes = Number(resumeInput.dataset.maxBytes || 0);
      resumeInput.setCustomValidity(
        resume && (!resume.name.toLowerCase().endsWith('.pdf') || (maxBytes > 0 && resume.size > maxBytes))
          ? 'Choose a PDF file that is 5 MB or smaller.'
          : ''
      );
    }
    if (!form.reportValidity()) return;

    const submit = form.querySelector('button[type="submit"]');
    const original = submit?.innerHTML;
    if (submit) {
      submit.disabled = true;
      submit.setAttribute('aria-busy', 'true');
      submit.textContent = 'Submitting…';
    }

    try {
      const response = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        credentials: 'same-origin',
        cache: 'no-store',
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        }
      });
      const contentType = response.headers.get('content-type') || '';
      const data = contentType.includes('application/json')
        ? await response.json().catch(() => null)
        : null;
      if (!data || typeof data !== 'object') {
        const message = response.status === 413
          ? 'The application or attached PDF is too large. Keep the PDF under 5 MB and try again.'
          : response.status === 419
            ? 'Your application session expired. Refresh the page and try again.'
            : response.status >= 500
              ? `The server could not process the application (HTTP ${response.status}). Please try again later.`
              : `The server returned an unexpected response (HTTP ${response.status}). Refresh the page and try again.`;
        throw new Error(message);
      }
      if (!response.ok || !data.ok) throw new Error(data.message || 'The application could not be submitted.');

      const message = document.getElementById('applicationResultMessage');
      const reference = document.getElementById('applicationReference');
      if (message) message.textContent = data.message;
      if (reference) reference.textContent = data.application_id ? `Application reference: ${data.application_id}` : '';
      const nonce = form.querySelector('input[name="application_nonce"]');
      if (nonce && data.next_application_nonce) nonce.value = data.next_application_nonce;
      modal.hidden = false;
      modal.setAttribute('aria-hidden', 'false');
      document.body.classList.add('modal-open');
      document.getElementById('closeApplicationResult')?.focus();
      form.reset();
      if (nonce && data.next_application_nonce) nonce.value = data.next_application_nonce;
    } catch (error) {
      const existing = form.querySelector('.application-form-error');
      existing?.remove();
      const alert = document.createElement('div');
      alert.className = 'application-form-error flash flash-error';
      alert.setAttribute('role', 'alert');
      alert.textContent = error instanceof Error ? error.message : 'The application could not be submitted.';
      form.prepend(alert);
      alert.scrollIntoView({behavior: 'smooth', block: 'center'});
    } finally {
      if (submit) {
        submit.disabled = false;
        submit.removeAttribute('aria-busy');
        if (original) submit.innerHTML = original;
      }
    }
  });

  emailInput?.addEventListener('input', () => emailInput.setCustomValidity(''));
})();
