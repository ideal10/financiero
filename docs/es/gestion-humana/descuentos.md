# Descuentos de nómina

Gestión Humana > Procesos > Nómina > Descuentos: lo que se le descuenta a un empleado para
pagarle a un tercero, en cuotas mensuales. Todas usan el permiso del menú de nómina: `r` para
buscar y ver, `w` para crear y cargar, `u` para editar, `d` para activar e inactivar.

## Las pantallas

- **Buscar**: por número, contrato, persona, variable, mes de una cuota, valor, fecha y estado.
  Arriba avisa de los descuentos activos que la nómina ya no va a tomar: los de personas
  **retiradas** y los de **meses que ya pasaron** sin entrar en una liquidación. Es lo mismo que
  cuenta el [menú](menu-nomina.md). No los cambia: se inactivan o se editan.
- **Crear**: el valor se reparte en cuotas iguales, sin centavos, desde el mes que se escoja. La
  última completa el valor.
- **Cargar desde Excel**: desde Buscar, con la plantilla, que trae los códigos en otra hoja. La
  primera cuota es la del mes en curso.
- **Ver / Editar**: cambia la fecha, la descripción y las cuotas pendientes. El contrato, el modo
  de pago, la variable y el número de cuotas no se cambian.

## Reglas al guardar

- El valor es la suma de las cuotas, y cada una debe ser mayor que cero.
- Una cuota pagada, o que ya está en una liquidación sin anular, no se cambia: el egreso la
  encuentra por el descuento y el mes. Cada cuota muestra su liquidación o nómina aprobada, su
  egreso y su cuenta.
- La persona es la del contrato. En los descuentos traídos del sistema anterior,
  `humretenempleados.empleado` puede ser otro documento: se corrige al cambiar sus cuotas.
- De un contrato terminado se aceptan cuotas hasta el mes del retiro. Sin fecha de retiro no se
  puede: se escribe en el historial del [contrato](contratos.md). Para crear, la lista ofrece los
  vigentes y los retirados en el último año.
- Inactivo no se descuenta. Uno pagado no se inactiva; si quedó pagado con una cuota pendiente que
  no está en ninguna nómina, se puede activar.
- El descuento, sus cuotas y la auditoría se guardan juntos o no se guarda nada.

## El cupo del mes

Junto a cada cuota sin pagar del sueldo (tipo de pago 01) se ve cuánto cabe ese mes:

    cupo = mitad del neto − otros descuentos del mes
    neto = básico − salud − pensión − fondo de solidaridad − retención en la fuente

- El básico es el del nivel salarial del cargo que tiene ese mes. Si faltan los parámetros del
  año, usa los del último que haya.
- La retención es una estimación: procedimiento 1, solo con el básico y sin deducciones. La
  definitiva se calcula en [Aplicar retenciones](retencion.md).
- Los otros descuentos son los activos o pagados del empleado en ese mes, embargos incluidos.

## Qué se exige

Depende de la **clase** de la [variable de descuento](variables-descuentos.md):

| Clase | Regla |
|---|---|
| Libranza | La cuota no puede pasar del cupo (Ley 1527 de 2012, art. 3, num. 5) |
| Embargo | No se detiene: lo ordena el juez. Se muestran los límites del Decreto 1848 de 1969, arts. 95 y 96, como guía |
| Otro | No se detiene, pero gasta cupo |
| Sin definir | No se revisa, y la pantalla lo avisa |

- Se revisa al guardar, al reactivar y en la carga desde Excel. En la carga, la fila que no
  cabe se rechaza con el motivo y las demás se guardan.
- Una libranza que ya pasaba el límite se puede corregir o bajar, pero no subir.
- Las cuotas sobre otros pagos (primas, bonificaciones) no se revisan.
- Los descuentos SSF no usan estas variables y no tienen clase.

## Diferencias con la versión anterior

- El buscador y las consultas revisan el permiso `r`. Antes no revisaban ninguno.
- Buscar ya no cambia el estado de los descuentos. Lo hacía por una tabla sin datos que coincidan.
- El estado, los totales y la persona los calcula el servidor, no la pantalla.
- Cambiar el valor en Ver volvía a hacer todas las cuotas, también las pagadas. Ahora solo reparte
  lo que falta entre las pendientes.
- La carga revisa el modo, la variable y el tipo de pago, y su última cuota completa el valor.
  Acepta `2` por `02`, porque Excel quita el cero.
- Los descuentos de contratos terminados se pueden abrir y buscar.
- Activar e inactivar pide el permiso `d`.
- Crear, editar, cambiar el estado y cargar dejan detalle en Auditoría.

## Pendiente

Al anular un egreso de nómina, Tesorería devuelve la cuota a pendiente pero deja el descuento
como Pagado. Si la liquidación sigue activa, un egreso nuevo la vuelve a pagar.

## Dónde vive el código

- `modules/GestionHumana/Descuento/`: `DescuentoFinder` y `DescuentoSearch` (buscar),
  `DescuentoReader` (ver), `DescuentoForm` y `DescuentoRecorder` (guardar), `CargaDescuentos` y
  `PlantillaDescuentosSpreadsheet` (cargar), `CuotaRepository` (en qué va cada cuota),
  `CatalogoDescuento` (las listas), `CupoRepository` y `LimiteLibranza` (el cupo).
- `app/Http/Controllers/GestionHumana/Procesos/Nomina/Descuentos/DescuentosController.php` y
  `assets/js/GestionHumana/Procesos/Nomina/Descuentos/`.
- Direcciones: `gestion-humana/procesos/nomina/descuentos/` con `buscar`, `crear`, `ver/{id}` y
  `plantilla`; responden JSON `busqueda`, `opciones`, `datos`, `cupo`, `guardar`, `estado` y
  `cargar`; `excel` descarga lo buscado.
- Pruebas: `tests/Unit/Modules/GestionHumana/Descuento/`.
