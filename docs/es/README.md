# Documentación de financiero (español)

Empiece aquí. El [CLAUDE.md](../../CLAUDE.md) de la raíz es la versión corta de
las reglas (lo leen los asistentes de IA y sirve de resumen de una página para
las personas); estas guías son la versión larga. Las convenciones de ramas,
commits y despliegue están en [CONTRIBUTING.md](../../CONTRIBUTING.md).

## Guías para desarrolladores

Cada una es la versión en español de la guía en inglés de [docs/](../README.md).

| Guía | Léala cuando |
|---|---|
| [arquitectura.md](arquitectura.md) | Es nuevo en el proyecto o no sabe dónde va un archivo. Capas (`modules/`, `app/`), flujo de una petición, qué es transitorio o legacy, planes con Illuminate y qué está conectado hoy. |
| [nombres-e-idioma.md](nombres-e-idioma.md) | Nombra un módulo, una clase o un concepto. Dominio en español, roles en inglés, y el glosario. |
| [guia-codigo-nuevo.md](guia-codigo-nuevo.md) | Agrega o cambia una clase en `modules/`, `app/`, `api/` o `ams/`. |
| [migrar-una-pantalla.md](migrar-una-pantalla.md) | Reemplaza una pantalla legacy por una de la interfaz nueva. Receta completa y lista de verificación. |
| [pruebas.md](pruebas.md) | Escribe pruebas o la suite falla. |
| [modulos-ams.md](modulos-ams.md) | Aloja un módulo de AMS (ICA Tax, …) dentro de financiero. |
| [impuesto-predial.md](impuesto-predial.md) | Toca el impuesto predial: quién es dueño de qué y el plan de retiro. |

## Decisiones

| ADR | Decide |
|---|---|
| [adr/0001-estructura-de-modulos.md](adr/0001-estructura-de-modulos.md) | Cómo se organiza `modules/` (por funcionalidad), cuándo usar Eloquent, dónde va la capa HTTP y `artisan` en lugar de `tools/scaffold`. |

## Guías por pantalla

Cada pantalla migrada tiene su guía: qué hace, sus reglas, dónde vive el código,
cómo se verificó contra la página legacy y qué se conservó a propósito. Ábrala
antes de cambiar la pantalla.

### Contabilidad: comprobantes

[comprobantes.md](comprobantes.md) (la única puerta de escritura),
[reflejar-recibo-caja.md](reflejar-recibo-caja.md),
[reflejar-traslados-bancarios.md](reflejar-traslados-bancarios.md),
[radicar-destino-compra.md](radicar-destino-compra.md),
[comprobantes-descuadrados.md](comprobantes-descuadrados.md),
[comprobantes-descuadrados-centro-costo.md](comprobantes-descuadrados-centro-costo.md),
[comprobantes-incompletos-completos.md](comprobantes-incompletos-completos.md),
[comprobantes-sin-contabilizacion.md](comprobantes-sin-contabilizacion.md),
[comprobantes-sin-cuenta-anulados.md](comprobantes-sin-cuenta-anulados.md),
[comprobantes-sin-utilizar.md](comprobantes-sin-utilizar.md),
[chequeos-comprobantes.md](chequeos-comprobantes.md).

### Contabilidad: libros, auxiliares y balances

[libros-oficiales.md](libros-oficiales.md), [balance-prueba.md](balance-prueba.md),
[balance-prueba-terceros.md](balance-prueba-terceros.md),
[auxiliar-cuentas.md](auxiliar-cuentas.md),
[auxiliar-cuenta-tercero.md](auxiliar-cuenta-tercero.md),
[auxiliar-tercero-cuenta.md](auxiliar-tercero-cuenta.md),
[auxiliar-tercero.md](auxiliar-tercero.md),
[movimientos-periodo.md](movimientos-periodo.md),
[variaciones-relativas.md](variaciones-relativas.md),
[razonabilidad-saldos-finales.md](razonabilidad-saldos-finales.md),
[catalogo-cuentas.md](catalogo-cuentas.md), [nivel-cuentas.md](nivel-cuentas.md),
[cierre-costos.md](cierre-costos.md), [cierre-resultados.md](cierre-resultados.md),
[cierre-predial.md](cierre-predial.md).

### Contabilidad: comparaciones

[comparar-banco-egreso.md](comparar-banco-egreso.md),
[comparar-banco-egreso-nomina.md](comparar-banco-egreso-nomina.md),
[comparar-documento-origen.md](comparar-documento-origen.md),
[comparar-ingresos-contabilidad.md](comparar-ingresos-contabilidad.md),
[comparar-nomina-contabilidad.md](comparar-nomina-contabilidad.md),
[comparar-recibos-caja-contabilidad.md](comparar-recibos-caja-contabilidad.md),
[comparar-retenciones-contabilidad.md](comparar-retenciones-contabilidad.md),
[comparar-tesoreria-contabilidad.md](comparar-tesoreria-contabilidad.md),
[trazabilidad-almacen.md](trazabilidad-almacen.md).

### Tesorería

[recibo-caja.md](recibo-caja.md), [anular-recibo-caja.md](anular-recibo-caja.md),
[recaudo-por-clasificar.md](recaudo-por-clasificar.md),
[identificar-recaudo.md](identificar-recaudo.md),
[reporte-recaudos-por-clasificar.md](reporte-recaudos-por-clasificar.md),
[menu-ingresos.md](menu-ingresos.md),
[ingresos-predial.md](ingresos-predial.md),
[ingresos-otros-tributos.md](ingresos-otros-tributos.md),
[cambio-banco-egresos.md](cambio-banco-egresos.md),
[cambio-banco-ingresos-internos.md](cambio-banco-ingresos-internos.md),
[cambio-banco-recaudos-transferencia.md](cambio-banco-recaudos-transferencia.md),
[cambio-banco-recibos-caja.md](cambio-banco-recibos-caja.md),
[conciliacion-bancaria.md](conciliacion-bancaria.md),
[informe-conciliacion.md](informe-conciliacion.md),
[ingreso-bienes-servicios.md](ingreso-bienes-servicios.md),
[liquidacion-bienes-servicios.md](liquidacion-bienes-servicios.md),
[devolucion-comision.md](devolucion-comision.md),
[superavit.md](superavit.md),
[retenciones-pago.md](retenciones-pago.md),
[egresos.md](egresos.md),
[notas-bancarias.md](notas-bancarias.md),
[recaudo-transferencia-sgr.md](recaudo-transferencia-sgr.md),
[reversion-liquidaciones.md](reversion-liquidaciones.md),
[reservas.md](reservas.md),
[parametros-tesoreria.md](parametros-tesoreria.md),
[terceros.md](terceros.md).

### Presupuesto

[cdp-basico.md](cdp-basico.md), [cdp-solicitud.md](cdp-solicitud.md), [cdp-ver.md](cdp-ver.md), [cdp-buscar.md](cdp-buscar.md),
[rp-basico.md](rp-basico.md), [rp-ver.md](rp-ver.md),
[rp-buscar.md](rp-buscar.md), [solicitud-cdp.md](solicitud-cdp.md),
[registro-contrato.md](registro-contrato.md), [acto-administrativo.md](acto-administrativo.md),
[modificacion-presupuestal.md](modificacion-presupuestal.md), [creacion-rubros.md](creacion-rubros.md),
[seleccion-cuentas.md](seleccion-cuentas.md), [presupuesto-inicial.md](presupuesto-inicial.md),
[presupuesto-inicial-captura.md](presupuesto-inicial-captura.md),
[presupuesto-inicial-inversion.md](presupuesto-inicial-inversion.md),
[diferencia-fuentes.md](diferencia-fuentes.md),
[liquidacion-presupuesto-inicial.md](liquidacion-presupuesto-inicial.md),
[ejecucion-gastos-general.md](ejecucion-gastos-general.md),
[ejecucion-gastos-dependencia.md](ejecucion-gastos-dependencia.md),
[ejecucion-inversion.md](ejecucion-inversion.md), [ejecucion-ingresos.md](ejecucion-ingresos.md),
[ejecucion-gastos-cpc.md](ejecucion-gastos-cpc.md),
[auxiliar-presupuestal.md](auxiliar-presupuestal.md),
[auxiliar-comprobantes.md](auxiliar-comprobantes.md).

## Cómo escribir documentación

- Las guías de desarrollo están en inglés en `docs/`; su gemela en español va en
  `docs/es/` con el mismo contenido, y cada una enlaza a la otra en sus primeras
  líneas.
- Una pantalla migrada lleva su guía en español (`docs/es/<pantalla>.md`) en el
  mismo pull request que el código. Use
  [reporte-recaudos-por-clasificar.md](reporte-recaudos-por-clasificar.md) como
  plantilla.
- La documentación dice lo que el código no puede: por qué, qué comportamiento
  legacy se conserva a propósito y cómo se verificó. No repite firmas: enlace la
  clase.
- Si el código y la documentación no coinciden, manda el código en ejecución;
  corrija la guía en el mismo cambio que lo mostró.
- Dominio en español, roles en inglés ([nombres-e-idioma.md](nombres-e-idioma.md));
  los textos de la interfaz y los datos contables siguen en español, igual que las
  guías por pantalla.
