# Seguimiento de contratos

Contratación > Seguimiento. La vida de cada contrato, desde el plan de adquisiciones
hasta la liquidación: su cadena presupuestal, sus pagos, sus archivos, a qué meta del
plan de desarrollo le aporta y lo que ha pasado mientras se ejecuta.

| Opción | Ruta | Para qué |
|---|---|---|
| Tablero de contratación | `/contratacion/tablero` | Gráficas de los contratos de una vigencia; un clic en una barra filtra las demás |
| Seguimiento de contratos | `/contratacion/contratos/buscar` | Buscar un contrato, abrir su hoja de vida y registrar sus novedades |
| Reportes de contratación | `/contratacion/reportes` | Ocho reportes, en pantalla, PDF y Excel |

El contrato **no se crea aquí**: se sigue registrando en Presupuesto > Registro de
contratos, y Contratación > Reportes > Reporte Contratos sigue aparte. Este módulo lee lo mismo que
ese reporte (`ReporteContratosQuery`), así que sus cifras coinciden.

## Permisos

Cada opción tiene los suyos. Las opciones retiradas **no pasan sus permisos** a las
nuevas: hay que darlos en los roles. Registrar una novedad pide el permiso de crear en
"Seguimiento de contratos"; anularla, el de eliminar.

## La hoja de vida

- **Pasos**: planeación, CDP, contrato, RP, inicio, terminación y liquidación, con su fecha.
- **Resumen**: los datos del registro, lo que conviene revisar, los artículos y los cambios
  de la auditoría.
- **Línea de tiempo**: todos los documentos y novedades por fecha. "Reproducir" la
  recorre de principio a fin. Lo previsto (la terminación según el plazo) va aparte.
- **Cadena**: del proyecto al contrato y sus adiciones, sus RP, obligaciones y egresos.
  Un clic en un documento deja solo su cadena. El proyecto se une a cada registro cuyo
  CDP paga, no a todos. Si hay adiciones, las líneas del contrato y las de cada adición van
  de un color distinto, el de la marca de su recuadro; en gris, lo que comparten varios.
- **Ejecución**: valor, comprometido, ejecutado y pagado, y cómo se acumulan en el tiempo.
- **Plan de desarrollo**: plan, sector, programa, proyecto (BPIN), indicador, metas y
  fuentes, con lo que el contrato aporta a cada uno. Un contrato de funcionamiento no
  aporta a ninguno.
- **Archivos**: los del registro y los de las novedades, que se ven sin salir de la pantalla.
- **Novedades**: lo registrado aquí, también lo anulado.

Abrir una adición abre su contrato. Todo se lee al día de hoy.

## Novedades

| Tipo | Qué cambia |
|---|---|
| Acta de inicio | La fecha de inicio |
| Suspensión y reinicio | El contrato queda "Suspendido" hasta que se reinicia; el reinicio puede correr la terminación |
| Prórroga | La terminación |
| Cesión, póliza, observación | Quedan en la historia; la póliza avisa cuando vence |
| Informe de supervisión | El avance físico |
| Terminación | Termina el contrato ese día |
| Liquidación | "Liquidado" |

- Son del **seguimiento**: no cambian el registro del contrato ni el Reporte de
  contratos. Una adición de valor se sigue registrando en Presupuesto.
- La terminación es la última que fijó una prórroga o un reinicio, o la del registro con
  sus adiciones si va más lejos.
- No se acepta una fecha futura ni anterior al inicio, reiniciar lo que no está
  suspendido, una prórroga que no alarga, ni un avance menor que el del informe anterior.
- Pueden llevar un PDF. Se guarda con los del registro de contratos.
- No se editan: se **anulan** con un motivo. La anulada queda a la vista y deja de contar.
- Registrar y anular quedan en la auditoría con su detalle.

## Situación y alertas

La situación sale de las novedades y, donde no hay, de las reglas del Reporte de
contratos: Sin RP, Sin iniciar, En ejecución, Por vencer, Suspendido, Terminado con
saldo, Terminado y Liquidado. A las alertas de ese reporte se suman tres: póliza vencida
o por vencer, suspensión vencida y avance atrasado (más de 20 puntos por debajo del plazo
corrido).

## Reportes

Contratos; vigentes y su vencimiento; por liquidar; por supervisor; por contratista; plan
de desarrollo; novedades; y pólizas. En el de novedades las fechas son las de la novedad;
en los demás, las del registro.

**Plazo para liquidar** (Ley 1150 de 2007, art. 11): cuatro meses de común acuerdo, dos
más para la unilateral y dos años después. Los de servicios profesionales y apoyo a la
gestión dicen "No es obligatoria" (Decreto 19 de 2012, art. 217). Supone que el contrato
no pactó otro plazo: el registro no lo guarda.

Los PDF no llevan firmas: no son documentos del catálogo "Firmas pdf".

## Gráficas

El stylebook no trae gráficas. Las del tablero y la de ejecución usan Chart.js, que ya
usaban otras pantallas de Presupuesto (`comun/graficas.js`); la línea de tiempo y la
cadena son SVG propios. Todas las del tablero tienen "Ver tabla".

## Lo que se retiró

De Contratación: Gestión de Contrato, Informe Contratos y Reporte Plan de Compras. De Parametrización >
Contratación: Modalidad Procedimiento, Clase Contrato, Tipo anexos y Anexos Contratos. Se borraron sus
páginas `contra-*.php` y `pdfcertificadopaa.php`, que solo usaba una de ellas. **Las tablas
y sus datos no se tocaron.** Código UNSPSC sigue en Parametrización > Contratación.

## Dónde está

| Qué | Dónde |
|---|---|
| Lógica | `modules/Contratacion/Seguimiento/` |
| Controladores | `app/Http/Controllers/Contratacion/` |
| Rutas | `routes/contratacion.php` |
| Pantallas | `assets/js/Contratacion/` |
| Tabla | `contratacion_novedades` (migración `…000181`); las opciones se retiran en `…000182` |
| Pruebas | `tests/Unit/Modules/Contratacion/Seguimiento/`, `tests/Unit/Stylebook/PantallasContratacionTest.php`, `tests/js/colores_cadena.test.mjs` |

Las migraciones corren al iniciar sesión. Sin la tabla se puede consultar todo, pero no
registrar novedades.
