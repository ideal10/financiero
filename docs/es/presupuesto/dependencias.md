# Dependencias (Parametrización)

Parametrización > Presupuesto > Dependencias: las dependencias del presupuesto de
cada vigencia (`pptoseccion_presupuestal`), dentro de una [sección
presupuestal](secciones-presupuestales.md) (`pptouniejecu`).

| Pantalla | Ruta | Permiso |
|---|---|---|
| Buscar | `/parametrizacion/presupuesto/dependencias/buscar` | `r` |
| Crear | `/parametrizacion/presupuesto/dependencias/crear` | `w` |
| Ver y editar | `/parametrizacion/presupuesto/dependencias/ver/{id}` | `r`; `u` para guardar |

Las rutas son las de antes. Un id que no existe abre la última dependencia.

## Reglas

- El código tiene una o dos letras o números, no se repite en la vigencia y no se
  cambia después de crear. "5" y "05" son el mismo código.
- El nombre es obligatorio, de hasta 50 caracteres, y se guarda en mayúsculas.
- La sección presupuestal debe existir y estar activa; la entidad AESGPRI es
  opcional. Al editar se revisan solo si cambian.
- La vigencia no se cambia si el código ya tiene movimientos en ella: presupuesto
  inicial, proyectos, adiciones, reducciones, traslados, CDP o RP.
- Inactivar una con movimientos se permite, con una advertencia.
- Crear y editar dejan auditoría con lo guardado o lo que cambió. Guardar sin
  cambios no escribe nada.

Diferencias con la pantalla anterior:

- El código se podía repetir en otra sección o si el otro estaba inactivo, y al
  editar no se revisaba. Los movimientos guardan solo el código, así que dos
  iguales en una vigencia no se podían distinguir. Las repetidas que ya existan se
  pueden seguir editando.
- El código de la sección pasaba a número: "05" se guardaba "5" y la dependencia
  no salía en la búsqueda.
- La búsqueda no mostraba las dependencias de una sección que ya no existe. Ahora
  busca en cualquier parte del nombre, y tiene filtro de estado.
- La auditoría iba a `ccpet_auditoria`, sin detalle; ahora va a `auditoria`.

## Cómo se deben leer desde otras pantallas

Hay una fila por código **y vigencia**, pero lo que usa la tabla guarda solo el
código. Unirla o listarla por código repite renglones y opciones desde que el mismo
código existe en dos vigencias.

- Una lista: `CatalogoDependencias::activas()` (o `activasPorCreacion()`), o `getSeccionesPresupuestales()` en
  lo legacy. Cada código sale una vez, con el nombre de la vigencia más reciente.
- Un JOIN: `CatalogoDependencias::UNA_POR_CODIGO` en lugar de la tabla. Prefiere la
  fila activa, pero no descarta las inactivas, para que un documento conserve el
  nombre.
- Lo que depende de la vigencia (crear rubros, banco de proyectos, reporte del
  presupuesto inicial) filtra por ella.

Corregidas en diciembre de 2026:

| Qué se repetía | Dónde |
|---|---|
| Renglones | Liquidaciones y recaudos de transferencias, ingresos internos, reversión de rubros, búsqueda de rubros de planeación y de proyectos, unión de centros de costo |
| Opciones de listas | CDP básico, solicitud de CDP, buscador de rubros, presupuesto inicial, selección de cuentas, retenciones y otros tributos, modificaciones, servicios públicos, contratos y funcionarios, transporte, consolidados legacy |
| Nombre equivocado | PDF y Excel de la inversión inicial, si el `id` de una dependencia era igual al código de otra |

Las consultas que agrupan por código o leen un solo nombre no repetían nada y
siguen igual.

## Dónde vive el código

- `modules/Presupuesto/Dependencias/`: `Dependencia`, `DependenciasRepository`,
  `FiltrosDependencias`, `CatalogoDependencias` e `InvalidDependencia`.
- Controlador: `app/Http/Controllers/Parametrizacion/Presupuesto/DependenciasController.php`.
- Vistas: `Vistas/Parametrizacion/Presupuesto/Dependencias/`. JS:
  `assets/js/Parametrizacion/Presupuesto/dependencias.js`.
- Pruebas: `tests/Unit/Modules/Presupuesto/Dependencias/`.

| Método | Ruta | Qué hace |
|---|---|---|
| POST | `…/dependencias/getDatosIniciales` | Secciones, entidades y vigencias |
| POST | `…/dependencias/getBuscar` | Una página de resultados |
| POST | `…/dependencias/getDatos` | Una dependencia, sus vecinas y sus movimientos |
| POST | `…/dependencias/guardar` | Crea (`id` 0) o edita |
