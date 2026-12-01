/* =====================================================================
   validation.js · Validación de formularios en el cliente
   Las reglas se declaran en el HTML:  data-rules="required|email|max:150"
   Mismas reglas que app/Validator.php (el servidor valida de nuevo).
   ===================================================================== */
'use strict';

const Validation = (() => {
  const rules = {
    required: (v) => v !== '' || 'Este campo es obligatorio.',
    email: (v) => /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(v) || 'Ingresa un correo válido.',
    min: (v, n) => v.length >= Number(n) || `Debe tener al menos ${n} caracteres.`,
    max: (v, n) => v.length <= Number(n) || `Admite máximo ${n} caracteres.`,
    phone: (v) => /^\+?[0-9][0-9\s-]{6,19}$/.test(v) || 'Debe tener entre 7 y 20 dígitos.',
    ident: (v) => /^[A-Za-z0-9-]{5,20}$/.test(v) || 'De 5 a 20 caracteres (letras, números o guion).',
    name: (v) => /^[\p{L}0-9\s'.&-]{2,100}$/u.test(v) || 'Contiene caracteres no permitidos.',
    decimal: (v) => (!Number.isNaN(Number(v)) && Number(v) >= 0) || 'Debe ser un número mayor o igual a 0.',
    password: (v) => (v.length >= 8 && /[A-Z]/.test(v) && /[a-z]/.test(v) && /\d/.test(v))
      || 'Mínimo 8 caracteres, con mayúscula, minúscula y número.',
    same: (v, other, form) => v === (form.querySelector(`[name="${other}"]`)?.value ?? '') || 'Las contraseñas no coinciden.',
  };

  /** Valida un campo y muestra el mensaje. Devuelve true si es válido. */
  function validateField(input) {
    const spec = input.dataset.rules;
    if (!spec) return true;
    const value = (input.value || '').trim();
    const list = spec.split('|');
    let error = null;

    if (value === '') {
      if (list.includes('required')) error = rules.required(value);
    } else {
      for (const r of list) {
        const [name, param] = r.split(':');
        if (!rules[name] || name === 'required') continue;
        const result = rules[name](value, param, input.form);
        if (result !== true) { error = result; break; }
      }
    }

    const field = input.closest('.field');
    if (field) {
      field.classList.toggle('has-error', !!error);
      field.classList.toggle('is-valid', !error && value !== '');
      const msg = field.querySelector('.error-msg');
      if (msg) msg.textContent = error || '';
    }
    input.setAttribute('aria-invalid', error ? 'true' : 'false');
    return !error;
  }

  function validateForm(form) {
    let firstInvalid = null;
    form.querySelectorAll('[data-rules]').forEach((input) => {
      if (input.disabled || input.closest('[hidden]')) return;
      if (!validateField(input) && !firstInvalid) firstInvalid = input;
    });
    if (firstInvalid) firstInvalid.focus();
    return !firstInvalid;
  }

  /** Validación en vivo: al salir del campo y mientras se corrige. */
  function attach(form) {
    form.setAttribute('novalidate', '');
    form.addEventListener('focusout', (e) => {
      if (e.target.matches('[data-rules]') && e.target.value !== '') validateField(e.target);
    });
    form.addEventListener('input', (e) => {
      const field = e.target.closest('.field');
      if (e.target.matches('[data-rules]') && field && field.classList.contains('has-error')) validateField(e.target);
    });
  }

  // Botones para mostrar / ocultar contraseñas
  document.addEventListener('click', (e) => {
    const btn = e.target.closest('.pass-toggle');
    if (!btn) return;
    const input = btn.parentElement.querySelector('input');
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.setAttribute('aria-label', show ? 'Ocultar contraseña' : 'Mostrar contraseña');
    btn.setAttribute('aria-pressed', String(show));
  });

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form[data-validate]').forEach(attach);
  });

  return { validateField, validateForm, attach };
})();
