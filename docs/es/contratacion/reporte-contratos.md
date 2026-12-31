# Reporte de contratos (Contratación)

Contratación > Reportes > Reporte Contratos: cada contrato con sus adiciones, lo comprometido, ejecutado y pagado, en qué va y lo que conviene
revisar.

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
   tipo, modalidad, estado, alerta, supervisor y dependencia, con varias
   opciones cada uno.
2. **Resumen**: las cifras, y cuántos contratos hay en cada estado y con cada
   alerta. Un clic en uno de esos conteos filtra la tabla.
3. **Contratos**: una fila por contrato. Al abrirla salen sus registros (el
   contrato y sus adiciones), sus RP y sus órdenes de pago y egresos, con
   enlaces a cada documento.
4. **Por contratista**: cuántos contratos tiene cada uno y por cuánto.
5. **Gráficas**: valor por tipo, por modalidad y de los diez contratistas
   mayores; contratos que inician y terminan cada mes.
6. **PDF y Excel** con los filtros de la última consulta y el estado o la
   alerta elegidos en el resumen. El Excel trae además las adiciones, en gris;
   el total no las suma otra vez.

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
  `FiltrosReporteContratos`, `RegistroLeido`, `RpContrato`,
  `AgrupadorContratos`, `ContratoReportado` (una fila), `EstadoContrato`,
  `AlertaContrato`, `ReporteContratos` (totales y gráficas),
  `ReporteContratosPdf` y `ReporteContratosSpreadsheet`.
- `app/Http/Controllers/Contratacion/ReporteContratosController.php`.
- `Vistas/Contratacion/ReporteContratos/buscar.php` y, en
  `assets/js/Contratacion/ReporteContratos/`, `reporte_contratos.js` y
  `graficas_contratos.js`. Estilos: "Reporte de contratos" de `css/style.css`.
- Tests: `tests/Unit/Modules/Contratacion/ReporteContratos/`.
- Se borraron `ccpet-reporteContratos.php` y, de `presupuesto_ccpet/contrato/`,
  `ccpet-reporteContratos.php`, `ccpet-reporteContratos.js` y
  `ccpet-reporteContratosExcel.php`.

## Endpoints

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `contratacion/reportes/contratos/buscar` | la pantalla |
| POST | `contratacion/reportes/contratos/opciones` | las listas de los filtros y las fechas por defecto |
| POST | `…/datos` | `fecha_inicial`, `fecha_final`, `texto`, `clase` (`contratos`, `actos`, `todos`), `tipo[]`, `modalidad[]`, `estado[]`, `alerta[]`, `supervisor[]`, `dependencia[]` → contratos, totales, contratistas, conteos y gráficas |
| POST | `…/movimientos` | `rps[]` ("vigencia\|número") y `fecha_final` → órdenes de pago y egresos |
| GET | `…/pdf`, `…/excel` | los archivos, con los parámetros de `datos` |

## Enlaces viejos

`ccpet-reporteContratos` (con o sin `.php`) e `informes/contratacion/contratos` redirigen a la
nueva pantalla.

## Cómo se verificó

En la base local, del 1 de enero al 22 de diciembre de 2026, RP por RP contra
el backend legacy: sus 243 RP están en el nuevo, 241 con el mismo compromiso y
la misma ejecución. Los otros dos (53 y 959) tienen órdenes sin pagar, que la
legacy no contaba. El nuevo trae 15 RP más: 10 de
adiciones con texto en el número y 5 con una reversión parcial (contratos 007,
32, 089, 092 y 123), entre ellos el del 089 por 338.497.170.
