# Informes de Retenciones

Esta guía describe **Tesorería › Informes › Informes de Retenciones**: el informe general y el
detallado. Reemplaza a las vistas `InformeRetenciones/*`, su modelo y su script, reescritos el
2026-12-27.

## Qué hace

Dice cuánto retuvo la entidad en unas fechas, a quién y en cuál documento. Solo lee.

| Informe | Dirección (`/tesoreria/informes/retenciones/…`) | Pestañas |
|---|---|---|
| General | `general` | Por retención; por destino; por mes |
| Detallado | `detallado` | Los documentos de cada retención; por beneficiario |

`menu` escoge entre los dos y enlaza la [declaración](declaracion-retenciones.md) y los
[certificados](certificados-retencion.md).

Es la pantalla de los [informes de Tesorería](informes-tesoreria.md): los filtros quedan en la
dirección, el PDF y el Excel llevan la pestaña abierta y al cambiar de informe se conservan las
fechas.

- **Filtros**: fechas, destino, retención, tercero, texto y si la obligación ya tiene egreso.
- **Doble clic**: en el general abre el detallado de esa retención con los mismos filtros; en
  el detallado, el documento.
- **Permiso**: `r` de la opción `tesoreria/informes/retenciones/menu`, también para los datos y
  los archivos. Con él no se pueden pedir los informes de Tesorería, ni al revés.

## Cuál usar

- **Informes de Retenciones**: lo que se retuvo, para revisarlo por beneficiario, por mes o por
  documento.
- **Declaración de retenciones**: lo que hay que declarar o girar, con los ingresos para
  terceros y los descuentos de nómina, por cuenta bancaria, y lo ya pagado.

Los dos leen lo mismo (`MovimientosReader`), así que las retenciones suman igual.

## Reglas

- **Documentos**: las obligaciones que no estén anuladas ni reversadas, por su fecha; si la
  entidad causa la retención en el egreso (`tesoparametros.conta_pago`), los egresos activos.
  También los egresos no presupuestales y la retención en la fuente de la nómina.
- **Solo las retenciones activas**, como antes.
- **La base no se suma entre retenciones**: la misma obligación es base de varias. Solo tiene
  subtotal dentro de cada una.
- **Retención compuesta**: con un destino elegido solo cuenta la parte de ese destino.
- **Las que no tienen valor** salen al quitar la marca de "Solo las que tienen valor".
- **RP**: el de la obligación, `vigencia-número`.
- **Firma del PDF**: en blanco, para firmar a mano.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Tesoreria/Informe/Lector/`: `RetencionesInforme` (lo que leen los dos), `RetencionesGeneralReader` y `RetencionesDetalladoReader`; sus fichas, en `InformeTesoreria` |
| Controlador | `app/Http/Controllers/Tesoreria/Informes/InformeRetencionesController.php`, sobre `InformesController` |
| Rutas | `routes/tesoreria.php`: `menu`, `general` y `detallado` (GET); `datos`, `exportar` y `terceros` (POST) |
| Vistas | `Vistas/Tesoreria/Informes/InformeRetenciones/menu.php`; la pantalla es `InformesTesoreria/informe.php` |
| Vue | `assets/js/Tesoreria/Informes/informes_tesoreria.js` |
| Pruebas | `tests/Unit/Modules/Tesoreria/Informe/InformesRetencionesTest.php` |

## Qué cambió

- **Seguridad**: las fechas iban dentro del SQL sin validar. Las consultas solo revisaban que
  hubiera acceso a la opción por la ruta, y el Excel se armaba con los valores que enviaba el
  navegador.
- **Los egresos no presupuestales y la nómina** no salían.
- **El detallado** no decía el beneficiario ni la base, y pedía una retención a la vez.
- **El general** hacía una consulta por cada retención.
- "Duplicar ventana" abría una dirección que no existía.
- No había PDF.

## Cómo se comprobó

El 2026-12-27, sobre la base local, el valor de cada retención en los años 2023 a 2026 se
comparó con la consulta anterior: es igual en todas. Los totales son $447.276.933,40,
$872.297.219,50, $882.147.135 y $1.147.107.130. En 2026 se suman $1.000 de un egreso no
presupuestal. Esa entidad causa en la obligación: la rama del egreso solo se comprobó con las
pruebas.
