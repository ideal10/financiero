# Contratos laborales

Gestión Humana > Procesos > Contratos > Contratos laborales. Buscar está en el
[stylebook](../stylebook.md); Crear y Ver siguen en su código anterior.

## Buscar

- **Número exacto**, texto (nombre, documento o cargo, en cualquier orden y sin tildes), vinculación,
  contrato de trabajo, cargo y fecha de ingreso. El texto no mira las fechas y el número exacto no
  mira ningún otro filtro.
- **Estados** con cuántos hay en cada uno. Doble clic abre el contrato.
- **Avisos**, arriba, con cuántos hay en total. Un clic los muestra y otro quita el filtro:
  - *Por clasificar*: activos o renovados sin tipo de vinculación.
  - *Terminados sin fecha de retiro*: no salen en Preliquidación hasta escribirla.
  - *Vencidos o por vencer en 30 días*: vigentes con fecha de terminación. Uno indefinido no vence.
- **Terminación** es la fecha pactada o, si ya terminó, la de retiro.
- **Excel** con todos los que encuentran los filtros, no solo la página.

Un contrato renovado sale con el cargo, el tipo, la terminación y el periodo de su última
renovación. El salario es el de este año para ese cargo.

Diferencias con la pantalla anterior:

- El ingreso es el del contrato inicial; antes un renovado mostraba el de la renovación.
- Uno terminado que se había renovado sale con el cargo de la renovación, que es el último que
  tuvo; antes salía con el inicial.
- Salen de la pantalla Renovación automática, que ningún proceso usa, y las letras del
  presupuesto (Vinculación, Salarios, Otros pagos y Parafiscales), que están en Ver. El periodo
  de pago pasa al Excel.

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

El botón **Norma** de Crear y Ver, **Tipos de vinculación** en Buscar, abre los enlaces ([normas.md](normas.md)).

No es la **Vinculación** de la pestaña Presupuesto (Temporal o Permanente), que se guarda en
`hum_contratos_ptto` y sigue igual.

## Tipo de contrato

La vinculación se escoge primero. El tipo de contrato se habilita solo si hay algo que escoger:

| Tipo de vinculación | Tipo de contrato | Fecha de terminación |
|---|---|---|
| Trabajador oficial | Se escoge: indefinido o fijo | Obligatoria si es fijo, hasta 2 años |
| Aprendiz | Aprendizaje, puesto por el sistema | Obligatoria, hasta 3 años |
| Empleado público, elección popular, pensionado | No aplica | Opcional: el periodo del alcalde, un nombramiento temporal |
| Por definir | El que tenga, sin poder cambiarlo | La que tenga |

Un empleado público tiene nombramiento, no contrato de trabajo (Decreto 1848 de 1969, art. 1).
La duración del contrato de un trabajador oficial está en el Decreto 1083 de 2015, arts.
2.2.30.6.2, 2.2.30.6.4 y 2.2.30.6.7: el fijo no pasa de dos años y el indefinido se entiende por
seis meses, prorrogables. El plazo de seis meses solo se informa; no genera avisos.

## Clasificar los contratos que ya existen

La migración los deja **por definir**: solo la entidad sabe qué es cada uno, y el nombre del
cargo no basta. En Buscar:

1. El aviso **Por clasificar** dice cuántos faltan; un clic los muestra.
2. Se escoge el tipo en la columna Vinculación. Se guarda al escogerlo.
3. Si pasa a aprendiz o a trabajador oficial a término fijo y le falta la fecha de terminación,
   hay que abrir el contrato y escribirla.

## Reglas

- Al crear un contrato el tipo es obligatorio. Al editar uno anterior puede seguir por
  definir, para no impedir otros cambios.
- Si la vinculación no tiene contrato de trabajo, el tipo que estaba guardado no se borra: se
  muestra "No aplica" y el filtro Contrato de trabajo no lo cuenta. La excepción es el aprendizaje,
  que sí se quita: al aprobar la nómina define la cuenta del sueldo.
- Renovar un contrato (Novedades de contratos) conserva la vinculación y sigue la misma tabla.
  Un contrato por definir se renueva como antes.
- El tipo y la terminación de un contrato renovado son los de la renovación: en Ver no se cambian.
- **Descargar contrato** avisa que no hay contrato si la vinculación no lo tiene.
- Por ahora no cambia ningún cálculo de la nómina.
- Si la base no tiene todavía la columna (se agrega al abrir la página de ingreso), Crear,
  Buscar y Ver piden cerrar la sesión y volver a entrar. No se guarda nada a medias.

## Certificado laboral

La pestaña **Certificado laboral** de Ver, y el botón **Certificado** de Buscar, expiden el
[certificado laboral](certificado-laboral.md).

## Retirar

Gestión Humana > Procesos > Contratos > Novedades de contratos, novedad **Retirar**. Pide la
**fecha de retiro**, el último día que trabajó, además del contrato y el motivo.

- Es obligatoria y no puede ser anterior al ingreso. Con ella se liquidan sus
  [prestaciones](prestaciones.md#retiro).
- Los retiros anteriores no la tienen y no salen en Preliquidación. Se les puede escribir en Ver,
  donde también se corrige.
- Se puede registrar antes de que la persona se vaya: hasta ese mes Preliquidación la trata como
  a los demás. Vacaciones, Incapacidades y Descuentos no muestran contratos terminados, así que
  esas novedades se registran antes del retiro.
- Buscar muestra la fecha. Crear y corregir un retiro dejan detalle en Auditoría.

## Otras diferencias con la versión anterior

- Al editar un contrato, la fecha del fondo de cesantías se reemplazaba por la del día. Ahora
  se conserva. Las que ya se cambiaron no se corrigen solas: el valor anterior está en
  `hum_contratos_seguridad`, que guarda un renglón por cada edición.
- El filtro Tipo de contrato de Buscar no filtraba. Tampoco lo hacía en Desprendible de
  nómina, que usa la misma búsqueda.
- Un contrato fijo podía durar tres años, contados solo por el año. Ahora son dos, con la fecha
  completa, y lo revisa el servidor.
- El tipo de contrato y la fecha de terminación se pueden corregir en Ver; antes eran de solo
  lectura.
- Crear y editar dejan detalle en Auditoría.

## Dónde vive el código

- `modules/GestionHumana/Contrato/`: `TipoVinculacion` (la lista y qué contrato admite cada una),
  `TipoContrato`, `DuracionContrato` (el tipo y la terminación que corresponden), `RetiroRepository`
  (la fecha de retiro, en `hum_contratos_novedades.fecha_retiro`) y
  `ContratoRepository` (guardar y la auditoría).
- Buscar, en la misma carpeta: `ContratoSearch` (los filtros), `ContratoFinder` (los encuentra),
  `ContratoEncontrado` (uno, con sus fechas y avisos), `AvisoContrato` y `ContratosSpreadsheet` (el Excel).
  La pantalla es `assets/js/GestionHumana/Procesos/Contratos/ContratosLaborales/buscar.js`; responde a
  `contratos-laborales/{busqueda,excel,vinculacion}`.
- `hum_contratos.tipo_vinculacion`: vacío es por definir. La crea
  `2026_12_30_000160_add_tipo_vinculacion_hum_contratos`.
- `app/Http/Controllers/GestionHumana/Procesos/Contratos/ContratosLaborales/ContratosLaboralesController.php`
  y `assets/js/GestionHumana/Procesos/Contratos/contratos.js` (Vue 3, Crear y Ver), `_vinculacion.php` (los campos comunes de Crear y Ver) y `Vistas/GestionHumana/Procesos/Contratos/ContratosLaborales/`.
- Pruebas: `tests/Unit/Modules/GestionHumana/Contrato/`. Las pantallas se revisaron en el
  navegador con una copia de los datos.
