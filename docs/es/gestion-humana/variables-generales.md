# Variables generales de nómina (Parametrización)

Parametrización > Nómina > Variables generales: los valores que el Gobierno fija
cada año (UVT, salario mínimo, auxilios y sus topes, y el tope y los porcentajes de la
[bonificación por servicios](prestaciones.md)), los días de la bonificación de recreación, las
horas mensuales y los terceros a los que se pagan la ARL y los parafiscales. Hay una fila de `admfiscales` por vigencia.

| Pantalla | Ruta | Permiso |
|---|---|---|
| Buscar | `/parametrizacion/nomina/generales/buscar` | `r` |
| Crear | `/parametrizacion/nomina/generales/crear` | `w` |
| Ver y editar | `/parametrizacion/nomina/generales/ver/{id}` | `r`; `u` para guardar |

Está hecha con el [stylebook](../stylebook.md). El año entre las flechas lleva a la vigencia
anterior y a la siguiente, y se puede escribir otro. Un id que no existe abre la última.
Quien no tiene permiso de editar ve los valores sin campos. En Buscar, **Falta** señala lo
que, en cero, hay que escribir a mano en la nómina.

Es la primera opción del menú de Nómina, que sigue el orden en que se configura: variables
generales, periodos, nivel salarial, variables de pago, parafiscales, variables de descuentos
y parámetros de nómina, que escoge entre las variables de pago y los parafiscales ya creados.
Al final van las normas, que solo se consultan. `MenuOrderTest` cuida ese orden.

## El botón Norma

Junto a cada valor, abre una ventana con el porqué, el artículo que lo dice y el
enlace a la página oficial, que se abre en otra pestaña. Muestra las normas de la
vigencia del formulario y las que rigen siempre. Si es un valor que cambia cada
año y falta la norma de ese, lo dice.

La pantalla no compara lo guardado con la norma ni avisa si difiere: el valor lo
decide la entidad.

Las normas las mantiene Ideal 10 y se consultan en [Normas de nómina](normas.md).

## Reglas

- Una fila por vigencia, de cuatro cifras. Crear propone el año siguiente.
- La UVT y el salario mínimo son mayores que cero; los demás valores pueden ir en
  cero. Ninguno es negativo y todos llevan dos decimales como máximo.
- Los porcentajes de la bonificación van de 0 a 100. Si faltan ellos o el tope, la
  bonificación de ese año no se calcula y se escribe a mano.
- Los días de recreación son un entero de 0 a 30. En cero, la recreación de ese año no se
  calcula y se escribe a mano.
- Las horas mensuales son un entero de 1 a 240, obligatorio.
- Los seis terceros son obligatorios. Uno nuevo debe existir y estar activo. Uno que
  ya estaba no se revisa, para que un código antiguo no impida corregir otro valor.
- Crear y editar dejan auditoría: lo guardado, o lo que cambió como "antes →
  después". Guardar sin cambios no escribe nada.
- Las nóminas ya liquidadas no cambian.

## Qué año usa cada proceso

Siempre el de lo que se calcula, nunca el último creado:

| Proceso | Año |
|---|---|
| Preliquidación | El escogido en "Año" |
| Retenciones, Liquidación, Retroactivos y Planilla | El de la preliquidación |
| Incapacidades | El de cada día: una puede pasar de diciembre a enero |

- El fondo de solidaridad y la retención toman de ahí el salario mínimo y la UVT.
- Si ese año no tiene variables generales, no se calcula: la pantalla dice cuál falta
  crear. Una preliquidación guardada se puede abrir, pero no guardar.
- Si en Preliquidación se cambia el año, hay que presionar **Preparar** y generar otra
  vez los pagos antes de guardar.

Hasta diciembre de 2026, Liquidación, Retenciones, Retroactivos e Incapacidades usaban
las del último año creado, y Preliquidación las del año del calendario: crear 2027
cambiaba lo que se calculaba de 2026. Los días de cada mes también salían del año del
calendario; ahora, del escogido.

Se comprobó en una copia de la base: con 2027 creado, el cálculo anterior cambiaba 26
liquidaciones y 91 retenciones de 2026. Con el nuevo, las 492 salidas comparadas
(liquidación, retroactivo y retención de 113 preliquidaciones, y 153 aprobaciones)
quedaron iguales a las de antes de crearlo.

El salario de los contratos también es por año ([nivel salarial](nivel-salarial.md)).
Las pantallas antiguas (`hum-*.php`) no se tocaron.

## Las horas mensuales

El valor de una hora es el salario dividido entre ellas; con él se pagan las extras y los
recargos. Cada preliquidación guarda las suyas (`hum_novedadespagos_cab.horas_mensuales`):

- Una nueva usa las de su año. Una guardada conserva las suyas, aunque después cambien
  las del año, también al editarla o al presionar **Preparar**. Para usar las nuevas se
  crea otra. Si se le cambia el año, usa las del nuevo.
- Horas extras muestra con cuántas se calculó.
- No se guarda si la pantalla calculó con otras horas, por ejemplo porque alguien las
  cambió mientras tanto. Tampoco si el año no las tiene.

La regla está en `Modules\GestionHumana\Preliquidacion\HorasPreliquidacion`.

Hasta diciembre de 2026 había unas solas, las escogidas en Parámetros de una lista
propia: cambiarlas cambiaba el valor de la hora de las preliquidaciones anteriores, y su
total dejaba de cuadrar con el detalle. La migración
`2026_12_29_000150_add_horas_mensuales_vigencia` puso las escogidas en los años y
preliquidaciones que existían, y la `…000151` quitó la pantalla Horas mensuales. La tabla
`hum_horas_mesuales` y la columna `humparametrosliquida.horas_mensuales` quedan sin uso.

Se comprobó en una copia de la base: las 113 preliquidaciones se abren igual que antes, y
una de 230 horas no cambió al pasar el año a 190.

## Lo que se conserva

- "Base del fondo de solidaridad" (`bfsol`) se guarda, pero el cálculo actual no la usa.

## Diferencias con la pantalla anterior

- Cada valor se guarda por el nombre de su campo; antes, por su posición en la lista.
- La búsqueda contaba mal los resultados desde la segunda página.
- La auditoría va a `auditoria`, con detalle; antes iba a `hum_auditoria`, sin él.
- Una vigencia nueva queda con estado `S`. Antes quedaba vacío, y
  `teso-pagonomina.php` solo lee las que tienen `S`.
- Cada acción revisa su propio permiso.
- Las flechas siguen el orden de los años y no el de creación.

## Dónde vive el código

- `modules/GestionHumana/VariablesGenerales/`: `VariablesGenerales`,
  `VariablesGeneralesRepository`, `VariablesGeneralesRecorder`,
  `InvalidVariablesGenerales` y `SinVariablesGenerales`. Los procesos de nómina las
  piden con `VariablesGeneralesRepository::deVigencia()`, casi siempre por medio de
  `HelperNomina::getVariablesGenerales($vigencia)`.
- Controlador: `app/Http/Controllers/Parametrizacion/Nomina/GeneralesController.php`; lo
  común con los parámetros de Planeación, en `../PantallaParametroController.php`.
- Pantallas: `assets/js/Parametrizacion/Nomina/VariablesGenerales/` (`buscar.js`, `crear.js`,
  `ver.js`). Lo que usarán las demás de Nómina al pasar al stylebook: `../comun/` (el botón
  Norma, el tercero y la búsqueda) y `PantallaNominaController`, la barra de botones.
- Pruebas: `tests/Unit/Modules/GestionHumana/`.

| Método | Ruta | Qué hace |
|---|---|---|
| POST | `…/generales/getDatosIniciales` | Las normas, para Crear |
| POST | `…/generales/getBuscar` | Una página de vigencias |
| POST | `…/generales/getDatos` | Una vigencia, la lista de las demás y las normas |
| POST | `…/generales/terceros` | Los terceros de la ventana de búsqueda |
| POST | `…/generales/guardar` | Crea (`id` 0) o edita |

Las direcciones `/Parametrizacion/Nomina/Generales/save`, `getEdit` y `getSearch` se
quitaron: solo las usaba la pantalla anterior.
