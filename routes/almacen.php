<?php

use App\Http\Controllers\Almacen\Informes\SeguimientoPaaController;
use App\Http\Controllers\Almacen\Inventario\ArticulosController;
use App\Http\Controllers\Almacen\Inventario\EntradasController;
use App\Http\Controllers\Almacen\Inventario\ExistenciasController;
use App\Http\Controllers\Almacen\Inventario\KardexController;
use App\Http\Controllers\Almacen\Inventario\SalidasController;
use App\Http\Controllers\Almacen\Inventario\TrasladosController;
use App\Http\Controllers\Almacen\Movimientos\AprobarSolicitudPaaController;
use App\Http\Controllers\Almacen\Movimientos\CarguePaaController;
use App\Http\Controllers\Almacen\Movimientos\CertificadoPaaController;
use App\Http\Controllers\Almacen\Movimientos\EntradaNoContableController;
use App\Http\Controllers\Almacen\Movimientos\PlanAdquisicionesController;
use App\Http\Controllers\Almacen\Movimientos\SalidaNoContableController;
use App\Http\Controllers\Almacen\Movimientos\SolicitudPaaController;
use App\Http\Controllers\Almacen\Recursos\ArticuloController;
use App\Http\Controllers\Almacen\Recursos\UnidadController;
use Illuminate\Support\Facades\Route;

/* RECURSOS */

/* Unidad de medida */
Route::any('almacen/recursos/unidad/buscar', [UnidadController::class, 'buscar']);
Route::any('almacen/recursos/unidad/crear', [UnidadController::class, 'crear']);
Route::any('almacen/recursos/unidad/ver/{consecutivo?}', [UnidadController::class, 'ver']);

/* articulos */
Route::any('almacen/recursos/articulo/buscar', [ArticuloController::class, 'buscar']);
Route::any('almacen/recursos/articulo/crear', [ArticuloController::class, 'crear']);
Route::any('almacen/recursos/articulo/ver/{consecutivo?}', [ArticuloController::class, 'ver']);

/* MOVIMIENTOS */

/* SCAFFOLD:EntradaNoContable — Entrada no contable */
Route::any('almacen/movimientos/entrada-no-contable/crear', [EntradaNoContableController::class, 'crear']);
Route::any('almacen/movimientos/entrada-no-contable/buscar', [EntradaNoContableController::class, 'buscar']);
Route::any('almacen/movimientos/entrada-no-contable/ver/{consecutivo?}', [EntradaNoContableController::class, 'ver']);
Route::any('almacen/movimientos/entrada-no-contable/pdf/{identificador?}', [EntradaNoContableController::class, 'pdf']);

/* SCAFFOLD:SalidaNoContable — Salida no contable */
Route::any('almacen/movimientos/salida-no-contable/crear', [SalidaNoContableController::class, 'crear']);
Route::any('almacen/movimientos/salida-no-contable/buscar', [SalidaNoContableController::class, 'buscar']);
Route::any('almacen/movimientos/salida-no-contable/ver/{consecutivo?}', [SalidaNoContableController::class, 'ver']);
Route::any('almacen/movimientos/salida-no-contable/pdf/{identificador?}', [SalidaNoContableController::class, 'pdf']);
/* /SCAFFOLD:SalidaNoContable */

/* Plan anual de adquisiciones */
Route::get('almacen/movimientos/plan-adquisiciones/buscar', [PlanAdquisicionesController::class, 'buscar']);
Route::get('almacen/movimientos/plan-adquisiciones/crear', [PlanAdquisicionesController::class, 'crear']);
Route::get('almacen/movimientos/plan-adquisiciones/ver/{id}', [PlanAdquisicionesController::class, 'ver'])->whereNumber('id');
Route::post('almacen/movimientos/plan-adquisiciones/busqueda', [PlanAdquisicionesController::class, 'getBusqueda']);
Route::post('almacen/movimientos/plan-adquisiciones/datos-iniciales', [PlanAdquisicionesController::class, 'getDatosIniciales']);
Route::post('almacen/movimientos/plan-adquisiciones/productos', [PlanAdquisicionesController::class, 'getProductos']);
Route::post('almacen/movimientos/plan-adquisiciones/datos', [PlanAdquisicionesController::class, 'getDatos']);
Route::post('almacen/movimientos/plan-adquisiciones/numero', [PlanAdquisicionesController::class, 'getNumero']);
Route::post('almacen/movimientos/plan-adquisiciones/guardar', [PlanAdquisicionesController::class, 'guardar']);
Route::post('almacen/movimientos/plan-adquisiciones/anular', [PlanAdquisicionesController::class, 'anular']);
Route::post('almacen/movimientos/plan-adquisiciones/excel', [PlanAdquisicionesController::class, 'excel']);
Route::post('almacen/movimientos/plan-adquisiciones/pdf-listado', [PlanAdquisicionesController::class, 'pdfListado']);
Route::post('almacen/movimientos/plan-adquisiciones/constancia', [PlanAdquisicionesController::class, 'constancia']);

/* Plan anual de adquisiciones: cargue masivo */
Route::get('almacen/movimientos/plan-adquisiciones/cargue', [CarguePaaController::class, 'crear']);
Route::get('almacen/movimientos/plan-adquisiciones/cargue/plantilla/{tipo}', [CarguePaaController::class, 'plantilla']);
Route::post('almacen/movimientos/plan-adquisiciones/cargue/datos-iniciales', [CarguePaaController::class, 'getDatosIniciales']);
Route::post('almacen/movimientos/plan-adquisiciones/cargue/leer', [CarguePaaController::class, 'leer']);
Route::post('almacen/movimientos/plan-adquisiciones/cargue/validar', [CarguePaaController::class, 'validar']);
Route::post('almacen/movimientos/plan-adquisiciones/cargue/guardar', [CarguePaaController::class, 'guardar']);

/* Solicitudes de certificado y de modificación del PAA */
Route::get('almacen/movimientos/solicitud-paa/buscar', [SolicitudPaaController::class, 'buscar']);
Route::get('almacen/movimientos/solicitud-paa/crear', [SolicitudPaaController::class, 'crear']);
Route::get('almacen/movimientos/solicitud-paa/ver/{id}', [SolicitudPaaController::class, 'ver'])->whereNumber('id');
Route::post('almacen/movimientos/solicitud-paa/busqueda', [SolicitudPaaController::class, 'getBusqueda']);
Route::post('almacen/movimientos/solicitud-paa/datos-iniciales', [SolicitudPaaController::class, 'getDatosIniciales']);
Route::post('almacen/movimientos/solicitud-paa/paas', [SolicitudPaaController::class, 'getPaas']);
Route::post('almacen/movimientos/solicitud-paa/paa', [SolicitudPaaController::class, 'getPaa']);
Route::post('almacen/movimientos/solicitud-paa/productos', [SolicitudPaaController::class, 'getProductos']);
Route::post('almacen/movimientos/solicitud-paa/datos', [SolicitudPaaController::class, 'getDatos']);
Route::post('almacen/movimientos/solicitud-paa/numero', [SolicitudPaaController::class, 'getNumero']);
Route::post('almacen/movimientos/solicitud-paa/guardar', [SolicitudPaaController::class, 'guardar']);
Route::post('almacen/movimientos/solicitud-paa/anular', [SolicitudPaaController::class, 'anular']);
Route::post('almacen/movimientos/solicitud-paa/pdf', [SolicitudPaaController::class, 'pdf']);

/* Aprobación de las solicitudes del PAA */
Route::get('almacen/movimientos/aprobar-solicitud-paa/buscar', [AprobarSolicitudPaaController::class, 'buscar']);
Route::get('almacen/movimientos/aprobar-solicitud-paa/ver/{id}', [AprobarSolicitudPaaController::class, 'ver'])->whereNumber('id');
Route::post('almacen/movimientos/aprobar-solicitud-paa/busqueda', [AprobarSolicitudPaaController::class, 'getBusqueda']);
Route::post('almacen/movimientos/aprobar-solicitud-paa/datos', [AprobarSolicitudPaaController::class, 'getDatos']);
Route::post('almacen/movimientos/aprobar-solicitud-paa/numero', [AprobarSolicitudPaaController::class, 'getNumero']);
Route::post('almacen/movimientos/aprobar-solicitud-paa/aprobar', [AprobarSolicitudPaaController::class, 'aprobar']);
Route::post('almacen/movimientos/aprobar-solicitud-paa/devolver', [AprobarSolicitudPaaController::class, 'devolver']);
Route::post('almacen/movimientos/aprobar-solicitud-paa/cambiar-certificado', [AprobarSolicitudPaaController::class, 'cambiarCertificado']);
Route::post('almacen/movimientos/aprobar-solicitud-paa/anular', [AprobarSolicitudPaaController::class, 'anular']);
Route::post('almacen/movimientos/aprobar-solicitud-paa/pdf', [AprobarSolicitudPaaController::class, 'pdf']);
Route::post('almacen/movimientos/aprobar-solicitud-paa/certificado', [AprobarSolicitudPaaController::class, 'certificado']);

/* certificado de paa */
Route::any('almacen/movimientos/certificado-paa/buscar', [CertificadoPaaController::class, 'buscar']);
Route::any('almacen/movimientos/certificado-paa/ver/{consecutivo?}', [CertificadoPaaController::class, 'ver']);

/* INFORMES */

/* Seguimiento de plan anual de adquisiciones */
Route::any('almacen/informes/seguimiento/paa', [SeguimientoPaaController::class, 'buscar']);

/* INVENTARIO PERMANENTE */

Route::get('almacen/inventario/articulos/buscar', [ArticulosController::class, 'buscar']);
Route::post('almacen/inventario/articulos/busqueda', [ArticulosController::class, 'getBusqueda']);
Route::post('almacen/inventario/articulos/guardar', [ArticulosController::class, 'guardar']);

/* Entradas, salidas y traslados: la misma pantalla para los tres */
foreach (['entradas' => EntradasController::class, 'salidas' => SalidasController::class, 'traslados' => TrasladosController::class] as $documentos => $controller) {
    Route::get("almacen/inventario/{$documentos}/buscar", [$controller, 'buscar']);
    Route::get("almacen/inventario/{$documentos}/crear", [$controller, 'crear']);
    Route::get("almacen/inventario/{$documentos}/ver/{id}", [$controller, 'ver'])->whereNumber('id');
    Route::post("almacen/inventario/{$documentos}/busqueda", [$controller, 'getBusqueda']);
    Route::post("almacen/inventario/{$documentos}/datos", [$controller, 'getDatos']);
    Route::post("almacen/inventario/{$documentos}/numero", [$controller, 'getNumero']);
    Route::post("almacen/inventario/{$documentos}/articulos", [$controller, 'getArticulos']);
    Route::post("almacen/inventario/{$documentos}/capas", [$controller, 'getCapas']);
    Route::post("almacen/inventario/{$documentos}/terceros", [$controller, 'getTerceros']);
    Route::post("almacen/inventario/{$documentos}/cuentas", [$controller, 'getCuentas']);
    Route::post("almacen/inventario/{$documentos}/guardar", [$controller, 'guardar']);
    Route::post("almacen/inventario/{$documentos}/reversar", [$controller, 'reversar']);
    Route::post("almacen/inventario/{$documentos}/excel", [$controller, 'excel']);
    Route::post("almacen/inventario/{$documentos}/pdf", [$controller, 'pdf']);
}

Route::post('almacen/inventario/entradas/registros', [EntradasController::class, 'getRegistros']);

Route::get('almacen/inventario/kardex/buscar', [KardexController::class, 'buscar']);
Route::post('almacen/inventario/kardex/articulos', [KardexController::class, 'getArticulos']);
Route::post('almacen/inventario/kardex/getReporte', [KardexController::class, 'getReporte']);
Route::post('almacen/inventario/kardex/excel', [KardexController::class, 'excel']);
Route::post('almacen/inventario/kardex/pdf', [KardexController::class, 'pdf']);

Route::get('almacen/inventario/existencias/buscar', [ExistenciasController::class, 'buscar']);
Route::post('almacen/inventario/existencias/busqueda', [ExistenciasController::class, 'getBusqueda']);
Route::post('almacen/inventario/existencias/excel', [ExistenciasController::class, 'excel']);
Route::post('almacen/inventario/existencias/pdf', [ExistenciasController::class, 'pdf']);
