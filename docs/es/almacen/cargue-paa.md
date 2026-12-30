# Cargue masivo del plan anual de adquisiciones (PAA)

Almacén › Movimientos › Plan anual de adquisiciones › Cargue masivo. Lee el plan
desde Excel, deja corregir sus líneas en la pantalla y las guarda en
`contraplancompras`.

Reemplaza a `plan-carguePaa.php`, `plan-formatoPaa.php` y a los archivos
`carguePaa_*` de `planeacion/paa/`, que se eliminaron. Para crear, buscar y
visualizar uno, [plan-adquisiciones.md](plan-adquisiciones.md).

## Qué hace

1. **Archivo**: se elige la vigencia (solo las que no están bloqueadas), la fecha
   de creación y el archivo `.xls` o `.xlsx`.
2. **Revisión**: aparecen todas las líneas, repartidas en Todas, Correctas,
   Incorrectas y Excluidas. Cada error se explica en su celda y se corrige ahí;
   el doble clic abre toda la fila para editarla.
   El servidor revisa de nuevo cada cambio.
3. **Guardar**: solo cuando no quedan líneas incorrectas. Se guardan todas las
   incluidas o ninguna.

Las correcciones viven en la pantalla hasta guardar: no hay borradores, y al salir
se avisa.

## Archivos que acepta

- El **formato oficial** de Colombia Compra Eficiente, como lo entregan o desde
  la plantilla que descarga la pantalla.
- La **plantilla del sistema**: solo la tabla de adquisiciones, con las mismas
  once columnas en el mismo orden, y listas para los campos con catálogo.

La tabla se encuentra por sus encabezados, en cualquier hoja que no se llame
EJEMPLO. La plantilla anterior tenía otro orden de columnas y se rechaza. El
máximo es de 1.500 líneas.

Del formato oficial solo se cargan las adquisiciones planeadas. La información de
la entidad (sección A) no se lee, y si hay necesidades adicionales (sección C) la
pantalla avisa cuántas quedan por fuera.

## Reglas

- **Modalidad, fuente y mes** se reconocen sin importar tildes, mayúsculas ni
  puntuación. Si no se reconocen, el usuario elige el equivalente y puede
  aplicarlo a todas las líneas con el mismo texto.
- **Códigos UNSPSC**: de 8 dígitos y activos en `productospaa` (clase o
  producto). Uno repetido en la línea se toma como error de digitación: se deja
  una sola vez, al leer el archivo y al editar la fila, sin avisar.
- **Valores**: mayores que cero; el de la vigencia no supera el total.
- **Vigencias futuras**: «No» exige el estado NA; «Sí», uno distinto de NA.
- **Descripción** hasta 800 caracteres y **responsable** hasta 255.
- Del **responsable** solo se guardan el nombre y el cargo: los correos y los
  teléfonos (7 dígitos o más) de la celda se descartan. El formato oficial trae
  todo en una columna; nombre y cargo se separan por una barra, un guion, un
  salto de línea o varios espacios seguidos y, si no hay ninguno, el cargo
  empieza en la primera palabra que nombra uno («Secretaria», «Alcalde»,
  «Jefe»…). Si nada los distingue, todo queda como nombre: en la revisión se
  separa escribiendo un guion (`DatosPaa::readResponsible()`).
- **Total**: la pantalla muestra la suma de las filas. El total que declara el
  formato oficial no se lee ni se compara.
- **Líneas que ya existen** en la vigencia (misma descripción y mismo valor):
  empiezan excluidas. Incluirlas pide confirmación. Si solo cambia el valor, es
  un aviso y no impide guardar.
- El cargue **agrega**; nunca reemplaza ni borra líneas del plan.
- El número es el mayor de la vigencia más uno, con la tabla bloqueada durante el
  guardado.
- La auditoría guarda el archivo, los totales y cada línea, en entradas de hasta
  150 líneas para que quepan en `auditoria.detalle`.

## Diferencias con el cargue anterior

- «345 días» se guarda como días (`dias`), no como meses.
- Los datos no reconocidos se corrigen en la pantalla en lugar de perderse.
- `contacto_respon` pasó de 80 a 255 caracteres (migración `2026_12_22_000094`).
  Lo que ya estaba cortado no se recupera.

## Dónde vive el código

| Parte | Archivo |
|---|---|
| Lógica | `modules/Almacen/Adquisiciones/` (`CarguePaaReader`, `CarguePaaValidator`, `PaaCatalog`, `PaaRecorder`, `PaaStore`, `PlantillaPaaSpreadsheet`) |
| Controlador | `app/Http/Controllers/Almacen/Movimientos/CarguePaaController.php` |
| Rutas | `routes/almacen.php` |
| Pantalla | `cargue.js`, `tabla_cargue.js` y `linea_cargue.js` en `assets/js/Almacen/Movimientos/PlanAdquisiciones/`, con la librería ([stylebook](../stylebook.md)) |
| Pruebas | `tests/Unit/Modules/Almacen/Adquisiciones/` |

Rutas, bajo `almacen/movimientos/plan-adquisiciones/cargue`: la página;
`plantilla/{oficial|sistema}`; y por POST `datos-iniciales`, `leer`, `validar` y
`guardar`.

Un rol sin permiso en la opción nueva usa el que tenga en la anterior
(`plan-menuPlanAnualAdquisiciones`). Para que la vea en el menú hay que darle el
permiso en la opción nueva.

## Cómo se verificó

Con un plan real en el formato oficial, sobre una copia de la base de desarrollo:
147 líneas leídas, la suma igual a la del archivo, las líneas incorrectas
corregidas en la pantalla y 82 guardadas (las otras 65 ya existían).
