# Migrar una pantalla legacy a la interfaz nueva

El procedimiento para reemplazar una página legacy (`teso-*.php`, `cont-*.php`…)
por una pantalla de la interfaz nueva. La versión en inglés es
[../migrating-a-screen.md](../migrating-a-screen.md). Así se movieron los recaudos
por clasificar, las comparaciones contables y los libros oficiales; sus commits
(`feat(<módulo>): move … to the new interface`) son los ejemplos para leer.

> **Estado.** El esquema meta está conectado en parte: `modules/` y el router ya
> están, `App\<Modulo>` todavía no se ha movido ([Estado de adopción](arquitectura.md#estado-de-adopción)). Las
> pantallas mencionadas arriba se construyeron con el esquema anterior (`App\<Modulo>`
> más un controlador delgado, entonces en `Controladores/`); son ejemplos del *método* y se moverán
> al estándar. No copie su organización de carpetas.

El principio: **mismos resultados, mejor estructura, un pull request por familia
de pantallas**. Contabilidad debe ver las mismas filas, el mismo orden, los mismos
totales y los mismos comprobantes después del cambio; lo que cambia es quién es
dueño del código y cómo se prueba.

## 1. Entender la página legacy

- Lea la página y sus includes y archivos AJAX. Anote: las tablas que lee y
  escribe, sus filtros, su permiso (opción de menú), sus salidas (pantalla, PDF,
  Excel) y quién la enlaza (`grep -rn "nombre-pagina.php"`, entradas del menú).
- Anote cada rareza: orden sin `ORDER BY`, un semáforo que miente, exportaciones
  con campos ocultos, ramas inalcanzables. Decida cada una: **conservar** (por
  defecto), **corregir** (deliberado y por escrito) o **descartar** (inalcanzable).
- Busque en `docs/es/` una guía del área y lea [comprobantes.md](contabilidad/comprobantes.md)
  si escribe comprobantes.

## 2. Escribir el código de dominio en `modules/`

Siga la [guía de código nuevo](guia-codigo-nuevo.md) y la de [nombres e idioma](nombres-e-idioma.md): filtros, filas,
lector/escritor, generadores de PDF y Excel, una excepción `Invalid…`. Reproduzca
las consultas y reglas legacy, con las rarezas que decidió conservar. Escriba cada
rareza en el docblock de la clase.

Las escrituras de comprobantes pasan por `ComprobanteStore`; si la pantalla legacy
escribía distinto (sin cierre de periodo, descuadrado), la regla es *corregir al
escribir* y la diferencia va en la guía.

## 3. Probar

Pruebas que replican el namespace (`tests/Unit/Modules/<Modulo>/<Funcionalidad>/`) ([pruebas.md](pruebas.md)):
objetos de valor y cálculos sin base de datos; lectores y escritores contra una
base de datos desechable con las columnas de producción. Cada rareza conservada y
cada diferencia deliberada tiene una prueba que lleva su nombre.

## 4. Demostrar la equivalencia

Antes de que exista el controlador, compare lo viejo y lo nuevo con datos reales:

- Ejecute la consulta legacy y la clase nueva sobre **copias de inquilinos** (el
  commit que movió el reporte de recaudos por clasificar comparó 600 combinaciones
  de filtros en cinco copias) y compare filas, orden y totales.
- Para los escritores, reconstruya los documentos guardados (por ejemplo el
  comprobante de cada recaudo guardado) con el código nuevo y compare las líneas.
  Las diferencias deben tener explicación: ediciones posteriores de la pantalla
  legacy, falta de parametrización, etc.
- Ponga el resultado en el cuerpo del commit, con números simples.

## 5. Construir el cascarón

Solo registro y presentación; la lógica ya está en `modules/`.

- **Controlador**: `app/Http/Controllers/<Modulo>/<Pantalla>Controller.php`
  (`App\Http\Controllers\<Modulo>\…`), estilo Laravel: revisión de sesión y
  `$this->middleware('menu:<opción de menú>')` en el constructor,
  `requirePermission()` en cada método (`checkPermiso('r', '<opción de menú>')`; la
  variante JSON responde `{status: false, msg}`), dependencias inyectadas,
  `$this->validate()` sobre la entrada, clase de `Modules\` → responder. Sin SQL.
  **No** cree un archivo en `Modelos/`: es legacy.
- **Ruta**: `routes/<modulo>.php`, URL en kebab-case que refleja la ruta del menú,
  una ruta por página **y por endpoint al que envía Vue**
  (`Route::get('<url>', [XController::class, 'index'])`, `Route::post('<url>/ver/{consecutivo}', …)`;
  los valores son parámetros con nombre que la acción recibe por nombre).
- **Vista**: `Vistas/<Modulo>/…` (transitoria): `headerAdmin($data)` …
  `footerAdmin($data)`, directivas Vue, rótulos en español. El estado vacío y el de
  carga son obligatorios. Se muestra con `getView(..., manual: true)`.
- **Loading**: toda consulta al servidor muestra el loading "IDEAL 10". Las pantallas
  cuyo script está en una carpeta `Presupuesto/` lo tienen automático
  (`App\Html::showsLoading()`; `assets/js/utils/cargando.js` envuelve `fetch`): no se
  escribe código para eso y se usa `fetch`, no axios ni jQuery. Una pantalla nueva de
  otro módulo lo activa con `$data['cargando'] = true` en su controlador.
- **Vue**: `assets/js/<Modulo>/…` (transitorio): envía a la ruta, muestra los errores
  con `Swal`. Una pantalla Buscar usa la búsqueda compartida
  (`assets/js/utils/buscador.js`, `Vistas/Templates/Buscar/`, `App\Search`): vea
  "Search screens" en [CLAUDE.md](../../CLAUDE.md). Toda pantalla abre con la ficha
  `Vistas/Templates/identidad.php` ("Panels and fields"). Un formulario
  de creación o edición usa `assets/js/utils/cambios_sin_guardar.js`: un computed
  `hayCambios`, `protegerSalida()` en `mounted`, `confirmarDescartar()` antes de
  reemplazar el formulario en la misma página, `permitirSalida()` antes de
  redirigir después de guardar, y la etiqueta `<estado-formulario>`. Un PDF imprime
  el registro guardado, no la pantalla.

PDF y Excel: el controlador envía los encabezados y escribe en `php://output`; el
generador en `modules/` solo devuelve el objeto.

Encabezado del PDF: el número, la fecha y la vigencia van en el panel compartido, con borde y
sin fondo (`headerFields()` de `DocumentPdf`, o `App\Pdf\HeaderPanel`). Vea "PDF header panel"
en [CLAUDE.md](../../CLAUDE.md).

Firmas: revise si el documento está en el catálogo "Firmas pdf" (`adm_firma`). Si está,
imprima los firmantes que devuelve `getFirmaPdf()`; si no está, o nadie firma en esa
fecha, deje en blanco el recuadro de la firma (`signatures([])`). Un documento nuevo se registra
con una llave y se lee con `App\Pdf\DocumentSigners`. Vea "PDF signatures"
en [CLAUDE.md](../../CLAUDE.md).

`./sail php artisan make:feature` y `make:controller` generan las clases de los pasos 2
y 5 ([ADR 0001](adr/0001-estructura-de-modulos.md)); `make:controller --route=<url>`
también registra la ruta en `routes/<modulo>.php`.

## 6. Conectar el menú y eliminar la página legacy

1. Apunte la entrada del menú a la ruta nueva en
   `Librerias/services/Navegacion/Utiles/Variables.php` (y toda página legacy que
   enlace a la vieja, como el índice `teso-informes*.php`). Conserve la misma clave
   de permiso para que los roles sigan funcionando. Una entrada obsoleta se retira
   con `estado => 0`; la sincronización nunca borra filas. Su `orden` es el lugar
   en el proceso (liquidación, recaudo, reversión; solicitud, certificado), sin
   repetirse en la misma lista: con él se ordena y se numera el menú.
2. Elimine cada página reemplazada y los backends, modelos y scripts que solo
   ella usaba (`git rm`), después de comprobar con `grep -rn` que nada más los
   incluye ni enlaza. Apunte a la URL nueva las páginas legacy que enlazaban a
   ella. El historial de git es el registro de lo que hacía la pantalla legacy;
   la guía del paso 7 nombra los archivos eliminados.
   Las copias de la pantalla en otros módulos (páginas `cont-`, `ccp-`, …) no
   conservan un backend propio: llaman a los endpoints nuevos y envían su
   propia opción de menú, que el controlador acepta de una lista fija para
   permisos y auditoría. Ejemplo: Terceros
   ([tesoreria/terceros.md](tesoreria/terceros.md)).
3. Las páginas raíz retiradas antes de diciembre de 2026 con un docblock
   `RETIRED` (que reenviaban, respondían 410 o estaban muertas) se eliminaron el
   2026-12-20, salvo las pantallas bloqueadas de predial que el menú todavía
   abre en solo lectura (ver [impuesto-predial.md](impuesto-predial.md)); esas
   se van cuando se vayan sus opciones de menú. Una opción de menú sin llave que todavía abre una página
   eliminada la oculta una migración con `App\Navigation\RetiredOptions`, que
   pasa sus permisos a la opción que la reemplazó.

## 7. Documentar

Agregue `docs/es/<modulo>/<pantalla>.md` en español, en el mismo pull request. Use
[reporte-recaudos-por-clasificar.md](tesoreria/reporte-recaudos-por-clasificar.md) como
plantilla. Contiene:

1. Qué hace (filtros, columnas, salidas, permiso).
2. Las reglas, en tabla donde ayude.
3. Dónde vive el código (dominio, controlador, ruta, vista, Vue, pruebas).
4. Endpoints (método, entrada, salida).
5. Enlaces viejos: las páginas eliminadas y qué reemplaza a cada una.
6. Cómo se verificó la equivalencia y las rarezas conservadas a propósito, cada
   una con su prueba.
7. Diferencias con la pantalla legacy, si las hay, con su razón.

Enlace las guías relacionadas y actualice las de las pantallas vecinas si cambió
un enlace.

## 8. Commit y revisión

- Commits atómicos, Conventional Commits en inglés: el código de dominio con sus
  pruebas, luego el cascarón y el menú, luego la eliminación y la guía, o un commit por
  pantalla si es pequeña:
  `feat(treasury): move the unclassified collections report to the new interface`.
- El cuerpo dice qué se movió, qué quedó idéntico, cómo se verificó la
  equivalencia y qué difiere a propósito.
- El pull request lista lo que se verificó en el navegador. Los controladores, las
  vistas y Vue no los cubre la suite de PHPUnit; no diga que se probaron.

## Lista de verificación

- [ ] Rarezas legacy listadas; cada una conservada / corregida / descartada
- [ ] La lógica solo en `modules/`; nada en `modules/` lee superglobales ni envía salida
- [ ] Sentencias preparadas; HTML escapado; permiso en cada método del controlador
- [ ] Escrituras de comprobantes por `ComprobanteStore`
- [ ] Pruebas por clase y por rareza conservada; suite en verde
- [ ] Equivalencia comprobada en copias de inquilinos y escrita en el commit
- [ ] El menú apunta a la ruta nueva; páginas viejas y sus backends eliminados
- [ ] `docs/es/<modulo>/<pantalla>.md` agregada; guías relacionadas enlazadas
- [ ] Pint solo sobre las carpetas autocargadas (`composer lint`); commit convencional, en inglés, sin trailer de IA
