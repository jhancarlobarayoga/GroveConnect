(function () {
  'use strict';

  const sidebar = document.querySelector('.sidebar');
  const menuButton = document.querySelector('[data-menu-toggle]');
  if (menuButton && sidebar) {
    menuButton.addEventListener('click', function () {
      const open = sidebar.classList.toggle('open');
      menuButton.setAttribute('aria-expanded', open ? 'true' : 'false');
      menuButton.setAttribute('aria-label', open ? 'Close navigation' : 'Open navigation');
    });
  }

  // Confirm sensitive actions before submitting forms.
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      const message = form.getAttribute('data-confirm') || 'Continue with this action?';
      if (!window.confirm(message)) event.preventDefault();
    });
  });

  // A+ / A- text controls. Preference remains on this device.
  const root = document.documentElement;
  const key = 'groveconnect-font-size';
  let fontSize = Number(localStorage.getItem(key)) || 16;
  fontSize = Math.min(21, Math.max(14, fontSize));
  root.style.setProperty('--base-font', fontSize + 'px');
  document.querySelectorAll('[data-font]').forEach(function (button) {
    button.addEventListener('click', function () {
      const direction = button.getAttribute('data-font');
      fontSize = Math.min(21, Math.max(14, fontSize + (direction === 'increase' ? 1 : -1)));
      root.style.setProperty('--base-font', fontSize + 'px');
      localStorage.setItem(key, String(fontSize));
      button.setAttribute('aria-label', (direction === 'increase' ? 'Increase' : 'Decrease') + ' text size. Current size ' + fontSize + ' pixels.');
    });
  });

  // High-contrast mode for users who prefer stronger visual separation.
  const contrastKey = 'groveconnect-high-contrast';
  const contrastButton = document.querySelector('[data-contrast-toggle]');
  if (localStorage.getItem(contrastKey) === '1') document.body.classList.add('high-contrast');
  if (contrastButton) {
    contrastButton.setAttribute('aria-pressed', document.body.classList.contains('high-contrast') ? 'true' : 'false');
    contrastButton.addEventListener('click', function () {
      const enabled = document.body.classList.toggle('high-contrast');
      localStorage.setItem(contrastKey, enabled ? '1' : '0');
      contrastButton.setAttribute('aria-pressed', enabled ? 'true' : 'false');
    });
  }

  // Preview selected images before upload.
  document.querySelectorAll('input[type="file"][data-image-input]').forEach(function (input) {
    input.addEventListener('change', function () {
      const targetSelector = input.getAttribute('data-preview');
      const target = targetSelector ? document.querySelector(targetSelector) : null;
      if (!target) return;
      target.replaceChildren();
      const files = Array.from(input.files || []);
      const limit = Number(input.getAttribute('data-max-files') || 5);
      if (files.length > limit) {
        window.alert('Please select no more than ' + limit + ' images.');
        input.value = '';
        return;
      }
      files.forEach(function (file) {
        if (!file.type.startsWith('image/')) return;
        const image = document.createElement('img');
        image.alt = 'Selected image preview';
        image.src = URL.createObjectURL(file);
        image.onload = function () { URL.revokeObjectURL(image.src); };
        target.appendChild(image);
      });
    });
  });

  // Disable a submit button after the first valid submission to reduce duplicates.
  document.querySelectorAll('form[data-disable-on-submit]').forEach(function (form) {
    form.addEventListener('submit', function () {
      const button = form.querySelector('button[type="submit"], button:not([type])');
      if (button) {
        button.disabled = true;
        button.dataset.originalText = button.textContent;
        button.textContent = 'Please wait…';
      }
    });
  });
})();
