<?php

use App\Http\Controllers\ServiciosPublicos\Herramientas\ReversaFacturaController;
use App\Http\Controllers\ServiciosPublicos\Procesos\AcuerdoDoceController;
use App\Http\Controllers\ServiciosPublicos\Procesos\CargosAdicionalesController;
use App\Http\Controllers\ServiciosPublicos\Procesos\CargueLecturasController;
use App\Http\Controllers\ServiciosPublicos\Procesos\CriticasController;
use App\Http\Controllers\ServiciosPublicos\Procesos\OrdenEntregaRutaController;
use App\Http\Controllers\ServiciosPublicos\Procesos\RecaudoAnticipoController;
use App\Http\Controllers\ServiciosPublicos\Procesos\RecaudoDoceController;
use App\Http\Controllers\ServiciosPublicos\Procesos\UsuariosController;
use App\Http\Controllers\ServiciosPublicos\Recursos\ClasesUsoController;
use App\Http\Controllers\ServiciosPublicos\Recursos\EstratosController;
use App\Http\Controllers\ServiciosPublicos\Recursos\OtrosCobrosController;
use App\Http\Controllers\ServiciosPublicos\Recursos\ParametrosController;
use App\Http\Controllers\ServiciosPublicos\Recursos\RutasController;
use App\Http\Controllers\ServiciosPublicos\Recursos\ServiciosController;
use App\Http\Controllers\ServiciosPublicos\Recursos\TipoNovedadesController;
use Illuminate\Support\Facades\Route;

/* RECURSOS */

/* Parametros */
Route::any('servicios-publicos/recursos/parametros/crear', [ParametrosController::class, 'crear']);

/* Servicios */
Route::any('servicios-publicos/recursos/servicios/crear', [ServiciosController::class, 'crear']);
Route::any('servicios-publicos/recursos/servicios/buscar', [ServiciosController::class, 'buscar']);
Route::any('servicios-publicos/recursos/servicios/ver/{consecutivo?}', [ServiciosController::class, 'ver']);

/* Estratos */
Route::any('servicios-publicos/recursos/estratos/buscar', [EstratosController::class, 'buscar']);

/* Clases de uso */
Route::any('servicios-publicos/recursos/clases-uso/buscar', [ClasesUsoController::class, 'buscar']);

/* Tipo de novedades */
Route::any('servicios-publicos/recursos/tipo-novedades/crear', [TipoNovedadesController::class, 'crear']);
Route::any('servicios-publicos/recursos/tipo-novedades/buscar', [TipoNovedadesController::class, 'buscar']);
Route::any('servicios-publicos/recursos/tipo-novedades/ver/{consecutivo?}', [TipoNovedadesController::class, 'ver']);

/* Rutas */
Route::any('servicios-publicos/recursos/rutas/crear', [RutasController::class, 'crear']);
Route::any('servicios-publicos/recursos/rutas/buscar', [RutasController::class, 'buscar']);
Route::any('servicios-publicos/recursos/rutas/ver/{consecutivo?}', [RutasController::class, 'ver']);

/* otros cobros */
Route::any('servicios-publicos/recursos/otros-cobros/crear', [OtrosCobrosController::class, 'crear']);
Route::any('servicios-publicos/recursos/otros-cobros/buscar', [OtrosCobrosController::class, 'buscar']);
Route::any('servicios-publicos/recursos/otros-cobros/ver/{consecutivo?}', [OtrosCobrosController::class, 'ver']);

/* PROCESOS */

/* usuarios */
Route::any('servicios-publicos/procesos/usuarios/crear', [UsuariosController::class, 'crear']);
Route::any('servicios-publicos/procesos/usuarios/buscar', [UsuariosController::class, 'buscar']);
Route::any('servicios-publicos/procesos/usuarios/ver/{consecutivo?}', [UsuariosController::class, 'ver']);

/* orden de entrega ruta */
Route::any('servicios-publicos/procesos/orden-entrega-ruta/crear', [OrdenEntregaRutaController::class, 'crear']);

/* ingreso lecturas */
Route::any('servicios-publicos/procesos/cargue-lecturas/crear', [CargueLecturasController::class, 'crear']);
Route::any('servicios-publicos/procesos/cargue-lecturas/buscar', [CargueLecturasController::class, 'buscar']);

/* criticas */
Route::any('servicios-publicos/procesos/criticas/buscar', [CriticasController::class, 'buscar']);

/* Recaudo anticipo */
Route::any('servicios-publicos/procesos/recaudo-anticipo/crear', [RecaudoAnticipoController::class, 'crear']);
Route::any('servicios-publicos/procesos/recaudo-anticipo/ver/{consecutivo?}', [RecaudoAnticipoController::class, 'ver']);
Route::any('servicios-publicos/procesos/recaudo-anticipo/buscar', [RecaudoAnticipoController::class, 'buscar']);

/* Recaudo doce */
Route::any('servicios-publicos/procesos/recaudo-doce/crear', [RecaudoDoceController::class, 'crear']);
Route::any('servicios-publicos/procesos/recaudo-doce/ver/{consecutivo?}', [RecaudoDoceController::class, 'ver']);
Route::any('servicios-publicos/procesos/recaudo-doce/buscar', [RecaudoDoceController::class, 'buscar']);

/* Acuerdo doce */
Route::any('servicios-publicos/procesos/acuerdo-doce/crear', [AcuerdoDoceController::class, 'crear']);
Route::any('servicios-publicos/procesos/acuerdo-doce/ver/{consecutivo?}', [AcuerdoDoceController::class, 'ver']);
Route::any('servicios-publicos/procesos/acuerdo-doce/buscar', [AcuerdoDoceController::class, 'buscar']);

/* Cargos adicionales */
Route::any('servicios-publicos/procesos/cargo-adicional/crear', [CargosAdicionalesController::class, 'crear']);
Route::any('servicios-publicos/procesos/cargo-adicional/ver/{consecutivo?}', [CargosAdicionalesController::class, 'ver']);
Route::any('servicios-publicos/procesos/cargo-adicional/buscar', [CargosAdicionalesController::class, 'buscar']);

/* HERRAMIENTAS */

/* Reversa factura */
Route::any('servicios-publicos/herramientas/reversa-factura/buscar', [ReversaFacturaController::class, 'buscar']);
Route::any('servicios-publicos/herramientas/reversa-factura/crear', [ReversaFacturaController::class, 'crear']);
Route::any('servicios-publicos/herramientas/reversa-factura/ver/{consecutivo?}', [ReversaFacturaController::class, 'ver']);
