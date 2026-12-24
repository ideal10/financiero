# Documentos de Calidad y Mapa de Procesos

Los procedimientos, formatos, manuales y políticas de cada proceso, y el mapa que
los reúne. Se migran a **AMS**; la guía de esas pantallas está en
`docs/es/documentos-calidad.md` de AMS. Se abren desde donde estaban las antiguas:

- Herramientas MIPG › Procesos › Documentos de Calidad.
- Herramientas MIPG › Reportes › Mapa Procesos e Historial de Cambios.
- Parametrización › MIPG › Tipo de Documento.

Esas opciones ya no abren las pantallas `meci-*`, y AMS responde 404 mientras la entidad
no tenga activa la función `quality-documents`: **hay que activarla y traer los datos
antes de publicar este menú**. Las tres primeras no tenían llave: la sincronización las
enlaza por el nombre, con sus permisos, y por eso no se les puede cambiar en
`Variables.php`.

**Aquí no se borró nada.** Mientras AMS no esté en producción siguen los archivos
`meci-*` y sus tablas (`calprocesos`, `calgestiondoc`, `callistadoc`, `caldocumentos`).
Listado Maestro, Documentos Derogados, Documentos en Mejora y Mejoras Publicadas siguen
en Reportes y abren las pantallas antiguas, con los datos de aquí.

## Cómo llegan a AMS

AMS copia los documentos con un comando interno
(`dfu:quality`), sin botón en las pantallas. Solo lee de aquí, y se puede repetir:
trae los que falten y no cambia los que ya tiene.

**No se sincronizan.** Desde que una entidad los trae, lo que se edite en las pantallas
de aquí no llega a AMS, ni al revés. La entidad debe seguir en una sola parte.

| Qué | Dónde |
|---|---|
| Lectura | `Modules\Mipg\DocumentosCalidad\DocumentoCalidadRepository` |
| `GET api/quality-documents.php` | Tipos, políticas, código DANE y documentos |
| `GET api/quality-document-file.php?name=` | Contenido de un archivo; 404 si no existe |

## Datos que vienen mal de antes

- `callistadoc.id` es texto y el consecutivo se calculaba con `MAX(id)`, que se queda en
  9. Desde ahí la fila del documento nuevo no se guardaba, y el documento quedó apuntando
  a la de otro: mostraba la versión, el responsable y el archivo ajenos. A AMS llega la
  fila que tenga **su** código. Si no hay, llega sin versión, fecha ni responsable, y su
  archivo se busca por nombre, que siempre fue el código.
- Hay documentos de procesos que ya no existen. Llegan sin proceso y en AMS se les asigna.
- Solo se guardaba la última versión: editar reemplazaba el archivo. El historial de
  versiones empieza en AMS.
- Una fecha `0000-00-00` llega vacía.

## Pantallas que reemplaza

| Aquí | En AMS |
|---|---|
| `meci-mapaprocesos` | Mapa de Procesos |
| `meci-gestiondocbusca`, `meci-gestiondoc`, `meci-gestiondocedita` | Documentos de Calidad |
| `meci-gestionmaestrosdoc`, `meci-gestionmaestrospro` | La misma, con «Ver por tipo» o «por proceso» |
| `meci-docenmejora`, `meci-docderogados` | La misma, con el filtro de estado |
| `meci-dochistorialcambios`, `meci-docmejoraspub` | Historial de Cambios |
| `meci-documentos*` | Tipos de Documento de Calidad |

## Verificación

Pruebas en `tests/Unit/Modules/Mipg/DocumentosCalidad`, incluida la llamada contra un
servidor real. Falta revisar las pantallas en el navegador.
