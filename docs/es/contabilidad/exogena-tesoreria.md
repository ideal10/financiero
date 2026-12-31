# Formatos exógena Tesorería

Informes > Contabilidad > Formatos Exógena Tesorería
(`informes/contabilidad/exogena-tesoreria`). Esta guía cubre los índices, los
formatos 1476 (predial) y 1481 (industria y comercio) y el certificado de
ingresos y retenciones (formulario 220). Las columnas 2276 y los formatos 1001,
1009 y 2276 guardados tienen su propia guía.

Permiso de todas las pantallas: lectura en la opción del menú (mientras el menú
no se sincronice, el de `teso-gestionexogena`). Ninguna de las de esta guía
guarda datos.

## Índices

- El principal enlaza a **Documento origen**.
- **Documento origen** (`/documento-origen`) enlaza, en grupos y en el orden anterior, a
  Columnas 2276, los formatos 1001 parafiscales, 1001, 1009 y 2276, los formatos
  1476 y 1481 y los dos certificados. Un formato que se guarda abre en Crear, y en
  Buscar para quien no puede crear.

### "Clasificación contable" no se migró

El submenú anterior (`cont-menuclasifcontable.php`) tenía seis opciones y ninguna
funcionaba:

| Opción | Por qué no funciona |
|---|---|
| Formatos | Lista `contexoformatos` (vacía en todas las bases). Crear falla siempre: inserta la columna `monto`, que no existe. La edición apunta a `cont-contexoformatoseditar.php`, que no existe. |
| Conceptos DIAN | Lista la misma `contexoformatos`. La edición (`cont-contexoconceptosdianeditar.php`) no existe. |
| Columnas 1001-N | Lista la misma `contexoformatos`, no los códigos internos. La edición (`cont-codigosint1001editar.php`) no existe. |
| Columnas fijas | La tabla `contexocolumnasfijas` no existe. |
| Marcar cuentas | Lista `contexoformatos`. La edición (`cont-contexoconceptoseditar.php`) no existe. |
| Generar Reportes | Lista los formatos de Información exógena (`contexogenaforma_cab`), pero el reporte lee `contexoformatos` (vacía), `contexoconceptosdian_det` (no existe) y una columna que no existe: sale vacío y no guarda nada. |

Lo que pretendían hacer lo hace
[Información exógena](informacion-exogena.md) (formatos, conceptos, columnas y
reporte).

## Formato 1476 (predial)

Se escoge una vigencia abierta (`admbloqueoanio`) y se pulsa **Generar**. Las
filas vienen de AMS (`PropertyTax::generateExogenaReport`), una por predio,
completadas con el tercero del propietario principal y el departamento y
municipio de `configbasica`. El Excel usa la hoja 1 de
`formatos/FORMATOS ALCALDIA.xlsx` y se llama `Formato Exogena 1476.xlsx`.

Se conserva:

- La pantalla tiene 25 columnas y el Excel 22: el Excel no lleva dirección,
  departamento ni municipio del predio.
- La "Dirección del Predio" sale en blanco (la dirección de AMS va en la de
  notificación).
- Autoevalúo y número del CHIP son siempre 0.
- Número predial nacional = departamento + municipio + código catastral.
- Destino fuera de A a K se informa como K.
- Participación = 100 / número de propietarios, con dos decimales.
- El impuesto es avalúo × tasa / 1000; en pantalla sin redondear, en el Excel
  redondeado a pesos.
- Todos los propietarios quedan resumidos en el principal: una fila por predio.

## Formato 1481 (industria y comercio)

Declaraciones pagadas (`estado = 'P'`) del año anterior (`ageliquidado`) con
fecha en la vigencia escogida. El Excel usa la hoja 2 de la plantilla
(columnas A a X) y se llama `Formato Exogena 1481.xlsx`.

El ingreso es la suma de las actividades de la declaración y la actividad
principal es la de mayor ingreso.

Se conserva, aunque conviene revisarlo:

- **Una fila por contribuyente**: si pagó varias declaraciones del mismo año sale
  la primera (menor número) y las demás se omiten. No se suman porque unas son de
  otro establecimiento y otras parecen repetidas.
- El impuesto "a cargo" y "pagado" son el mismo valor.
- Teléfono: el celular si el tercero tiene correo; si no, el fijo.
- En el Excel las columnas de avisos y bomberil van repetidas; la primera fila
  de datos queda sin borde y el formato se aplica en la hoja con la que abre la
  plantilla.

### Corrección: el 1481 informaba una sola actividad

La consulta anterior agrupaba por contribuyente sin sumar y tomaba el ingreso de
cualquiera de sus actividades. Vigencia 2026 (año gravable 2025):

| Entidad | Ingreso antes | Ingreso ahora | Contribuyentes que cambian |
|---|---|---|---|
| Cubarral | 54.539.559.479 | 58.092.032.070 | 20 de 441 |
| Santa Rosalía | 49.014.987.212 | 54.338.880.212 | 8 de 98 |
| San Juanito | 35.930.524.684 | 36.213.861.004 | 12 de 227 |

El impuesto, avisos y bomberil no cambian. El Excel ya no daña tildes ni eñes. No
cambia ningún dato guardado: está en el commit
`fix(exogena): correct the Treasury formats and certificates`,
junto con las demás correcciones de Exógena Tesorería.

## Certificado de ingresos y retenciones (formulario 220)

Dos pantallas: `certificado-220` (sobre una exógena 2276 guardada) y
`certificado-220-1001` (sobre una 1001). Se escoge la exógena, se abre un tercero
(doble clic o Enter), se revisan las casillas y se exporta el PDF, que es el
formulario de la DIAN con sus colores. El PDF se arma en el servidor a partir de
los datos guardados (antes se armaba con lo que enviaba el navegador).

Columnas del certificado:

- 2276: los códigos internos activos (`contcodigosinternos`).
- 1001: los conceptos 1001 (`contexogenaconceptos`) que aparecen en la exógena,
  "Otros pagos" (2276) y los códigos internos de los conceptos de tres dígitos.

Reglas que se conservan:

- Las casillas se numeran desde 36 en el orden de las columnas; los aportes van
  después del total de ingresos, ordenados por nombre.
- Una columna es "aporte" si su nombre contiene aporte, valor, tipo,
  identificación, apoyo, salud, obligatorios, fondos o pensiones. Por eso
  "Valor de las retenciones en la fuente" y "Valor ingreso laboral promedio"
  salen entre los aportes.
- Salud y pensión (con fondo de solidaridad) salen de la nómina del año, no de
  la exógena: solo las nóminas aprobadas (estado `P`), las mismas que suma el
  libro 2276. Antes también sumaba las anuladas (`N`) y las que están sin aprobar
  (`S`): en Cubarral 2025, 30.353.701 de salud en vez de 24.639.431.
- El año y los topes de la declaración (4.500 y 1.400 UVT) son los del año del
  certificado; antes decían siempre 2022. El valor de la UVT de cada año está en
  `Certificado/TopeUvt.php` y **hay que agregar el de cada año nuevo**; sin él se
  imprime el tope sin pesos. No se usa `admfiscales.uvt` porque varias entidades
  lo tienen en cero o con el valor de otro año.
- El "Lugar donde se practicó la retención" es la razón social de la entidad y
  el DV se calcula con su NIT. Antes se imprimía `configbasica.sigla`, que es la
  sigla de la entidad.
- Solo aparecen los terceros que existen en `terceros`. Documentos que se
  comparan iguales (con espacios o ceros a la izquierda) son un solo tercero.

## Dónde está el código

| | |
|---|---|
| Dominio | `modules/Contabilidad/ExogenaTesoreria/` (`ContribuyenteReader`, `PlantillaAlcaldia`, `Formato1476/`, `Formato1481/`, `Certificado/`) |
| Controladores | `app/Http/Controllers/Informes/Contabilidad/{ExogenaTesoreria,ImpuestosExogena,CertificadoExogena}Controller.php` |
| Pantallas | `assets/js/Informes/Contabilidad/ExogenaTesoreria/{menu,documento_origen,impuesto,certificado}.js`, en el stylebook; el informe es `assets/js/Informes/Contabilidad/comun/informe.js` |
| Logo DIAN | `imagenes/logo-dian-220.png` |
| Pruebas | `tests/Unit/Modules/Contabilidad/ExogenaTesoreria/`, `tests/Unit/Stylebook/PantallasExogenaTesoreriaTest.php` |

## Rutas

Bajo `informes/contabilidad/exogena-tesoreria`:

| Método y ruta | Entrada | Salida |
|---|---|---|
| GET ``, GET `documento-origen` | | índices |
| GET `formato-1476` · `formato-1481` | | pantalla |
| POST `{formato}/getReporte` | `vigencia` | columnas y filas |
| POST `{formato}/excel` | `vigencia` | Excel |
| GET `certificado-220` · `certificado-220-1001` | | pantalla |
| POST `{certificado}/terceros` | `exogena` | terceros de la exógena |
| POST `{certificado}/datos` | `exogena`, `documento` | casillas |
| POST `{certificado}/pdf` | `exogena`, `documento` | PDF |

## Enlaces anteriores

| Página anterior | Ahora |
|---|---|
| `teso-gestionexogena.php` | el índice |
| `teso-formatoexogena.php` | `documento-origen` |
| `teso-exogena1476.php`, `teso-exogena1476excel.php` | `formato-1476` |
| `teso-exogena1481.php`, `teso-exogena1481excel.php` | `formato-1481` |
| `cont-certificadoIngresosRet220.php`, `contabilidad_vue/certificado_220/` | `certificado-220` |
| `cont-certificadoIngresosRet220_1001.php`, `contabilidad_vue/certificado_220_1001/` | `certificado-220-1001` |
| `cont-certificadoIngresosRet220Pdf.php` | `{certificado}/pdf` |
| `cont-menuclasifcontable.php` y sus páginas `cont-contexo*`, `cont-codigosint1001buscar.php`, `cont-exogenacolumnas.php`, `cont-generareporte*.php` | retiradas (ver arriba) |

## Cambios al pasar al stylebook (2026-12-31)

No cambian los cálculos, los permisos ni los archivos.

- El Excel de los formatos aparece cuando hay informe y sale con la vigencia que
  está en la tabla.
- La dirección guarda la vigencia, así que el informe se puede volver a abrir.
- Los valores se escriben con los separadores que escoge el usuario.
- El PDF del certificado aparece solo con un tercero abierto.
- `{formato}/datos` se llama ahora `{formato}/getReporte`.

## Cómo se comparó con las pantallas anteriores

Sobre copias de cuatro bases:

- 1476 (AMS simulado, no había servicio de predial): 1.579 filas en pantalla y
  5 Excel idénticos.
- 1481: 30 consultas, 2.934 filas en pantalla y 21 Excel idénticos (valores,
  tipos, letra y bordes), antes de la corrección de arriba.
- Certificados: 4.223 terceros y 31.160 casillas idénticas; 20 PDF idénticos
  (texto e imagen), antes de corregir las nóminas y el año.

Diferencias a propósito: permiso en cada petición, consultas preparadas, la lista
de terceros del certificado muestra la razón social de las empresas (antes en
blanco), una sola exógena se calcula a la vez (antes todas al abrir la página) y
el detalle en pantalla del certificado no repite las casillas en blanco que
llena el trabajador (van en el PDF).

Las pantallas del stylebook se montaron fuera del navegador con los datos de
Santa Rosalía; el 1476, con una respuesta simulada, porque necesita AMS. Falta
revisarlas en el navegador.
