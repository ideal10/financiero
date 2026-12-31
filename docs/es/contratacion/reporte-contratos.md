# Reporte de contratos (Contratación)

Contratación > Reportes > Reporte Contratos: cada contrato con sus adiciones, lo comprometido, ejecutado y pagado, en qué va y lo que conviene
revisar. Una sección muestra los que se pagan con el Sistema General de Participaciones (SGP).
Solo consulta. Se reescribió en el stylebook en diciembre de 2026.

| Pantalla | Antes | Ruta |
|---|---|---|
| Reporte Contratos | `/ccpet-reporteContratos.php`, `/informes/contratacion/contratos` | `/contratacion/reportes/contratos/buscar` |

Estaba en Informes > Contratacion y pasó a Contratación en diciembre de 2026. Las URL
viejas redirigen a la nueva. La opción del menú conserva su llave
(`opciones.legacy.395`), y con ella los permisos ya dados: quien la veía en Informes la ve
en Contratación, aunque no tenga otra opción de ese módulo. Pide permiso `r` de esa opción (la legacy no pedía ninguno).

## Qué hace

1. **Filtros**: fechas (la del registro del contrato), búsqueda por número,
   contratista, objeto, SECOP, CDP o RP, contratos o actos administrativos, y
   tipo, modalidad, supervisor, dependencia y lo que hay por revisar, con varias
   opciones cada uno. El estado va en botones. El estado y "Por revisar" dicen
   cuántos contratos hay en cada opción con los demás filtros.
2. **Contratos**: las cifras y una fila por contrato. Un doble clic abre sus registros (el
   contrato y sus adiciones), sus RP, sus fuentes del SGP y sus órdenes de pago y egresos, con
   enlaces a cada documento y a su [hoja de vida](seguimiento.md), si el usuario puede verla.
3. **Con recursos del SGP**: ver abajo.
4. **Por contratista**: cuántos contratos tiene cada uno y por cuánto.
5. **Gráficas**: valor por tipo, por modalidad y por contratista; contratos que
   inician y terminan cada mes. Cada una tiene su tabla.
6. **PDF y Excel** de la sección abierta, con los filtros de la última consulta. En Con recursos
   del SGP salen los del SGP; en las demás, el de contratos. El Excel de contratos trae además las
   adiciones, en gris; el total no las suma otra vez.

Todos los filtros valen para todas las secciones, menos los tres propios del SGP.

## Contratos con recursos del SGP

De los contratos que muestra el reporte, los que tienen al menos un rubro de sus RP con una fuente
del SGP. Las cifras son **solo lo del SGP**, no lo de todo el contrato; "% SGP" dice qué parte de lo
comprometido es.

- **Qué fuente es del SGP** lo decide `ParticipacionSgp`, la misma regla del
  [Reporte SGP](../planeacion/informe-sgp.md): los recursos de la vigencia, los del balance y los rendimientos.
- **Filtros propios**: participación, recurso y qué revisar. Con una participación elegida, las cifras
  son las de esa participación.
- **Por participación y fuente**: cuánto pone cada fuente y en cuántos contratos. Un contrato con dos
  fuentes cuenta en las dos, así que esas cantidades no se suman.
- **Sin RP no se conoce la fuente**: esos contratos no salen, y un aviso dice cuántos son.
- **PDF y Excel**: una fila por contrato y fuente, para filtrar y sumar.

| Por revisar (`AlertaSgp`) | Cuándo |
|---|---|
| Varias participaciones | Se paga con más de una. Cada una tiene su destinación (Ley 715 de 2001 y Ley 1176 de 2007) |
| También con otras fuentes | Una parte no es del SGP |
| Terminado con saldo del SGP | El plazo terminó y queda SGP comprometido sin ejecutar |

Avisan para que alguien mire: no dicen que algo esté mal ni juzgan si el objeto corresponde a la
participación. No es lo mismo que el Reporte SGP, que cuenta todo el presupuesto y no solo los
contratos. Un contrato de años anteriores tampoco sale, como en el resto del reporte.

## Reglas

La fecha final es la de corte: las adiciones, la ejecución, el estado y las
alertas son los de ese día.

| Dato | De dónde sale |
|---|---|
| Valor inicial y adiciones | El valor de los registros no anulados |
| RP del contrato | Los del CDP de sus registros, en la misma vigencia (como la legacy) |
| Comprometido, ejecutado y pagado | `ConsolidadoRpQuery::valores()`, los del [reporte de compromisos](../presupuesto/consolidado-rp.md). Ejecutado es lo obligado |
| Por ejecutar / por pagar | Comprometido − ejecutado / ejecutado − pagado |
| Terminación | La última de sus registros, con las prórrogas |
| Modalidad | La del PAA de la solicitud del CDP: la columna del registro está vacía |

**Adiciones** (`AgrupadorContratos`). La marcada va con su principal. Muchas no
se marcaron; se reconocen por tener el número y el contratista de otro contrato
de la vigencia ("ADICION 045" es el 045). Si dice ser una adición y la cédula
no coincide, va con el único contrato de ese número. Dos registros con el mismo
CDP son el mismo contrato repetido: su valor cuenta una vez.

**Estado** (`EstadoContrato`): Sin RP, Sin iniciar, En ejecución, Por vencer
(30 días o menos), Terminado con saldo y Terminado. No es el estado del
registro.

**Alertas** (`AlertaContrato`); ninguna cambia una cifra:

| Alerta | Cuándo |
|---|---|
| Valor distinto al RP | Contrato con adiciones y comprometido difieren en más de un peso |
| Inició antes del RP | Inicio anterior al primer RP (Decreto 111 de 1996, art. 71; Ley 80 de 1993, art. 41) |
| Adiciones de más del 50 % | Del valor inicial (Ley 80 de 1993, art. 40). Se compara en pesos, no en salarios mínimos |
| Adición sin marcar, Adición sin contrato principal, Registro repetido | Ver arriba |
| Número repetido | Otro contratista tiene ese número en la vigencia |
| Contratista distinto al del RP | Un RP está a nombre de otro tercero |
| Termina antes de iniciar, Termina en otra vigencia | Plazo mal digitado, reserva o vigencia futura |
| Sin supervisor, Sin código SECOP | Falta el dato. A una reserva no se le pide SECOP |

### Diferencias deliberadas con la legacy

- **Una fila por contrato.** La legacy listaba RP: un contrato con dos
  adiciones salía en tres filas sueltas.
- **Las adiciones suman.** La columna Adición de la legacy era siempre 0.
- **Salen todos los contratos.** La legacy ocultaba los que no tienen RP, los
  RP con una reversión, aunque fuera parcial, y las adiciones con texto en el
  número.
- **Lo ejecutado cuenta todas las órdenes de pago.** La legacy solo contaba las
  ya pagadas, en una columna llamada Pagos. Ahora son dos columnas.
- **Las fechas son las del contrato**, no las del RP.
- **Los actos administrativos** tienen su propia vista. La legacy no los traía.
- **Consultas con parámetros.** La legacy pegaba lo escrito en el SQL.

Solo hay contratos desde 2026, cuando empezó a usarse el [registro de
contratos](../presupuesto/registro-contrato.md). Los de años anteriores solo existen como un
número en el RP; tampoco salían en la legacy.

## Dónde está el código

- `modules/Contratacion/ReporteContratos/`: `ReporteContratosQuery` (lectura),
  `FiltrosReporteContratos`, `RegistroLeido`, `RpContrato` (con lo de cada fuente),
  `AgrupadorContratos`, `ContratoReportado` (una fila), `EstadoContrato`,
  `AlertaContrato`, `ReporteContratos` (totales y gráficas),
  `ReporteContratosPdf` y `ReporteContratosSpreadsheet`. La sección SGP:
  `ReporteContratosSgp`, `ContratoSgp`, `FuenteContrato`, `AlertaSgp`,
  `ReporteContratosSgpPdf` y `ReporteContratosSgpSpreadsheet`.
- `app/Http/Controllers/Contratacion/ReporteContratosController.php`.
- `assets/js/Contratacion/ReporteContratos/`: `reporte_contratos.js` (la pantalla), `sgp.js`,
  `detalle.js` (la ventana de un contrato), `graficas.js` y `comun.js`.
- Tests: `tests/Unit/Modules/Contratacion/ReporteContratos/`, `tests/Unit/Stylebook/PantallasContratacionTest.php`
  y `tests/js/reporte_contratos.test.mjs`.
- Se borraron `ccpet-reporteContratos.php` y, de `presupuesto_ccpet/contrato/`,
  `ccpet-reporteContratos.php`, `ccpet-reporteContratos.js` y
  `ccpet-reporteContratosExcel.php`.

## Endpoints

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `contratacion/reportes/contratos/buscar` | la pantalla |
| POST | `…/datos` | `fecha_inicial`, `fecha_final`, `texto`, `clase` (`contratos`, `actos`, `todos`), `tipo[]`, `modalidad[]`, `estado[]`, `alerta[]`, `supervisor[]`, `dependencia[]`, `participacion[]`, `recurso[]`, `alerta_sgp[]` → contratos, totales, contratistas, conteos, gráficas y `sgp` |
| POST | `…/movimientos` | `rps[]` ("vigencia\|número") y `fecha_final` → órdenes de pago y egresos |
| POST | `…/pdf`, `…/excel` | los archivos, con los parámetros de `datos` y `seccion` (`sgp` o cualquier otra) |

## Enlaces viejos

`ccpet-reporteContratos` (con o sin `.php`) e `informes/contratacion/contratos` redirigen a la
nueva pantalla.

## Qué cambió al pasar al stylebook

- Abre con los contratos del año; antes esperaba a Generar.
- Cambiar una lista o el estado consulta de una vez y vale para todas las secciones. Antes, el estado
  y la alerta del resumen solo filtraban la tabla.
- El estado se elige de a uno.
- La tabla muestra cuatro cifras; las adiciones, lo que falta por ejecutar y por pagar van debajo.
  Las ocho siguen en el PDF y en el Excel.
- El detalle se abre en una ventana y no bajo la fila.
- El PDF y el Excel se piden por POST, y los filtros ya no se leen de la URL de la pantalla.

## Cómo se verificó

Al reescribirla (31 de diciembre de 2026), los contratos de 2026 de la base local salen iguales que con el código
anterior en 24 combinaciones de clase, fechas y filtros. Lo comprometido con el SGP ($2.094.186.278,18, en 90 de
190 contratos) es la suma por fuente de los rubros de sus RP, hecha aparte.

Antes, contra la legacy:

En la base local, del 1 de enero al 22 de diciembre de 2026, RP por RP contra
el backend legacy: sus 243 RP están en el nuevo, 241 con el mismo compromiso y
la misma ejecución. Los otros dos (53 y 959) tienen órdenes sin pagar, que la
legacy no contaba. El nuevo trae 15 RP más: 10 de
adiciones con texto en el número y 5 con una reversión parcial (contratos 007,
32, 089, 092 y 123), entre ellos el del 089 por 338.497.170.
