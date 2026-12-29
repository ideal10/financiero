<?php
/**
 * Informes Contraloría > F01 AGR, administración central y regalías. Datos y
 * métodos: assets/js/Informes/Contabilidad/contraloria_f01.js.
 *
 * @var array{entidad: \Modules\Contabilidad\Contraloria\Entidad, puede_clasificar: bool} $data
 */
headerAdmin(['seccion' => true] + $data);
$entidad = $data['entidad'];
$e = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
?>
    <p class="nota-ayuda" :class="{ 'nota-ayuda--alerta': isDesactualizado }" role="status">{{ strAviso }}</p>
    <div v-show="!isFiltrosOcultos">
        <div class="formulario-fila">
            <div class="form-control campo-md">
                <label class="form-label" for="fecha">Fecha inicial<span class="text-danger">*</span></label>
                <input type="date" id="fecha" v-model="objFiltros.fecha">
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="fecha2">Fecha final<span class="text-danger">*</span></label>
                <input type="date" id="fecha2" v-model="objFiltros.fecha2">
            </div>
            <div class="form-control campo-sm">
                <label class="form-label" for="reglas" title="En el TXT, cambia el signo de los saldos de las clases 2, 3 y 4">Signos CHIP</label>
                <div class="campo-lectura">
                    <label for="reglas" class="form-switch">
                        <input type="checkbox" id="reglas" v-model="isSignosChip">
                        <span></span>
                    </label>
                </div>
            </div>
            <div class="form-control campo-accion">
                <button type="button" class="btn btn-md btn-primary" :disabled="isLoading" @click="generar()">Generar</button>
            </div>
<?php if ($data['puede_clasificar']) { ?>
            <div v-if="objGenerado && arrFilas.length" class="form-control campo-accion">
                <button type="button" class="btn btn-md btn-primary" :disabled="isLoading || isDesactualizado" @click="clasificar()">Clasificar cuentas</button>
            </div>
<?php } ?>
        </div>
        <dl class="datos-rubro">
            <div><dt>Nit</dt><dd><?= $e($entidad->nit) ?></dd></div>
            <div><dt>Entidad</dt><dd><?= $e($entidad->name) ?></dd></div>
            <div><dt>Código entidad</dt><dd><?= $e($entidad->contaduriaCode) ?></dd></div>
        </dl>
    </div>
<?php require __DIR__.'/_plegar.php'; ?>
    <div v-if="arrClasificadas.length" class="segmentado mb-2" role="tablist" aria-label="Partes del informe">
        <button type="button" role="tab" :class="{ 'segmentado--activo': intPestana === 1 }" :aria-selected="String(intPestana === 1)" @click="intPestana = 1">Balance de prueba</button>
        <button type="button" role="tab" :class="{ 'segmentado--activo': intPestana === 2 }" :aria-selected="String(intPestana === 2)" @click="intPestana = 2">Cuentas clasificadas</button>
    </div>
    <div class="nav-tabs-content">
        <div class="nav-content" role="tabpanel" :class="{ active: intPestana === 1 }">
<?php
$filas = 'arrFilas';
$totales = 'objTotales';
$conAuxiliar = false;
$conCorriente = false;
$vacio = "objGenerado ? 'No hay cuentas con saldo o movimientos en las fechas.' : 'Genere el balance para ver las cuentas.'";
require __DIR__.'/_tabla_balance.php';
?>
        </div>
        <div class="nav-content" role="tabpanel" :class="{ active: intPestana === 2 }">
<?php
$filas = 'arrClasificadas';
$totales = 'objTotalesClasificadas';
$conCorriente = true;
$vacio = "'Sin cuentas clasificadas.'";
require __DIR__.'/_tabla_balance.php';
?>
        </div>
    </div>
<?php footerAdmin($data); ?>
