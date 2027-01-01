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
| [stylebook.md](stylebook.md) | Escribe o pasa una pantalla al stylebook de Ideal 10, la librería con el estilo que se comparte con AMS. |
| [pruebas.md](pruebas.md) | Escribe pruebas o la suite falla. |
| [modulos-ams.md](modulos-ams.md) | Aloja un módulo de AMS (ICA Tax, …) dentro de financiero. |
| [impuesto-predial.md](impuesto-predial.md) | Toca el impuesto predial: quién es dueño de qué y el plan de retiro. |

## Decisiones

| ADR | Decide |
|---|---|
| [adr/0001-estructura-de-modulos.md](adr/0001-estructura-de-modulos.md) | Cómo se organiza `modules/` (por funcionalidad), cuándo usar Eloquent, dónde va la capa HTTP y `artisan` en lugar de `tools/scaffold`. |

## Guías por pantalla

Cada pantalla migrada tiene su guía, en la carpeta de su módulo
([administracion/](administracion/), [almacen/](almacen/), [contabilidad/](contabilidad/),
[contratacion/](contratacion/),
[gestion-humana/](gestion-humana/), [mipg/](mipg/),
[presupuesto/](presupuesto/),
[tesoreria/](tesoreria/)): qué hace, sus reglas, dónde vive el código, cómo se
verificó contra la página legacy y qué se conservó a propósito. Ábrala antes de
cambiar la pantalla.

### Administración

[auditoria.md](administracion/auditoria.md) (las acciones registradas, su detalle, el PDF y
el Excel), [bloqueo-anio.md](administracion/bloqueo-anio.md) (los años y cuáles están
bloqueados), [firmas.md](administracion/firmas.md) (los documentos que se imprimen firmados y
quién los firma), [iniciar-anio.md](administracion/iniciar-anio.md) (el paso a la vigencia
siguiente), [perfiles.md](administracion/perfiles.md) (los perfiles, sus permisos y a qué
usuarios se aplican), [usuarios.md](administracion/usuarios.md) (los usuarios, su ficha y
Mi perfil) y [vigencias-usuarios.md](administracion/vigencias-usuarios.md) (desde cuándo puede
modificar documentos cada usuario).

### Almacén

[plan-adquisiciones.md](almacen/plan-adquisiciones.md) (buscar, crear y visualizar
el plan anual de adquisiciones), [solicitudes-paa.md](almacen/solicitudes-paa.md)
(solicitar y aprobar sus certificados y modificaciones) y
[cargue-paa.md](almacen/cargue-paa.md) (su cargue
masivo), [kardex.md](almacen/kardex.md) (kardex de prueba, independiente de las
entradas y salidas) e [inventario.md](almacen/inventario.md) (inventario
permanente, desactivado por ahora).

### Contabilidad: comprobantes

[comprobantes.md](contabilidad/comprobantes.md) (la única puerta de escritura),
[reflejar-recibo-caja.md](contabilidad/reflejar-recibo-caja.md),
[reflejar-traslados-bancarios.md](contabilidad/reflejar-traslados-bancarios.md),
[radicar-destino-compra.md](contabilidad/radicar-destino-compra.md),
[parametros-destino-compra.md](contabilidad/parametros-destino-compra.md) (Parametrización),
[parametros-centro-costo.md](contabilidad/parametros-centro-costo.md) (Parametrización),
[parametros-union-centro-costo.md](contabilidad/parametros-union-centro-costo.md) (Parametrización),
[parametros-categorias-comprobantes.md](contabilidad/parametros-categorias-comprobantes.md) (Parametrización),
[parametros-tipos-comprobantes.md](contabilidad/parametros-tipos-comprobantes.md) (Parametrización),
[parametros-cierre.md](contabilidad/parametros-cierre.md) (Parametrización),
[parametros-cierre-costos.md](contabilidad/parametros-cierre-costos.md) (Parametrización),
[parametros-estados-financieros.md](contabilidad/parametros-estados-financieros.md) (Parametrización),
[programacion-contable.md](contabilidad/programacion-contable.md) (Parametrización),
[comprobantes-descuadrados.md](contabilidad/comprobantes-descuadrados.md),
[comprobantes-descuadrados-centro-costo.md](contabilidad/comprobantes-descuadrados-centro-costo.md),
[comprobantes-incompletos-completos.md](contabilidad/comprobantes-incompletos-completos.md),
[comprobantes-sin-contabilizacion.md](contabilidad/comprobantes-sin-contabilizacion.md),
[comprobantes-sin-cuenta-anulados.md](contabilidad/comprobantes-sin-cuenta-anulados.md),
[comprobantes-sin-utilizar.md](contabilidad/comprobantes-sin-utilizar.md),
[chequeos-comprobantes.md](contabilidad/chequeos-comprobantes.md).

### Contabilidad: libros, auxiliares y balances

[libros-oficiales.md](contabilidad/libros-oficiales.md),
[estados-financieros.md](contabilidad/estados-financieros.md), [balance-prueba.md](contabilidad/balance-prueba.md),
[balance-prueba-terceros.md](contabilidad/balance-prueba-terceros.md),
[auxiliar-cuentas.md](contabilidad/auxiliar-cuentas.md),
[auxiliar-cuenta-tercero.md](contabilidad/auxiliar-cuenta-tercero.md),
[auxiliar-tercero-cuenta.md](contabilidad/auxiliar-tercero-cuenta.md),
[auxiliar-tercero.md](contabilidad/auxiliar-tercero.md),
[movimientos-periodo.md](contabilidad/movimientos-periodo.md),
[variaciones-relativas.md](contabilidad/variaciones-relativas.md),
[razonabilidad-saldos-finales.md](contabilidad/razonabilidad-saldos-finales.md),
[catalogo-cuentas.md](contabilidad/catalogo-cuentas.md), [nivel-cuentas.md](contabilidad/nivel-cuentas.md),
[cierre-costos.md](contabilidad/cierre-costos.md), [cierre-resultados.md](contabilidad/cierre-resultados.md),
[cierre-predial.md](contabilidad/cierre-predial.md).

### Contabilidad: informes a la DIAN

[informacion-exogena.md](contabilidad/informacion-exogena.md): la configuración de los
formatos y el informe.
[exogena-tesoreria.md](contabilidad/exogena-tesoreria.md): los menús, los formatos 1476 y
1481 y los certificados 220, desde los documentos de Tesorería.
[exogena-tesoreria-formatos.md](contabilidad/exogena-tesoreria-formatos.md): los formatos
1001, 1009 y 2276 que se guardan, y las columnas del 2276.

### Contabilidad: informes a la CGN (CHIP)

[chip-parametros.md](contabilidad/chip-parametros.md): cargas y catálogos,
[chip-informes.md](contabilidad/chip-informes.md): saldos y movimientos, validaciones,
variaciones trimestrales y operaciones recíprocas.

### Contabilidad: informes a la Contraloría

[informes-contraloria.md](contabilidad/informes-contraloria.md): F01_AGR, Anexo 6 y F03
de cuentas bancarias.

### Contabilidad: datos por corregir

[datos-por-corregir.md](contabilidad/datos-por-corregir.md): datos dañados en las
bases de las entidades que hay que arreglar a mano (pendiente).

### Contabilidad: comparaciones

[comparar-banco-egreso.md](contabilidad/comparar-banco-egreso.md),
[comparar-banco-egreso-nomina.md](contabilidad/comparar-banco-egreso-nomina.md),
[comparar-documento-origen.md](contabilidad/comparar-documento-origen.md),
[comparar-ingresos-contabilidad.md](contabilidad/comparar-ingresos-contabilidad.md),
[comparar-nomina-contabilidad.md](contabilidad/comparar-nomina-contabilidad.md),
[comparar-recibos-caja-contabilidad.md](contabilidad/comparar-recibos-caja-contabilidad.md),
[comparar-retenciones-contabilidad.md](contabilidad/comparar-retenciones-contabilidad.md),
[comparar-tesoreria-contabilidad.md](contabilidad/comparar-tesoreria-contabilidad.md),
[trazabilidad-almacen.md](contabilidad/trazabilidad-almacen.md).

### Contratación

[seguimiento.md](contratacion/seguimiento.md) (el tablero, la hoja de vida de cada
contrato con sus novedades, y los reportes de contratación),
[reporte-contratos.md](contratacion/reporte-contratos.md),
[aviso-contrato-ideal10.md](contratacion/aviso-contrato-ideal10.md) (el aviso de la barra
superior cuando la entidad no tiene contrato activo con Ideal 10).

### Gestión Humana

[variables-generales.md](gestion-humana/variables-generales.md),
[variables-pago.md](gestion-humana/variables-pago.md),
[parafiscales.md](gestion-humana/parafiscales.md),
[variables-descuentos.md](gestion-humana/variables-descuentos.md),
[parametros-nomina.md](gestion-humana/parametros-nomina.md),
[nivel-salarial.md](gestion-humana/nivel-salarial.md),
[periodos.md](gestion-humana/periodos.md),
[normas.md](gestion-humana/normas.md),
[liquidacion.md](gestion-humana/liquidacion.md),
[planilla.md](gestion-humana/planilla.md),
[solicitud-cdp-nomina.md](gestion-humana/solicitud-cdp-nomina.md),
[menu-nomina.md](gestion-humana/menu-nomina.md),
[retroactivos.md](gestion-humana/retroactivos.md),
[aprobar-nomina.md](gestion-humana/aprobar-nomina.md),
[retencion.md](gestion-humana/retencion.md),
[preliquidacion.md](gestion-humana/preliquidacion.md),
[prestaciones.md](gestion-humana/prestaciones.md),
[vacaciones.md](gestion-humana/vacaciones.md),
[incapacidades.md](gestion-humana/incapacidades.md),
[descuentos.md](gestion-humana/descuentos.md),
[contratos.md](gestion-humana/contratos.md),
[certificado-laboral.md](gestion-humana/certificado-laboral.md).

### MIPG

[agenda.md](mipg/agenda.md), [atencion-ciudadano.md](mipg/atencion-ciudadano.md),
[tareas.md](mipg/tareas.md), [procesos.md](mipg/procesos.md) y
[documentos-calidad.md](mipg/documentos-calidad.md) (los administra AMS),
[parametros-mipg.md](mipg/parametros-mipg.md) (anexos, áreas, dependencias,
cargos y su asignación, tipos de tareas y de eventos), [entidad.md](mipg/entidad.md).

### Planeación

[periodos-gobierno.md](planeacion/periodos-gobierno.md),
[plan-desarrollo.md](planeacion/plan-desarrollo.md),
[lineas-estrategicas.md](planeacion/lineas-estrategicas.md),
[plan-indicativo.md](planeacion/plan-indicativo.md),
[banco-proyectos.md](planeacion/banco-proyectos.md),
[inscripcion-proyectos.md](planeacion/inscripcion-proyectos.md),
[solicitud-proyecto.md](planeacion/solicitud-proyecto.md),
[certificado-proyecto.md](planeacion/certificado-proyecto.md),
[acto-administrativo.md](planeacion/acto-administrativo.md),
[modificacion-proyecto.md](planeacion/modificacion-proyecto.md),
[pdf-proyectos.md](planeacion/pdf-proyectos.md) (inscripción, solicitud y certificado impresos),
[poai.md](planeacion/poai.md),
[radiografia-proyecto.md](planeacion/radiografia-proyecto.md),
[tablero-proyectos.md](planeacion/tablero-proyectos.md),
[informe-sgp.md](planeacion/informe-sgp.md),
[seguimiento-pdt.md](planeacion/seguimiento-pdt.md),
[seguimiento-pdt-fuentes.md](planeacion/seguimiento-pdt-fuentes.md).

### Tesorería

[recibo-caja.md](tesoreria/recibo-caja.md),
[recaudo-por-clasificar.md](tesoreria/recaudo-por-clasificar.md),
[identificar-recaudo.md](tesoreria/identificar-recaudo.md),
[reporte-recaudos-por-clasificar.md](tesoreria/reporte-recaudos-por-clasificar.md),
[menu-ingresos.md](tesoreria/menu-ingresos.md),
[ingresos-predial.md](tesoreria/ingresos-predial.md),
[ingresos-otros-tributos.md](tesoreria/ingresos-otros-tributos.md),
[ingresos-venta-bienes-servicios.md](tesoreria/ingresos-venta-bienes-servicios.md),
[cambio-banco.md](tesoreria/cambio-banco.md),
[conciliacion-bancaria.md](tesoreria/conciliacion-bancaria.md),
[informe-conciliacion.md](tesoreria/informe-conciliacion.md),
[ingreso-bienes-servicios.md](tesoreria/ingreso-bienes-servicios.md),
[liquidacion-bienes-servicios.md](tesoreria/liquidacion-bienes-servicios.md),
[liquidacion-ingresos-internos.md](tesoreria/liquidacion-ingresos-internos.md),
[recaudo-ingresos-internos.md](tesoreria/recaudo-ingresos-internos.md),
[liquidacion-transferencia.md](tesoreria/liquidacion-transferencia.md),
[liquidacion-otros-tributos.md](tesoreria/liquidacion-otros-tributos.md),
[devolucion-comision.md](tesoreria/devolucion-comision.md),
[consignaciones.md](tesoreria/consignaciones.md),
[cierre-caja.md](tesoreria/cierre-caja.md),
[certificados-retencion.md](tesoreria/certificados-retencion.md),
[declaracion-retenciones.md](tesoreria/declaracion-retenciones.md),
[relacion-fuente-banco.md](tesoreria/relacion-fuente-banco.md),
[notificacion-embargo.md](tesoreria/notificacion-embargo.md),
[egreso-no-presupuestal.md](tesoreria/egreso-no-presupuestal.md),
[legalizacion-comision.md](tesoreria/legalizacion-comision.md),
[pago-recaudo-terceros.md](tesoreria/pago-recaudo-terceros.md),
[traslados-bancos.md](tesoreria/traslados-bancos.md),
[superavit.md](tesoreria/superavit.md),
[retenciones-pago.md](tesoreria/retenciones-pago.md),
[egresos.md](tesoreria/egresos.md),
[informes-tesoreria.md](tesoreria/informes-tesoreria.md),
[informes-retenciones.md](tesoreria/informes-retenciones.md),
[reporte-legalizaciones.md](tesoreria/reporte-legalizaciones.md),
[informe-actividad-ica.md](tesoreria/informe-actividad-ica.md),
[notas-bancarias.md](tesoreria/notas-bancarias.md),
[codigos-notas-bancarias.md](tesoreria/codigos-notas-bancarias.md),
[cuentas-bancarias.md](tesoreria/cuentas-bancarias.md),
[medios-de-pago.md](tesoreria/medios-de-pago.md),
[obligaciones.md](tesoreria/obligaciones.md),
[recaudo-transferencia.md](tesoreria/recaudo-transferencia.md),
[recaudo-transferencia-sgr.md](tesoreria/recaudo-transferencia-sgr.md),
[reversion-liquidaciones.md](tesoreria/reversion-liquidaciones.md),
[reservas.md](tesoreria/reservas.md),
[parametros-tesoreria.md](tesoreria/parametros-tesoreria.md),
[terceros.md](tesoreria/terceros.md).

### Presupuesto

[cdp-basico.md](presupuesto/cdp-basico.md), [cdp-solicitud.md](presupuesto/cdp-solicitud.md), [cdp-nomina.md](presupuesto/cdp-nomina.md), [cdp-ver.md](presupuesto/cdp-ver.md), [cdp-buscar.md](presupuesto/cdp-buscar.md),
[rp-basico.md](presupuesto/rp-basico.md), [rp-nomina.md](presupuesto/rp-nomina.md), [rp-ver.md](presupuesto/rp-ver.md),
[rp-buscar.md](presupuesto/rp-buscar.md), [solicitud-cdp.md](presupuesto/solicitud-cdp.md),
[registro-contrato.md](presupuesto/registro-contrato.md), [certificado-contratos-tercero.md](presupuesto/certificado-contratos-tercero.md), [revision-recaudo-presupuesto.md](presupuesto/revision-recaudo-presupuesto.md), [acto-administrativo.md](presupuesto/acto-administrativo.md),
[modificacion-presupuestal.md](presupuesto/modificacion-presupuestal.md), [creacion-rubros.md](presupuesto/creacion-rubros.md),
[menu-clasificadores.md](presupuesto/menu-clasificadores.md), [clasificador-cpc.md](presupuesto/clasificador-cpc.md),
[clasificadores-ingresos.md](presupuesto/clasificadores-ingresos.md),
[clasificadores-gastos.md](presupuesto/clasificadores-gastos.md),
[seleccion-cuentas.md](presupuesto/seleccion-cuentas.md), [presupuesto-inicial.md](presupuesto/presupuesto-inicial.md),
[presupuesto-inicial-captura.md](presupuesto/presupuesto-inicial-captura.md),
[presupuesto-inicial-inversion.md](presupuesto/presupuesto-inicial-inversion.md),
[diferencia-fuentes.md](presupuesto/diferencia-fuentes.md),
[liquidacion-presupuesto-inicial.md](presupuesto/liquidacion-presupuesto-inicial.md),
[ejecucion-gastos-general.md](presupuesto/ejecucion-gastos-general.md),
[ejecucion-gastos-dependencia.md](presupuesto/ejecucion-gastos-dependencia.md),
[ejecucion-inversion.md](presupuesto/ejecucion-inversion.md), [ejecucion-ingresos.md](presupuesto/ejecucion-ingresos.md),
[ejecucion-ingresos-dependencia.md](presupuesto/ejecucion-ingresos-dependencia.md),
[ejecucion-gastos-cpc.md](presupuesto/ejecucion-gastos-cpc.md),
[ejecucion-cuipo.md](presupuesto/ejecucion-cuipo.md),
[auxiliar-presupuestal.md](presupuesto/auxiliar-presupuestal.md),
[auxiliar-comprobantes.md](presupuesto/auxiliar-comprobantes.md),
[consolidado-rp.md](presupuesto/consolidado-rp.md),
[consolidado-cdp.md](presupuesto/consolidado-cdp.md),
[saldos-rp.md](presupuesto/saldos-rp.md), [parametros-rubro.md](presupuesto/parametros-rubro.md),
[dependencias.md](presupuesto/dependencias.md),
[secciones-presupuestales.md](presupuesto/secciones-presupuestales.md),
[vigencia-regalias.md](presupuesto/vigencia-regalias.md),
[reporte-pac.md](presupuesto/reporte-pac.md),
[reporte-fuentes.md](presupuesto/reporte-fuentes.md),
[constitucion-cierre.md](presupuesto/constitucion-cierre.md),
[tablero-presupuestal.md](presupuesto/tablero-presupuestal.md),
[valor-rp-rubros.md](presupuesto/valor-rp-rubros.md),
[distribucion-conpes.md](presupuesto/distribucion-conpes.md).

## Cómo escribir documentación

- Las guías de desarrollo están en inglés en `docs/`; su gemela en español va en
  `docs/es/` con el mismo contenido, y cada una enlaza a la otra en sus primeras
  líneas.
- `docs/es/` se organiza por módulo: `contabilidad/`, `mipg/`,
  `presupuesto/`, `tesoreria/`, … (el módulo del menú y de la ruta donde vive la pantalla; una
  pantalla de Parametrización va con el módulo que configura). En la raíz solo
  quedan las guías de desarrollo, este `README.md` y `adr/`. Un módulo nuevo
  recibe su carpeta con la primera guía de pantalla, y cada guía nueva se
  agrega a la sección de su módulo en este índice.
- Los enlaces entre guías son relativos (`../tesoreria/recibo-caja.md`); los
  comentarios del código citan la ruta completa
  (`docs/es/tesoreria/recibo-caja.md`).
- Una pantalla migrada lleva su guía en español (`docs/es/<modulo>/<pantalla>.md`)
  en el mismo pull request que el código. Use
  [reporte-recaudos-por-clasificar.md](tesoreria/reporte-recaudos-por-clasificar.md) como
  plantilla.
- La documentación dice lo que el código no puede: por qué, qué comportamiento
  legacy se conserva a propósito y cómo se verificó. No repite firmas: enlace la
  clase.
- Si el código y la documentación no coinciden, manda el código en ejecución;
  corrija la guía en el mismo cambio que lo mostró.
- Dominio en español, roles en inglés ([nombres-e-idioma.md](nombres-e-idioma.md));
  los textos de la interfaz y los datos contables siguen en español, igual que las
  guías por pantalla.
