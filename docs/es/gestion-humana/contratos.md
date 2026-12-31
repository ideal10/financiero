# Contratos laborales

Gestión Humana > Procesos > Contratos laborales, en el [stylebook](../stylebook.md).

Es la única opción de contratos. Reemplaza el menú Contratos y sus otras dos opciones, Novedades de
contratos y Motivos de retiro; sus enlaces llevan a Buscar y cada rol conserva los permisos que tenía.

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

## Crear

Por pasos. Se puede ir y volver; el último muestra todo antes de guardar.

1. **Cargo y persona.** Al escoger el cargo se propone a quien lo ocupa. Debajo salen la dependencia,
   el nivel y el salario del año.
2. **Vinculación y pago.** La cuenta se escoge entre las que la persona tiene en Terceros; si solo
   tiene una, queda puesta.
3. **Presupuesto.** La sección es de la unidad y el centro de costo, de la sección. Con salarios de
   Funcionamiento lo demás también lo es, y Gastos de comercialización es para todo o para nada. El
   proyecto y la fuente se piden solo si los salarios son de Inversión. La forma de pago se propone
   al 100 % con la misma unidad, sección y centro; si se reparte, debe sumar 100 %.
4. **Seguridad social.** Los porcentajes salen de los parámetros de nómina y se pueden cambiar; la
   pensión de un pensionado se propone en 0. Una entidad sin fecha de afiliación queda con la de
   ingreso.
5. **Documento.** Solo si la vinculación tiene contrato de trabajo (trabajador oficial y aprendiz):
   jornada, obligaciones, cláusulas y el contrato firmado, un PDF de hasta 10 MB que se puede
   adjuntar después.
6. **Revisar y guardar.**

Se guarda completo o no se guarda nada. Una persona no puede tener dos contratos vigentes en el
mismo cargo; si el anterior está terminado, sí se le puede crear otro.

## Ver y editar

Las mismas partes, en pestañas, más el certificado. Se corrige todo, menos la **persona**; el
**cargo** se cambia con [su botón](#cambiar-de-cargo). Un contrato terminado solo se consulta, igual que para quien no tiene permiso de editar.

- En uno renovado, el tipo, las fechas, el periodo, la cuenta y el documento son los de su última
  renovación; allí se guardan. La cuenta se escribe también en el contrato.
- Si la cuenta guardada ya no está en Terceros, se conserva y lo dice.
- El presupuesto y la seguridad social agregan un renglón solo si cambiaron: el anterior queda.
- **Exportar PDF** sale solo si hay contrato de trabajo con su documento guardado. Muestra lo
  guardado; si hay cambios sin guardar, pregunta. Lo firman el representante legal y el trabajador.
- El firmado de un contrato y el de una renovación con el mismo número ya no se mezclan.

El texto propuesto del documento es el de la versión anterior y cita el Código Sustantivo del
Trabajo. A un trabajador oficial lo rigen otras normas (Decreto 1083 de 2015): la entidad debe
revisarlo y cambiarlo.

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
- Renovar un contrato conserva la vinculación y sigue la misma tabla. Uno por definir se clasifica
  primero.
- Por ahora no cambia ningún cálculo de la nómina.
- Si la base no tiene todavía la columna (se agrega al abrir la página de ingreso), Crear,
  Buscar y Ver piden cerrar la sesión y volver a entrar. No se guarda nada a medias.

## Certificado laboral

La pestaña **Certificado laboral** de Ver, y el botón **Certificado** de Buscar, expiden el
[certificado laboral](certificado-laboral.md).

## Cambiar de cargo

Botón de Ver, para un **ascenso**, un **traslado**, un **encargo** o el **fin del encargo**. Pide el
cargo nuevo, desde cuándo rige y el número y la fecha del acto administrativo. El contrato sigue
siendo el mismo, con su fecha de ingreso: la persona no pierde el tiempo que lleva.

- La fecha no puede ser futura, ni anterior o igual a la del cargo que tiene.
- Mientras hay un encargo, la ventana propone terminarlo. La persona vuelve al cargo que tenía, y el
  acto es opcional.
- No se puede pasar a un cargo que ya tiene en otro contrato vigente.
- En un **encargo** se responde si se le paga la diferencia salarial. Solo se paga si el titular no
  recibe ese sueldo: la norma está en la ventana.
- [Preliquidación](preliquidacion.md#sueldo-y-auxilios) reparte el mes: los días de cada cargo, con su salario.

## Renovar

Conserva la persona, el cargo y la fecha de ingreso. Se cambian el contrato de trabajo, las fechas,
el periodo de pago y la cuenta. Se puede repetir; antes había que retirar para renovar otra vez.

Preliquidación cuenta la renovación desde su fecha. Pago de empleados la toma desde que se guarda,
aunque empiece después: la ventana lo avisa para que se pague primero lo que falte.

## Retirar

Pide el motivo y la **fecha de retiro**, el último día que trabaja. El contrato queda terminado.

- La fecha no puede ser anterior al cargo que tiene. Con ella se liquidan sus
  [prestaciones](prestaciones.md#retiro), en Preliquidación.
- Se puede registrar antes de que la persona se vaya: hasta ese mes Preliquidación la trata como
  a los demás. Vacaciones, Incapacidades y Descuentos muestran al retirado durante un año,
  con fechas hasta su retiro.
- **Motivos**, en la misma ventana, los crea, corrige y elimina, con el permiso de crear, editar o
  eliminar. Solo se elimina el que no está en ningún retiro.

## Historial

Pestaña de Ver con los cargos que ha tenido, el contrato inicial, las renovaciones y los retiros.

- **La fecha de un retiro** se escribe o corrige aquí. Los anteriores no la tienen y no salen en
  Preliquidación hasta escribirla.
- **Deshacer** quita lo último: un cambio de cargo, una renovación o un retiro. El contrato vuelve a
  como estaba. No deja si una nómina posterior ya lo usó, y dice cuál.
- El cargo que tenía cada contrato al actualizar el sistema quedó desde su ingreso: de antes no se
  sabe otra cosa.

Los cambios, Deshacer y los motivos piden el permiso y dejan el detalle en Auditoría. Novedades solo
revisaba que hubiera sesión.

## Otras diferencias con la versión anterior

- Al editar un contrato, la fecha del fondo de cesantías se reemplazaba por la del día. Ahora
  se conserva. Las que ya se cambiaron no se corrigen solas: el valor anterior está en
  `hum_contratos_seguridad`, que guarda un renglón por cada edición.
- El filtro Tipo de contrato de Buscar no filtraba. Tampoco lo hacía en Desprendible de
  nómina, que usa la misma búsqueda.
- Un contrato fijo podía durar tres años, contados solo por el año. Ahora son dos, con la fecha
  completa, y lo revisa el servidor.
- El tipo, las fechas y la terminación se pueden corregir en Ver; antes eran de solo lectura.
- No se podía volver a contratar a una persona en el mismo cargo aunque su contrato estuviera
  terminado.
- Si el guardado fallaba a la mitad, quedaba un contrato sin presupuesto o sin seguridad social.
- El PDF se armaba con lo que enviaba el navegador; ahora, con lo guardado.
- La forma de pago podía sumar menos de 100 %.
- Un terminado se podía editar.
- Salen los requisitos del cargo: ningún cargo los tenía asignados. Siguen en la pantalla de cargos.
- Sale la renovación automática: ningún proceso la usaba.
- Crear y editar dejan detalle en Auditoría, en Administración como las demás opciones.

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
- Crear y Ver, en la misma carpeta: `ContratoForm` (lo que se envía, con `PresupuestoContrato`,
  `SeguridadSocial` y `DocumentoTrabajo`), `ContratoRecorder` (lo guarda en una transacción),
  `ContratoReader` (lo lee), `CatalogoContrato` (las listas y las búsquedas), `ArchivoContrato` (el
  firmado) y `ContratoImpreso` con `ContratoPdf`.
- `app/Http/Controllers/GestionHumana/Procesos/Contratos/ContratosLaborales/ContratosLaboralesController.php`,
  con `POST contratos-laborales/{opciones,datos,guardar,terceros,cargos,cuentas,proyectos,fuentes}` y
  `GET contratos-laborales/pdf/{id}`.
- `assets/js/GestionHumana/Procesos/Contratos/ContratosLaborales/`: `crear.js`, `ver.js`, `contrato.js`
  (los datos, lo que se propone y lo que falta) y `formulario/`, con una parte por archivo.
- Novedades, en la misma carpeta: `NovedadContratoRecorder` (cambiar de cargo, renovar, retirar,
  corregir la fecha y deshacer), `HistorialContrato` (lo que se muestra y si se puede deshacer),
  `CargoRepository`, `MotivoCargo` y `MotivoRetiroRepository`. Responden
  `POST contratos-laborales/{cambiar-cargo,renovar,retirar,fecha-retiro,deshacer,motivos,guardar-motivo,eliminar-motivo}`
  y las ventanas están en `novedades/`.
- `hum_contratos_cargos`: los cargos de cada contrato. La crea
  `2026_12_30_000175_create_hum_contratos_cargos`, que también agrega a `hum_contratos_novedades` la
  cuenta anterior y el último renglón de nómina que había, para saber si se puede deshacer.
- Pruebas: `tests/Unit/Modules/GestionHumana/Contrato/`. Las pantallas se revisaron en el
  navegador con una copia de los datos.
