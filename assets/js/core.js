/* =====================================================================
   core.js · Funciones reutilizables de toda la aplicación
   - Cliente HTTP (Fetch API) con token CSRF
   - Notificaciones, confirmaciones y modales
   - Utilidades de formato y de manipulación del DOM
   ===================================================================== */
'use strict';

const App = (() => {
  const csrfMeta = document.querySelector('meta[name="csrf-token"]');
  const user = JSON.parse(document.body.dataset.user || 'null');

  /* ------------------------------------------------------------ API */
  class ApiError extends Error {
    constructor(message, status, errors) {
      super(message);
      this.status = status;
      this.errors = errors || {};
    }
  }

  /**
   * Petición a la API. Devuelve { ok, data, message } o lanza ApiError.
   * @param {string} url
   * @param {{method?:string, body?:object, params?:object}} options
   */
  async function api(url, { method = 'GET', body, params } = {}) {
    if (params) {
      const qs = new URLSearchParams();
      Object.entries(params).forEach(([k, v]) => {
        if (v !== '' && v !== null && v !== undefined && v !== false) qs.append(k, v);
      });
      const s = qs.toString();
      if (s) url += (url.includes('?') ? '&' : '?') + s;
    }
    const options = {
      method,
      credentials: 'same-origin',
      headers: { Accept: 'application/json', 'X-CSRF-Token': csrfMeta ? csrfMeta.content : '' },
    };
    if (body !== undefined) {
      options.headers['Content-Type'] = 'application/json';
      options.body = JSON.stringify(body);
    }

    let res;
    try {
      res = await fetch(url, options);
    } catch {
      throw new ApiError('No se pudo conectar con el servidor. Revisa tu conexión.', 0);
    }
    let json = null;
    try { json = await res.json(); } catch { /* respuesta no JSON */ }

    if (res.status === 401 && !url.startsWith('api/auth.php')) {
      window.location.href = 'login.php';
    }
    if (!res.ok || !json || json.ok === false) {
      throw new ApiError((json && json.message) || `Error inesperado (${res.status}).`, res.status, json && json.errors);
    }
    // El servidor rota el token CSRF al iniciar sesión
    if (json.data && json.data.csrf && csrfMeta) csrfMeta.content = json.data.csrf;
    return json;
  }

  /* -------------------------------------------------------- Helpers */
  const $ = (sel, ctx = document) => ctx.querySelector(sel);
  const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));

  /** Escapa texto antes de insertarlo como HTML (prevención de XSS). */
  function esc(value) {
    return String(value ?? '').replace(/[&<>"']/g, (c) => ({
      '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
    }[c]));
  }

  function icon(name) {
    return `<svg class="icon" aria-hidden="true"><use href="#i-${name}"/></svg>`;
  }

  function debounce(fn, wait = 300) {
    let t;
    return (...args) => { clearTimeout(t); t = setTimeout(() => fn(...args), wait); };
  }

  function slug(text) {
    return String(text || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/\s+/g, '-');
  }

  function initials(name) {
    return String(name || '?').trim().split(/\s+/).slice(0, 2).map((p) => p[0]).join('').toUpperCase();
  }

  const dateFmt = new Intl.DateTimeFormat('es', { day: '2-digit', month: 'short', year: 'numeric' });
  const dateTimeFmt = new Intl.DateTimeFormat('es', { day: '2-digit', month: 'short', hour: '2-digit', minute: '2-digit' });
  const moneyFmt = new Intl.NumberFormat('es', { style: 'currency', currency: 'USD', maximumFractionDigits: 2 });
  const parseDate = (s) => (s ? new Date(String(s).replace(' ', 'T')) : null);

  const fmt = {
    date: (s) => (s ? dateFmt.format(parseDate(s)) : '—'),
    dateTime: (s) => (s ? dateTimeFmt.format(parseDate(s)) : '—'),
    money: (n) => moneyFmt.format(Number(n || 0)),
    number: (n) => new Intl.NumberFormat('es').format(Number(n || 0)),
    relative(s) {
      if (!s) return '—';
      const diff = (Date.now() - parseDate(s).getTime()) / 1000;
      if (diff < 60) return 'hace un momento';
      if (diff < 3600) return `hace ${Math.floor(diff / 60)} min`;
      if (diff < 86400) return `hace ${Math.floor(diff / 3600)} h`;
      if (diff < 86400 * 7) return `hace ${Math.floor(diff / 86400)} d`;
      return fmt.date(s);
    },
  };

  const badge = (text, cls) => `<span class="badge ${cls || slug(text)}">${esc(text)}</span>`;
  const prio = (p) => `<span class="prio ${slug(p)}"><i></i>${esc(p)}</span>`;

  /** Indicador de tendencia: ↗ 12% (verde) / ↘ 8% (rojo). */
  function trend(pct) {
    if (pct === null || pct === undefined || !Number.isFinite(pct)) return '';
    const cls = pct > 0 ? '' : pct < 0 ? 'down' : 'flat';
    const ico = pct < 0 ? 'trend-down' : 'trend-up';
    return `<span class="trend ${cls}">${icon(ico)}${Math.abs(Math.round(pct))}%</span>`;
  }

  /** Variación porcentual entre dos valores (null si no hay base). */
  const pctChange = (now, prev) => (prev > 0 ? ((now - prev) / prev) * 100 : (now > 0 ? 100 : null));

  /**
   * Lista tipo ranking con barra proporcional detrás de la etiqueta.
   * items: [{ label, value, sub?, color?, display? }]
   */
  function rankList(items, { emptyText = 'Sin datos en este periodo' } = {}) {
    if (!items.length) return `<div class="rank-empty">${esc(emptyText)}</div>`;
    const max = Math.max(1, ...items.map((i) => Number(i.value) || 0));
    return `<ul class="rank">${items.map((i) => {
      const w = Math.max(2, ((Number(i.value) || 0) / max) * 100);
      const bar = i.color ? `--bar:${i.color}1f;` : '';
      return `<li><div class="rank-bar" style="--w:${w.toFixed(1)}%;${bar}"><span>${i.color ? `<i class="dot" style="background:${i.color}"></i>` : ''}${esc(i.label)}${i.sub ? `<em class="rank-sub">${esc(i.sub)}</em>` : ''}</span></div>
        <span class="rank-val">${esc(i.display ?? fmt.number(i.value))}</span></li>`;
    }).join('')}</ul>`;
  }

  /** Control segmentado: devuelve el HTML de los botones. */
  function segmented(options, active) {
    return options.map(([val, label]) => `<button type="button" class="chip" data-val="${esc(val)}" aria-pressed="${val === active}">${esc(label)}</button>`).join('');
  }

  function empty(title, text = '', ico = 'inbox') {
    return `<div class="empty">${icon(ico)}<strong>${esc(title)}</strong>${text ? `<p>${esc(text)}</p>` : ''}</div>`;
  }

  function skeletonRows(cols, rows = 5) {
    const cell = '<td><div class="skeleton"></div></td>';
    return Array.from({ length: rows }, () => `<tr>${cell.repeat(cols)}</tr>`).join('');
  }

  /* ---------------------------------------------------------- Toasts */
  function toast(message, type = 'success') {
    const box = $('#toasts');
    if (!box) return;
    const el = document.createElement('div');
    el.className = `toast ${type}`;
    el.innerHTML = `<span class="dot"></span><span></span>`;
    el.lastChild.textContent = message;
    box.appendChild(el);
    setTimeout(() => { el.classList.add('hide'); setTimeout(() => el.remove(), 250); }, 3800);
  }

  /* --------------------------------------------------------- Modales */
  function openModal(dialog) {
    if (typeof dialog === 'string') dialog = document.getElementById(dialog);
    dialog.showModal();
    const first = dialog.querySelector('input:not([type=hidden]):not([disabled]), select, textarea');
    if (first) setTimeout(() => first.focus(), 30);
    return dialog;
  }

  function closeModal(dialog) {
    if (typeof dialog === 'string') dialog = document.getElementById(dialog);
    dialog.close();
  }

  // Cierre con botones [data-close] y clic en el fondo
  document.addEventListener('click', (e) => {
    const closer = e.target.closest('[data-close]');
    if (closer) closer.closest('dialog').close();
    if (e.target.tagName === 'DIALOG' && e.target.classList.contains('modal')) e.target.close();
  });

  /** Confirmación antes de acciones destructivas. Devuelve una Promise<boolean>. */
  function confirmAction({ title = '¿Confirmar acción?', text = '', confirmText = 'Confirmar', danger = true } = {}) {
    const dlg = $('#confirmModal');
    $('#confirmTitle', dlg).textContent = title;
    $('#confirmText', dlg).textContent = text;
    const yes = $('#confirmYes', dlg);
    yes.textContent = confirmText;
    yes.className = `btn ${danger ? 'btn-danger' : 'btn-primary'}`;
    dlg.showModal();
    yes.focus();
    return new Promise((resolve) => {
      const onClick = (e) => {
        const btn = e.target.closest('[data-confirm]');
        if (!btn && e.target !== dlg) return;
        finish(btn ? btn.dataset.confirm === 'yes' : false);
      };
      const onClose = () => finish(false);
      function finish(result) {
        dlg.removeEventListener('click', onClick);
        dlg.removeEventListener('close', onClose);
        if (dlg.open) dlg.close();
        resolve(result);
      }
      dlg.addEventListener('click', onClick);
      dlg.addEventListener('close', onClose);
    });
  }

  /* ---------------------------------------------------- Formularios */
  function formData(form) {
    const data = {};
    new FormData(form).forEach((v, k) => { data[k] = typeof v === 'string' ? v.trim() : v; });
    $$('input[type=checkbox]', form).forEach((c) => { data[c.name] = c.checked; });
    return data;
  }

  function fillForm(form, data) {
    $$('[name]', form).forEach((el) => {
      if (!(el.name in data)) return;
      const v = data[el.name];
      if (el.type === 'checkbox') el.checked = !!Number(v);
      else el.value = v ?? '';
    });
  }

  function resetForm(form) {
    form.reset();
    // Los ocultos vuelven a su valor del HTML (p. ej. canal="Web"), no a vacío
    $$('input[type=hidden]', form).forEach((i) => { i.value = i.defaultValue; });
    clearErrors(form);
  }

  function clearErrors(form) {
    $$('.field', form).forEach((f) => {
      f.classList.remove('has-error', 'is-valid');
      const m = $('.error-msg', f);
      if (m) m.textContent = '';
    });
    const alert = $('.form-alert', form);
    if (alert) alert.className = 'form-alert';
  }

  /** Muestra errores de validación enviados por el servidor. */
  function showErrors(form, errors = {}) {
    let first = null;
    const sinCampo = [];
    Object.entries(errors).forEach(([name, msg]) => {
      const input = form.querySelector(`[name="${name}"]`);
      const field = input && input.closest('.field');
      // Errores de campos ocultos o inexistentes se muestran en el aviso general
      if (!field) { sinCampo.push(msg); return; }
      field.classList.add('has-error');
      const m = $('.error-msg', field);
      if (m) m.textContent = msg;
      first = first || input;
    });
    if (first) first.focus();
    return sinCampo;
  }

  function formAlert(form, message, type = 'error') {
    const el = $('.form-alert', form);
    if (!el) return toast(message, type);
    el.textContent = message;
    el.className = `form-alert show ${type}`;
  }

  /** Envía un formulario a la API con validación y estado de carga. */
  async function submitForm(form, { url, method = 'POST', transform } = {}) {
    clearErrors(form);
    if (window.Validation && !Validation.validateForm(form)) return null;
    const btn = form.querySelector('[type=submit]') || document.querySelector(`[form="${form.id}"][type=submit]`);
    if (btn) { btn.classList.add('is-loading'); btn.disabled = true; }
    try {
      let body = formData(form);
      if (transform) body = transform(body);
      return await api(url, { method, body });
    } catch (err) {
      const extra = err.status === 422 ? showErrors(form, err.errors) : [];
      formAlert(form, [err.message, ...extra].join(' '), 'error');
      return null;
    } finally {
      if (btn) { btn.classList.remove('is-loading'); btn.disabled = false; }
    }
  }

  function fillSelect(select, items, { value = 'id', label = 'nombre', placeholder } = {}) {
    const current = select.value;
    select.innerHTML = (placeholder !== undefined ? `<option value="">${esc(placeholder)}</option>` : '')
      + items.map((it) => `<option value="${esc(typeof value === 'function' ? value(it) : it[value])}">${esc(typeof label === 'function' ? label(it) : it[label])}</option>`).join('');
    if (current) select.value = current;
  }

  /** Exporta un arreglo de objetos a CSV (abre en Excel con tildes). */
  function downloadCSV(filename, rows, columns) {
    const head = columns.map((c) => c.label);
    const lines = rows.map((r) => columns.map((c) => {
      const v = typeof c.value === 'function' ? c.value(r) : r[c.value];
      return `"${String(v ?? '').replace(/"/g, '""')}"`;
    }).join(';'));
    const blob = new Blob(['﻿' + [head.join(';'), ...lines].join('\r\n')], { type: 'text/csv;charset=utf-8' });
    const a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = filename;
    a.click();
    URL.revokeObjectURL(a.href);
  }

  /* ---------------------------------------------- Layout del panel */
  function initLayout() {
    const sidebar = $('#sidebar');
    const backdrop = $('#sidebarBackdrop');
    const menuBtn = $('#menuBtn');
    if (sidebar && menuBtn) {
      const toggle = (open) => {
        sidebar.classList.toggle('is-open', open);
        backdrop.classList.toggle('is-open', open);
        menuBtn.setAttribute('aria-expanded', String(open));
      };
      menuBtn.addEventListener('click', () => toggle(!sidebar.classList.contains('is-open')));
      backdrop.addEventListener('click', () => toggle(false));
      document.addEventListener('keydown', (e) => { if (e.key === 'Escape') toggle(false); });
    }

    // Reloj del menú lateral
    const clock = $('#clock');
    if (clock) {
      const tick = () => { clock.textContent = new Intl.DateTimeFormat('es', { hour: '2-digit', minute: '2-digit' }).format(new Date()); };
      tick();
      setInterval(tick, 30000);
    }

    // Atajos de teclado: la letra que aparece junto a cada opción del menú
    document.addEventListener('keydown', (e) => {
      if (e.ctrlKey || e.metaKey || e.altKey || e.repeat) return;
      const t = e.target;
      if (t.isContentEditable || /^(INPUT|SELECT|TEXTAREA)$/.test(t.tagName) || document.querySelector('dialog[open]')) return;
      const link = document.querySelector(`.nav a[data-shortcut="${e.key.toUpperCase()}"]`);
      if (link && !link.hasAttribute('aria-current')) { e.preventDefault(); window.location.href = link.href; }
      if (e.key.toUpperCase() === 'N') {
        const nuevo = document.querySelector('[data-shortcut-new]');
        if (nuevo) { e.preventDefault(); nuevo.click(); }
      }
    });

    const logout = $('#logoutBtn');
    if (logout) {
      logout.addEventListener('click', async () => {
        const ok = await confirmAction({ title: 'Cerrar sesión', text: '¿Deseas salir del sistema?', confirmText: 'Cerrar sesión', danger: false });
        if (!ok) return;
        try {
          const r = await api('api/auth.php?action=logout', { method: 'POST' });
          window.location.href = r.data.redirect;
        } catch (err) { toast(err.message, 'error'); }
      });
    }
  }

  document.addEventListener('DOMContentLoaded', initLayout);

  const isAdmin = () => user && user.rol === 'administrador';
  const isEmpleado = () => user && user.rol === 'empleado';
  const isCliente = () => user && user.rol === 'cliente';

  return {
    user, isAdmin, isEmpleado, isCliente,
    api, ApiError, $, $$, esc, icon, debounce, slug, initials, fmt, badge, prio, empty, skeletonRows,
    trend, pctChange, rankList, segmented,
    toast, openModal, closeModal, confirmAction,
    formData, fillForm, resetForm, clearErrors, showErrors, formAlert, submitForm, fillSelect, downloadCSV,
  };
})();

/** Constantes del dominio (mismas que en el servidor). */
const ESTADOS = ['Pendiente', 'En proceso', 'En espera', 'Finalizada'];
const PRIORIDADES = ['Baja', 'Media', 'Alta', 'Urgente'];
const CANALES = ['Llamada', 'Mensaje', 'Presencial', 'Web'];
const COLORES_ESTADO = { Pendiente: '#f59e0b', 'En proceso': '#3ba6f1', 'En espera': '#a78bfa', Finalizada: '#16a34a' };
const COLORES_PRIORIDAD = { Baja: '#a8a29e', Media: '#3ba6f1', Alta: '#f97316', Urgente: '#dc2626' };
