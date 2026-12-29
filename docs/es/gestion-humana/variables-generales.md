# Variables generales de nómina (Parametrización)

Parametrización > Nómina > Variables generales: los valores que el Gobierno fija
cada año (UVT, salario mínimo, auxilios y sus topes) y los terceros a los que se
pagan la ARL y los parafiscales. Hay una fila de `admfiscales` por vigencia.

| Pantalla | Ruta | Permiso |
|---|---|---|
| Buscar | `/parametrizacion/nomina/generales/buscar` | `r` |
| Crear | `/parametrizacion/nomina/generales/crear` | `w` |
| Ver y editar | `/parametrizacion/nomina/generales/ver/{id}` | `r`; `u` para guardar |

El año entre `<` y `>` lleva a la vigencia anterior y a la siguiente. Un id que no
existe abre la última.

## El botón Norma

Junto a cada valor, abre una ventana con el porqué, el artículo que lo dice y el
enlace a la página oficial, que se abre en otra pestaña. Muestra las normas de la
vigencia del formulario y las que rigen siempre. Si es un valor que cambia cada
año y falta la norma de ese, lo dice.

La pantalla no compara lo guardado con la norma ni avisa si difiere: el valor lo
decide la entidad.

### Agregar las normas de un año nuevo

En `modules/GestionHumana/Norma/ConceptoNorma.php`, que es la única fuente, se
agrega otra `Cita` con su vigencia a cada concepto que cambia, sin quitar la
anterior. Solo entran enlaces a páginas oficiales, y después de abrirlos y leer el
artículo: un enlace que responde puede llevar a un buscador y no a la norma.

Otra pantalla las usa pidiendo sus conceptos a `ConceptoNorma::catalogo()` y
poniendo `<norma-consulta>` (`assets/js/Components/norma_consulta.js`) junto al campo.

## Reglas

- Una fila por vigencia, de cuatro cifras. Crear propone el año siguiente.
- La UVT y el salario mínimo son mayores que cero; los demás valores pueden ir en
  cero. Ninguno es negativo y todos llevan dos decimales como máximo.
- Los seis terceros son obligatorios. Uno nuevo debe existir y estar activo. Uno que
  ya estaba no se revisa, para que un código antiguo no impida corregir otro valor.
- Crear y editar dejan auditoría: lo guardado, o lo que cambió como "antes →
  después". Guardar sin cambios no escribe nada.
- Las nóminas ya liquidadas no cambian.

## Lo que se conserva

- "Base del fondo de solidaridad" (`bfsol`) se guarda, pero el cálculo actual no la usa.

## Diferencias con la pantalla anterior

- Cada valor se guarda por el nombre de su campo; antes, por su posición en la lista.
- La búsqueda contaba mal los resultados desde la segunda página.
- La auditoría va a `auditoria`, con detalle; antes iba a `hum_auditoria`, sin él.
- Una vigencia nueva queda con estado `S`. Antes quedaba vacío, y
  `teso-pagonomina.php` solo lee las que tienen `S`.
- Cada acción revisa su propio permiso.
- Las flechas siguen el orden de los años y no el de creación.

## Dónde vive el código

- `modules/GestionHumana/VariablesGenerales/`: `VariablesGenerales`,
  `VariablesGeneralesRepository`, `VariablesGeneralesRecorder` e
  `InvalidVariablesGenerales`. `modules/GestionHumana/Norma/`: el catálogo.
- Controlador: `app/Http/Controllers/Parametrizacion/Nomina/GeneralesController.php`; lo
  común con los parámetros de Planeación, en `../PantallaParametroController.php`.
- Vistas: `Vistas/Parametrizacion/Nomina/Generales/`. JS:
  `assets/js/Parametrizacion/Nomina/variables_generales.js` y
  `assets/js/Parametrizacion/parametro_comun.js`.
- Pruebas: `tests/Unit/Modules/GestionHumana/`.

| Método | Ruta | Qué hace |
|---|---|---|
| POST | `…/generales/getDatosIniciales` | Las normas, para Crear |
| POST | `…/generales/getBuscar` | Una página de vigencias |
| POST | `…/generales/getDatos` | Una vigencia, sus vecinas y las normas |
| POST | `…/generales/terceros` | Los terceros de la ventana de búsqueda |
| POST | `…/generales/guardar` | Crea (`id` 0) o edita |

Las direcciones `/Parametrizacion/Nomina/Generales/save`, `getEdit` y `getSearch` se
quitaron: solo las usaba la pantalla anterior.
