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
Route::any('servicios-publicos/recursos/parametros/crear/{params?}', [ParametrosController::class, 'crear'])->where('params', '.*');

/* Servicios */
Route::any('servicios-publicos/recursos/servicios/crear/{params?}', [ServiciosController::class, 'crear'])->where('params', '.*');
Route::any('servicios-publicos/recursos/servicios/buscar/{params?}', [ServiciosController::class, 'buscar'])->where('params', '.*');
Route::any('servicios-publicos/recursos/servicios/ver/{params?}', [ServiciosController::class, 'ver'])->where('params', '.*');

/* Estratos */
Route::any('servicios-publicos/recursos/estratos/buscar/{params?}', [EstratosController::class, 'buscar'])->where('params', '.*');

/* Clases de uso */
Route::any('servicios-publicos/recursos/clases-uso/buscar/{params?}', [ClasesUsoController::class, 'buscar'])->where('params', '.*');

/* Tipo de novedades */
Route::any('servicios-publicos/recursos/tipo-novedades/crear/{params?}', [TipoNovedadesController::class, 'crear'])->where('params', '.*');
Route::any('servicios-publicos/recursos/tipo-novedades/buscar/{params?}', [TipoNovedadesController::class, 'buscar'])->where('params', '.*');
Route::any('servicios-publicos/recursos/tipo-novedades/ver/{params?}', [TipoNovedadesController::class, 'ver'])->where('params', '.*');

/* Rutas */
Route::any('servicios-publicos/recursos/rutas/crear/{params?}', [RutasController::class, 'crear'])->where('params', '.*');
Route::any('servicios-publicos/recursos/rutas/buscar/{params?}', [RutasController::class, 'buscar'])->where('params', '.*');
Route::any('servicios-publicos/recursos/rutas/ver/{params?}', [RutasController::class, 'ver'])->where('params', '.*');

/* otros cobros */
Route::any('servicios-publicos/recursos/otros-cobros/crear/{params?}', [OtrosCobrosController::class, 'crear'])->where('params', '.*');
Route::any('servicios-publicos/recursos/otros-cobros/buscar/{params?}', [OtrosCobrosController::class, 'buscar'])->where('params', '.*');
Route::any('servicios-publicos/recursos/otros-cobros/ver/{params?}', [OtrosCobrosController::class, 'ver'])->where('params', '.*');

/* PROCESOS */

/* usuarios */
Route::any('servicios-publicos/procesos/usuarios/crear/{params?}', [UsuariosController::class, 'crear'])->where('params', '.*');
Route::any('servicios-publicos/procesos/usuarios/buscar/{params?}', [UsuariosController::class, 'buscar'])->where('params', '.*');
Route::any('servicios-publicos/procesos/usuarios/ver/{params?}', [UsuariosController::class, 'ver'])->where('params', '.*');

/* orden de entrega ruta */
Route::any('servicios-publicos/procesos/orden-entrega-ruta/crear/{params?}', [OrdenEntregaRutaController::class, 'crear'])->where('params', '.*');

/* ingreso lecturas */
Route::any('servicios-publicos/procesos/cargue-lecturas/crear/{params?}', [CargueLecturasController::class, 'crear'])->where('params', '.*');
Route::any('servicios-publicos/procesos/cargue-lecturas/buscar/{params?}', [CargueLecturasController::class, 'buscar'])->where('params', '.*');

/* criticas */
Route::any('servicios-publicos/procesos/criticas/buscar/{params?}', [CriticasController::class, 'buscar'])->where('params', '.*');

/* Recaudo anticipo */
Route::any('servicios-publicos/procesos/recaudo-anticipo/crear/{params?}', [RecaudoAnticipoController::class, 'crear'])->where('params', '.*');
Route::any('servicios-publicos/procesos/recaudo-anticipo/ver/{params?}', [RecaudoAnticipoController::class, 'ver'])->where('params', '.*');
Route::any('servicios-publicos/procesos/recaudo-anticipo/buscar/{params?}', [RecaudoAnticipoController::class, 'buscar'])->where('params', '.*');

/* Recaudo doce */
Route::any('servicios-publicos/procesos/recaudo-doce/crear/{params?}', [RecaudoDoceController::class, 'crear'])->where('params', '.*');
Route::any('servicios-publicos/procesos/recaudo-doce/ver/{params?}', [RecaudoDoceController::class, 'ver'])->where('params', '.*');
Route::any('servicios-publicos/procesos/recaudo-doce/buscar/{params?}', [RecaudoDoceController::class, 'buscar'])->where('params', '.*');

/* Acuerdo doce */
Route::any('servicios-publicos/procesos/acuerdo-doce/crear/{params?}', [AcuerdoDoceController::class, 'crear'])->where('params', '.*');
Route::any('servicios-publicos/procesos/acuerdo-doce/ver/{params?}', [AcuerdoDoceController::class, 'ver'])->where('params', '.*');
Route::any('servicios-publicos/procesos/acuerdo-doce/buscar/{params?}', [AcuerdoDoceController::class, 'buscar'])->where('params', '.*');

/* Cargos adicionales */
Route::any('servicios-publicos/procesos/cargo-adicional/crear/{params?}', [CargosAdicionalesController::class, 'crear'])->where('params', '.*');
Route::any('servicios-publicos/procesos/cargo-adicional/ver/{params?}', [CargosAdicionalesController::class, 'ver'])->where('params', '.*');
Route::any('servicios-publicos/procesos/cargo-adicional/buscar/{params?}', [CargosAdicionalesController::class, 'buscar'])->where('params', '.*');

/* HERRAMIENTAS */

/* Reversa factura */
Route::any('servicios-publicos/herramientas/reversa-factura/buscar/{params?}', [ReversaFacturaController::class, 'buscar'])->where('params', '.*');
Route::any('servicios-publicos/herramientas/reversa-factura/crear/{params?}', [ReversaFacturaController::class, 'crear'])->where('params', '.*');
Route::any('servicios-publicos/herramientas/reversa-factura/ver/{params?}', [ReversaFacturaController::class, 'ver'])->where('params', '.*');
