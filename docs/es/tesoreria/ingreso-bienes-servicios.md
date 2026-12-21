# Ingreso de bienes y servicios

Esta guía describe la pantalla **Tesorería › Ingresos bienes y servicios**:
qué hace, dónde vive su código, cómo se comparó con las páginas legacy que
reemplaza (`teso-ingresoBienesServicios.php`,
`teso-buscarIngresosBienesServicios.php`,
`teso-visualizarIngresosBienesServicios.php` y
`teso-pdfIngresoBienesServicios.php`) y qué errores de lógica de esas
páginas se conservan a propósito.

La migración **no cambia la funcionalidad**: la pantalla escribe y muestra lo
mismo que las páginas legacy, incluidos sus errores. Cada error conservado
tiene su propia prueba, para que corregirlo sea una decisión explícita de
tesorería y contabilidad.

## Qué hace

Un recibo de bienes y servicios (`teso_ingreso_bienes_servicios`) recauda una
[liquidación de bienes y servicios](liquidacion-bienes-servicios.md)
(`tesobienesservicios`): registra lo que pagó el contribuyente, en caja o en
un banco, y lo contabiliza en un comprobante tipo **42**.

Tiene tres pantallas:

- **Crear** (`/tesoreria/recaudos/bienes-servicios/crear`): fecha, forma de
  recaudo (caja o banco, con el selector de cuentas bancarias), la
  liquidación a recaudar y, con ella, concepto, contribuyente y valor. Tiene
  tres pestañas:
  - *Orden de pago*: las líneas de la liquidación (ingreso, centro de costo,
    fuente, valor).
  - *Retenciones*: las de la liquidación y las que agregue el usuario.
  - *IVA*: el concepto de IVA de cada línea gravada.
- **Buscar** (`/tesoreria/recaudos/bienes-servicios/buscar`): por número de
  recibo, por concepto, por documento del contribuyente o por fechas; doble
  clic abre el recibo. El botón **Excel** repite en el servidor la última
  búsqueda (`Modules\Tesoreria\BienesServicios\IngresoSpreadsheet`, sobre el
  Excel de listados común): la entidad, el título y el filtro arriba; por
  recibo el número, la liquidación, la fecha, el concepto, el documento y el
  nombre del contribuyente, el valor y el estado; y al final el total de los
  activos (los anulados y reversados salen en gris y no suman).
- **Ver** (`/tesoreria/recaudos/bienes-servicios/ver/{número}`): el recibo,
  su valor en letras, las pestañas Orden de pago, Retenciones e IVA y su PDF.
  Las flechas junto al número abren el recibo anterior o el siguiente (no
  aparecen cuando no hay más hacia ese lado), y digitar un número y dar Enter
  abre ese.

Solo se pueden recaudar liquidaciones activas (estado `S`) que no estén en
ningún recibo.

### Valores del recibo

    retenciones = todas las retenciones de la pantalla (de la liquidación y agregadas)
    IVA         = suma del IVA de las líneas cuyo ingreso tiene concepto de IVA
    neto        = valor − retenciones + IVA

### Al guardar

1. Toma el número siguiente: `MAX(id_recibos) + 1`. La vigencia es el año de
   la fecha.
2. Escribe el recibo (`teso_ingreso_bienes_servicios`, movimiento `201`), con
   la cuenta de caja (la de `tesoparametros`) o la del banco elegido.
3. Escribe el comprobante tipo 42 con `Modules\Contabilidad\Comprobante\ComprobanteStore`, con
   totales en 0. Si sus líneas no cuadran no se guarda nada; sin líneas no se
   escribe comprobante.
4. Por cada línea de la liquidación escribe la línea `D` del recibo y, en
   `comprobante_det`, la **causación**: débito a la cuenta de caja o banco y
   crédito a la cuenta débito de la parametrización más antigua del concepto
   contable del ingreso (`conceptoscontables_det`, tipo `C`), por
   `valor − retenciones agregadas − retenciones no IVA de la liquidación`.
5. Por cada línea con IVA, la línea `I` del recibo y, en el comprobante,
   débito a caja o banco y crédito a la cuenta de causación, por
   `IVA − ReteIVA de la liquidación`.
6. Por cada retención de la liquidación, la línea `RL` del recibo. Por cada
   retención agregada, la línea `RN` y, en el comprobante, crédito a la
   cuenta de causación y débito a la cuenta del concepto `RI` de la retención.

Los permisos son los de la opción del menú (`teso-ingresoBienesServicios`):
`r` para buscar, ver y el PDF, `w` para crear y guardar.

### Auditoría

Guardar queda en **Administración › Reportes › Auditoría** (`auditoria`),
con la función "Ingreso bienes y servicios", el número del recibo, el
usuario, la IP y la hora. El detalle trae fecha, vigencia, si se recaudó en
caja o banco y la cuenta, la liquidación, el contribuyente, el concepto, el
valor, las retenciones, el IVA y el neto; en la tabla, cada ingreso, cada
retención (de la liquidación o agregada) y cada fila de IVA, como se
guardaron. Las páginas legacy no auditaban.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/BienesServicios/`: `Ingreso` (lo que se guarda), `IngresoLine`, `RetencionIngreso`, `IngresoRecorder` (guardar), `IngresoAudit` (auditoría), `IngresoCatalog` (consecutivo, liquidaciones pendientes, cuentas bancarias, IVA), `IngresoRepository` (buscar, ver), `IngresoSearch`, `IngresoDetail`, `IngresoPdf`, `IngresoSpreadsheet` (Excel de Buscar), `InvalidIngreso` |
| Controlador | `app/Http/Controllers/Tesoreria/Recaudos/IngresoBienesServiciosController.php` |
| Rutas | `routes/tesoreria.php`: `tesoreria/recaudos/bienes-servicios/crear`, `.../buscar` y `.../ver` |
| Vistas | `Vistas/Tesoreria/Recaudos/IngresoBienesServicios/` |
| Vue | `assets/js/Tesoreria/Recaudos/ingreso_bienes_servicios.js` |
| Pruebas | `tests/Unit/Modules/Tesoreria/BienesServicios/Ingreso*` |

## Endpoints

Todos son `POST` a `/Tesoreria/Recaudos/IngresoBienesServicios/<método>` y
responden JSON, salvo `pdf` y `excel`.

| Método | Recibe | Responde |
|---|---|---|
| `getDatosIniciales` | — | `consecutivo`, `liquidaciones`, `retenciones`, `letras` |
| `getLiquidacion` | `liquidacion`, `iva` (JSON, el IVA de las líneas en pantalla) | la liquidación: concepto, fecha, contribuyente, valor, líneas y retenciones |
| `getCuentasBancarias` | `buscar` | las cuentas del selector |
| `guardar` | `fecha`, `modo`, `cuenta`, `banco`, `liquidacion`, `concepto`, `tercero`, `valor`, `lineas`, `retenciones` (JSON), `reteiva`, `retegeneral` | `consecutivo` |
| `getBuscar` | `numero`, `concepto`, `documento`, `fecha_inicial`, `fecha_final` | `data` |
| `excel` | los mismos filtros | el `.xlsx` con todos los resultados |
| `getDatos` | `recibo` | `recibo`, `letras` |
| `pdf` | `recibo` | el PDF |

## Cómo se comparó con las páginas legacy

Sobre copias locales de bases de tenants:

- **Guardar**: se reconstruyeron con el código nuevo los recibos que guardó
  la pantalla legacy y se compararon fila por fila el recibo, sus líneas y el
  comprobante. En una base salieron 14 de 14 idénticos; en otra, 74 de 101.
  Las 27 diferencias vienen de parametrización que cambió después de
  guardarlos (concepto de IVA del ingreso, una cuenta que ya no está
  parametrizada y dos recibos con la vigencia editada a mano).
- **Buscar**: 10 búsquedas (fechas, una sola fecha, número, número con `%`,
  concepto, documento con y sin ceros, documento con letras, dos filtros).
  Mismos recibos y en el mismo orden.
- **Ver**: los 409 recibos de una base. Mismo neto y mismas retenciones.

## Enlaces viejos

Las páginas legacy quedan como redirecciones (marcadas `RETIRED`, con su
código como registro):

- `teso-ingresoBienesServicios.php` lleva a Crear; el menú sigue apuntando
  ahí.
- `teso-buscarIngresosBienesServicios.php` lleva a Buscar.
- `teso-visualizarIngresosBienesServicios.php?pos=N` lleva a Ver. Así siguen
  funcionando los enlaces del auxiliar de ingresos de presupuesto.
- `teso-pdfIngresoBienesServicios.php` lleva a Ver del recibo que se le
  envíe (`idcomp`), desde donde se imprime.
- `teso-verIngresosBienesServicios.php`, una copia de otra pantalla a la que
  solo llevaba una función sin uso, se eliminó el 2026-12-20.

`teso-IngresosBienesServiciosreflejar.php` (Contabilidad › Reflejar
documentos) **no** se migró. Su botón PDF ahora abre Ver del recibo.

## Errores de lógica conservados

Estos errores venían de las páginas legacy y **siguen igual**. Se listan para
que tesorería y contabilidad decidan cuáles corregir.

### Al guardar (contabilidad)

1. **Corregido:** revisa el periodo cerrado del usuario (`bloqueos()`) antes
   de escribir.
2. **Corregido:** todo se guarda en una transacción; un número que ya tiene
   comprobante activo se rechaza. El número sigue siendo `MAX + 1`.
3. **El encabezado del comprobante queda con totales en 0.**
4. **Cada línea de causación resta todas las retenciones**: las agregadas y
   las no IVA de la liquidación. Con varias líneas se restan varias veces y
   el valor puede quedar negativo.
5. **La cuenta de causación es la de la parametrización más antigua** del
   concepto, no la vigente.
6. **El IVA y las retenciones agregadas se acreditan a la cuenta de
   causación de la última línea**, no a una cuenta de IVA o de retención.
7. **Las filas de IVA se emparejan por posición** con las líneas: si una
   línea sin IVA va primero, se guarda el IVA y el nombre de otra línea.
8. **El ReteIVA de la liquidación se resta en cada fila de IVA**, no una
   sola vez.
9. **El débito de una retención agregada se describe con el ingreso que
   está en la posición de la retención**; casi siempre queda solo
   "Retención ".
10. **El código de la retención es el `id` de `tesoretenciones` con un cero
    adelante**, y con él se buscan su nombre y su concepto contable. Si el id
    no coincide con el código, toma otra retención y otra cuenta.

### Crear

11. **Al cambiar de liquidación, las líneas conservan el IVA de la
    liquidación elegida antes.**
12. **Elegir "Seleccione..." vacía la pantalla y pone la fecha en
    31/12/1969**, y así se puede guardar.
13. **La vigencia mostrada no sigue la fecha escrita**, pero se guarda el
    año de la fecha.
14. **Se puede guardar sin liquidación** (queda con `id_recaudo` 0).
15. **Una liquidación con recibo, aunque el recibo esté anulado, ya no
    vuelve a aparecer para recaudar.**
16. **El total de IVA deja fuera las líneas cuyo ingreso no tiene concepto
    de IVA**, y usa el concepto actual del ingreso, no el que guardó la
    liquidación.
17. **La cuenta bancaria se busca por número al guardar**: toma la primera
    que coincida, aunque esté inactiva, y acepta un número escrito a mano.

### Buscar

18. **Dos o más filtros juntos no encuentran nada** (la consulta se armaba
    sin `AND` y fallaba).
19. **Con cualquier filtro se ignoran las fechas**, pero aun así se exige al
    menos una fecha.
20. **Con una sola fecha la consulta compara contra `'--'`**: sin fecha
    inicial trae todos los recibos hasta la final; sin fecha final no trae
    nada.
21. **El número se busca con `LIKE` sin comodines ni escape**: "50" no
    encuentra el 500, pero "%" o "4%" sí traen recibos.
22. **El documento se compara como número**: se ignoran los ceros iniciales
    y, si tiene letras o guiones, no encuentra nada.
23. **No aparecen los recibos sin líneas**, como los guardados sin
    liquidación.
24. **(Corregido)** El Excel salía con datos erróneos (concepto y tipo
    vacíos, valor 0.00, el documento del contribuyente en "No Liquid" y sin
    estado). Ver *Qué cambió*.
25. **Los recibos reversados (estado `R`) no muestran estado.**

### Ver y PDF

26. **"Cuenta" muestra la cuenta contable del banco y "Banco" el número de
    cuenta**, al revés de lo que dicen los rótulos.
27. **La cuenta bancaria es la primera de `tesobancosctas` con esa cuenta
    contable**, aunque el recibo se haya hecho con otra.

### Valor en letras

28. **`convertir()` lee mal los centavos**, como en la liquidación.

## Qué cambió respecto a las páginas legacy

No cambia lo que se guarda ni lo que se busca. Cambia:

- **Seguridad:** todo el SQL usa sentencias preparadas. Antes un apóstrofo en
  el concepto o en la búsqueda hacía fallar la consulta (y permitía
  inyección SQL).
- **Permisos:** se revisan `r` y `w` de la opción del menú. Antes
  cualquiera que abriera la página podía guardar.
- **Valor de la retención:** solo acepta números. Antes un texto hacía caer
  la página.
- **Excel:** ya no envía las filas al exportador compartido
  `teso-ingresosinternosexcel.php` (que siguen usando otras pantallas
  legacy), que las escribía con concepto y tipo vacíos, valor 0.00, el
  documento en "No Liquid" y sin estado. Ahora el servidor repite la
  búsqueda y arma el Excel de listados común con las columnas de la tabla,
  el documento, fechas y valores de Excel, los anulados y reversados en
  gris y el total de los activos.
- **PDF:** usa el diseño común (`App\Pdf\DocumentPdf`) y se imprime desde
  Ver. Omite "Cheque/Transf.", que siempre quedaba vacío, y "Hecho por",
  que era el mismo usuario que lo imprimía.
- **Ver es de solo lectura:** "Recaudado en" y "No liquidación" ya no se
  pueden cambiar. Antes se podían cambiar antes de imprimir y eso alteraba
  la forma de pago del PDF, sin guardar nada.
- **Un recibo que no existe** muestra "El recibo N no existe." Antes salía la
  pantalla vacía con fecha 31/12/1969.
- **Orden de pago muestra un solo total.** Antes se repetía un total
  acumulado debajo de cada línea.
- **Botones que no hacían nada no aparecen:** el PDF de Crear (solo salía
  unos segundos tras guardar) y Guardar de Ver (llamaba a una función que no
  existía). Agenda tampoco, como en las demás pantallas nuevas, ni Nueva
  ventana en Crear (abría una URL vacía). Ver tiene Atrás hacia la
  búsqueda.
- **Aviso de cambios sin guardar.** En Crear, una etiqueta arriba a la
  derecha dice "En creación" y se vuelve ámbar ("cambios sin guardar") en
  cuanto se elige o escribe algo que se perdería (recaudado en, cuenta,
  liquidación, concepto o retenciones; la fecha y la vigencia que vienen por
  defecto no cuentan). Mientras tanto, el navegador pide confirmar antes de
  salir de la página. Ver es de solo lectura y no la muestra. El legacy no
  avisaba.
