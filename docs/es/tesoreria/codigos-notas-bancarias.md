# Notas bancarias: los códigos

Tesorería › Recursos › Notas Bancarias. Son los códigos de lo que el banco cobra
(GMF, comisiones, IVA) o abona (intereses, reintegros). Con ellos se hacen las
[Notas DB y CR Bancos](notas-bancarias.md): el código dice con qué concepto se
contabiliza el movimiento y, si es un ingreso, a qué rubro va.

Estaba en Parametrización › Tesorería. Reemplaza
`teso-notasBancarias{Buscar,Crear,Editar,Excel}.php` con
`tesoreria/notas_bancarias/`, y las más viejas `teso-buscagastosbancarios.php`,
`teso-gastosbancarios.php` y `teso-editagastosbancarios.php`, que hacían lo mismo
desde una opción inactiva. Todas se eliminaron.

## Qué hace

| Pantalla | URL | Permiso |
|---|---|---|
| Buscar | `tesoreria/recursos/notas-bancarias/buscar` | `r` |
| Crear | `tesoreria/recursos/notas-bancarias/crear` | `w` |
| Ver | `tesoreria/recursos/notas-bancarias/ver/{codigo}` | `r` |
| Editar | `tesoreria/recursos/notas-bancarias/editar/{codigo}` | `u` (sin él, abre Ver) |

- **Buscar**: todos los códigos con su cuenta contable, su rubro, en cuántas notas
  están y qué les falta. Se filtra por texto, situación y anomalía; el Excel saca
  lo que se ve. Desde aquí se activan y desactivan.
- **Crear y Editar**: si el banco lo cobra o lo abona, el nombre, el concepto
  contable, desde qué año rige y, para un ingreso, si entra al presupuesto y a qué
  rubro. Al lado se ven las cuentas del concepto, con el enlace para corregirlo en
  otra pestaña.
- **Ver**: lo que rige hoy, los centros de costo donde no se puede usar, las notas
  de cada año y la configuración de cada año.

### Desde las notas

En Notas DB y CR Bancos, quien tiene lectura en esta opción ve el botón
**Parametrizar**, que abre el código en otra pestaña sin perder la nota: junto al
gasto o ingreso escogido, en los que no se pueden escoger porque no tienen cuenta en
el centro de costo, en el aviso de los que no afectan el presupuesto y en cada
movimiento de Ver. Al volver a la nota se leen otra vez las cuentas y el rubro.

## Reglas

| Regla | Dónde |
|---|---|
| La configuración es una fila por año de `tesogastosbancarios_det` (módulo 4, GB). Rige la del año de la nota o la anterior más cercana; si todas son posteriores, la más reciente | `NotaBancariaCatalog::settings()`, la misma que usa la nota |
| Guardar reemplaza la fila del año escogido y no toca las demás. Si nada cambia frente a lo que ya regía ese año, no se agrega fila | `CodigoNotaRecorder` |
| Se puede empezar a regir en el año anterior, el actual o el siguiente | `CodigoNotaForm::years()` |
| Un gasto no lleva rubro. Un ingreso que entra al presupuesto lleva rubro, fuente y, si la cuenta la pide, clasificadora | `CodigoNotaForm`, `CodigoNotaCatalog::validate()` |
| El rubro debe ser de la dependencia 16, medio CSF y vigencia del gasto 1, porque la nota siempre registra el ingreso así (`LineaNotaBancaria`) | `buscador_rubro.js` |
| El código es el mayor más uno, con dos cifras, y no pasa de 99: `pptonotasbanppto.condigo` solo guarda dos | `CodigoNotaRepository::nextCode()` |
| No cambia de gasto a ingreso el que ya está en alguna nota, porque cambiaría lo que dicen las guardadas | `CodigoNotaRecorder::update()` |
| No se repite el nombre de otro código | `CodigoNotaRecorder` |
| Uno inactivo no se ofrece en las notas nuevas; las guardadas no cambian | `NotaBancariaCatalog` |

**Lo que avisa** (`CodigoNotaParametrizacion`). Errores: sin concepto; concepto que
no existe o sin cuenta contable; rubro no habilitado, sin fuente o sin
clasificadora; fuente que no existe; gasto con rubro de ingresos. Por revisar: un
ingreso que no entra al presupuesto, y uno que entra con una cuenta contable de
pasivo, gasto o costo.

**Auditoría** (función "Códigos de notas bancarias"): al crear, todos los datos; al
editar, activar o desactivar, solo lo que cambió, antes → después.

## Dónde vive el código

- Dominio: `modules/Tesoreria/CodigoNotaBancaria/`.
- Controlador: `app/Http/Controllers/Tesoreria/Recursos/CodigosNotasBancariasController.php`.
- Rutas: `routes/tesoreria.php`.
- Pantallas: `assets/js/Tesoreria/Recursos/CodigosNotasBancarias/` (ver "Con el
  stylebook"). La página es `Vistas/Templates/stylebook.php`.
- Menú: la opción conserva su llave (`opciones.legacy.495`) y con ella los permisos;
  la migración `…000140_move_notas_bancarias_option` elimina la copia inactiva y las
  filas sin llave que abrían las páginas viejas.
- Pruebas: `tests/Unit/Modules/Tesoreria/CodigoNotaBancaria/`.

## Con el stylebook

Las cuatro pantallas usan la librería común ([docs/es/stylebook.md](../stylebook.md)).
Cambió la presentación; las reglas, los permisos y los endpoints son los mismos.

| Archivo | Qué tiene |
|---|---|
| `buscar.js` | Buscar. Los filtros son los de `listado_parametrizacion.js`, que usan las demás listas |
| `formulario.js` | Crear y Editar |
| `linea.js` | Lo que se llena y lo que falta para guardar, sin pantalla |
| `buscador_rubro.js` | El rubro de ingresos y la cuenta clasificadora |
| `ver.js` | Ver |
| `conceptos_contables.js` | El panel con las cuentas del concepto |
| `codigo.js` | La ficha con las flechas, los avisos y activar o desactivar |

Qué cambió para quien la usa:

- En Buscar, el estado se cambia con un clic sobre él (pregunta antes). Ver se abre con
  doble clic o Enter y ya no tiene botón; Editar sigue en la fila. **Buscar** vuelve a leer
  la lista y **Limpiar** quita los filtros.
- La ficha muestra el número sin el cero (4) y deja escribir otro; el código completo
  va con el nombre (04 - …). Si el código escrito no existe, avisa y no sale de la página.
- El concepto contable se puede buscar por palabras.
- Un rubro que no sirve para las notas se avisa con la ventana ya cerrada. **Limpiar
  filtros** no borra el texto escrito.
- Al guardar, el mensaje espera a que se acepte antes de abrir Ver.

## Endpoints

Todos bajo `tesoreria/recursos/notas-bancarias/`, por POST:

| Ruta | Entrada | Salida |
|---|---|---|
| `busqueda` | — | todos los códigos con sus anomalías |
| `datos-iniciales` | — | conceptos, años, código siguiente y dónde se administran los conceptos |
| `datos` | `codigo` | el código, su historia, su uso, sus vecinos y lo que está mal |
| `concepto` | `tipo` (GB), `codigo` | las cuentas del concepto |
| `rubros`, `cuenta`, `fuente`, `clasificadoras` | los del buscador de rubros | resultados |
| `guardar` | `nombre`, `tipo`, `vigencia`, `concepto`, `presupuesto`, `cuenta`, `fuente`, `clasificadora` | `codigo` |
| `actualizar` | `codigo` y lo mismo | mensaje |
| `estado` | `codigo`, `estado` (S o N) | mensaje |
| `excel` | `texto`, `situacion`, `anomalia` | `codigos_notas_bancarias.xlsx` |

## Equivalencia y diferencias

Los 20 códigos de la base `financiero` se leen con la misma regla de la nota. Las
tablas no cambian. Cambió a propósito:

- Cada acción pide su permiso. Las páginas viejas solo revisaban que hubiera sesión
  y armaban el SQL con lo que llegaba del navegador.
- El servidor revisa cada valor contra su catálogo, y todo se guarda en una
  transacción con su auditoría. Antes no había ninguna de las tres.
- El año se escoge; antes era la vigencia del usuario, sin decirlo.
- Un ingreso puede no entrar al presupuesto (dinero de terceros); antes el rubro
  era obligatorio.
- Un código que pasa de ingreso a gasto pierde el rubro. Antes lo conservaba, y la
  nota lo habría sumado al recaudo.
- Se puede escoger CUIN, y ya no falla al guardar un bien transportable.
- El siguiente código después del 09 se calcula bien.

Se probó en el navegador con lecturas reales y el guardado simulado. Falta guardar
en la aplicación.
