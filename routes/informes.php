<?php

use App\Http\Controllers\Informes\Contabilidad\Anexo6ContraloriaController;
use App\Http\Controllers\Informes\Contabilidad\CatalogosExogenaController;
use App\Http\Controllers\Informes\Contabilidad\CertificadoExogenaController;
use App\Http\Controllers\Informes\Contabilidad\ChipController;
use App\Http\Controllers\Informes\Contabilidad\ColumnasNominaController;
use App\Http\Controllers\Informes\Contabilidad\ConceptosExogenaController;
use App\Http\Controllers\Informes\Contabilidad\CuentasBancariasContraloriaController;
use App\Http\Controllers\Informes\Contabilidad\CuentasReciprocasController;
use App\Http\Controllers\Informes\Contabilidad\ExogenaTesoreriaController;
use App\Http\Controllers\Informes\Contabilidad\FormatoF01ContraloriaController;
use App\Http\Controllers\Informes\Contabilidad\FormatosExogenaController;
use App\Http\Controllers\Informes\Contabilidad\FormatosTesoreriaController;
use App\Http\Controllers\Informes\Contabilidad\ImportacionesChipController;
use App\Http\Controllers\Informes\Contabilidad\ImpuestosExogenaController;
use App\Http\Controllers\Informes\Contabilidad\InformacionExogenaController;
use App\Http\Controllers\Informes\Contabilidad\InformesContraloriaController;
use App\Http\Controllers\Informes\Contabilidad\RazonabilidadChipController;
use App\Http\Controllers\Informes\Contabilidad\ReciprocasChipController;
use App\Http\Controllers\Informes\Contabilidad\SaldosMovimientosChipController;
use App\Http\Controllers\Informes\Contabilidad\ValidarCuentasChipController;
use App\Http\Controllers\Informes\Contabilidad\ValidarSaldosChipController;
use App\Http\Controllers\Informes\Contabilidad\VariacionesTrimestralesChipController;
use App\Http\Controllers\Informes\Contratacion\ReporteContratosController;
use App\Http\Controllers\Informes\Presupuesto\AsignacionParametrosIngresoController;
use App\Http\Controllers\Informes\Presupuesto\FormatoFutController;
use App\Http\Controllers\Informes\Presupuesto\InformesFutController;
use App\Http\Controllers\Informes\Tesoreria\InformeCargueAdicController;
use App\Http\Controllers\Informes\Tesoreria\InformeCargueContratosController;
use App\Http\Controllers\Informes\Tesoreria\InformeLiquidacionContratosController;
use App\Http\Controllers\Tesoreria\Informes\InformeEgresosController;
use App\Http\Controllers\Tesoreria\Informes\InformePagoRubrosController;
use Illuminate\Support\Facades\Route;
use Modules\Contabilidad\Exogena\Catalogo\Catalogo;

/* Presupuesto */

Route::any('informes/presupuesto/parametrizacion-de-ingresos-fondos-especiales', [AsignacionParametrosIngresoController::class, 'index']);
Route::any('informes/presupuesto/fut/registro-presupuestal', [InformesFutController::class, 'registroPresupuestal']);
Route::any('informes/presupuesto/fut/formato-05', [FormatoFutController::class, 'formato5']);
Route::any('informes/presupuesto/fut/exportar-formato-05', [FormatoFutController::class, 'exportarFormato5']);

/* Tesoreria */

Route::any('informes/tesoreria/egresos', [InformeEgresosController::class, 'informe']);
Route::any('informes/tesoreria/pagos-por-rubro', [InformePagoRubrosController::class, 'informe']);
Route::any('informes/tesoreria/informe-cargue-contratos/reporte', [InformeCargueContratosController::class, 'InformeCargueContratos']);
Route::any('informes/tesoreria/informe-cargue-adic/reporte', [InformeCargueAdicController::class, 'InformeCargueAdic']);
Route::any('informes/tesoreria/informe-liquidacion-contratos/reporte', [InformeLiquidacionContratosController::class, 'InformeLiquidacionContratos']);

/* Contratacion */

// El reporte de contratos. Reemplaza ccpet-reporteContratos.
Route::redirect('ccpet-reporteContratos', 'informes/contratacion/contratos');
Route::get('informes/contratacion/contratos', [ReporteContratosController::class, 'reporte']);
Route::post('informes/contratacion/contratos/opciones', [ReporteContratosController::class, 'getOpciones']);
Route::post('informes/contratacion/contratos/datos', [ReporteContratosController::class, 'getDatos']);
Route::post('informes/contratacion/contratos/movimientos', [ReporteContratosController::class, 'getMovimientos']);
Route::get('informes/contratacion/contratos/pdf', [ReporteContratosController::class, 'pdf']);
Route::get('informes/contratacion/contratos/excel', [ReporteContratosController::class, 'excel']);

/* Contabilidad */

Route::get('informes/contabilidad/informacion-exogena', [InformacionExogenaController::class, 'menu']);
Route::get('informes/contabilidad/informacion-exogena/carga', [InformacionExogenaController::class, 'carga']);
Route::get('informes/contabilidad/informacion-exogena/carga/plantilla', [InformacionExogenaController::class, 'plantilla']);
Route::post('informes/contabilidad/informacion-exogena/carga/cargar', [InformacionExogenaController::class, 'cargar']);
Route::get('informes/contabilidad/informacion-exogena/generar', [InformacionExogenaController::class, 'generar']);
Route::post('informes/contabilidad/informacion-exogena/generar/formatos', [InformacionExogenaController::class, 'getFormatos']);
Route::post('informes/contabilidad/informacion-exogena/generar/getReporte', [InformacionExogenaController::class, 'getReporte']);
Route::post('informes/contabilidad/informacion-exogena/generar/excel', [InformacionExogenaController::class, 'excel']);
Route::get('informes/contabilidad/informacion-exogena/{catalogo}/buscar', [CatalogosExogenaController::class, 'buscar'])->whereIn('catalogo', Catalogo::slugs());
Route::get('informes/contabilidad/informacion-exogena/{catalogo}/crear', [CatalogosExogenaController::class, 'crear'])->whereIn('catalogo', Catalogo::slugs());
Route::get('informes/contabilidad/informacion-exogena/{catalogo}/ver/{id}', [CatalogosExogenaController::class, 'ver'])->whereIn('catalogo', Catalogo::slugs());
Route::post('informes/contabilidad/informacion-exogena/{catalogo}/busqueda', [CatalogosExogenaController::class, 'getBusqueda'])->whereIn('catalogo', Catalogo::slugs());
Route::post('informes/contabilidad/informacion-exogena/{catalogo}/datos', [CatalogosExogenaController::class, 'getDatos'])->whereIn('catalogo', Catalogo::slugs());
Route::post('informes/contabilidad/informacion-exogena/{catalogo}/guardar', [CatalogosExogenaController::class, 'guardar'])->whereIn('catalogo', Catalogo::slugs());
Route::post('informes/contabilidad/informacion-exogena/{catalogo}/actualizar', [CatalogosExogenaController::class, 'actualizar'])->whereIn('catalogo', Catalogo::slugs());
Route::post('informes/contabilidad/informacion-exogena/{catalogo}/estado', [CatalogosExogenaController::class, 'cambiarEstado'])->whereIn('catalogo', Catalogo::slugs());
Route::get('informes/contabilidad/informacion-exogena/configurar-conceptos/buscar', [ConceptosExogenaController::class, 'buscar']);
Route::get('informes/contabilidad/informacion-exogena/configurar-conceptos/crear', [ConceptosExogenaController::class, 'crear']);
Route::get('informes/contabilidad/informacion-exogena/configurar-conceptos/ver/{id}', [ConceptosExogenaController::class, 'ver']);
Route::post('informes/contabilidad/informacion-exogena/configurar-conceptos/busqueda', [ConceptosExogenaController::class, 'getBusqueda']);
Route::post('informes/contabilidad/informacion-exogena/configurar-conceptos/datos', [ConceptosExogenaController::class, 'getDatos']);
Route::post('informes/contabilidad/informacion-exogena/configurar-conceptos/guardar', [ConceptosExogenaController::class, 'guardar']);
Route::post('informes/contabilidad/informacion-exogena/configurar-conceptos/actualizar', [ConceptosExogenaController::class, 'actualizar']);
Route::post('informes/contabilidad/informacion-exogena/configurar-conceptos/estado', [ConceptosExogenaController::class, 'cambiarEstado']);
Route::get('informes/contabilidad/informacion-exogena/configurar-formatos/buscar', [FormatosExogenaController::class, 'buscar']);
Route::get('informes/contabilidad/informacion-exogena/configurar-formatos/crear', [FormatosExogenaController::class, 'crear']);
Route::get('informes/contabilidad/informacion-exogena/configurar-formatos/ver/{formato}', [FormatosExogenaController::class, 'ver']);
Route::post('informes/contabilidad/informacion-exogena/configurar-formatos/busqueda', [FormatosExogenaController::class, 'getBusqueda']);
Route::post('informes/contabilidad/informacion-exogena/configurar-formatos/datos', [FormatosExogenaController::class, 'getDatos']);
Route::post('informes/contabilidad/informacion-exogena/configurar-formatos/cuentas', [FormatosExogenaController::class, 'getCuentas']);
Route::post('informes/contabilidad/informacion-exogena/configurar-formatos/guardar', [FormatosExogenaController::class, 'guardar']);
Route::post('informes/contabilidad/informacion-exogena/configurar-formatos/actualizar', [FormatosExogenaController::class, 'actualizar']);

/* Contabilidad: Exógena Tesorería */

Route::get('informes/contabilidad/exogena-tesoreria', [ExogenaTesoreriaController::class, 'menu']);
Route::get('informes/contabilidad/exogena-tesoreria/documento-origen', [ExogenaTesoreriaController::class, 'documentoOrigen']);
// {impuesto}, not {formato}: a route with the same URI as another replaces it.
Route::get('informes/contabilidad/exogena-tesoreria/{impuesto}', [ImpuestosExogenaController::class, 'index'])->whereIn('impuesto', ['formato-1476', 'formato-1481']);
Route::post('informes/contabilidad/exogena-tesoreria/{impuesto}/datos', [ImpuestosExogenaController::class, 'datos'])->whereIn('impuesto', ['formato-1476', 'formato-1481']);
Route::post('informes/contabilidad/exogena-tesoreria/{impuesto}/excel', [ImpuestosExogenaController::class, 'excel'])->whereIn('impuesto', ['formato-1476', 'formato-1481']);
Route::get('informes/contabilidad/exogena-tesoreria/{certificado}', [CertificadoExogenaController::class, 'index'])->whereIn('certificado', ['certificado-220', 'certificado-220-1001']);
Route::post('informes/contabilidad/exogena-tesoreria/{certificado}/terceros', [CertificadoExogenaController::class, 'terceros'])->whereIn('certificado', ['certificado-220', 'certificado-220-1001']);
Route::post('informes/contabilidad/exogena-tesoreria/{certificado}/datos', [CertificadoExogenaController::class, 'datos'])->whereIn('certificado', ['certificado-220', 'certificado-220-1001']);
Route::post('informes/contabilidad/exogena-tesoreria/{certificado}/pdf', [CertificadoExogenaController::class, 'pdf'])->whereIn('certificado', ['certificado-220', 'certificado-220-1001']);

Route::controller(ColumnasNominaController::class)
    ->prefix('informes/contabilidad/exogena-tesoreria/columnas-2276')
    ->group(function () {
        Route::get('buscar', 'buscar');
        Route::get('crear', 'crear');
        Route::get('ver/{id}', 'ver');
        Route::post('busqueda', 'getBusqueda');
        Route::post('datos', 'getDatos');
        Route::post('guardar', 'guardar');
        Route::post('actualizar', 'actualizar');
        Route::post('estado', 'cambiarEstado');
        Route::post('eliminar', 'eliminar');
    });

Route::controller(FormatosTesoreriaController::class)
    ->prefix('informes/contabilidad/exogena-tesoreria/{formato}')
    ->whereIn('formato', ['formato-1001', 'formato-1001-2276', 'formato-1009', 'formato-2276'])
    ->group(function () {
        Route::get('buscar', 'buscar');
        Route::get('crear', 'crear');
        Route::get('ver/{id}', 'ver');
        Route::post('busqueda', 'getBusqueda');
        Route::post('datos', 'getDatos');
        Route::post('generar', 'generar');
        Route::post('guardar', 'guardar');
        Route::post('actualizar', 'actualizar');
        Route::post('excel', 'excel');
        Route::post('pdf', 'pdf');
        Route::post('csv', 'csv');
        Route::post('listado-csv', 'listadoCsv');
    });

/* Contabilidad: CHIP */

Route::get('informes/contabilidad/saldos-movimientos-chip', [ChipController::class, 'menu']);
Route::get('informes/contabilidad/saldos-movimientos-chip/importar-cuentas', [ImportacionesChipController::class, 'cuentas']);
Route::post('informes/contabilidad/saldos-movimientos-chip/importar-cuentas/datos', [ImportacionesChipController::class, 'getCuentas']);
Route::post('informes/contabilidad/saldos-movimientos-chip/importar-cuentas/revisar', [ImportacionesChipController::class, 'revisarCuentas']);
Route::post('informes/contabilidad/saldos-movimientos-chip/importar-cuentas/cargar', [ImportacionesChipController::class, 'cargarCuentas']);
Route::get('informes/contabilidad/saldos-movimientos-chip/importar-saldos', [ImportacionesChipController::class, 'saldos']);
Route::post('informes/contabilidad/saldos-movimientos-chip/importar-saldos/datos', [ImportacionesChipController::class, 'getSaldos']);
Route::post('informes/contabilidad/saldos-movimientos-chip/importar-saldos/revisar', [ImportacionesChipController::class, 'revisarSaldos']);
Route::post('informes/contabilidad/saldos-movimientos-chip/importar-saldos/cargar', [ImportacionesChipController::class, 'cargarSaldos']);
Route::get('informes/contabilidad/saldos-movimientos-chip/entidades-reciprocas', [ImportacionesChipController::class, 'entidades']);
Route::post('informes/contabilidad/saldos-movimientos-chip/entidades-reciprocas/datos', [ImportacionesChipController::class, 'getEntidades']);
Route::post('informes/contabilidad/saldos-movimientos-chip/entidades-reciprocas/revisar', [ImportacionesChipController::class, 'revisarEntidades']);
Route::post('informes/contabilidad/saldos-movimientos-chip/entidades-reciprocas/cargar', [ImportacionesChipController::class, 'cargarEntidades']);
Route::get('informes/contabilidad/saldos-movimientos-chip/validar-cuentas', [ValidarCuentasChipController::class, 'index']);
Route::post('informes/contabilidad/saldos-movimientos-chip/validar-cuentas/datos', [ValidarCuentasChipController::class, 'getDatos']);
Route::get('informes/contabilidad/saldos-movimientos-chip/cuentas-reciprocas', [CuentasReciprocasController::class, 'index']);
Route::post('informes/contabilidad/saldos-movimientos-chip/cuentas-reciprocas/datos', [CuentasReciprocasController::class, 'getDatos']);
Route::post('informes/contabilidad/saldos-movimientos-chip/cuentas-reciprocas/nombres', [CuentasReciprocasController::class, 'getNombres']);
Route::post('informes/contabilidad/saldos-movimientos-chip/cuentas-reciprocas/guardar', [CuentasReciprocasController::class, 'guardar']);
Route::get('informes/contabilidad/saldos-movimientos-chip/validar-saldos', [ValidarSaldosChipController::class, 'index']);
Route::post('informes/contabilidad/saldos-movimientos-chip/validar-saldos/datos', [ValidarSaldosChipController::class, 'getDatos']);
Route::post('informes/contabilidad/saldos-movimientos-chip/validar-saldos/excel', [ValidarSaldosChipController::class, 'excel']);
Route::post('informes/contabilidad/saldos-movimientos-chip/validar-saldos/pdf', [ValidarSaldosChipController::class, 'pdf']);
Route::get('informes/contabilidad/saldos-movimientos-chip/razonabilidad', [RazonabilidadChipController::class, 'index']);
Route::post('informes/contabilidad/saldos-movimientos-chip/razonabilidad/datos', [RazonabilidadChipController::class, 'getDatos']);
Route::post('informes/contabilidad/saldos-movimientos-chip/razonabilidad/excel', [RazonabilidadChipController::class, 'excel']);
Route::get('informes/contabilidad/saldos-movimientos-chip/saldos-movimientos', [SaldosMovimientosChipController::class, 'index']);
Route::post('informes/contabilidad/saldos-movimientos-chip/saldos-movimientos/datos', [SaldosMovimientosChipController::class, 'getDatos']);
Route::post('informes/contabilidad/saldos-movimientos-chip/saldos-movimientos/guardar', [SaldosMovimientosChipController::class, 'guardar']);
Route::post('informes/contabilidad/saldos-movimientos-chip/saldos-movimientos/excel', [SaldosMovimientosChipController::class, 'excel']);
Route::post('informes/contabilidad/saldos-movimientos-chip/saldos-movimientos/csv', [SaldosMovimientosChipController::class, 'csv']);
Route::post('informes/contabilidad/saldos-movimientos-chip/saldos-movimientos/txt', [SaldosMovimientosChipController::class, 'txt']);
Route::post('informes/contabilidad/saldos-movimientos-chip/saldos-movimientos/pdf', [SaldosMovimientosChipController::class, 'pdf']);
Route::get('informes/contabilidad/saldos-movimientos-chip/variaciones-trimestrales', [VariacionesTrimestralesChipController::class, 'index']);
Route::post('informes/contabilidad/saldos-movimientos-chip/variaciones-trimestrales/datos', [VariacionesTrimestralesChipController::class, 'getDatos']);
Route::post('informes/contabilidad/saldos-movimientos-chip/variaciones-trimestrales/nota', [VariacionesTrimestralesChipController::class, 'nota']);
Route::post('informes/contabilidad/saldos-movimientos-chip/variaciones-trimestrales/guardar-nota', [VariacionesTrimestralesChipController::class, 'guardarNota']);
Route::post('informes/contabilidad/saldos-movimientos-chip/variaciones-trimestrales/borrar-nota', [VariacionesTrimestralesChipController::class, 'borrarNota']);
Route::post('informes/contabilidad/saldos-movimientos-chip/variaciones-trimestrales/excel', [VariacionesTrimestralesChipController::class, 'excel']);
Route::post('informes/contabilidad/saldos-movimientos-chip/variaciones-trimestrales/csv', [VariacionesTrimestralesChipController::class, 'csv']);
Route::post('informes/contabilidad/saldos-movimientos-chip/variaciones-trimestrales/txt', [VariacionesTrimestralesChipController::class, 'txt']);
Route::get('informes/contabilidad/saldos-movimientos-chip/{variante}', [ReciprocasChipController::class, 'index'])->whereIn('variante', ['reciprocas', 'reciprocas-acumuladas']);
Route::post('informes/contabilidad/saldos-movimientos-chip/{variante}/datos', [ReciprocasChipController::class, 'getDatos'])->whereIn('variante', ['reciprocas', 'reciprocas-acumuladas']);
Route::post('informes/contabilidad/saldos-movimientos-chip/{variante}/excel', [ReciprocasChipController::class, 'excel'])->whereIn('variante', ['reciprocas', 'reciprocas-acumuladas']);
Route::post('informes/contabilidad/saldos-movimientos-chip/{variante}/csv', [ReciprocasChipController::class, 'txt'])->whereIn('variante', ['reciprocas', 'reciprocas-acumuladas']);

/* Contabilidad: Contraloria */

Route::get('informes/contabilidad/informes-contraloria', [InformesContraloriaController::class, 'menu']);
Route::get('informes/contabilidad/informes-contraloria/f01-agr', [FormatoF01ContraloriaController::class, 'reporte']);
Route::post('informes/contabilidad/informes-contraloria/f01-agr/datos', [FormatoF01ContraloriaController::class, 'getReporte']);
Route::post('informes/contabilidad/informes-contraloria/f01-agr/clasificar', [FormatoF01ContraloriaController::class, 'clasificar']);
Route::post('informes/contabilidad/informes-contraloria/f01-agr/txt', [FormatoF01ContraloriaController::class, 'txt']);
Route::post('informes/contabilidad/informes-contraloria/f01-agr/pdf', [FormatoF01ContraloriaController::class, 'pdf']);
Route::get('informes/contabilidad/informes-contraloria/anexo-6', [Anexo6ContraloriaController::class, 'reporte']);
Route::post('informes/contabilidad/informes-contraloria/anexo-6/opciones', [Anexo6ContraloriaController::class, 'getOpciones']);
Route::post('informes/contabilidad/informes-contraloria/anexo-6/datos', [Anexo6ContraloriaController::class, 'getReporte']);
Route::post('informes/contabilidad/informes-contraloria/anexo-6/excel', [Anexo6ContraloriaController::class, 'excel']);
Route::post('informes/contabilidad/informes-contraloria/anexo-6/pdf', [Anexo6ContraloriaController::class, 'pdf']);
Route::post('informes/contabilidad/informes-contraloria/anexo-6/cuentas', [Anexo6ContraloriaController::class, 'getCuentas']);
Route::get('informes/contabilidad/informes-contraloria/f03-cuentas-bancarias', [CuentasBancariasContraloriaController::class, 'reporte']);
Route::post('informes/contabilidad/informes-contraloria/f03-cuentas-bancarias/datos', [CuentasBancariasContraloriaController::class, 'getReporte']);
Route::post('informes/contabilidad/informes-contraloria/f03-cuentas-bancarias/txt', [CuentasBancariasContraloriaController::class, 'txt']);
Route::post('informes/contabilidad/informes-contraloria/f03-cuentas-bancarias/excel', [CuentasBancariasContraloriaController::class, 'excel']);
