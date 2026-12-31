# Nivel salarial (Parametrización)

Parametrización > Nómina > Nivel salarial: el salario mensual de cada nivel, **por
año**. Cada cargo tiene un nivel, y de ahí sale el salario de sus contratos. Tablas
`humnivelsalarial` y `hum_nivel_salarial_valores` (nivel, vigencia y valor).

| Pantalla | Ruta | Permiso |
|---|---|---|
| Buscar | `/parametrizacion/nomina/nivel-salarial/buscar` | `r` |
| Crear | `/parametrizacion/nomina/nivel-salarial/crear` | `w` |
| Ver y editar | `/parametrizacion/nomina/nivel-salarial/ver/{código}` | `r`; `u` para guardar, `d` para inactivar |

El botón **Norma** de cada año muestra quién fija el salario y los límites de ese año.
La pantalla no compara el salario con el límite.

## Qué salario se usa

- El del año. Si no tiene, el último anterior: en enero se sigue pagando el salario
  viejo hasta que sale el decreto, y después se paga el retroactivo. Antes del primer
  año registrado, ese primero.
- La regla está en un solo lugar, `NivelSalarialRepository::valorSql()`, y la usan
  todas las consultas.

| Dónde | De qué año |
|---|---|
| Preliquidación | El de la preliquidación |
| Retroactivos de la liquidación | El de la nómina |
| Vacaciones e incapacidades | El de la fecha inicial, aunque terminen en el siguiente |
| Contratos, su PDF y la búsqueda de cargos | El actual |

En vacaciones e incapacidades, al cambiar la fecha inicial, trae el salario del cargo que la
persona tenía ese día y vuelve a calcular. Una guardada conserva su salario mientras no cambie
de año ni de cargo.

## Reglas

- Nombre (sin repetir, hasta 100 letras) y al menos un año, con salario mayor que cero.
  No se repite el año.
- **Agregar año** no toca los anteriores. Corregir el valor de un año cambia lo que se
  calcule de nuevo en ese año; lo guardado no cambia.
- No se inactiva el nivel que tiene cargos activos.
- Cada cambio queda en Auditoría, con el salario anterior y el nuevo de cada año.

## Diferencias con la pantalla anterior

- Había un solo salario: cambiarlo para el año nuevo cambiaba también lo que se
  calculara del anterior. La migración
  `2026_12_29_000148_create_hum_nivel_salarial_valores` dejó el que había como el de 2026.
- El salario acepta centavos; antes se guardaba sin ellos.
- La auditoría pasó de `hum_auditoria`, sin detalle, a la general.
- Se eliminaron las páginas `hum-*nivelsalarial.php` y `mipg-nivelSalarial_*.php`, que
  hacían lo mismo sin auditoría y no estaban en el menú.

`humnivelsalarial.valor` queda con el salario del último año porque es obligatoria. No
la use: solo la leen `funciones*.inc` (`buscaescalas()`), los listados antiguos de
cargos y el cargue inicial `soporte_varios/ScriptNomina.php`.

## Cómo se verificó

Con una copia de los datos, el código anterior y el nuevo entregaron lo mismo en 2026
en los 50 contratos, la preliquidación, vacaciones e incapacidades. Al registrar 2027,
las consultas de 2026 no cambiaron.

## Dónde vive el código

- `modules/GestionHumana/NivelSalarial/`.
- Controlador: `app/Http/Controllers/Parametrizacion/Nomina/NivelSalarialController.php`.
- Pantallas: `assets/js/Parametrizacion/Nomina/NivelSalarial/` (`buscar.js`, `crear.js`, `ver.js`),
  sobre lo común de Nómina, `../comun/`, con el [stylebook](../stylebook.md).
- El salario de un contrato en una fecha: `modules/GestionHumana/Contrato/ContratoNomina.php`.
- Pruebas: `tests/Unit/Modules/GestionHumana/NivelSalarial/`.

| Método | Ruta | Qué hace |
|---|---|---|
| POST | `…/nivel-salarial/getDatosIniciales` | Las normas |
| POST | `…/nivel-salarial/getBuscar` | Los niveles, con el salario del año pedido |
| POST | `…/nivel-salarial/getDatos` | Uno, sus vecinos y sus cargos |
| POST | `…/nivel-salarial/guardar` | Crea o edita |
| POST | `…/nivel-salarial/cambiarEstado` | Inactiva o reactiva |

Reemplazan a los automáticos anteriores. Las rutas de las pantallas son las mismas.
