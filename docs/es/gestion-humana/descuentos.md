# Descuentos de nómina

Gestión Humana > Procesos > Nómina > Descuentos: lo que se le descuenta a un empleado para
pagarle a un tercero, en cuotas mensuales.

## El cupo del mes

Junto a cada cuota sin pagar del sueldo (tipo de pago 01) se ve cuánto cabe ese mes:

    cupo = mitad del neto − otros descuentos del mes
    neto = básico − salud − pensión − fondo de solidaridad − retención en la fuente

- El básico es el del nivel salarial del cargo en ese año. Si faltan los parámetros del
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

## Otras diferencias con la versión anterior

- La última cuota mostraba el valor de las demás, aunque guardaba el suyo.
- En la carga, un contrato que no existe se rechaza con su motivo.
- Crear, editar, cambiar el estado y cargar dejan detalle en Auditoría.

## Dónde vive el código

- `modules/GestionHumana/Descuento/`: `CupoDescuento`, `CupoRepository`, `LimiteLibranza`.
- `app/Http/Controllers/GestionHumana/Procesos/Nomina/Descuentos/DescuentosController.php`
  (`cupo` responde los meses), `assets/js/GestionHumana/Procesos/Nomina/descuentos.js`
  (Vue 3) y `Vistas/GestionHumana/Procesos/Nomina/Descuentos/`.
- Pruebas: `tests/Unit/Modules/GestionHumana/Descuento/`.
