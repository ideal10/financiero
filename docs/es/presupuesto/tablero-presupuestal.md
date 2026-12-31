# Tablero presupuestal (Presupuesto)

Trece gráficas y ocho tablas para seguir el presupuesto del año: cuánto se ha recaudado,
comprometido, obligado y pagado, qué falta y qué pide atención. Reemplaza los dos
gráficos legacy de la sección Graficos.

| Pantalla | Ruta | Permiso |
|---|---|---|
| Reportes > Graficos > Tablero presupuestal | `/presupuesto/reportes/graficos/tablero` | `r` de `presupuesto/reportes/graficos/tablero` |

Es la única opción de Graficos. Reemplaza las de ingresos (377, que se renombró) y
gastos (378, oculta); la migración `2026_12_22_000091` le pasa los permisos y los
favoritos de la segunda, así que quien tenía cualquiera de las dos ve el tablero.

## Qué hace

**Filtros**: fechas (del 1 de enero a hoy al abrir; las dos del mismo año),
dependencia, vigencia del gasto y fuentes. Los tres últimos admiten varias opciones;
ninguna es todas. Al abrir se genera solo.

| Pestaña | Gráfica | Qué responde |
|---|---|---|
| Resumen | 1. Del presupuesto al pago | Cuánto del definitivo llegó a CDP, RP, obligación y pago |
| | 2. Recaudo, compromisos y pagos | Lo acumulado al final de cada mes |
| | 3. Alertas | Qué pide atención, cuánto suma y dónde verlo |
| Ingresos | 4. Meta y recaudo por fuente | A qué fuentes les falta más |
| | 5. Recaudo de cada mes frente a años anteriores | Si el año va mejor o peor, y qué suele entrar en los meses que faltan |
| Gastos | 6. Avance por sector o por dependencia | Quién ejecuta y quién no, en porcentaje de su presupuesto |
| | 7. Proyectos: tamaño y avance | Qué proyectos grandes no avanzan |
| | 8. Compromisos por tipo de gasto | Funcionamiento, deuda e inversión de cada año |
| Equilibrio | 9. Recaudado, comprometido y pagado por fuente | Qué compromisos no tienen recaudo que los respalde |
| | 10. Del presupuesto inicial al definitivo | Cuánto lo cambiaron adiciones, reducciones y traslados. Los traslados van en crédito y contracrédito: netos siempre dan cero |
| Cierre | 11. Compromisos sin obligar, por antigüedad | Qué RP pueden quedar en reserva |
| | 12. Disponibilidades sin comprometer, por antigüedad | Qué CDP se pueden liberar |
| | 13. Terceros con más saldo por obligar | De quién depende la ejecución que falta |

Debajo de las gráficas van las tablas de análisis:

| Pestaña | Tabla | Qué responde |
|---|---|---|
| Resumen | Movimiento de cada mes | Qué se recaudó, comprometió y pagó en cada mes, y en cuáles se pagó más de lo que entró |
| Ingresos | Recaudo por concepto | Qué impuesto o transferencia va mejor o peor que el año anterior en los mismos días |
| Gastos | Saldo de los rubros | Dónde hay saldo, qué rubros no se han usado y cuáles están sobregirados |
| | Funcionamiento y deuda por concepto | En qué se va el funcionamiento |
| | Ejecución por vigencia del gasto | Cuánto se ha ejecutado de las reservas y las vigencias expiradas |
| Equilibrio | Cómo cerraría cada fuente | Si lo que queda del recaudo alcanza para las cuentas por pagar y las reservas |
| Cierre | Cuentas por pagar | A quién se le obligó y no se le ha pagado, y con qué obligaciones |
| | Compromisos por tercero | Con quién se ha comprometido más |

- **Las tablas** se ordenan con clic en el encabezado, y el total es el de las filas
  que deja la búsqueda.
- **Ver tabla** muestra los mismos datos con los valores completos. Las gráficas por
  fuente traen 15 y la de terceros 10; la tabla los trae todos.
- **Clic en una barra** abre el reporte con los mismos filtros, ya generado. En
  Cierre, lista debajo los documentos de esa barra, cada uno con su enlace. Solo se
  abren los reportes para los que el usuario tiene permiso.
- La proyección a diciembre no se repite aquí: está en la [ejecución por
  dependencia](ejecucion-gastos-dependencia.md), con un enlace desde Gastos.

## Reglas

El tablero no tiene cálculos propios: cada valor sale del reporte que abre.

| Valor | De dónde sale |
|---|---|
| Presupuesto de ingresos y recaudo | [Ejecución de ingresos](ejecucion-ingresos.md) |
| Definitivo, CDP, RP, obligaciones y pagos | [Ejecución de gastos](ejecucion-gastos-general.md) |
| RP sin obligar, terceros y egresos sin RP | [Reporte de compromisos](consolidado-rp.md) |
| CDP sin comprometer | [Reporte de disponibilidades](consolidado-cdp.md) |

- Suma las bases de la red que entran al reporte CUIPO, y avisa las que no se
  pudieron leer. Un documento de otra base no tiene enlace.
- La fuente es lo que va antes del primer `_`, como en el [reporte por
  fuente](reporte-fuentes.md).
- **Acumulado mensual**: cada mes se lee desde la fecha inicial. La ejecución de
  inversión solo resta la reversión de un documento expedido en el mismo rango, así
  que sumar los meses no daría el total.
- **Años anteriores**: hasta tres. Los compromisos se comparan en los mismos días de
  cada año; el recaudo de los años anteriores va hasta diciembre.
- **Conceptos**: las cuentas se agrupan hasta su quinto nivel
  (`1.1.01.02.200`, industria y comercio).
- **Mes a mes**: la diferencia entre dos acumulados. Un mes puede quedar negativo si
  se reversó algo de un mes anterior.
- **Rubro**: el de la ejecución de gastos, con su fuente, dependencia, vigencia del
  gasto y medio de pago. Un CDP que salió con otro medio de pago deja sobregirado ese
  rubro y con saldo el que sí tenía el presupuesto.
- **Sobra o falta** de una fuente: recaudo menos compromisos. No es el saldo en
  bancos.
- **Edad** de un RP o CDP: los días entre su fecha y la fecha final.

### Alertas

| Alerta | Nivel | Cuándo sale |
|---|---|---|
| Fuentes que pagaron más de lo recaudado | Grave | Pagos > recaudo; suma la diferencia |
| Rubros con más disponibilidades que presupuesto | Grave | CDP > definitivo; suma la diferencia |
| Compromisos sin obligar | Grave | RP con saldo y más de 180 días (`AlertasTablero::DIAS_RP`) |
| Egresos sin un registro presupuestal con rubros | Grave | Los que avisa el reporte de compromisos; solo sin filtros, porque no se sabe de qué dependencia o fuente son |
| Fuentes con más compromisos que recaudo | Atención | Compromisos > recaudo; suma la diferencia |
| Proyectos sin ningún compromiso | Atención | Con presupuesto y sin RP |
| Disponibilidades sin comprometer | Atención | CDP con saldo y más de 90 días (`AlertasTablero::DIAS_CDP`) |
| Fuentes con distinto presupuesto de ingresos y de gastos | Atención | Los dos definitivos no son iguales |

Los 180 y 90 días son una propuesta, no una norma: se cambian en esas constantes.

### Limitaciones conocidas

- El reporte por fuente no tiene filtro de dependencia: si el tablero lo tiene, el
  reporte se abre con todas, y la gráfica lo dice.
- **Cuentas por pagar** puede sumar más que lo obligado sin pagar de la ejecución:
  incluye los RP cuyo egreso no quedó unido a ellos. La tabla dice las dos cifras.
- **Obligaciones** de Cuentas por pagar son las órdenes de pago del RP que no se han
  pagado del todo en el rango, con lo que falta de cada una si son varias. Las pagadas no
  salen. En un RP de nómina es el número de su aprobación. Son las del RP completo aunque
  se filtre por fuente o dependencia. Solo se abren con permiso para verlas.
- No hay tablas de contratos (vencidos, por modalidad): el registro de contratos y
  los RP no tienen un número en común confiable, y la modalidad está vacía.
- Los indicadores de la Ley 617 no están: falta definir la categoría del municipio y
  qué ingresos y gastos cuentan.

### Diferencias con la legacy

- **Los valores son reales.** Las gráficas legacy tenían los valores escritos en el
  código (ingresos hasta octubre, sectores fijos) y las tarjetas de gastos en 0.
- **Se quitan las tablas de ejecución** que iban debajo: son la ejecución de ingresos
  y la de inversión, que tienen su pantalla, con PDF y Excel.

## Dónde está el código

- `modules/Presupuesto/Tablero/`: `FiltrosTablero`, `TableroQuery` (lee),
  `Tablero` (los datos de cada gráfica), `TablasTablero` (las tablas de
  análisis), `AlertasTablero` y `DocumentoPendiente` (saldos, edades y terceros).
- Controlador:
  `app/Http/Controllers/Presupuesto/Reportes/Graficos/TableroPresupuestalController.php`.
- Vista: `Vistas/Presupuesto/Reportes/Graficos/tablero.php`. JS, en
  `assets/js/Presupuesto/Reportes/Graficos/`: `tablero.js`, `configuraciones.js` (una
  función por gráfica), `tablas.js` (las columnas de cada tabla), `ficha_grafica.js` y
  `ficha_tabla.js`.
- `tomarDeUrl()`, de `assets/js/Presupuesto/Reportes/Ejecuciones/parametros.js`: los
  reportes de compromisos, de disponibilidades, por fuente y por dependencia toman los
  filtros de la URL y se generan solos.

## Endpoints

| Método | Ruta | Qué hace |
|---|---|---|
| GET | `presupuesto/reportes/graficos/tablero` | La pantalla (`pestana`: `resumen`, `ingresos`, `gastos`, `equilibrio` o `cierre`) |
| POST | `…/opciones` | Las listas de los filtros, las fechas por defecto y los reportes que se pueden abrir |
| POST | `…/datos` | Todas las gráficas menos la 5 y la 8 (`fecha_inicial`, `fecha_final`, `dependencias[]`, `vigencias_gasto[]`, `fuentes[]`) |
| POST | `…/historico` | La 5 y la 8, con los mismos parámetros; se pide al abrir Ingresos o Gastos |

## Enlaces viejos

`ccp-ejecuPresuIngresosGraf` y `ccp-ejecucionpresupuestal-inv-graf` redirigen
al tablero, cada una a su pestaña. Se borraron las dos páginas, `presupuesto_ccpet/grafIng/`
y los Excel que solo usaban ellas (`ccp-excelPresuIngresos.php` y
`ccp-ejecucionpresupuestal-vue-excel.php`).

## Cómo se verificó

En una base con datos reales, del 1 de enero al 21 de diciembre de 2026, contra las
ejecuciones y los reportes (en millones): definitivo 29.289, recaudo 22.228, CDP
28.236, RP 26.753, obligado 18.488 y pagado 18.411. El saldo de los RP sin obligar
(8.265) es el mismo en la gráfica 1 y en la 11. Las tablas suman lo mismo que esos reportes (salvo Cuentas por
pagar, ver Limitaciones). Las pestañas, las tablas y los enlaces se revisaron en el navegador.
