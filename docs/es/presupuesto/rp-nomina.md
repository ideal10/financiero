# RP de nómina

Esta guía describe la pantalla **Presupuesto › Registro presupuestal › Nómina
empleados**: qué hace, qué revisa antes de guardar, dónde vive su código y en qué
se aparta de la versión que reemplaza (`RegistroPresupuestalModel` y su Vue).

## Qué hace

Ruta: `/presupuesto/procesos/registro-presupuestal/nomina-crear`. Hace los RP (201)
de un [CDP de nómina](cdp-nomina.md): **uno por funcionario**, con números seguidos.

1. Se escoge un CDP de nómina con saldo, de la vigencia de la fecha escrita.
2. Se escriben la fecha, el contrato o liquidación (se propone `LIQ-` y el número
   de la nómina) y el objeto (se propone el del CDP, cortado a 400 caracteres si
   no cabe, con un aviso).
3. Aparecen los funcionarios del CDP que todavía no tienen RP, con su valor. Con
   **Ver** se abren sus rubros. Los valores **no se editan**. La cuenta bancaria se
   propone cuando el tercero tiene una sola; si tiene varias, se escoge.

**La fecha** tiene **Ayer** y **Hoy** a un clic, y al lado se lee en palabras con los
límites que la pantalla conoce (`assets/js/Components/elegir_fecha.js`), también en
Ver cuando se puede editar. Presupuesto no revisa el periodo cerrado del usuario, así
que no dice si está abierto; las demás reglas de la fecha se revisan al guardar.

El **resumen** muestra el valor, lo que queda en el CDP y lo que falta para guardar.
Al guardar se abre el último RP en [`registro-presupuestal/ver`](rp-ver.md).

Los CDP de **planilla** (`humnomina.tipo` 2: seguridad social y parafiscales) no
salen aquí: se registran por el [RP básico](rp-basico.md).

## Qué se revisa al guardar

El servidor vuelve a leer el CDP y rechaza todo, sin escribir nada, si:

| Regla | Por qué |
|---|---|
| El usuario no tiene permiso `w` de la opción del menú de RP (`r` para consultar) | Antes se guardaba con `r` |
| El CDP no está activo, no es de nómina, es de planilla, no tiene saldo o está ligado a varias nóminas | |
| La nómina del CDP está anulada | |
| La fecha no es de la vigencia del CDP, o es anterior a él | |
| `configbasica.restriccion_fechas` es `S` y la fecha es anterior al último RP no anulado ni reversado | La misma regla del RP básico |
| Falta el contrato o el objeto, o no caben (10 y 400 caracteres) | Antes la base los cortaba sin avisar |
| Los funcionarios por registrar no son los que se veían | Otro usuario registró o reversó alguno |
| Un funcionario no está creado como tercero, o no tiene valor | |
| Falta escoger la cuenta bancaria de quien tiene, o la cuenta no es suya | Antes se guardaba vacía. Quien no tiene ninguna sí se puede registrar |
| Un rubro de un funcionario no está en el CDP | |
| Lo que suman **juntos** los funcionarios en un rubro pasa de su saldo en el CDP | Antes solo se revisaba que el CDP tuviera algún saldo, y con el valor que mandaba el navegador |

Un funcionario **ya tiene RP** si hay uno de ese CDP a su nombre, no anulado y al
que le quede valor después de sus reversiones. Si se reversa todo el RP de uno,
vuelve a salir solo él. El de una reversión parcial no sale: el resto se registra
por el RP básico.

El saldo es el de toda la vigencia, no el de la fecha del RP: un RP con fecha
anterior no gasta lo que otro posterior ya comprometió.

## Qué se guarda

En una sola transacción. El primer número se reserva con bloqueo (`ConsecutivoRp`):

| Tabla | Qué, por cada funcionario |
|---|---|
| `ccpetrp` | La cabecera 201, estado `S`, con el documento, el valor y el saldo del funcionario |
| `ccpetrp_detalle` | Una línea por rubro, con los clasificadores de la línea del CDP |
| `ccpetrp_banco` | La cuenta bancaria, vacía si no tiene |
| `hum_nom_cdp_rp` | Una fila con la nómina, la solicitud, el CDP y el RP. Reemplazan a la que no tenía RP y a las de RP anulados o reversados |
| `ccpet_auditoria`, `auditoria` | "Crear", con el detalle del RP |

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Presupuesto/Rp/`: `CdpNominaPorRegistrarQuery` (qué se puede registrar), `CdpNominaPorRegistrar`, `FuncionarioRpNomina`, `LineaRpNomina`, `RpNomina` (lo que llega del formulario), `RpNominaRecorder` (guardar), `ConsecutivoRp` (también del RP básico), `InvalidRpNomina` |
| Controlador | `app/Http/Controllers/Presupuesto/Procesos/RegistroPresupuestal/RpNominaController.php` |
| Rutas | `routes/presupuesto.php`, bajo `presupuesto/procesos/registro-presupuestal/` |
| Vista | `Vistas/Presupuesto/Procesos/RegistroPresupuestal/Nomina/crear.php` |
| Vue | `assets/js/Presupuesto/Procesos/RegistroPresupuestal/rp_nomina.js` |
| Pruebas | `tests/Unit/Modules/Presupuesto/Rp/`: `RpNominaRecorderTest`, `CdpNominaPorRegistrarQueryTest`, `RpNominaTest` |

## Endpoints

`POST` a `/presupuesto/procesos/registro-presupuestal/nomina/<ruta>`.

| Ruta | Recibe | Responde |
|---|---|---|
| `cdps` | `fiscal_year` | Los CDP de nómina con saldo |
| `cdp` | `fiscal_year`, `cdp` | El CDP, la primera fecha permitida, los funcionarios sin RP con sus cuentas, y los rubros con su saldo |
| `guardar` | `cdp`, `date` (d/m/Y), `contract`, `purpose`, `bank_accounts` (JSON `{documento: cuenta}`) | El mensaje con los números y el último RP |

La URL de la pantalla no cambió. Los endpoints viejos
(`/Presupuesto/Procesos/RegistroPresupuestal/guardar` y `getBuscar`) ya no
existen; solo los usaba la pantalla anterior.

## Comportamientos conservados

1. Un RP por documento, aunque el funcionario tenga varios contratos
   (`test_it_groups_the_cdp_by_document_adding_what_repeats_a_rubro`).
2. Se ofrecen los CDP que no estén completos (`C`) ni anulados (`N`), el último
   primero; uno reversado en parte (`R`) sí sale
   (`test_it_lists_the_active_payroll_cdps_with_a_balance_newest_first`).
3. Cada línea copia los clasificadores de la del CDP
   (`test_each_line_copies_the_classifiers_of_its_cdp_line`).
4. Todos los RP llevan la misma fecha, contrato y objeto
   (`test_it_makes_one_rp_per_employee_with_consecutive_numbers`).

## Diferencias deliberadas

Además de las reglas de [Qué se revisa al guardar](#qué-se-revisa-al-guardar):

1. **Los valores y rubros no vienen del navegador:** se leen otra vez del CDP.
2. **No se aprueba un registro de contrato ajeno.** Antes, si el contrato escrito
   era el código de un registro de contrato, ese registro quedaba usado (`A`) aunque
   fuera de otra cosa. Los RP con contrato `026` y `027` pudieron marcar así los
   registros 26 y 27 de Cubarral
   (`test_it_does_not_approve_the_contract_registration_with_the_number_of_the_payroll`).
3. **El saldo de cada RP es su valor** y no el de todo el CDP
   (`test_it_makes_one_rp_per_employee_with_consecutive_numbers`).
4. **Los vínculos con la nómina de los otros funcionarios se conservan** cuando se
   registra otra vez a uno. Antes se borraban todos los del CDP
   (`test_registering_again_a_reversed_employee_keeps_the_links_of_the_others`).
5. **Lo que un funcionario recibe varias veces por un mismo rubro va en una línea,**
   porque el saldo de un RP se calcula por rubro
   (`test_it_groups_the_cdp_by_document_adding_what_repeats_a_rubro`).
6. **Los CDP sin saldo y los de planilla no se listan.** Antes se escogían y se
   rechazaban al guardar.
7. **La fecha sigue `restriccion_fechas`,** como el RP básico. Antes no podía ser
   anterior al último RP aunque la entidad no restringiera las fechas
   (`test_the_first_date_is_the_cdps_or_the_latest_rp_when_dates_are_restricted`).
8. **La auditoría lleva el detalle** de cada RP
   (`test_it_audits_each_rp_with_its_detail`).

## Cómo se verificó contra la versión anterior

Sobre la copia de Cubarral, cada uno de los 54 CDP de nómina de empleados de 2026 ya
registrados se volvió a registrar en una transacción que se deshizo, y se
compararon tercero, rubro, clasificadores y valores con los RP guardados:

- **48 quedaron iguales** (en el 117, sin contar un RP anulado).
- **5 se habían hecho con un solo RP** a nombre de una entidad (49, 87, 95, 102 y
  103); el valor total es el mismo.
- **El 141 difiere en los datos guardados,** no en el cálculo: el detalle del RP 264
  lleva todo el rubro de inversión del CDP, incluida la parte del RP 265, que quedó
  sin detalle. El total del CDP es el mismo.

También se hicieron los 12 RP del CDP 372, el único pendiente, y se deshicieron.

Falta probar la pantalla en el navegador.
