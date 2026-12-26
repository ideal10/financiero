# RP básico

Esta guía describe la pantalla **Presupuesto › Registro presupuestal › Básico**:
qué hace, dónde vive su código, cómo se verificó contra la página legacy que
reemplaza (`ccp-rpbasico.php`, su `vue/presupuesto_ccp/ccp-rpbasico.js` y el
backend `vue/presupuesto_ccp/ccp-rppbasico.php`) y qué comportamientos de esa
página se conservan a propósito.

Un RP hecho aquí deja en `ccpetrp`, `ccpetrp_detalle`, `ccpetrp_banco`,
`ccp_registro_contrato`, `hum_nom_cdp_rp` y las dos auditorías las mismas filas
que dejaba el legacy. Las excepciones son las correcciones de
[Diferencias deliberadas](#diferencias-deliberadas), cada una con su prueba. El
saldo del RP se calcula exactamente igual que antes (ver
[Cómo se verificó](#cómo-se-verificó-contra-la-página-legacy)).

## Qué hace

Ruta: `/presupuesto/procesos/registro-presupuestal/basico/crear`, desde el
menú **Registro presupuestal › Básico**. El tipo de movimiento se escoge en tres
tarjetas y cambia el formulario; se ofrecen a todos los usuarios, como antes. A la
derecha, el **Resumen** muestra el valor, lo que queda en el CDP o en el RP y una
lista de lo que falta para guardar.

**La fecha** tiene **Ayer** y **Hoy** a un clic, y al lado se lee en palabras con los
límites que la pantalla conoce (`assets/js/Components/elegir_fecha.js`), también en
Ver cuando se puede editar. Presupuesto no revisa el periodo cerrado del usuario, así
que no dice si está abierto. **Se admite fecha desde…** muestra la del último
RP del año no anulado ni reversado, si la entidad restringe las fechas: es la misma
regla del guardado (`FechaMinimaRp`).

- **201 · Crear documento movimiento.** De dónde sale el CDP depende de
  `configbasica.version`:
  - **versión 2 (registro de contrato, el caso de Cubarral):** con un clic
    en **Contrato registrado** se escoge un contrato registrado; trae el CDP, el
    número de contrato, el tercero y su cuenta bancaria (si es del tercero).
    La pantalla muestra el **valor del contrato registrado** y cuánto se aparta
    el RP de él. Si son diferentes, al guardar sale una alerta con los dos
    valores: el usuario tiene que marcar que la leyó y desea continuar;
  - **otra versión (CDP directo):** con **Buscar** se escoge un CDP con
    saldo, o se escribe su número.

  La pantalla muestra la fecha y quién solicita el CDP, su objeto (editable) y
  sus cuentas con el **saldo en la fecha del RP**. El valor de cada cuenta
  empieza en todo su saldo y se puede bajar; **Registrar todo el saldo** y **Poner en
  cero** cambian todas a la vez. Si después se cambia la fecha, los
  saldos se recalculan y el valor escrito en cada cuenta (con su reparto de CPC)
  y el objeto se conservan mientras el nuevo saldo alcance; si no alcanza, la
  cuenta vuelve a su saldo y la pantalla avisa cuáles se ajustaron. Se escoge el tercero (un clic
  abre el buscador: palabras en cualquier orden, por persona natural o jurídica;
  Enter escoge el del documento exacto) y su cuenta bancaria. Si el tercero tiene comisiones (viáticos)
  sin legalizar, la pantalla avisa pero deja guardar, como antes. Si una cuenta
  del CDP no tiene CPC y su cuenta CCPET lo exige, **Agregar CPC** reparte su
  valor entre códigos CPC; cada código queda como una línea del RP. Cuando el CDP
  tiene nómina aprobada, sus datos lo dicen: el RP queda ligado a ella.
- **401 · Reversar documento total.** Se escoge la fecha y el RP (se escribe
  o se busca entre los del año con saldo). Se reversa todo el saldo de cada cuenta.
- **402 · Reversar documento parcial.** Igual, pero el valor a reversar de cada
  cuenta se escribe. Cambiar la fecha dentro del mismo año conserva el RP y los
  valores escritos que quepan en el saldo; cambiarla a otro año limpia la
  reversión.

Al guardar se abre el RP en `/presupuesto/procesos/registro-presupuestal/ver/<rp>?vigencia=<año>`
(ver [rp-ver.md](rp-ver.md)).

**Permisos:** la opción del menú es `presupuesto/procesos/registro-presupuestal/menu`,
la misma de la página legacy. Para abrir la pantalla y guardar se necesita `w`,
como antes; las consultas piden `r`.

## Reglas

**Crear** (`RpBasicoRecorder::create()`), en una sola transacción:

- el año de la fecha es la vigencia del RP y del CDP;
- con `configbasica.restriccion_fechas = 'S'`, la fecha no puede ser anterior
  al último RP 201 del año que no esté anulado (`N`) ni reversado (`R`);
- el CDP tiene que ser un 201 del año que no esté en estado `C`;
- el tercero tiene que existir y la cuenta bancaria tiene que ser suya;
- el registro de contrato, si viene, tiene que existir y no estar anulado.
  Puede ser de otro CDP o de otro año, y el número de contrato se puede
  repetir: una adición a un contrato trae su propio CDP, y un contrato con
  vigencias futuras se registró en un año anterior;
- si el RP viene de un registro de contrato y su valor no es el del registro, solo
  se guarda con la diferencia aceptada; si el valor del registro cambió después de
  escogerlo, hay que volver a escogerlo. El consecutivo del registro empieza de
  nuevo cada año: se compara con el del año del RP y, si no hay, con el más reciente;
- las cuentas se leen del CDP en el servidor. El valor de cada una no puede
  pasar de su saldo en el CDP a la fecha del RP (`SaldoCdpQuery`, el mismo del
  CDP básico);
- una cuenta sin CPC cuya cuenta CCPET lo exige (salvo `2.1.1.01.01.001.10`)
  necesita el reparto: códigos de la familia de la cuenta (el primer dígito del
  CPC es el último de la cuenta), que existan y que sumen el valor de la cuenta;
- el total tiene que ser mayor que cero;
- el número es el mayor `consvigencia` 201 del año más uno. Se toma con las
  filas bloqueadas como primer paso del guardado: si dos usuarios guardan a la
  vez, el segundo espera al primero y valida la fecha y el saldo del CDP con
  ese RP ya guardado.

| Tabla | Qué se escribe |
|---|---|
| `ccpetrp` | la cabecera 201, estado `S`, con valor y saldo igual al total; el contrato cortado a 10 caracteres |
| `ccpetrp_detalle` | una línea por cuenta con valor (o por CPC del reparto), en el orden del CDP (cuenta descendente), copiando todos los clasificadores de la línea del CDP: tipo de gasto, sección, medio de pago, vigencia del gasto, proyecto, indicador, fuente, DIVIPOLA, CHIP, área, detalle sectorial y meta |
| `ccpetrp_banco` | la cuenta bancaria del tercero |
| `ccp_registro_contrato` | el registro de contrato pasa a estado `A` |
| `hum_nom_cdp_rp` | si el CDP tiene nómina, sus filas apuntan al RP nuevo |
| `ccpet_auditoria` (función `Rp`), `auditoria` | "Crear" del RP y, si se aceptó una diferencia con el contrato, otra entrada: "Aceptar diferencia con el contrato" en la primera y la función "Registro presupuestal - diferencia con el contrato aceptada" en la segunda, con el registro, los dos valores, la diferencia y la decisión |

**Reversar** (`RpBasicoRecorder::reverse()`):

- el RP tiene que ser un 201 del año con saldo;
- la fecha no puede ser anterior a la del RP;
- 401 toma todo el saldo de cada línea (un saldo negativo cuenta como 0); 402
  toma lo escrito, que no puede ser negativo ni pasar del saldo de la línea;
- el total tiene que ser mayor que cero;
- todas las filas del RP en `ccpetrp` pasan a estado `R`, también la 201 y
  también en una reversión parcial;
- la cabecera de la reversión (valor y saldo 0) se escribe solo la primera vez;
  una reversión parcial posterior agrega líneas bajo esa cabecera;
- cada línea copia los clasificadores de la línea del RP que reversa;
- si el CDP del RP estaba completo (`C`) y queda con saldo, su fila 201 vuelve
  a activo (`S`), como en el hotfix de master (la página legacy lo dejaba en
  `C` y el CDP ya no se ofrecía para otro RP);
- se escriben las dos auditorías ("Reversar").

**Saldo del RP** (`SaldoRpQuery`, el de `generaSaldoRPccpet()` y
`generaSaldoRPxcuentaccpet()` de `validaciones.inc`): lo registrado (201) menos
las órdenes de pago (`tesoordenpago` 201) y la nómina (`hum_nom_cdp_rp`), más
las órdenes de pago reversadas, menos las reversiones del RP, todo con fecha
dentro de la vigencia.

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Presupuesto/Rp/`: `RpBasicoQuery` (lo que lee la pantalla), `RpBasico` y `RpBasicoLine` (el formulario), `ReversionRp`, `RpBasicoRecorder` (crear y reversar), `SaldoRpQuery`, `LineaRp`, `ComisionesPorLegalizarQuery`, `InvalidRpBasico`. Reutiliza `SaldoCdpQuery`, `CdpBasicoCatalog` y `AuditoriaCdpLog` (con la función `Rp`) de `Modules\Presupuesto\Cdp`, y `TerceroSearch` de `Modules\Contabilidad` |
| Controlador | `app/Http/Controllers/Presupuesto/Procesos/RegistroPresupuestal/RpBasicoController.php` |
| Rutas | `routes/presupuesto.php`, bajo `presupuesto/procesos/registro-presupuestal/basico/` |
| Vista | `Vistas/Presupuesto/Procesos/RegistroPresupuestal/Basico/crear.php` |
| Vue | `assets/js/Presupuesto/Procesos/RegistroPresupuestal/rp_basico.js` |
| Pruebas | `tests/Unit/Modules/Presupuesto/Rp/` (`SaldoRpQueryTest`, `RpBasicoRecorderTest`, `RpBasicoQueryTest`, `ComisionesPorLegalizarQueryTest`, `RpBasicoTest`) |

## Endpoints

`POST` a `/presupuesto/procesos/registro-presupuestal/basico/<ruta>`. Guardar y
reversar piden el permiso `w`; el resto, `r`. Las fechas van en d/m/Y.

| Ruta | Recibe | Responde |
|---|---|---|
| `datos-iniciales` | `fiscal_year` | tipos de movimiento, origen (`contract` o `cdp`) y el próximo número |
| `cdps` | `date`, `keyword` | CDP del año con saldo en la fecha |
| `cdp` | `date`, `cdp` | el CDP con sus líneas, el saldo de cada una, su clasificador CPC si no tiene CPC, y si tiene nómina |
| `contratos` | `date` | contratos registrados que pueden originar el RP |
| `terceros` | `keyword`, `person` | terceros activos por documento o nombre, y el total |
| `tercero` | `document` | nombre, cuentas bancarias y si tiene comisiones por legalizar |
| `cpc` | `account`, `keyword` | códigos CPC de la familia de la cuenta |
| `rps` | `date` | RP del año con saldo |
| `rp` | `date`, `rp` | el RP con sus líneas y el saldo de cada una |
| `guardar` | `date`, `cdp`, `contract`, `third_party`, `bank_account`, `purpose`, `contract_registration`, `contract_value` (el valor del registro que vio el usuario), `difference_accepted` (`1` si aceptó la diferencia), `lines` (JSON `{id línea CDP: {value, cpcs: {código: valor}}}`) | número del RP |
| `reversar` | `movement_type` (401/402), `date`, `rp`, `description`, `values` (JSON `{id línea RP: valor}`, solo 402) | número del RP |

## Enlaces viejos

- `ccp-rpbasico.php`, que redirigía a la pantalla nueva, y `ccp-buscarrp.php`
  se eliminaron el 2026-12-20. Los enlaces de ver RP abren la pantalla nueva.
- `vue/presupuesto_ccp/ccp-rpbasico.js` (RETIRED) ya no lo carga nadie.
- `vue/presupuesto_ccp/ccp-rppbasico.php` (RETIRED) responde 410: sus otros
  clientes, el CDP básico y el CDP desde solicitud, ya se habían migrado.
- `presupuesto_ccpet/solicitudcdp/ccp-solicitudcdp.php` (RETIRED) responde 410:
  el RP básico era el último que llamaba su acción `tieneCpc`.

## Cómo se verificó contra la página legacy

Las pruebas arman una base descartable con el esquema real de las tablas y modo
SQL no estricto, como producción.

Sobre la copia de Cubarral:

- **Saldo del RP:** se comparó `SaldoRpQuery` con las funciones legacy en
  **todos los RP de 2021 a 2026**: el saldo de los **4.026 RP** y el de sus
  **9.124 líneas** son idénticos.
- **Listas:** para el 17/12/2026, el 30/06/2026 y el 31/12/2025, los CDP con
  saldo, los RP con saldo y los contratos registrados coinciden con los del
  legacy, en el mismo orden y con los mismos saldos. La única diferencia es que
  el legacy repetía un contrato por cada fila de su CDP: 30 filas para 29
  contratos el 17/12/2026, y 32 para 24 el 30/06/2026.
- **Endpoints:** se consultaron por HTTP los datos iniciales, un CDP con sus
  líneas, un tercero con sus cuentas y un RP a reversar. También se probaron los
  rechazos al guardar (valor mayor al saldo, cuenta bancaria ajena, fecha anterior al último RP, cuenta de otro CDP) y al
  reversar (fecha anterior al RP, RP sin saldo). Las tablas quedaron con los
  mismos conteos.
- **Escrituras:** se guardó un RP desde el registro de contrato 3 (CDP 5) y se
  hizo una reversión parcial del RP 28 dentro de una transacción que se deshizo
  al final. Las filas quedaron como se describe arriba y la base quedó igual.

Falta probar la pantalla en el navegador: un RP desde un registro de contrato,
uno con reparto de CPC, una reversión parcial y después una total.

## Comportamientos conservados

Vienen del legacy y **siguen igual**. Se listan para que presupuesto decida
cuáles corregir.

1. **El saldo de una línea del RP no compara el medio de pago,** y su detalle
   sectorial y su meta también casan con un valor guardado que MySQL lee como
   0 (vacío, o que no empieza por un dígito)
   (`test_a_line_is_not_matched_on_its_payment_method`,
   `test_a_stored_sectoral_detail_or_goal_mysql_reads_as_zero_matches_any_line`).
2. **El saldo de cada línea resta la nómina de todo el RP,** no la parte de esa
   línea. Un RP de nómina con varias líneas muestra saldos de línea en 0 o
   negativos y no se puede reversar por línea
   (`test_a_line_subtracts_the_payroll_of_the_whole_rp`).
3. **Las reversiones de una línea se cuentan bajo cualquier cabecera 401 o
   402** del RP; las del RP completo, solo bajo la de su propio movimiento. Por
   eso el RP 30 de 2026 (líneas 402 bajo una cabecera 401) aparece con saldo
   47.158.352 en la lista y con sus líneas en 0
   (`test_a_line_counts_reversal_lines_under_any_reversal_header_and_the_whole_rp_only_under_their_own`).
4. **Una orden de pago en estado `R` sin su reversión** cuenta en el saldo de la
   línea pero no en el del RP completo
   (`test_an_obligation_in_state_r_with_no_reversal_counts_on_a_line_but_not_on_the_whole_rp`).
5. **La reversión pone en estado `R` todas las filas del RP,** también la 201 y
   también en una parcial; su cabecera tiene valor 0
   (`test_a_total_reversal_takes_every_line_balance_and_marks_the_whole_rp_reversed`).
6. **El contrato se corta a 10 caracteres** (el tamaño de la columna); 11
   contratos registrados de Cubarral son más largos
   (`test_the_contract_is_cut_to_the_columns_ten_characters`).
7. **Los contratos registrados ya usados (estado `A`) se siguen ofreciendo,**
   mientras su CDP tenga saldo
   (`test_it_offers_the_contract_registrations_not_annulled_whose_cdp_is_not_complete_and_has_a_balance_once`).
8. **Los RP que se ofrecen para reversar son los del año con saldo, en
   cualquier estado** (`test_it_offers_the_years_rps_with_a_balance_whatever_their_state`).
9. **Las líneas del RP copian el tipo de gasto de la línea del CDP,** aunque
   esté mal guardado (por ejemplo "Servicios de la" en las inversiones de los
   CDP hechos desde solicitudes antes de la migración; ver
   [cdp-solicitud.md](cdp-solicitud.md#diferencias-deliberadas)).
10. **El aviso de comisiones por legalizar no bloquea el guardado,** y cuenta
    las órdenes anuladas (`N`) pero no las reversadas (`R`)
    (`ComisionesPorLegalizarQueryTest`).
11. **Se escriben las dos auditorías,** `ccpet_auditoria` con la función `Rp`
    y `auditoria`, como hacía `insertAuditoria()`
    (`test_it_writes_both_audit_logs_under_the_rp_function`).

## Diferencias deliberadas

1. **El número lo asigna el servidor al guardar.** El legacy lo leía en el
   navegador al escoger el CDP: si dos usuarios guardaban a la vez, el segundo
   fallaba por llave duplicada, después de haber aprobado el registro de
   contrato y escrito el banco
   (`test_it_saves_the_rp_with_the_next_number_of_its_year_copying_the_cdp_lines`,
   `test_the_number_is_reserved_before_anything_is_read_so_a_save_waiting_on_it_sees_the_rp_saved_before`).
2. **Una sola transacción y valores enlazados.** El legacy escribía cada tabla
   por separado con SQL armado a mano: si fallaba la cabecera, ya había
   aprobado el registro de contrato y escrito el banco.
3. **El servidor revisa el saldo de cada cuenta del CDP.** El legacy solo lo
   revisaba en el navegador, y solo cuando se editaba el valor
   (`test_a_value_may_not_exceed_its_cdp_line_balance_on_the_rp_date_and_nothing_is_written`).
4. **Las cuentas se leen del CDP en el servidor;** el navegador solo envía el
   valor (y el reparto de CPC) por id de línea. Una línea de otro CDP se
   rechaza (`test_a_cdp_in_state_c_or_a_line_of_another_cdp_is_refused`).
5. **El CPC se exige siempre que la cuenta lo pide.** El legacy solo lo pedía
   cuando el RP venía de un registro de contrato. Ahora también se revisa que el
   reparto sume el valor y que cada código sea de la familia de la cuenta
   (`test_a_line_without_cpc_needs_a_split_of_its_account_family_adding_up_to_the_line`).
6. **El tercero tiene que existir y la cuenta bancaria tiene que ser suya;** el
   registro de contrato tiene que existir y no estar anulado, porque guardar el
   RP lo aprueba y revivía uno anulado. No se exige que sea del mismo CDP ni del
   mismo año (adiciones y vigencias futuras)
   (`test_the_third_party_must_exist_and_own_the_bank_account`,
   `test_the_contract_registration_must_exist_and_not_be_annulled`,
   `test_a_contract_registration_of_another_cdp_or_year_is_accepted_for_additions_and_future_years`).
7. **No se escriben líneas en 0.** El legacy escribía todas las líneas del CDP,
   incluso las que no registraban nada (81 líneas en 0 en los RP de 2026) y las
   que no reversaban nada
   (`test_lines_with_no_value_are_not_written_and_an_rp_without_any_is_refused`).
8. **La reversión parcial es parcial.** El legacy reversaba todo el saldo de
   cada línea en 401 y en 402; ahora 402 reversa lo que se escribe. Una segunda
   reversión parcial agrega líneas bajo la primera cabecera; en el legacy
   fallaba por llave duplicada después de haber marcado el RP y escrito el
   banco
   (`test_a_partial_reversal_takes_the_values_written_and_a_later_one_adds_lines_under_the_first_header`).
9. **La reversión no puede ser anterior al RP** (en Cubarral hay 3) y valida
   cada valor contra el saldo de su línea
   (`test_a_reversal_may_not_predate_the_rp_and_needs_a_balance`,
   `test_a_reversed_value_may_not_exceed_its_line_balance_or_be_negative`).
10. **La reversión no escribe una cuenta bancaria vacía.** El legacy agregaba
    una fila con banco vacío en `ccpetrp_banco`; tesorería lee la primera fila
    del RP sin orden, así que podía tomar la vacía. Tampoco toca los vínculos de
    nómina.
11. **La nómina del CDP la decide el servidor** (si el CDP tiene filas en
    `hum_nom_cdp_rp`), no una casilla enviada por el navegador.
12. **La lista de contratos registrados no repite contratos.**
13. **El tercero se busca en un cuadro de la pantalla,** no en la ventana
    emergente vieja, y si tiene una sola cuenta bancaria se escoge sola.
    El cuadro es el componente `selector-tercero`
    (`assets/js/Components/selector_tercero.js`) y solo muestra terceros activos;
    el documento ya no se digita en el formulario.
14. **Una orden de pago de comisión con valor 0 no cuenta como pendiente.** En
    el legacy la división por cero hacía fallar el aviso, y el RP no se
    guardaba.
15. **Aviso de cambios sin guardar.** Una etiqueta arriba a la
    derecha dice "En creación" y se vuelve ámbar ("cambios sin guardar") en
    cuanto se escribe algo que se perdería. Mientras tanto, el navegador pide
    confirmar antes de salir de la página (cerrar, recargar, el menú o los
    botones Nuevo, Buscar y Atrás). El legacy no avisaba.
16. **Alerta si el RP no vale lo mismo que el contrato registrado.** El legacy no
    los comparaba. No impide guardar (un contrato puede tener varios RP), pero
    pide aceptarlo y lo deja en la auditoría
    (`test_an_rp_with_another_value_than_its_contract_registration_needs_the_user_to_accept_it`,
    `test_the_accepted_difference_has_its_own_audit_entry_with_both_values`,
    `test_an_acceptance_over_a_contract_value_that_changed_is_refused`).

## Pendiente: saldo del CDP con reparto de CPC

`SaldoCdpQuery`, como la función `fx_ccpet_saldodisponibilidad`, compara el
CPC con `LIKE`: una línea de CDP sin CPC solo descuenta las líneas de RP sin
CPC. Por eso, cuando una cuenta se reparte entre códigos CPC, el saldo de esa
línea del CDP no baja y podría registrarse otra vez. Ya pasaba en el legacy (7
líneas en 2024). Desde la migración del CDP básico y del CDP desde solicitud,
las cuentas que exigen CPC lo traen desde el CDP, así que el caso solo queda
para CDP viejos. Corregirlo cambia el saldo de los CDP en todos los reportes,
así que es una decisión de presupuesto.
