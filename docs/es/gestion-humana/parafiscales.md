# Parafiscales de nómina (Parametrización)

Parametrización > Nómina > Parafiscales: los aportes de la entidad y los descuentos de
ley del empleado, con su porcentaje y, por sector, sus conceptos contables. Tablas
`humparafiscalesccpet` y `humparafiscalesccpet_det`.

| Pantalla | Ruta | Permiso |
|---|---|---|
| Buscar | `/parametrizacion/nomina/parafiscales/buscar` | `r` |
| Crear | `/parametrizacion/nomina/parafiscales/crear` | `w` |
| Ver y editar | `/parametrizacion/nomina/parafiscales/ver/{código}` | `r`; `u` para guardar, `d` para inactivar |

El botón **Norma** muestra la del aporte, según el campo de
[Parámetros de nómina](parametros-nomina.md) en que está. Si no está en ninguno, y al
crear, muestra las cuatro: salud, pensión, ARL y parafiscales.

## Reglas

- El código lo pone el sistema: dos cifras, el siguiente al mayor, hasta 99.
- Nombre (sin repetir), tipo (aporte o descuento) y porcentaje de 0 a 100, con cuatro
  decimales como máximo.
- Una fila de conceptos por sector: no aplica, público o privado. No se repite el
  sector, porque los cálculos solo leen la primera. Los cuatro de funcionamiento e
  inversión son obligatorios; los de comercialización, no.
- Un concepto nuevo debe existir en su lista; uno que ya estaba no se revisa.
- No se inactiva el que está en Parámetros de nómina.
- Lo guardado se usa en las liquidaciones nuevas; las guardadas no cambian.
- Cada cambio queda en Auditoría, con las filas agregadas y eliminadas.

## Lo que se conserva

- El cálculo de aportes busca los códigos fijos 25, 26, 28 y 30 a 33
  (`HelperNomina::getParafiscales()`) y no mira el estado: uno nuevo se puede crear,
  pero todavía no entra en la liquidación.

## Diferencias con la pantalla anterior

- Editar e inactivar pasaban valores que la consulta no recibía; ahora se guardan en
  una sola transacción.
- Si las filas no cambian, no se borran y escriben otra vez.
- La auditoría pasó de `hum_auditoria`, sin detalle, a la general.

## Dónde vive el código

- `modules/GestionHumana/Parafiscal/` y `modules/GestionHumana/Catalogo/`.
- Controlador: `app/Http/Controllers/Parametrizacion/Nomina/ParafiscalesController.php`.
- Vistas: `Vistas/Parametrizacion/Nomina/Parafiscales/`. JS:
  `assets/js/Parametrizacion/Nomina/parafiscales.js` y `opciones_nomina.js`, sobre
  `assets/js/Parametrizacion/parametro_comun.js`.
- Pruebas: `tests/Unit/Modules/GestionHumana/Parafiscal/`.

| Método | Ruta | Qué hace |
|---|---|---|
| POST | `…/parafiscales/getDatosIniciales` | Conceptos, sectores y normas |
| POST | `…/parafiscales/getBuscar` | Los parafiscales |
| POST | `…/parafiscales/getDatos` | Uno y sus vecinos |
| POST | `…/parafiscales/guardar` | Crea o edita |
| POST | `…/parafiscales/cambiarEstado` | Inactiva o reactiva |

Reemplazan a los automáticos anteriores. Las rutas de las pantallas son las mismas.
