# CDP de nómina

Esta guía describe la pantalla **Presupuesto › Gestión CDP › CDP nómina**: qué
hace, qué revisa antes de guardar, dónde vive su código y en qué se aparta de la
versión que reemplaza (`CdpNominaModel` y su Vue 2).

## Qué hace

Ruta: `/presupuesto/procesos/cdp/nomina/crear`. Hace el CDP (201) de una
solicitud de CDP de nómina, la que se crea en Gestión humana.

1. Se escoge una solicitud pendiente. La pantalla muestra su fecha, la nómina y
   el valor.
2. Se escriben la fecha del CDP, quién solicita y el objeto (empieza con la
   descripción de la solicitud).
3. Los rubros salen de la nómina: una fila por cuenta, sección, proyecto,
   indicador y fuente. Los valores **no se editan**. Se escoge la **fuente** de
   cada rubro, viendo el saldo de cada una; con **Ver** se abre el detalle por
   funcionario, donde se le puede poner a cada uno una fuente distinta.
4. Si el saldo de un rubro no alcanza, con **Repartir** se completa con otros
   rubros (ver [Repartir un rubro](#repartir-un-rubro)).

**La fecha** tiene **Ayer** y **Hoy** a un clic, y al lado se lee en palabras con los
límites que la pantalla conoce (`assets/js/Components/elegir_fecha.js`), también en
Ver cuando se puede editar. Presupuesto no revisa el periodo cerrado del usuario, así
que no dice si está abierto; las demás reglas de la fecha se revisan al guardar.

El **resumen** muestra el valor y lo que falta para guardar. Al guardar se abre
el CDP en [`cdp/ver`](cdp-ver.md). Un CDP de nómina se reversa desde el
[CDP básico](cdp-basico.md) y se anula desde [ver CDP](cdp-ver.md); al anularlo,
su solicitud vuelve a quedar pendiente.

## De dónde salen los rubros

`LineasNominaCalculator` arma, por cada contrato y tipo de pago de
`humnomina_det`, una línea por el devengado y una por cada aporte del empleador
mayor que cero (salud, pensión, riesgos, caja, ICBF, SENA, institutos técnicos y
ESAP):

- **Tipo de gasto:** `ptto_salario` para el sueldo, `ptto_pago` para los demás
  pagos y `ptto_para` para los aportes (`F` funcionamiento, `I` inversión, otro
  valor comercialización). Con la vinculación da el tipo de cuenta: `F`, `IN`,
  `CP` si es permanente (`P`); `FT`, `IT`, `CT` si no.
- **Cuenta:** el concepto del pago (`ccpethumvariables`) o del aporte
  (`humparafiscalesccpet_det`) para ese tipo, y de ahí la cuenta activa en
  `ccpetcuentas_concepto_contable` (la primera, si hay varias).
- **Sección y centro de costo:** los del contrato en `hum_contratos_ptto_pagos`,
  repartidos por porcentaje; si no tiene, los de la nómina.
- **Proyecto, indicador y fuente:** los de la nómina, solo en inversión.
- **Fuente de funcionamiento:** se propone sola cuando la cuenta tiene una única
  fuente en el presupuesto.

## Repartir un rubro

**Repartir** abre los rubros que cubren el valor, cada uno con su saldo y el valor que
se le carga, y debajo los que se pueden agregar:

- **Otras fuentes** de la misma cuenta, también en inversión.
- **Otras cuentas** de la misma sección y tipo de gasto (funcionamiento o
  comercialización), con saldo. Solo salen las que tienen concepto de nómina y
  concepto contable activos en `ccpetcuentas_concepto_contable`, porque el egreso de
  nómina contabiliza con el concepto de la cuenta: **la parte que va a otra cuenta se
  contabiliza con el concepto de esa cuenta**. En inversión no hay otras cuentas: el
  saldo es del proyecto y su indicador.

Al agregar un rubro se propone lo que falta, hasta donde le alcance el saldo. Se aplica
cuando la suma es exactamente el valor del rubro de la nómina.

Los pagos se cargan en orden: se llena el primer rubro y lo que falte pasa al
siguiente, así que solo se parte el pago que cae en el límite. Para deshacer un
reparto se abre otra vez y se quitan los rubros.

**En el egreso de nómina**, un pago partido se reparte según lo que certificó cada
rubro (`Modules\Tesoreria\Nomina\PorcentajeRubroNomina`). Antes el egreso solo conocía
el porcentaje del contrato, y habría duplicado el valor o dejado cada parte en cero.

## Qué se revisa al guardar

El servidor vuelve a leer la nómina y rechaza el CDP, sin escribir nada, si:

| Regla | Por qué |
|---|---|
| El usuario no tiene permiso `w` de la opción del menú de CDP (`r` para consultar) | Antes cualquier usuario con sesión podía guardar |
| La solicitud ya no está pendiente, o su nómina está anulada | Evita dos CDP de la misma solicitud |
| La fecha no es de la vigencia de la solicitud, o es anterior a ella | El RP de nómina busca el CDP por esa vigencia |
| `configbasica.restriccion_fechas` es `S` y la fecha es anterior al último CDP activo o completo | La misma regla del CDP básico |
| Falta quién solicita o el objeto, o no caben (200 y 800 caracteres) | |
| La nómina no suma lo mismo que la solicitud (se acepta $1 por centavos) | La nómina cambió después de solicitar |
| A un pago le falta el tipo de gasto, la cuenta, la sección, o el proyecto o indicador si es de inversión; o los porcentajes del contrato no suman 100 | La pantalla lo muestra en **Por corregir en Gestión humana** |
| Una línea no tiene fuente, o la fuente no es de su rubro | |
| Las partes de una línea repartida no suman su valor, repiten cuenta y fuente, o van a una cuenta que no se ofrece | |
| Lo que gastan **juntas** todas las líneas de un saldo pasa de ese saldo | En inversión el saldo es del proyecto, indicador y fuente, aunque sean varias cuentas |

El número se reserva con bloqueo (`ConsecutivoCdp`) como primer paso, así que dos
usuarios no toman el mismo número ni el mismo saldo.

## Qué se guarda

En una sola transacción:

| Tabla | Qué |
|---|---|
| `ccpetcdp` | La cabecera 201, estado `S`, valor y saldo iguales al total |
| `ccpetcdp_detalle` | Una línea por rubro, fuente y meta: CSF, vigencia del gasto 1, CHIP `1`, DIVIPOLA de la entidad, sin CPC |
| `ccpetcdp_proyecto_aux` | Una fila por funcionario y pago; la leen el RP y el egreso de nómina |
| `hum_nom_cdp_rp` | El número del CDP en las filas de la solicitud |
| `humnomina_det` | `totaldev` igual a `devendias`, que otros reportes de nómina leen |
| `ccpet_auditoria`, `auditoria` | "Crear", con el detalle del CDP |

## Dónde vive el código

| Pieza | Archivo |
|---|---|
| Dominio | `modules/Presupuesto/Cdp/`: `SolicitudNominaPendienteQuery` y `SolicitudNominaPendiente`, `LineasNominaQuery` (lee la nómina), `LineasNominaCalculator`, `ParametrosNominaCdp`, `PagoNomina`, `LineaNominaCdp`, `ParteNominaCdp` (una parte de una línea repartida), `CdpNomina` (lo que llega del formulario), `CdpNominaRecorder` (guardar), `InvalidCdpNomina` |
| Controlador | `app/Http/Controllers/Presupuesto/Procesos/Cdp/CdpNominaController.php` |
| Rutas | `routes/presupuesto.php`, bajo `presupuesto/procesos/cdp/nomina/` |
| Vista | `Vistas/Presupuesto/Procesos/Cdp/Nomina/crear.php` |
| Vue | `assets/js/Presupuesto/Procesos/Cdp/cdp_nomina.js` y `reparto_nomina.js` (cómo se reparte entre rubros) |
| Pruebas | `tests/Unit/Modules/Presupuesto/Cdp/`: `CdpNominaRecorderTest`, `CdpNominaTest`, `LineasNominaCalculatorTest`, `LineasNominaQueryTest`, `SolicitudNominaPendienteQueryTest` |

## Endpoints

`POST` a `/presupuesto/procesos/cdp/nomina/<ruta>`.

| Ruta | Recibe | Responde |
|---|---|---|
| `solicitudes` | — | Las solicitudes pendientes |
| `solicitud` | `request_id` | La solicitud, la primera fecha permitida, las líneas y los rubros con sus fuentes y saldos |
| `otros-rubros` | `request_id`, `line` | Los rubros de otras cuentas con saldo para cubrir esa línea |
| `guardar` | `request_id`, `date` (d/m/Y), `requested_by`, `purpose`, `sources` (JSON `{línea: fuente}`), `splits` (JSON `{línea: [{account, source, value}]}`, las repartidas) | El número del CDP |

Los endpoints viejos (`/Presupuesto/Procesos/Cdp/CdpNomina/CdpNomina/…`) ya no
existen; solo los usaba la pantalla anterior.

## Comportamientos conservados

1. El devengado es `devendias`, menos en `VACACIONES - SUELDO PERSONAL DE NOMINA`,
   que usa `totaldev`
   (`test_the_salary_of_vacations_keeps_its_own_accrued_value`).
2. La pensión busca siempre la cuenta del sector privado, también la de los fondos
   públicos (`test_the_pension_always_looks_up_the_private_sector`).
3. Las fuentes que se ofrecen son las del rubro en cualquier vigencia; el saldo sí
   es el de la vigencia de la solicitud.
4. Se listan solicitudes de todas las vigencias, la última primero
   (`test_it_lists_the_requests_waiting_for_their_cdp_newest_first`).

## Diferencias deliberadas

Además de las reglas de [Qué se revisa al guardar](#qué-se-revisa-al-guardar),
que la versión anterior no tenía o solo revisaba en el navegador:

1. **Consultar no escribe.** Antes, abrir una solicitud cambiaba
   `humnomina_det.totaldev`; ahora se cambia al guardar
   (`test_it_adds_the_payments_of_a_contract_by_concept_and_reads_without_writing`).
2. **Los valores no vienen del navegador:** se calculan otra vez de la nómina. Las
   partes de una línea repartida sí, pero tienen que sumar su valor
   (`test_the_parts_must_add_up_and_go_to_rubros_that_are_allowed`).
3. **Un rubro con varios centros de costo es una sola línea del CDP.** Antes eran
   varias, y el RP de nómina, que cruza por rubro, repetía los valores
   (`test_a_rubro_with_several_cost_centers_and_employees_is_one_line_of_the_cdp`).
4. **Un concepto sin parametrizar se avisa.** Antes podía tomar la primera cuenta
   que no tuviera concepto
   (`test_a_concept_without_account_is_reported_instead_of_taking_an_account_without_concept`).
5. **La última parte de un contrato repartido lleva los centavos del redondeo**
   (`test_a_contract_split_among_sections_adds_up_to_its_payment`).
6. **La fuente de inversión que trae la nómina se propone solo si el proyecto la
   tiene** (`test_an_investment_line_keeps_the_payroll_source_only_if_its_project_has_it`).
7. **El vínculo se cambia solo en la nómina de la solicitud** y no en toda fila con
   ese número (`test_it_only_links_the_payroll_of_the_request`).
8. **Queda auditado** (`test_it_audits_with_the_detail_of_the_cdp`).
9. **El nombre del funcionario se busca por el documento exacto,** no por su
   comienzo.
10. **No hay "Tipo de movimiento"** (solo se podía crear), **ni los botones
    "Adicionar" y "Retirar"** de dividir un funcionario, que no funcionaban. Los
    reemplaza **Repartir**
    (`test_a_payment_may_be_split_among_other_sources_and_accounts`).
11. En `ccpetcdp_proyecto_aux`, `id` e `idAux` numeran las filas de una en una;
    antes el pago sumaba dos y las partes de un contrato repetían número. Nada los
    lee.

## Cómo se verificó contra la versión anterior

Sobre la copia de Cubarral:

- **Líneas:** se recalcularon las de los 82 CDP de nómina ligados a su nómina y se
  compararon con `ccpetcdp_proyecto_aux` (documento, pago, valor, sección, centro,
  cuenta, proyecto, indicador y tipo de gasto). **Los 82 quedaron iguales**, y
  toda fuente guardada está entre las que se ofrecen. En 6 cambia el orden de
  algunas filas.
- **Saldos:** los 75 saldos de esos rubros y fuentes son iguales a los de
  `HelperPresupuesto::getEstadoRubro()`.
- **Guardar:** con saldo de prueba en los dos rubros que hoy no lo tienen, se hizo el
  CDP de la solicitud 103 dentro de una transacción que se
  deshizo.

Falta probar la pantalla en el navegador.
