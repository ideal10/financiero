# Conciliación bancaria

Contabilidad › Procesos › Conciliación bancaria NICSP
(`contabilidad/procesos/conciliacion-bancaria`). Reemplaza a
`cont-conciliacionNuevo.php` y a los controladores de
`contabilidad_vue/procesos/` que esa página llamaba. La página legacy ahora
solo redirige y conserva `?cod=&fec=&fec1=`. Ese es el enlace que usan el menú,
el doble clic del [Informe conciliación](informe-conciliacion.md) y la propia
pantalla al elegir una cuenta. El permiso sigue siendo `u` sobre la opción
`cont-buscaconciliacion`.

## Qué hace

1. **Conciliar.** Elegidas las fechas y la cuenta (clic en el campo; en la
   ventana se busca por número, banco, nombre o código, y Enter elige el código
   exacto), la pantalla calcula lo siguiente:
   - el saldo del extracto guardado para exactamente ese periodo;
   - el saldo inicial en libros, hasta el día anterior a la fecha inicial;
   - el saldo final en libros;
   - los comprobantes de la cuenta hasta la fecha final, separados en
     *Sin conciliar* y *Conciliados*;
   - el saldo de extracto calculado
     (saldo final − débitos no conciliados + créditos no conciliados);
   - la diferencia con el extracto.
2. **Marcar.** Cada interruptor (o el de "todos" de cada pestaña) mueve el
   valor entre conciliados y no conciliados y recalcula la diferencia en
   pantalla.
3. **Guardar.** Reemplaza la cabecera del periodo (`conciliacion_cab`) y
   reescribe los comprobantes que se pueden cambiar (`conciliacion`). Deja
   auditoría en `auditoria` y en `cont_auditoria` (función 7).
4. **Notas.** Se pueden registrar notas por comprobante ('D') y observaciones
   generales ('G') de la cuenta, en `conciliacion_registros`.
5. **Extractos.** Se puede subir el PDF del extracto. Esto desactiva los
   extractos anteriores del rango y reescribe la cabecera del periodo con los
   saldos que muestra la pantalla. Los extractos también se pueden descargar
   y eliminar.
6. **Exportar.**
   - PDF: saldos, comprobantes, todas las notas de la cuenta y firmas
     (`firmaspdf_det` 14).
   - Excel "No conciliados".
   - Excel "Todos".
   - Están en el menú *Exportar* y aparecen cuando ya se concilió.
   - El interruptor *Exportar conciliados* decide qué comprobantes salen.
   - El Excel (`conciliacion_bancaria.xlsx`) usa el Excel de listados común
     (`ListingSpreadsheet`): la cuenta y el periodo bajo el título, cada
     sección ("No conciliados", "Conciliados") en su franja con su total de
     débitos y créditos, y los saldos de la pantalla en las notas del final.
7. **Cerrar conciliación.** El botón aparece junto a *Exportar conciliados*
   cuando la pantalla muestra la cuenta conciliada (diferencia de 0 a 1) y el
   periodo no está cerrado. Antes de cerrar hay que guardar: si se movió un
   interruptor, la pantalla lo pide. El servidor vuelve a calcular la
   conciliación tal como está guardada y solo la cierra si no tiene
   diferencia. El cierre queda en `conciliacion_cierres` (cuenta, fechas
   digitadas, saldos, usuario y fecha) y en la auditoría:
   - `auditoria`, acción `cerrar`, con la cuenta, el periodo y los saldos en
     el detalle;
   - `cont_auditoria`, función 7, acción "Cerrar".

   Mientras un cierre cubra algún día del periodo, la pantalla muestra quién
   la cerró (el aviso de arriba, en verde), oculta *Guardar*, los interruptores y la subida y eliminación de extractos,
   y el servidor rechaza guardar (con los meses completos que se guardan),
   subir un extracto o eliminarlo. Las notas siguen abiertas: son de la
   cuenta, no del periodo.

   Al cerrar, las líneas de la cuenta bancaria de los comprobantes
   conciliados en el periodo (`conciliacion` con `periodo2` dentro de las
   fechas) quedan marcadas con el id del cierre en
   `comprobante_det.conciliacion_cierre`. Mientras tengan la marca,
   `ComprobanteStore` no deja reflejar, editar, anular, borrar ni cambiar de
   banco esos comprobantes ("El comprobante tiene movimientos en una
   conciliación bancaria cerrada…"). Todas las páginas vivas escriben por
   `ComprobanteStore`, así que ninguna se salta la marca ni la borra (ver
   [comprobantes.md](../contabilidad/comprobantes.md)). En Contabilidad › Procesos ›
   Comprobantes › Buscar, el aviso de arriba a la derecha muestra
   "Comprobante cerrado" en rojo (con la cuenta, el periodo y quién cerró la
   conciliación al pasar el mouse) o "Comprobante abierto" en verde, y un
   comprobante cerrado se muestra sin edición y sin el botón *Anular*.
8. **Reabrir conciliación.** En el aviso de cerrada. Pide un motivo
   obligatorio y reabre el cierre que se muestra (sus fechas exactas): borra
   su fila de `conciliacion_cierres` y la marca de sus líneas en
   `comprobante_det`, de modo que el periodo y sus comprobantes se pueden
   cambiar y cerrar de nuevo, y vuelve a conciliar. La historia queda en la
   auditoría:
   - `auditoria`, acción `reabrir`, con la cuenta, el periodo, quién la había
     cerrado y cuándo, y el motivo;
   - `cont_auditoria`, función 7, acción "Reabrir", con el motivo en `nombre`.
9. **Aviso de lo que sigue.** Una franja arriba de los filtros, siempre a la
   vista, dice qué hacer: escoger la cuenta, volver a *Conciliar* si cambiaron
   las fechas (en rojo), la diferencia que queda con el extracto (en rojo), o
   que ya se puede guardar o cerrar. Es solo informativa: no impide guardar.
   Si cambiaron las fechas, guardar, exportar y subir extractos siguen usando
   las del periodo que se ve, no las de los campos.
10. **Aviso de cambios sin guardar.** El título de la pantalla dice "Cambios sin
   guardar" cuando un
   interruptor o el saldo del extracto difieren de lo leído o guardado la
   última vez (no en una conciliación cerrada). Mientras tanto, el navegador
   pide confirmar antes de salir de la página, y *Conciliar* o elegir otra
   cuenta piden descartar los cambios antes de continuar. La legacy no
   avisaba.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Controlador | `app/Http/Controllers/Contabilidad/Procesos/ConciliacionBancariaController.php` |
| Pantalla ([stylebook](../stylebook.md)) | `assets/js/Contabilidad/Procesos/ConciliacionBancaria/` |
| Cálculo | `Modules\Contabilidad\ConciliacionBancaria\ConciliacionCalculator` |
| Guardado | `ConciliacionRecorder` |
| Cierre | `CierreConciliacion`, `CierreConciliacionRecord` |
| Notas, extractos, cuentas, firmas | `ConciliacionRepository` |
| Archivos de los extractos | `ExtractoStorage` (código de dominio: `App\Storage\DomainCode`) |
| Exportaciones | `ConciliacionExport`, `ConciliacionPdf`, `ConciliacionSpreadsheet` |
| Pruebas | `tests/Unit/Modules/Contabilidad/ConciliacionBancaria/Conciliacion*Test.php` |

## Cómo se comparó con la página legacy

Se corrió la lógica de `ConciliacionController::generate()` tal cual (PDO,
`sql_mode=''`, SQL interpolado) contra el calculador nuevo. Se usaron 300
periodos guardados en `conciliacion_cab` al azar, más un periodo de mitad de
mes y uno de 2018 por cuenta. Se compararon todos los saldos y todas las filas
(columnas, marcas y fechas).

| Tenant | Casos | Filas | Diferencias |
|---|---|---|---|
| cubarral_alcal | 310 | 3.021 | 0 |
| san_juan_alcal | 310 | 3.457 | 0 |
| santa_rosalia_alcal | 310 | 2.114 | 0 |

El guardado también se comparó en santa_rosalia_alcal. En dos copias de
`conciliacion` y `conciliacion_cab` se guardaron 30 pantallas con el SQL
legacy de `insertCab()`/`insertDet()` y con el registrador nuevo; las tablas
quedaron iguales.

## Errores de lógica conservados

Se mantienen a propósito; cada uno tiene su prueba.

### Cálculo

1. El saldo inicial incluye los comprobantes tipo 7 y 102. El movimiento del
   periodo los excluye. El listado excluye además el 103, y el 104 cuando el
   periodo empieza después del 2018-01-01. Por eso el saldo final no cuadra
   con la suma de los comprobantes listados.
2. Una diferencia de 0 a 1 se vuelve 0, pero una negativa (por ejemplo −0,50)
   se queda.
3. Cada comprobante agrupa sus líneas de la cuenta, pero `id_det`, tercero,
   centro de costo y cheque salen de una línea cualquiera (`GROUP BY` sin
   agregar). Ese `id_det` es el que se guarda.
4. Un comprobante con fecha hasta la fecha inicial y conciliado hasta esa fecha
   desaparece. Uno conciliado en un periodo fuera del año (por ejemplo uno
   posterior) muestra esa fecha y no tiene interruptor.
5. El saldo de extracto solo se lee si la cabecera es exactamente del periodo
   digitado. En cambio, al guardar se usan los meses completos (punto 6), así
   que con fechas de mitad de mes lo guardado no se vuelve a leer.

### Guardado

6. Se guarda desde el día 1 del mes inicial hasta el último día del mes final,
   sin importar las fechas de la pantalla.
7. Se guardan los saldos que envía la pantalla, sin recalcularlos.
8. No hay transacción. Si una inserción choca con la llave de `conciliacion`
   (el mismo comprobante y línea ya conciliado en otro periodo de este año),
   la cabecera y parte del detalle quedan guardados y aparece "Error al
   guardar los datos".
9. El interruptor "todos" de cada pestaña también marca o desmarca los
   comprobantes sin interruptor. Esto cambia los totales, pero no se guarda.
10. (Corregido con el stylebook.) Tras guardar, la pantalla volvía a leer la URL,
    que podía tener otras fechas. Ahora vuelve a conciliar el periodo guardado, y
    la URL siempre es la de la última conciliación.

### Notas y extractos

11. Las observaciones generales no se filtran por fecha: se ven todas las de la
    cuenta, en la pantalla y en el PDF.
12. Una nota sin movimiento elegido va al crédito. No se valida ni el valor ni
    la descripción.
13. Eliminar una nota responde "Nota guardada".
14. Subir un extracto reescribe `conciliacion_cab` con las fechas exactas de la
    pantalla y los saldos en pantalla, y no deja auditoría. Además desactiva
    los extractos cuyo rango cabe dentro del periodo, no solo los de ese
    periodo.
15. Si el archivo no se puede guardar, igual se registra el extracto, con
    nombre vacío.
16. El id del extracto es MAX+1. El saldo se guarda en una columna entera, así
    que se redondea.
17. El usuario del extracto se busca con `cedulanit LIKE 'documento%'` y puede
    traer a otra persona.
18. (Corregido con el stylebook.) Si la subida fallaba, la pantalla de carga quedaba
    encendida.

### Archivos de los extractos

Los PDF quedan en la zona de archivos subidos del tenant
(`storage/<tenant>/uploads/`, o la raíz de la aplicación sin tenancy), en la
misma ruta que usaba el legacy, para que los archivos importados de un clon se
abran sin cambiar nada en la base:

- `informacion/extractos/<código>/` cuando la entidad tiene código de dominio
  (el de la sesión, `codigo_dominio`, o si no el `legacy_domain_code` del
  tenant);
- `informacion/extractos/` si no tiene.

`cont_extractos_conciliacion.archivo` guarda solo el nombre del archivo. Para
descargarlo se busca primero en la carpeta del código y luego en la carpeta
sin código, donde quedaron los que se subieron cuando el clon no tenía código.
Al importar un clon que atendía varias entidades (`storage-import`), solo se
copian los extractos de la carpeta del código del tenant y los de la carpeta
sin código.

### Pantalla y exportaciones

19. Abrir con `?cod=` de una cuenta que no está en la lista (por ejemplo una
    1110 sin cuenta bancaria, desde el informe) deja la pantalla sin conciliar
    y sin extractos.
20. (Corregido con el stylebook.) Las fechas por defecto usaban la fecha UTC.
21. (Corregido con el stylebook.) El buscador de cuentas solo buscaba por código y
    nombre.
22. Las exportaciones clasifican los comprobantes por la fecha de conciliación,
    no por el interruptor. Con *Exportar conciliados* activo, "Exportar Excel
    No Conciliados" saca solo los conciliados.
23. El Excel sin comprobantes responde vacío.

## Qué cambió respecto a la página legacy

- Vue 3 con la plantilla del sistema y la barra estándar. El interruptor
  *Exportar conciliados* pasó junto al botón Conciliar.
- Consultas preparadas, en lugar de SQL interpolado.
- El PDF usa el diseño pastel (`DocumentPdf`). Se llama
  `conciliacion_bancaria.pdf`; antes era `declaracion_retenciones.pdf`. Las
  firmas van en tarjetas y ya no se superponen al contenido. El Excel es el
  de listados común, en xlsx: fechas y valores con su tipo, encabezado fijo y
  con filtros; los saldos que el legacy ponía en las filas 1 a 8 van en las
  notas del final.
- La auditoría general usa siempre la opción `cont-buscaconciliacion`. Antes
  tomaba la última opción que la sesión hubiera abierto.
- Se quitaron cosas que no hacían nada:
  - la confirmación de "saldo 0" al subir un extracto, que nunca se ejecutaba;
  - el ajuste de `localhost/financiero` (ahora se usa `base_url`);
  - el cálculo intermedio de la diferencia en cada interruptor, que siempre se
    sobrescribía.
- Un extracto subido con el mismo nombre de un archivo que ya existe se
  guarda como `nombre-2.pdf`, `nombre-3.pdf`... El legacy sobrescribía el
  archivo, así que un extracto anterior de otra cuenta o de otro periodo con
  el mismo nombre abría el PDF nuevo.
- Si el archivo de un extracto no está guardado, sale el ícono "Sin Extracto"
  en lugar de un enlace que fallaba.
- Todas las acciones exigen el permiso `u`. Antes bastaba con tener sesión, y
  subir un extracto ni siquiera la pedía.
