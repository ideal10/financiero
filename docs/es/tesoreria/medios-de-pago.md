# Medios de pago

Parametrización › Tesorería › Medios de Pago. Son los medios sin situación de fondos (SSF):
lo que se recauda, se paga o se descuenta sin pasar por un banco de la entidad (FONPET, ADRES,
ministerios). Hay dos usos, cada uno con su tabla y sus números:

| Uso | Tabla | Dónde se escoge |
|---|---|---|
| Tesorería (`T`) | `tesomediodepago` | egresos, egresos no presupuestales, recaudos de transferencias y del SGR |
| Nómina (`N`) | `tesomediodepagossf` | descuentos de nómina SSF |

Reemplaza `teso-mediosdepagonew.php`, `teso-mediosdepagonewbuscar.php`,
`teso-mediosdepagoneweditar.php`, `teso-buscamediosdepago.php` y
`vue/tesoreria/teso-mediosdepagonew.{js,php}`, que se eliminaron. La búsqueda de terceros de
Aprobar nómina, que usaba ese último, pasó a `vue/gestion_humana/hum-aprobarnomina.php`.

## Qué hace

| Pantalla | URL | Permiso |
|---|---|---|
| Buscar | `parametrizacion/tesoreria/medios-pago/buscar` | `r` |
| Crear | `parametrizacion/tesoreria/medios-pago/crear` | `w` |
| Ver | `parametrizacion/tesoreria/medios-pago/ver/{codigo}` | `r`; `u` para activar o desactivar |
| Editar | `parametrizacion/tesoreria/medios-pago/editar/{codigo}` | `u` (sin él, abre Ver) |

El código de la URL lleva el uso y el número: `T2`, `N1`. Buscar junta los dos usos (antes
eran dos pestañas) y se filtra por texto, uso, situación y anomalía. Ver dice en cuántos
documentos activos está, el último y cuánto suman.

## Reglas

| Regla | Dónde |
|---|---|
| El número es el mayor más uno, hasta 999: los documentos guardan tres cifras | `MedioPagoRepository::nextNumber()` |
| En Nómina se salta el número de una variable de descuento: la [declaración de retenciones](declaracion-retenciones.md) no los distingue | `MedioPagoRepository::nextNumber()` |
| La cuenta contable es auxiliar y está activa | `MedioPagoRecorder` |
| Los de Tesorería llevan un tercero activo; los de Nómina, ninguno | `MedioPagoForm`, `MedioPagoRecorder` |
| Dos activos de Tesorería no comparten tercero: el recaudo guarda el NIT y no se sabría cuál fue | `MedioPagoRecorder` |
| No cambia el tercero que ya está en un recaudo, ni el uso | `MedioPagoRecorder::update()` |
| No se repite el nombre en el mismo uso | `MedioPagoRecorder` |
| Uno inactivo no se ofrece en los documentos nuevos; los guardados no cambian | los catálogos de cada documento |
| Si la tabla de Nómina, que no tiene llave, trae un número repetido, no se deja cambiar | `MedioPagoRecorder::locked()` |

**Lo que avisa** (`MedioPagoParametrizacion`). Errores: número repetido; cuenta contable que
falta, no existe o no recibe movimientos; tercero que falta, no existe o se repite. Por
revisar: tercero inactivo, o una cuenta contable que es de una cuenta bancaria.

**Auditoría** (función "Medios de pago"): al crear, todos los datos; al editar, activar o
desactivar, solo lo que cambió, antes → después.

## Dónde vive el código

- Dominio: `modules/Tesoreria/MedioPago/`.
- Controlador: `app/Http/Controllers/Parametrizacion/Tesoreria/MediosPagoController.php`, con
  `CatalogoTesoreriaController`, que comparte con [Cuentas bancarias](cuentas-bancarias.md).
- Rutas: `routes/parametrizacion.php`.
- Vistas: `Vistas/Parametrizacion/Tesoreria/MediosPago/`.
- Vue: `assets/js/Parametrizacion/Tesoreria/medios_pago.js` y `catalogo_comun.js`.
- Menú: la opción conserva su llave (`opciones.legacy.493`) y con ella los permisos; la
  migración es la misma de Cuentas bancarias.
- Pruebas: `tests/Unit/Modules/Tesoreria/MedioPago/`.

## Endpoints

Todos bajo `parametrizacion/tesoreria/medios-pago/`, por POST:

| Ruta | Entrada | Salida |
|---|---|---|
| `busqueda` | — | todos los medios con sus anomalías |
| `datos-iniciales` | — | el número siguiente de cada uso |
| `datos` | `codigo` | el medio, sus usos, sus vecinos y sus anomalías |
| `cuentas-contables` | `buscar` | cuentas auxiliares |
| `terceros` | `keyword`, `person` | terceros |
| `guardar` | `uso`, `nombre`, `cuenta`, `tercero` | `codigo` |
| `actualizar` | `codigo` y lo mismo | `codigo` |
| `estado` | `codigo`, `estado` (S o N) | mensaje |
| `excel` | `texto`, `situacion`, `anomalia`, `use` | `medios_de_pago.xlsx` |

## Equivalencia y diferencias

Las tablas no cambian y se leen los 5 medios de la base `financiero`. Cambió a propósito:

- Cada acción pide su permiso, los datos no se pegan al SQL y todo va en una transacción con
  su auditoría. Antes no había ninguna de las tres, y el guardado ni siquiera pedía sesión.
- El número lo asigna el sistema; antes se digitaba.
- Se pueden activar y desactivar; antes no había cómo.

Se probó en el navegador con lecturas reales y el guardado simulado. Falta guardar en la
aplicación.
