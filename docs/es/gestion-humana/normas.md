# Normas de nómina (Parametrización)

Parametrización > Nómina > Normas de nómina: las normas que muestra el botón
**Norma** de las pantallas de nómina, como [Variables generales](variables-generales.md).
Están en `hum_normas`; cada entidad carga las suyas.

| Pantalla | Ruta | Permiso |
|---|---|---|
| Buscar | `/parametrizacion/nomina/normas/buscar` | `r` |
| Crear | `/parametrizacion/nomina/normas/crear` | `w` |
| Ver y editar | `/parametrizacion/nomina/normas/ver/{id}` | `r`; `u` para guardar, `d` para inactivar y reactivar |

La opción es nueva: cada rol necesita su permiso.

## Cargar la norma de un año nuevo

1. Abrir la página oficial y leer el artículo.
2. En Crear, escoger el concepto y escribir la vigencia, la norma, el artículo, qué
   dice y el enlace. El panel de la derecha muestra cómo queda.
3. Guardar. La norma ya se ve en el botón de ese concepto, en esa vigencia.

La del año anterior no se quita: es la que se ve al abrir ese año.

## Reglas

- El concepto sale de una lista fija, `ConceptoNorma`, porque cada uno va unido a un
  campo o a un cálculo. Uno nuevo se agrega en el código, con su porqué.
- Con vigencia, la norma se ve solo ese año; sin ella, siempre. El fondo de
  solidaridad, la ARL y los parafiscales no llevan vigencia.
- El enlace es de una página `.gov.co`, del SENA o de la ESAP
  (`Cita::OTROS_SITIOS`). El sistema no puede revisar qué dice la página.
- No se repite una norma activa con el mismo concepto, vigencia y artículo.
- No se borran: una inactiva deja de verse en el botón y se puede reactivar.
- Crear, editar, inactivar y reactivar dejan auditoría con lo guardado o lo que
  cambió. Guardar sin cambios no escribe nada.

## Las primeras normas

La migración `2026_12_29_000145_create_hum_normas` crea la tabla y carga las doce de
2026 y las permanentes, leídas en su página oficial. Si ya hay alguna, no agrega nada.

## Dónde vive el código

- `modules/GestionHumana/Norma/`: `ConceptoNorma`, `Cita`, `NormaRepository`
  (`catalogo()` es lo que lee el botón), `NormaRecorder` e `InvalidCita`.
- Controlador: `app/Http/Controllers/Parametrizacion/Nomina/NormasController.php`.
- Vistas: `Vistas/Parametrizacion/Nomina/Normas/`. JS:
  `assets/js/Parametrizacion/Nomina/normas.js`,
  `assets/js/Parametrizacion/parametro_comun.js` y el botón,
  `assets/js/Components/norma_consulta.js`.
- Pruebas: `tests/Unit/Modules/GestionHumana/Norma/`.

Para usar el botón en otra pantalla: su controlador pide los conceptos a
`NormaRepository::catalogo()` y la vista pone `<norma-consulta>` junto al campo.

| Método | Ruta | Qué hace |
|---|---|---|
| POST | `…/normas/getDatosIniciales` | Los conceptos |
| POST | `…/normas/getBuscar` | Una página de normas |
| POST | `…/normas/getDatos` | Una norma y sus vecinas |
| POST | `…/normas/guardar` | Crea (`id` 0) o edita |
| POST | `…/normas/cambiarEstado` | Inactiva o reactiva |
