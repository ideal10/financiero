# Contratos laborales

Gestión Humana > Procesos > Contratos > Contratos laborales. Esta guía cubre el tipo de
vinculación; lo demás de la pantalla sigue en su código anterior.

## Tipo de vinculación

Dice qué clase de servidor es la persona. De eso dependen sus prestaciones, que se
calcularán según el tipo.

| Tipo | Quién es | Norma |
|---|---|---|
| Empleado público | Lo nombra la entidad: carrera, provisional o libre nombramiento | Decreto 1333 de 1986, art. 292 |
| Trabajador oficial | Construye o sostiene obras públicas; también lo rige su convención | Decreto 1333 de 1986, arts. 292 y 293 |
| Elección popular | El alcalde | Constitución, arts. 125 y 314 |
| Pensionado | Recibe una mesada que paga la entidad | Ley 100 de 1993, art. 50 |
| Aprendiz | Tiene contrato de aprendizaje | Ley 2466 de 2025, art. 21 |

El botón **Norma** de las tres pantallas abre los enlaces ([normas.md](normas.md)).

No es la **Vinculación** de la pestaña Presupuesto (Temporal o Permanente), que se guarda en
`hum_contratos_ptto` y sigue igual.

## Clasificar los contratos que ya existen

La migración los deja **por definir**: solo la entidad sabe qué es cada uno, y el nombre del
cargo no basta. En Buscar:

1. El aviso dice cuántos contratos activos faltan. **Ver los que faltan** los muestra.
2. Se escoge el tipo en la columna Tipo de vinculación. Se guarda al escogerlo.

## Reglas

- Al crear un contrato el tipo es obligatorio. Al editar uno anterior puede seguir por
  definir, para no impedir otros cambios.
- Un contrato de aprendizaje solo puede ser de un aprendiz. Al revés no se exige: un
  aprendiz pudo quedar guardado con otro tipo de contrato.
- Una renovación conserva el tipo del contrato.
- Por ahora no cambia ningún cálculo de la nómina.
- Si la base no tiene todavía la columna (se agrega al abrir la página de ingreso), Crear,
  Buscar y Ver piden cerrar la sesión y volver a entrar. No se guarda nada a medias.

## Otras diferencias con la versión anterior

- Al editar un contrato, la fecha del fondo de cesantías se reemplazaba por la del día. Ahora
  se conserva. Las que ya se cambiaron no se corrigen solas: el valor anterior está en
  `hum_contratos_seguridad`, que guarda un renglón por cada edición.
- El filtro Tipo de contrato de Buscar no filtraba. Tampoco lo hacía en Desprendible de
  nómina, que usa la misma búsqueda.
- Crear y editar dejan detalle en Auditoría.

## Dónde vive el código

- `modules/GestionHumana/Contrato/`: `TipoVinculacion` (la lista y sus reglas) y
  `ContratoRepository` (guardar, contar los que faltan y la auditoría).
- `hum_contratos.tipo_vinculacion`: vacío es por definir. La crea
  `2026_12_30_000160_add_tipo_vinculacion_hum_contratos`.
- `app/Http/Controllers/GestionHumana/Procesos/Contratos/ContratosLaborales/ContratosLaboralesController.php`
  (`saveVinculacion` guarda desde Buscar), `assets/js/GestionHumana/Procesos/Contratos/contratos.js`
  (Vue 3) y `Vistas/GestionHumana/Procesos/Contratos/ContratosLaborales/`.
- Pruebas: `tests/Unit/Modules/GestionHumana/Contrato/`. Las pantallas se revisaron en el
  navegador con una copia de los datos.
