# Diferencias en aportes (Gestión Humana)

Gestión Humana > Informes > Diferencias en Aportes: compara, por mes, empleado y aporte, lo
que se liquidó con lo que da el [cálculo de hoy](liquidacion.md). Solo lee: no cambia lo
liquidado ni genera ajustes.

| Pantalla | Ruta | Permiso |
|---|---|---|
| Informe y Excel | `/gestion-humana/reportes/diferencias-aportes` | `r` |

La opción es nueva: hay que darle permiso a los roles que la van a usar.

## Reglas

- **Filtros:** año, mes o todos, y quién paga el aporte. Las diferencias de 100 pesos o
  menos son del redondeo; no salen, salvo con "Incluir redondeos".
- **Diferencia** = recalculado − liquidado. Positiva, faltó; negativa, se liquidó de más.
- **Empleado** (salud, pensión y fondo de solidaridad): lo descontado en todos sus pagos
  activos del mes, frente al cálculo sobre todos ellos juntos.
- **Entidad** (salud, pensión, riesgos y parafiscales): lo guardado en cada planilla activa,
  frente a esa misma planilla calculada de nuevo. Un pago que no está en una planilla no se
  compara en esta parte.
- La retención en la fuente y los descuentos a terceros no se comparan.
- Los retroactivos no entran.

## Cómo leerlo

Una diferencia no siempre es un error de lo liquidado. El recálculo usa:

- los **parámetros, contratos y novedades de hoy**. Si después de liquidar se cambió la
  tarifa de riesgos del contrato o se anuló una incapacidad, sale una diferencia;
- lo que la **preliquidación** marcó que cotiza. Si se marcó mal, el recálculo repite el
  error y no lo señala.

Los valores digitados a mano salen como diferencia, aunque estuvieran bien.

## Dónde vive el código

- `modules/GestionHumana/DiferenciasAportes/`: `Aporte` (qué se compara y en qué columna
  está), `LiquidadoRepository`, `ComparacionAportes` y `DiferenciasAportesSpreadsheet`.
- El cálculo es el de la liquidación: `CalculadoraAportes` y `Planilla`.
- Controlador: `app/Http/Controllers/GestionHumana/Reportes/DiferenciasAportesController.php`
  (`getDatos`, `getReporte`, `exportar`).
- Vista: `Vistas/GestionHumana/Reportes/DiferenciasAportes/reporte.php`. JS:
  `assets/js/GestionHumana/Reportes/diferencias_aportes.js`.
- Pruebas: `tests/Unit/Modules/GestionHumana/DiferenciasAportes/`.

## Cómo se comprobó

Con los datos de 2026, en el navegador: las diferencias del empleado son las mismas que dio
la comparación hecha aparte al cambiar el cálculo.
