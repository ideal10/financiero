<?php
/**
 * Parámetros de nómina: qué variable de pago, parafiscal o retención usa la nómina
 * para cada cosa. Quien no puede editar los ve sin campos. Datos y métodos:
 * assets/js/Parametrizacion/Nomina/parametros.js y
 * assets/js/Parametrizacion/parametro_comun.js.
 *
 * @var array{editable: bool} $data
 */

use Modules\GestionHumana\ParametrosNomina\ParametrosNomina;

$editable = $data['editable'];
// Los nombres, la lista y la norma de cada campo están en ParametrosNomina.
$paneles = [
    'Pagos' => [
        '' => ['sueldo', 'alimentacion', 'transporte', 'aprendiz', 'interes_cesantias'],
        'Retroactivos' => ['sueldo_retroactivo', 'alimentacion_retroactivo', 'transporte_retroactivo'],
        'Otros' => ['horas', 'retencion'],
    ],
    'Aportes' => [
        'Seguridad social' => ['salud_empleador', 'salud_empleado', 'pension_empleador', 'pension_empleado', 'arl'],
        'Parafiscales y cesantías' => ['caja', 'icbf', 'sena', 'esap', 'instituto', 'cesantias'],
    ],
];
headerAdmin(['seccion' => true] + $data);
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea"><?= $editable ? 'Diga cuál variable de pago o parafiscal usa la nómina para cada cosa. Lo que guarde se usa en las liquidaciones nuevas; las guardadas no cambian.' : 'Solo puede consultar los parámetros.' ?></p>
<?php if ($editable) { ?>
        <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } ?>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
            <div v-if="isCargado" class="paneles-formulario">
<?php foreach ($paneles as $panel => $grupos) { ?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2><?= $panel ?></h2></header>
<?php foreach ($grupos as $grupo => $campos) { ?>
<?php if ($grupo !== '') { ?>
                    <p class="panel-formulario__paso panel-formulario__paso--simple"><?= $grupo ?></p>
<?php } ?>
                    <div class="panel-formulario__rejilla">
<?php foreach ($campos as $campo) {
    [, $nombre, $lista] = ParametrosNomina::CAMPOS[$campo]; ?>
                        <div class="form-control">
                            <div class="d-flex justify-between align-items-start">
<?php if ($editable) { ?>
                                <label class="form-label" for="<?= $campo ?>"><?= $nombre ?><?= in_array($campo, ParametrosNomina::OBLIGATORIOS, true) ? '<span class="text-danger">*</span>' : '' ?></label>
<?php } else { ?>
                                <span class="form-label"><?= $nombre ?></span>
<?php } ?>
<?php if (isset(ParametrosNomina::NORMAS[$campo])) { ?>
                                <norma-consulta :norma="objOpciones.normas?.<?= ParametrosNomina::NORMAS[$campo]->value ?>"></norma-consulta>
<?php } ?>
                            </div>
<?php if ($editable) { ?>
                            <select id="<?= $campo ?>" v-model="objForm.<?= $campo ?>" @change="limpiarError('<?= $campo ?>')">
                                <option value="">Ninguno</option>
                                <option v-for="opcion in opcionesDe('<?= $lista ?>', objForm.<?= $campo ?>)" :key="opcion.codigo" :value="opcion.codigo">{{ textoDe('<?= $lista ?>', opcion) }}</option>
                            </select>
                            <span v-if="objErrores.<?= $campo ?>" class="text-danger">{{ objErrores.<?= $campo ?> }}</span>
<?php } else { ?>
                            <strong>{{ escogido('<?= $lista ?>', objForm.<?= $campo ?>) }}</strong>
<?php } ?>
                        </div>
<?php } ?>
                    </div>
<?php } ?>
<?php if ($panel === 'Aportes') { ?>
                    <p class="panel-formulario__paso panel-formulario__paso--simple">Quién la aprueba</p>
                    <selector-tercero etiqueta="Aprueba la nómina" <?= $editable ? 'quitable' : 'bloqueado' ?> :documento="objForm.aprueba.code" :nombre="objForm.aprueba.name" :url="urlTerceros" @elegir="elegirTercero" @quitar="quitarTercero"></selector-tercero>
                    <span v-if="objErrores.aprueba" class="text-danger">{{ objErrores.aprueba }}</span>
<?php if ($editable) { ?>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading || !hayCambios" @click="save()">Guardar cambios</button>
<?php } ?>
<?php } ?>
                </section>
<?php } ?>
            </div>
        </div>
    </div>
<?php footerAdmin($data); ?>
