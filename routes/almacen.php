<?php

use App\Http\Controllers\Almacen\Informes\SeguimientoPaaController;
use App\Http\Controllers\Almacen\Movimientos\AprobarSolicitudPaaController;
use App\Http\Controllers\Almacen\Movimientos\CarguePaaController;
use App\Http\Controllers\Almacen\Movimientos\CertificadoPaaController;
use App\Http\Controllers\Almacen\Movimientos\EntradaNoContableController;
use App\Http\Controllers\Almacen\Movimientos\KardexCatalogosController;
use App\Http\Controllers\Almacen\Movimientos\KardexDocumentosController;
use App\Http\Controllers\Almacen\Movimientos\KardexMenuController;
use App\Http\Controllers\Almacen\Movimientos\KardexParametrosController;
use App\Http\Controllers\Almacen\Movimientos\KardexReportesController;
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

/* Kardex de prueba: todo cuelga de la opción de su menú */
Route::get('almacen/movimientos/kardex/menu', [KardexMenuController::class, 'menu']);

Route::get('almacen/movimientos/kardex/documentos/buscar', [KardexDocumentosController::class, 'buscar']);
Route::get('almacen/movimientos/kardex/documentos/crear', [KardexDocumentosController::class, 'crear']);
Route::get('almacen/movimientos/kardex/documentos/ver/{id}', [KardexDocumentosController::class, 'ver'])->whereNumber('id');
Route::post('almacen/movimientos/kardex/documentos/busqueda', [KardexDocumentosController::class, 'getBusqueda']);
Route::post('almacen/movimientos/kardex/documentos/numero', [KardexDocumentosController::class, 'getNumero']);
Route::post('almacen/movimientos/kardex/documentos/articulos', [KardexDocumentosController::class, 'getArticulos']);
Route::post('almacen/movimientos/kardex/documentos/terceros', [KardexDocumentosController::class, 'getTerceros']);
Route::post('almacen/movimientos/kardex/documentos/devolvibles', [KardexDocumentosController::class, 'getDevolvibles']);
Route::post('almacen/movimientos/kardex/documentos/existencia', [KardexDocumentosController::class, 'getExistencia']);
Route::post('almacen/movimientos/kardex/documentos/guardar', [KardexDocumentosController::class, 'guardar']);
Route::post('almacen/movimientos/kardex/documentos/descartar', [KardexDocumentosController::class, 'descartar']);
Route::post('almacen/movimientos/kardex/documentos/revertir', [KardexDocumentosController::class, 'revertir']);
Route::post('almacen/movimientos/kardex/documentos/anular', [KardexDocumentosController::class, 'anular']);

Route::get('almacen/movimientos/kardex/catalogos/{catalogo}/buscar', [KardexCatalogosController::class, 'buscar']);
Route::post('almacen/movimientos/kardex/catalogos/{catalogo}/busqueda', [KardexCatalogosController::class, 'getBusqueda']);
Route::post('almacen/movimientos/kardex/catalogos/{catalogo}/guardar', [KardexCatalogosController::class, 'guardar']);

Route::get('almacen/movimientos/kardex/parametros', [KardexParametrosController::class, 'ver']);
Route::post('almacen/movimientos/kardex/parametros/guardar', [KardexParametrosController::class, 'guardar']);

Route::get('almacen/movimientos/kardex/reportes/{reporte}', [KardexReportesController::class, 'ver']);
Route::post('almacen/movimientos/kardex/reportes/{reporte}/getReporte', [KardexReportesController::class, 'getReporte']);
Route::post('almacen/movimientos/kardex/reportes/{reporte}/exportar', [KardexReportesController::class, 'exportar']);

/* INFORMES */

/* Seguimiento de plan anual de adquisiciones */
Route::any('almacen/informes/seguimiento/paa', [SeguimientoPaaController::class, 'buscar']);
