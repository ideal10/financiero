# Revisión recaudo vs presupuesto (Presupuesto)

Presupuesto > Herramientas > Revisión recaudo vs presupuesto: compara cada
recaudo activo de Tesorería con lo que suma en la ejecución de ingresos, para
encontrar lo que no pasó, lo que pasó incompleto y lo que pasó de más. Es una
pantalla nueva y **solo lee**: no corrige nada.

La opción se crea sola al iniciar sesión (`Variables.php`). Para verla, el perfil
del usuario necesita el permiso de lectura.

## Qué hace

1. Se escoge el periodo (por defecto, del 1 de enero a hoy), y si se quiere un
   tipo de recaudo y qué documentos se listan. **Generar** hace la revisión.
2. **Por tipo de recaudo**: cuántos documentos hay, cuántos hay que revisar y los
   totales de todo el periodo. Doble clic lleva a sus documentos.
3. **Documentos**: por defecto, solo los que hay que revisar. Doble clic abre el
   recaudo en otra pestaña.
4. **Excel**: los documentos que se ven, con su estado y su motivo.

| Columna | Qué es |
|---|---|
| Tesorería | Lo recaudado en el documento |
| Sin rubro | Lo de los conceptos que no tienen rubro de ingresos |
| Presupuesto | Lo que suma en la ejecución de ingresos |
| Falta por pasar | Tesorería menos Sin rubro menos Presupuesto. En negativo, pasó de más |

| Estado | Cuándo | Se revisa |
|---|---|---|
| No pasó | No hay nada en el presupuesto y debía haber | Sí |
| Pasó de menos | Falta una parte | Sí |
| Pasó de más | El presupuesto tiene más que Tesorería | Sí |
| Concepto sin rubro | Lo que falta es de un concepto propio que no tiene rubro | Sí: puede faltar parametrizarlo |
| Por clasificar | Consignación que sigue sin identificar | Sí |
| De terceros | Lo que falta es de la nación, del departamento o de otro tercero | No |
| Completo | Coinciden | No |

## Reglas

- **Qué cuenta en el presupuesto** es lo mismo de la ejecución de ingresos y su
  auxiliar: las tablas y condiciones son las de `AuxiliarIngresosQuery::RECAUDOS`.
  No suman las líneas sin cuenta ni las de una vigencia que no es la del periodo;
  de estas últimas se avisa en el motivo. Un recaudo nuevo en la ejecución tiene que
  agregarse a `OrigenRecaudo` (hay una prueba que lo exige).
- **Los anulados y reversados** no salen.
- **Redondeo**: una diferencia de menos de dos pesos es completo.
- **Conceptos sin rubro**: se mira la parametrización de hoy, porque la de cada
  fecha no se guarda. Si el concepto tenía rubro cuando se recaudó y el valor pasó,
  queda completo. Un ingreso es de terceros si está marcado de la nación o del
  departamento. Predial e industria y comercio no se descuentan: el recibo no guarda
  cuánto es de cada parte.
- **Recibos con mayor o menor valor**: el saldo a favor del contribuyente no lleva
  presupuesto y sale como de terceros. Con menor valor se compara lo que entró.
- **Retenciones**: se recaudan al pagar, así que se miran en el egreso. Las de los
  años en que pasaban con la obligación (2021 y 2022) se miran en ella. Nunca en las
  dos. Las de terceros no pasan al presupuesto.
- **Notas bancarias**: solo los ingresos; los gastos bancarios no son recaudo.
- **Por clasificar**: al identificar la consignación se hace su recaudo, que ya se
  revisa con los demás.
- **Transferencias del SGR**: no se revisan. Van al presupuesto de regalías
  (`pptoingtranpptosgr`), que la ejecución de ingresos no lee.
- Si un tipo de recaudo no se pudo leer, la pantalla y el Excel dicen cuál.

## Dónde está

| Qué | Dónde |
|---|---|
| Lógica y Excel | `modules/Presupuesto/RevisionRecaudo/` |
| Controlador | `app/Http/Controllers/Presupuesto/Herramientas/RevisionRecaudoController.php` |
| Pantalla | `assets/js/Presupuesto/Herramientas/revision_recaudo.js` |
| Pruebas | `tests/Unit/Modules/Presupuesto/RevisionRecaudo/` |

Rutas, bajo `presupuesto/herramientas/revision-recaudo/`: `ver` (GET),
`getReporte` y `excel` (POST `fecha_inicial`, `fecha_final`, `origen`, `estado`).
