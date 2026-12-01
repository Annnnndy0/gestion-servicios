/* Páginas públicas: inicio de sesión, registro y recuperación de contraseña */
'use strict';

(() => {
  const { $, $$, submitForm, formAlert } = App;

  // ---- Inicio de sesión
  const login = $('#loginForm');
  if (login) {
    login.addEventListener('submit', async (e) => {
      e.preventDefault();
      const r = await submitForm(login, { url: 'api/auth.php?action=login' });
      if (r) {
        formAlert(login, r.message, 'success');
        window.location.href = r.data.redirect;
      }
    });
    // Botones de cuentas demo: rellenan el formulario
    $$('[data-demo]').forEach((btn) => btn.addEventListener('click', () => {
      $('#correo').value = btn.dataset.demo;
      $('#password').value = btn.dataset.pass;
      App.clearErrors(login);
      login.requestSubmit();
    }));
  }

  // ---- Registro de clientes
  const registro = $('#registroForm');
  if (registro) {
    registro.addEventListener('submit', async (e) => {
      e.preventDefault();
      const r = await submitForm(registro, { url: 'api/auth.php?action=registro' });
      if (r) {
        formAlert(registro, r.message, 'success');
        setTimeout(() => { window.location.href = r.data.redirect; }, 600);
      }
    });
  }

  // ---- Solicitar enlace de recuperación
  const recuperar = $('#recuperarForm');
  if (recuperar) {
    recuperar.addEventListener('submit', async (e) => {
      e.preventDefault();
      const r = await submitForm(recuperar, { url: 'api/auth.php?action=recuperar' });
      if (!r) return;
      const alert = $('.form-alert', recuperar);
      alert.className = 'form-alert show success';
      alert.textContent = r.message;
      if (r.data && r.data.enlace) {
        // Simulación del correo: se muestra el enlace
        const p = document.createElement('p');
        p.style.marginTop = '8px';
        p.innerHTML = '<strong>Correo simulado:</strong> ';
        const a = document.createElement('a');
        a.href = r.data.enlace;
        a.textContent = 'Abrir enlace de restablecimiento';
        p.appendChild(a);
        alert.appendChild(p);
      }
    });
  }

  // ---- Definir nueva contraseña
  const restablecer = $('#restablecerForm');
  if (restablecer) {
    restablecer.addEventListener('submit', async (e) => {
      e.preventDefault();
      const r = await submitForm(restablecer, { url: 'api/auth.php?action=restablecer' });
      if (r) {
        formAlert(restablecer, r.message, 'success');
        setTimeout(() => { window.location.href = r.data.redirect; }, 900);
      }
    });
  }
})();
