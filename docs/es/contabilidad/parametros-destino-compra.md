# Destino de compra (Parametrización)

Parametrización > Contabilidad > Destino de compra: para qué se compra algo (gasto,
almacén, activos…) y entre qué cuentas contables se escoge al parametrizarlo. Tiene dos
listas, con las mismas pantallas y permisos:

| Lista | Rutas | Tablas |
|---|---|---|
| Compras | `/parametrizacion/contabilidad/destino-compra/…` | `almdestinocompra` y `almdestinocompra_det` |
| Salidas de almacén | `/parametrizacion/contabilidad/destino-salida-almacen/…` | `almdestinocompra_almacen` y `almdestinocompra_det_almacen` |

| Pantalla | Ruta | Permiso |
|---|---|---|
| Buscar | `buscar` | `r` |
| Crear | `crear` | `w` |
| Ver y editar | `ver/{número}` | `r`; `u` para guardar, `d` para inactivar |

En Buscar se pasa de una lista a la otra con **Destinos de**. El número de la ruta es el
del código: `ver/0` es el destino 00.

No es [Radicar destino de compra](radicar-destino-compra.md), donde se le asigna uno de
estos destinos a cada rubro de un RP.

## Reglas

- El **código** lo pone el sistema al guardar: dos cifras, el siguiente al mayor. No se
  cambia, porque otras pantallas usan algunos fijos: el 01 es lo que entra al almacén, y
  activos fijos no ofrece el 00 ni el 01.
- El **nombre** no se repite en la misma lista (200 letras; 300 en salidas de almacén).
- Cada fila de **cuentas** va de la primera a la última, incluidas. El orden es el del
  plan, como texto: 1525 va antes de 152590. Las dos deben existir y estar activas; se
  ofrecen las auxiliares y las mayores que tienen auxiliares. Las filas que ya estaban
  no se vuelven a revisar.
- En salidas de almacén cada fila dice desde qué fecha **rige**. Se usan las de la última
  fecha que no pase de la del documento: para cambiarlas desde un día se agregan filas con
  esa fecha y se dejan las anteriores.
- Se puede guardar sin cuentas; Buscar lo señala con "Sin cuentas".
- Inactivar solo impide escogerlo en lo nuevo.
- Cada cambio queda en Auditoría: lo guardado al crear, y al editar solo lo que cambió,
  con las cuentas agregadas y eliminadas.

## La fecha en la lista de compras

`almdestinocompra_det.fecha` es obligatoria, pero la pantalla nunca la ha pedido y ninguna
consulta de compras la usa. Una fila nueva toma la última fecha que haya en la tabla, no la
de hoy: `acti-cuentasContrucciones.php` y `acti-cuentasMontajes.php` buscan los destinos de
**salida de almacén** 05 y 06 comparándolos con la mayor fecha de la tabla de **compras**,
y con otra fecha dejarían de encontrar sus cuentas.

## Diferencias con las páginas anteriores

- Eran cinco páginas (`inve-buscadestinocompra.php`, `inve-destinocompra.php`,
  `inve-editadestinocompra.php`, `inve-destinocompraAlm.php` e
  `inve-editadestinocompraAlm.php`), que se eliminaron.
- Al quitar varias filas de cuentas a la vez no se borraban las que eran. Ahora sí.
- Se guarda todo o nada, y queda en Auditoría. Antes no.
- No deja repetir el nombre ni una fila, ni poner la última cuenta antes de la primera.
- Las flechas van al destino anterior o siguiente que existe, no al número de al lado.
- El estado se cambia en Ver, no en la lista de Buscar, y pide el permiso `d`.
- Buscar muestra las cuentas de cada destino y cuántos hay en cada estado.
- Las opciones del menú sin llave que abrían la página anterior se ocultan y sus permisos
  pasan a esta (migración `2026_12_30_000179_retire_destino_compra_menu`).

## Cómo se verificó

Con pruebas (`tests/Unit/Modules/Contabilidad/ParametroDestino/`) y, en el navegador, con
una copia de los datos: los seis destinos salieron con sus cuentas, y se probó crear,
editar, inactivar, reactivar y lo que no se deja guardar, en las dos listas.

## Dónde vive el código

- `modules/Contabilidad/ParametroDestino/`; `ListaDestinos` dice en qué se diferencian las
  dos listas.
- Controladores: `app/Http/Controllers/Parametrizacion/Contabilidad/DestinoCompraController.php`
  y `DestinoSalidaAlmacenController.php`.
- Pantallas: `assets/js/Parametrizacion/Contabilidad/DestinoCompra/`, sobre lo común de
  Nómina (`assets/js/Parametrizacion/Nomina/comun/`), con el [stylebook](../stylebook.md).
