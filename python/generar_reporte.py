"""
TecnoServ · Generador de reportes en Python
============================================

Se conecta a la misma base de datos MySQL de la aplicación y genera:

  * reportes/reporte_AAAA-MM-DD.html  -> informe responsivo (se ve bien en
    computador, tableta y celular) con indicadores y gráficos SVG.
  * reportes/rendimiento_empleados_AAAA-MM-DD.csv
  * reportes/servicios_mas_solicitados_AAAA-MM-DD.csv

Uso:
    pip install -r python/requirements.txt
    python python/generar_reporte.py                 # todo el historial
    python python/generar_reporte.py --desde 2026-10-01 --hasta 2026-11-30

La conexión se configura con variables de entorno (DB_HOST, DB_PORT,
DB_NAME, DB_USER, DB_PASS); por defecto usa la de XAMPP (root sin clave).
"""

from __future__ import annotations

import argparse
import csv
import html
import os
from dataclasses import dataclass
from datetime import date, datetime
from pathlib import Path

try:
    import pymysql
    import pymysql.cursors
except ImportError:  # pragma: no cover
    raise SystemExit("Falta la librería PyMySQL. Instálala con:  pip install -r python/requirements.txt")

RAIZ = Path(__file__).resolve().parent.parent
SALIDA = RAIZ / "reportes"

ESTADOS = ["Pendiente", "En proceso", "En espera", "Finalizada"]
COLORES = {"Pendiente": "#e3a33b", "En proceso": "#2b4eff", "En espera": "#8b5cf6", "Finalizada": "#10a674"}


@dataclass
class Rango:
    desde: str | None = None
    hasta: str | None = None

    def where(self, alias: str = "s") -> tuple[str, list]:
        """Devuelve la condición SQL y sus parámetros (consulta preparada)."""
        sql, params = "", []
        if self.desde:
            sql += f" AND {alias}.fecha >= %s"
            params.append(f"{self.desde} 00:00:00")
        if self.hasta:
            sql += f" AND {alias}.fecha <= %s"
            params.append(f"{self.hasta} 23:59:59")
        return sql, params

    def texto(self) -> str:
        if not self.desde and not self.hasta:
            return "Todo el historial"
        return f"{self.desde or 'inicio'} a {self.hasta or 'hoy'}"


class RepositorioReportes:
    """Consultas estadísticas sobre la base de datos (programación orientada a objetos)."""

    def __init__(self, rango: Rango):
        self.rango = rango
        self.cn = pymysql.connect(
            host=os.getenv("DB_HOST", "127.0.0.1"),
            port=int(os.getenv("DB_PORT", "3306")),
            user=os.getenv("DB_USER", "root"),
            password=os.getenv("DB_PASS", ""),
            database=os.getenv("DB_NAME", "gestion_servicios"),
            charset="utf8mb4",
            cursorclass=pymysql.cursors.DictCursor,
        )

    def _consulta(self, sql: str, params: list | None = None) -> list[dict]:
        with self.cn.cursor() as cur:
            cur.execute(sql, params or [])
            return list(cur.fetchall())

    def resumen(self) -> dict:
        w, p = self.rango.where()
        fila = self._consulta(
            f"""SELECT COUNT(*) total,
                   COALESCE(SUM(s.estado = 'Finalizada'), 0) finalizadas,
                   COALESCE(SUM(s.estado <> 'Finalizada'), 0) abiertas,
                   ROUND(AVG(CASE WHEN s.estado = 'Finalizada'
                         THEN TIMESTAMPDIFF(HOUR, s.fecha, s.fecha_finalizacion) END), 1) horas
               FROM solicitudes s WHERE 1 = 1 {w}""", p)[0]
        fila["clientes"] = self._consulta("SELECT COUNT(*) n FROM clientes WHERE activo = 1")[0]["n"]
        fila["empleados"] = self._consulta("SELECT COUNT(*) n FROM empleados WHERE estado <> 'Inactivo'")[0]["n"]
        return {k: (float(v) if v is not None else 0) for k, v in fila.items()}

    def por_estado(self) -> dict[str, int]:
        w, p = self.rango.where()
        filas = self._consulta(f"SELECT s.estado, COUNT(*) n FROM solicitudes s WHERE 1 = 1 {w} GROUP BY s.estado", p)
        datos = {e: 0 for e in ESTADOS}
        datos.update({f["estado"]: int(f["n"]) for f in filas})
        return datos

    def servicios(self) -> list[dict]:
        w, p = self.rango.where()
        return self._consulta(
            f"""SELECT sv.nombre servicio, COUNT(*) total,
                   COALESCE(SUM(s.estado = 'Finalizada'), 0) finalizadas
               FROM solicitudes s JOIN servicios sv ON sv.id = s.servicio_id
               WHERE 1 = 1 {w} GROUP BY sv.id, sv.nombre ORDER BY total DESC""", p)

    def empleados(self) -> list[dict]:
        w, p = self.rango.where()
        filas = self._consulta(
            f"""SELECT u.nombre, e.especialidad, COUNT(s.id) asignadas,
                   COALESCE(SUM(s.estado = 'Finalizada'), 0) finalizadas,
                   ROUND(AVG(CASE WHEN s.estado = 'Finalizada'
                         THEN TIMESTAMPDIFF(HOUR, s.fecha, s.fecha_finalizacion) END), 1) horas
               FROM empleados e JOIN usuarios u ON u.id = e.usuario_id
               LEFT JOIN solicitudes s ON s.empleado_id = e.id {w}
               GROUP BY e.id, u.nombre, e.especialidad ORDER BY finalizadas DESC""", p)
        for f in filas:
            f["asignadas"], f["finalizadas"] = int(f["asignadas"]), int(f["finalizadas"])
            f["efectividad"] = round(f["finalizadas"] * 100 / f["asignadas"], 1) if f["asignadas"] else 0.0
        return filas

    def cerrar(self) -> None:
        self.cn.close()


# --------------------------------------------------------------- Gráficos SVG
def barras_svg(datos: list[tuple[str, float]], color: str = "#2b4eff") -> str:
    """Gráfico de barras horizontales en SVG que se adapta al ancho (viewBox)."""
    if not datos:
        return "<p class='muted'>Sin datos.</p>"
    alto_fila, ancho, etiqueta = 34, 600, 210
    maximo = max(v for _, v in datos) or 1
    filas = []
    for i, (texto, valor) in enumerate(datos):
        y = i * alto_fila
        largo = (ancho - etiqueta - 50) * valor / maximo
        filas.append(
            f'<text x="0" y="{y + 21}" class="lbl">{html.escape(texto[:30])}</text>'
            f'<rect x="{etiqueta}" y="{y + 8}" width="{largo:.1f}" height="18" rx="5" fill="{color}"/>'
            f'<text x="{etiqueta + largo + 8:.1f}" y="{y + 22}" class="val">{valor:g}</text>'
        )
    return (f'<svg viewBox="0 0 {ancho} {len(datos) * alto_fila}" role="img" '
            f'preserveAspectRatio="xMinYMin meet">{"".join(filas)}</svg>')


def dona_svg(datos: dict[str, int]) -> str:
    """Gráfico de dona con stroke-dasharray (sin librerías)."""
    total = sum(datos.values()) or 1
    r, c = 70, 2 * 3.14159 * 70
    offset, arcos, leyenda = 0.0, [], []
    for estado, n in datos.items():
        largo = c * n / total
        arcos.append(f'<circle r="{r}" cx="100" cy="100" fill="none" stroke="{COLORES[estado]}" stroke-width="28" '
                     f'stroke-dasharray="{largo:.2f} {c - largo:.2f}" stroke-dashoffset="{-offset:.2f}" '
                     f'transform="rotate(-90 100 100)"/>')
        offset += largo
        leyenda.append(f'<li><i style="background:{COLORES[estado]}"></i>{estado}: <b>{n}</b> '
                       f'({n * 100 / total:.1f}%)</li>')
    return (f'<div class="dona"><svg viewBox="0 0 200 200" role="img">{"".join(arcos)}'
            f'<text x="100" y="108" text-anchor="middle" class="big">{sum(datos.values())}</text></svg>'
            f'<ul class="leyenda">{"".join(leyenda)}</ul></div>')


# --------------------------------------------------------------------- HTML
CSS = """
*{box-sizing:border-box}body{margin:0;font-family:system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;
background:#f3f4f7;color:#121521;line-height:1.5}main{max-width:1100px;margin:auto;padding:24px 16px 48px}
h1{font-size:clamp(22px,4vw,32px);margin:0}.muted{color:#6b7183}
.kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:12px;margin:20px 0}
.card{background:#fff;border:1px solid #e5e7ee;border-radius:16px;padding:18px}
.kpi b{display:block;font-size:28px;letter-spacing:-.02em}.kpi span{font-size:13px;color:#6b7183}
.grid{display:grid;gap:16px;grid-template-columns:1fr}@media(min-width:800px){.grid{grid-template-columns:1fr 1fr}}
h2{font-size:16px;margin:0 0 12px}svg{width:100%;height:auto}.lbl{font-size:13px;fill:#424859}
.val{font-size:13px;font-weight:700;fill:#121521}.big{font-size:34px;font-weight:800;fill:#121521}
.dona{display:flex;flex-wrap:wrap;align-items:center;gap:16px}.dona svg{max-width:200px}
.leyenda{list-style:none;padding:0;margin:0}.leyenda li{display:flex;align-items:center;gap:8px;margin:4px 0}
.leyenda i{width:10px;height:10px;border-radius:3px}.tabla{overflow-x:auto}table{width:100%;border-collapse:collapse}
th,td{padding:10px;border-bottom:1px solid #e5e7ee;text-align:left}th{font-size:12px;text-transform:uppercase;color:#6b7183}
td.n{text-align:right}@media(max-width:600px){thead{display:none}tr,td{display:block}td{border:0;padding:4px 0}
td.n{text-align:left}tr{padding:10px 0;border-bottom:1px solid #e5e7ee}td::before{content:attr(data-l) ': ';
font-weight:700;color:#6b7183}}footer{margin-top:24px;font-size:12px;color:#6b7183}
"""


def generar_html(rango: Rango, resumen: dict, estados: dict, servicios: list, empleados: list) -> str:
    e = html.escape
    tasa = resumen["finalizadas"] * 100 / resumen["total"] if resumen["total"] else 0
    filas_emp = "".join(
        f"<tr><td data-l='Empleado'>{e(f['nombre'])}</td><td data-l='Especialidad'>{e(f['especialidad'])}</td>"
        f"<td class='n' data-l='Asignadas'>{f['asignadas']}</td><td class='n' data-l='Finalizadas'>{f['finalizadas']}</td>"
        f"<td class='n' data-l='Horas prom.'>{f['horas'] if f['horas'] is not None else '—'}</td>"
        f"<td class='n' data-l='Efectividad'>{f['efectividad']}%</td></tr>"
        for f in empleados)
    return f"""<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Reporte TecnoServ · {date.today()}</title><style>{CSS}</style></head><body><main>
<p class="muted">TecnoServ · Reporte generado con Python</p>
<h1>Reporte de servicios</h1>
<p class="muted">Periodo: {e(rango.texto())} · generado el {datetime.now():%Y-%m-%d %H:%M}</p>
<section class="kpis">
  <div class="card kpi"><span>Clientes activos</span><b>{resumen['clientes']:.0f}</b></div>
  <div class="card kpi"><span>Total de solicitudes</span><b>{resumen['total']:.0f}</b></div>
  <div class="card kpi"><span>Abiertas</span><b>{resumen['abiertas']:.0f}</b></div>
  <div class="card kpi"><span>Finalizadas</span><b>{resumen['finalizadas']:.0f}</b></div>
  <div class="card kpi"><span>Tasa de finalización</span><b>{tasa:.1f}%</b></div>
  <div class="card kpi"><span>Horas promedio</span><b>{resumen['horas']:g}</b></div>
</section>
<div class="grid">
  <section class="card"><h2>Solicitudes por estado</h2>{dona_svg(estados)}</section>
  <section class="card"><h2>Servicios más solicitados</h2>{barras_svg([(s['servicio'], int(s['total'])) for s in servicios])}</section>
</div>
<section class="card" style="margin-top:16px"><h2>Rendimiento por empleado</h2>
  {barras_svg([(f['nombre'], f['finalizadas']) for f in empleados], '#10a674')}
  <div class="tabla"><table><thead><tr><th>Empleado</th><th>Especialidad</th><th>Asignadas</th><th>Finalizadas</th>
  <th>Horas prom.</th><th>Efectividad</th></tr></thead><tbody>{filas_emp}</tbody></table></div>
</section>
<footer>Archivo generado automáticamente por python/generar_reporte.py</footer>
</main></body></html>"""


def guardar_csv(ruta: Path, filas: list[dict], columnas: list[str]) -> None:
    with ruta.open("w", newline="", encoding="utf-8-sig") as f:  # utf-8-sig: Excel muestra bien las tildes
        w = csv.DictWriter(f, fieldnames=columnas, delimiter=";", extrasaction="ignore")
        w.writeheader()
        w.writerows(filas)


def fecha_valida(texto: str) -> str:
    try:
        return datetime.strptime(texto, "%Y-%m-%d").strftime("%Y-%m-%d")
    except ValueError as exc:
        raise argparse.ArgumentTypeError("usa el formato AAAA-MM-DD") from exc


def main() -> None:
    parser = argparse.ArgumentParser(description="Genera el reporte estadístico de TecnoServ.")
    parser.add_argument("--desde", type=fecha_valida, help="Fecha inicial AAAA-MM-DD")
    parser.add_argument("--hasta", type=fecha_valida, help="Fecha final AAAA-MM-DD")
    args = parser.parse_args()
    if args.desde and args.hasta and args.desde > args.hasta:
        parser.error("--desde debe ser anterior a --hasta")

    rango = Rango(args.desde, args.hasta)
    try:
        repo = RepositorioReportes(rango)
    except pymysql.MySQLError as exc:
        raise SystemExit(f"No se pudo conectar a MySQL: {exc}")

    try:
        resumen, estados = repo.resumen(), repo.por_estado()
        servicios, empleados = repo.servicios(), repo.empleados()
    finally:
        repo.cerrar()

    SALIDA.mkdir(exist_ok=True)
    hoy = date.today().isoformat()
    reporte = SALIDA / f"reporte_{hoy}.html"
    reporte.write_text(generar_html(rango, resumen, estados, servicios, empleados), encoding="utf-8")
    guardar_csv(SALIDA / f"rendimiento_empleados_{hoy}.csv", empleados,
                ["nombre", "especialidad", "asignadas", "finalizadas", "horas", "efectividad"])
    guardar_csv(SALIDA / f"servicios_mas_solicitados_{hoy}.csv", servicios, ["servicio", "total", "finalizadas"])

    print(f"Reporte generado: {reporte}")
    print(f"Solicitudes: {resumen['total']:.0f} | finalizadas: {resumen['finalizadas']:.0f} | empleados: {len(empleados)}")


if __name__ == "__main__":
    main()
