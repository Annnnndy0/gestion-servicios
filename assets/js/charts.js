/* =====================================================================
   charts.js · Configuración común de gráficos (Chart.js)
   Barras sólidas azul cielo, sin cuadrícula ni eje Y, tooltips claros.
   ===================================================================== */
'use strict';

const Charts = (() => {
  const instances = {};
  const MESES = ['Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
  const AZUL = '#3ba6f1';
  const AZUL_SUAVE = 'rgba(59, 166, 241, .28)';
  const PALETA = [AZUL, '#16a34a', '#f59e0b', '#a78bfa', '#f97316', '#0ea5e9', '#dc2626', '#a8a29e'];

  function ready() {
    if (typeof Chart === 'undefined') return false;
    const d = Chart.defaults;
    d.font.family = 'Inter, ui-sans-serif, system-ui, sans-serif';
    d.font.size = 12;
    d.color = '#78726d';
    d.animation.duration = 500;
    d.plugins.legend.labels.usePointStyle = true;
    d.plugins.legend.labels.pointStyle = 'rectRounded';
    d.plugins.legend.labels.boxWidth = 8;
    d.plugins.legend.labels.boxHeight = 8;
    Object.assign(d.plugins.tooltip, {
      backgroundColor: '#ffffff', titleColor: '#0c0a09', bodyColor: '#44403c',
      borderColor: 'rgba(214, 211, 209, .9)', borderWidth: 1, padding: 10, cornerRadius: 8,
      titleFont: { weight: '600' }, displayColors: true, boxPadding: 4, usePointStyle: true,
      caretSize: 0,
    });
    return true;
  }

  function draw(id, config) {
    const canvas = document.getElementById(id);
    if (!canvas) return null;
    if (!ready()) {
      canvas.parentElement.innerHTML = App.empty('Gráfico no disponible', 'No se pudo cargar la librería de gráficos.', 'chart');
      return null;
    }
    if (instances[id]) instances[id].destroy();
    instances[id] = new Chart(canvas, {
      ...config,
      options: { responsive: true, maintainAspectRatio: false, interaction: { mode: 'index', intersect: false }, ...config.options },
    });
    return instances[id];
  }

  const mesLabel = (ym) => { const [y, m] = ym.split('-'); return `${MESES[Number(m) - 1]} ${y.slice(2)}`; };

  // Eje X discreto (etiquetas pequeñas, sin líneas) y eje Y oculto
  const xAxis = { grid: { display: false }, border: { display: false }, ticks: { padding: 6, maxRotation: 0, autoSkipPadding: 12 } };
  const yHidden = { display: false, beginAtZero: true, grace: '8%' };
  const yGrid = { beginAtZero: true, grid: { color: '#f2f1f0', drawTicks: false }, border: { display: false }, ticks: { padding: 8, precision: 0 } };

  /** Barras verticales de una serie (estilo "visitantes únicos"). */
  function barras(id, labels, values, label, color = AZUL) {
    return draw(id, {
      type: 'bar',
      data: { labels, datasets: [{ label, data: values, backgroundColor: color, hoverBackgroundColor: '#2b93dd', borderRadius: 2, categoryPercentage: .86, barPercentage: .9 }] },
      options: { scales: { x: xAxis, y: yHidden }, plugins: { legend: { display: false } } },
    });
  }

  /** Recibidas (suave) vs finalizadas (sólido) por mes. */
  function porMes(id, rows) {
    return draw(id, {
      type: 'bar',
      data: {
        labels: rows.map((r) => mesLabel(r.mes)),
        datasets: [
          { label: 'Recibidas', data: rows.map((r) => r.recibidas), backgroundColor: AZUL_SUAVE, borderRadius: 2, categoryPercentage: .7, barPercentage: .92 },
          { label: 'Finalizadas', data: rows.map((r) => r.finalizadas), backgroundColor: AZUL, borderRadius: 2, categoryPercentage: .7, barPercentage: .92 },
        ],
      },
      options: { scales: { x: xAxis, y: yHidden }, plugins: { legend: { position: 'bottom', align: 'start', labels: { padding: 14 } } } },
    });
  }

  function dona(id, map, colors) {
    const labels = Object.keys(map);
    return draw(id, {
      type: 'doughnut',
      data: {
        labels,
        datasets: [{
          data: labels.map((l) => map[l]),
          backgroundColor: labels.map((l, i) => (colors && colors[l]) || PALETA[i % PALETA.length]),
          borderWidth: 2, borderColor: '#fff', hoverOffset: 4, spacing: 1,
        }],
      },
      options: { cutout: '74%', interaction: { mode: 'nearest' }, plugins: { legend: { position: 'right', labels: { padding: 12 } } } },
    });
  }

  function barrasH(id, labels, values, label, color = AZUL) {
    return draw(id, {
      type: 'bar',
      data: { labels, datasets: [{ label, data: values, backgroundColor: color, borderRadius: 2, maxBarThickness: 18 }] },
      options: { indexAxis: 'y', scales: { x: yGrid, y: { grid: { display: false }, border: { display: false } } }, plugins: { legend: { display: false } } },
    });
  }

  return { draw, barras, porMes, dona, barrasH, PALETA, AZUL, AZUL_SUAVE, mesLabel, xAxis, yHidden, yGrid };
})();
