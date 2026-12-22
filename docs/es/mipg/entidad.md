# Entidad

Parametrización › MIPG › Entidad. Una sola pantalla con los datos de la entidad,
en tres partes que se guardan juntas: información de la entidad, empresas de
parafiscales y correo de cada módulo. Reemplaza a `mipg-infoEntidad.php` y a
`vue/herramientas_mipg/entidad/`, que se eliminaron. No tenía PDF ni Excel.

## Reglas

- Son obligatorios razón social, NIT, sigla, dirección, departamento y
  municipio. La página anterior marcaba todos los campos con asterisco, pero
  solo exigía esos.
- El representante legal y las empresas son terceros activos. Uno que no cambia
  conserva el nombre guardado, aunque el tercero ya no exista, esté inactivo o se haya
  guardado sin documento.
- El documento de las empresas se guarda en columnas `INT`: se rechaza uno mayor
  que 2147483647.
- El operador de planilla vive en AMS (`payroll/operator-setting`). Se envía solo
  si cambió; si AMS falla, no se guarda nada. Si AMS no responde al abrir,
  o faltan las variables `AMS_*` en el `.env`, el resto de la pantalla funciona.
- Permisos: `r` para abrir, `w` para guardar. Sin `w`, la pantalla muestra los
  datos sin campos.
- Guardar deja auditoría con lo que cambió, incluidos los correos.

## Dónde vive el código

| Parte | Archivo |
|---|---|
| Lógica | `modules/Mipg/Entidad/`; los campos y sus listas, en `EntidadForm` |
| Controlador | `app/Http/Controllers/Parametrizacion/Mipg/EntidadController.php` |
| Rutas | `routes/parametrizacion.php`: `parametrizacion/mipg/entidad` y, por POST, `datos`, `municipios`, `terceros`, `guardar` |
| Vistas y Vue | `Vistas/Parametrizacion/Mipg/Entidad/`, `assets/js/Parametrizacion/Mipg/entidad.js` |
| Tablas | `configbasica` (una fila), `configbasica_modulos` |
| Pruebas | `tests/Unit/Modules/Mipg/Entidad/` |

Mientras el menú de una base no se sincronice, los permisos se leen de la opción
anterior (`mipg-infoEntidad`). La migración `2026_12_22_000096` oculta las
opciones sin llave que aún abrían la página eliminada.

## Cambió a propósito

- **Guardar ya no reinicia otros parámetros.** La página anterior borraba la fila
  de `configbasica` y la insertaba de nuevo, y así volvían a su valor por defecto
  `meta`, `secop`, `formato_rubro`, `pague_hasta`, `pdf_factura`, `art_predial` y
  `art_notificacion`, que no muestra. Ahora se actualiza la fila.
- Guarda solo después de confirmar, y no si falta un dato obligatorio. Antes
  guardaba mientras preguntaba y, al confirmar, guardaba otra vez.
- Todo se guarda en una transacción, y el correo de los módulos inactivos se
  conserva.
- El operador de planilla muestra el actual; antes salía en blanco.
- Los terceros se buscan en el servidor, de a 100; antes se cargaban todos al
  abrir. Sus nombres se guardan sin espacios repetidos.
- Cambiar de departamento borra el municipio escogido.
- El servidor comprueba los permisos y los datos.
