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
- **Documento origen** (`/documento-origen`) enlaza, en el orden anterior, a
  Columnas 2276, los formatos 1001 parafiscales, 1001, 1009 y 2276, los formatos
  1476 y 1481 y los dos certificados.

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

Se conserva, aunque conviene revisarlo:

- **Una sola fila por contribuyente sin sumar**: si tiene varias actividades o
  declaraciones, solo sale una de ellas y las demás se omiten.
- El impuesto "a cargo" y "pagado" son el mismo valor.
- Teléfono: el celular si el tercero tiene correo; si no, el fijo.
- En el Excel los nombres, la dirección y el correo salen con las tildes y eñes
  dañadas (`MuÃ±oz`), porque se convierten como si fueran ISO-8859-1.
- En el Excel las columnas de avisos y bomberil van repetidas; la primera fila
  de datos queda sin borde y el formato se aplica en la hoja con la que abre la
  plantilla.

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
  la exógena, **sumando todas las nóminas sin mirar su estado** (también las
  anuladas).
- "Total retenciones año gravable 2022", "a 31 de diciembre de 2022" y los topes
  en UVT de la declaración están fijos para 2022, sea cual sea el año.
- El "Lugar donde se practicó la retención" es la razón social de la entidad y
  el DV sale de `configbasica.sigla`.
- Solo aparecen los terceros que existen en `terceros`. Documentos que se
  comparan iguales (con espacios o ceros a la izquierda) son un solo tercero.

## Dónde está el código

| | |
|---|---|
| Dominio | `modules/Contabilidad/ExogenaTesoreria/` (`ContribuyenteReader`, `PlantillaAlcaldia`, `Formato1476/`, `Formato1481/`, `Certificado/`) |
| Controladores | `app/Http/Controllers/Informes/Contabilidad/{ExogenaTesoreria,ImpuestosExogena,CertificadoExogena}Controller.php` |
| Vistas | `Vistas/Informes/Contabilidad/ExogenaTesoreria/{menu,formato,certificado}.php` |
| Vue | `assets/js/Informes/Contabilidad/exogena_tesoreria_{formato,certificado}.js` |
| Logo DIAN | `imagenes/logo-dian-220.png` |
| Pruebas | `tests/Unit/Modules/Contabilidad/ExogenaTesoreria/` |

## Rutas

Bajo `informes/contabilidad/exogena-tesoreria`:

| Método y ruta | Entrada | Salida |
|---|---|---|
| GET ``, GET `documento-origen` | | índices |
| GET `formato-1476` · `formato-1481` | | pantalla |
| POST `{formato}/datos` | `vigencia` | columnas y filas |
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

## Cómo se comparó con las pantallas anteriores

Sobre copias de cuatro bases:

- 1476 (AMS simulado, no había servicio de predial): 1.579 filas en pantalla y
  5 Excel idénticos.
- 1481: 30 consultas, 2.934 filas en pantalla y 21 Excel idénticos (valores,
  tipos, letra y bordes).
- Certificados: 4.223 terceros y 31.160 casillas idénticas; 20 PDF idénticos
  (texto e imagen).

Diferencias a propósito: permiso en cada petición, consultas preparadas, la lista
de terceros del certificado muestra la razón social de las empresas (antes en
blanco), una sola exógena se calcula a la vez (antes todas al abrir la página) y
el detalle en pantalla del certificado no repite las casillas en blanco que
llena el trabajador (van en el PDF).
