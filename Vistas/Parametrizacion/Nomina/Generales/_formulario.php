<?php
/**
 * El formulario de Crear y de Ver: los valores del año, con la norma de cada
 * uno, y los terceros a los que se pagan los aportes. Quien no puede editar los
 * ve sin campos. Datos y métodos:
 * assets/js/Parametrizacion/Nomina/variables_generales.js y
 * assets/js/Parametrizacion/parametro_comun.js.
 *
 * @var array{editable: bool} $data
 */

use Modules\GestionHumana\VariablesGenerales\VariablesGenerales;

$editable = $data['editable'];
$errorDe = static fn (string $campo): string => '<span v-if="objErrores.'.$campo.'" class="text-danger">{{ objErrores.'.$campo.' }}</span>';
$grupos = [
    'Valores del año' => ['uvt' => ['UVT', true], 'salario' => ['Salario mínimo', true], 'base_fondo' => ['Base del fondo de solidaridad', false], 'horas_mensuales' => ['Horas mensuales', true]],
    'Auxilios' => [
        'transporte' => ['Auxilio de transporte', false], 'base_transporte' => ['Tope para auxilio de transporte', false],
        'alimentacion' => ['Subsidio de alimentación', false], 'base_alimentacion' => ['Tope para subsidio de alimentación', false],
    ],
    'Bonificación por servicios' => [
        'tope_bonificacion' => ['Tope mensual', false], 'bonificacion_menor' => ['Porcentaje hasta el tope', false], 'bonificacion_mayor' => ['Porcentaje si pasa del tope', false],
    ],
    'Vacaciones' => ['dias_recreacion' => ['Días de bonificación de recreación', false]],
];
// Los tres valores de la bonificación salen de la misma norma: el botón va en el primero.
$normas = ['tope_bonificacion' => 'bonificacion_servicios', 'dias_recreacion' => 'bonificacion_recreacion'];
$terceros = ['arl' => 'ARL', 'ccf' => 'Caja de compensación', 'icbf' => 'ICBF', 'sena' => 'SENA', 'esap' => 'ESAP', 'inst' => 'Institutos técnicos'];
?>
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Valores del año</h2></header>
<?php if ($editable) { ?>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control">
                            <label class="form-label" for="vigencia">Vigencia<span class="text-danger">*</span></label>
                            <input type="text" id="vigencia" class="text-center" inputmode="numeric" maxlength="4" autocomplete="off" :value="objForm.vigencia" @input="escribirEntero($event, 'vigencia')">
                            <?= $errorDe('vigencia') ?>

                        </div>
                    </div>
<?php } ?>
<?php foreach ($grupos as $grupo => $campos) { ?>
<?php if ($grupo !== 'Valores del año') { ?>
                    <p class="panel-formulario__paso panel-formulario__paso--simple"><?= $grupo ?></p>
<?php } ?>
                    <div class="panel-formulario__rejilla">
<?php foreach ($campos as $campo => [$nombre, $requerido]) { ?>
                        <div class="form-control">
                            <div class="d-flex justify-between align-items-start">
<?php if ($editable) { ?>
                                <label class="form-label" for="<?= $campo ?>"><?= $nombre ?><?= $requerido ? '<span class="text-danger">*</span>' : '' ?></label>
<?php } else { ?>
                                <span class="form-label"><?= $nombre ?></span>
<?php } ?>
                                <norma-consulta :norma="objOpciones.normas?.<?= $normas[$campo] ?? $campo ?>" :vigencia="objForm.vigencia"></norma-consulta>
                            </div>
<?php if ($editable && $campo === 'horas_mensuales') { ?>
                            <input type="text" id="horas_mensuales" class="text-right" inputmode="numeric" maxlength="3" autocomplete="off" placeholder="De 1 a <?= VariablesGenerales::MAXIMO_HORAS ?>" :value="objForm.horas_mensuales" @input="escribirEntero($event, 'horas_mensuales')">
                            <?= $errorDe($campo) ?>

<?php } elseif ($editable) { ?>
                            <input type="text" id="<?= $campo ?>" class="text-right" inputmode="decimal" autocomplete="off" placeholder="0" :value="objForm.<?= $campo ?>" @input="escribirValor($event, '<?= $campo ?>')">
                            <?= $errorDe($campo) ?>

<?php } else { ?>
                            <strong class="text-right"><?= $campo === 'horas_mensuales' || isset(VariablesGenerales::PORCENTAJES[$campo]) ? '' : '$' ?>{{ objForm.<?= $campo ?> }}<?= isset(VariablesGenerales::PORCENTAJES[$campo]) ? ' %' : '' ?></strong>
<?php } ?>
                        </div>
<?php } ?>
                    </div>
<?php } ?>
                </section>

                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>A quién se pagan los aportes</h2>
                        <span class="d-flex gap-1">
                            <norma-consulta etiqueta="Norma de ARL" :norma="objOpciones.normas?.arl"></norma-consulta>
                            <norma-consulta etiqueta="Norma de parafiscales" :norma="objOpciones.normas?.parafiscales"></norma-consulta>
                        </span>
                    </header>
<?php foreach ($terceros as $campo => $nombre) { ?>
                    <selector-tercero etiqueta="<?= $nombre ?>" <?= $editable ? 'requerido' : 'bloqueado' ?> :documento="objForm.<?= $campo ?>.code" :nombre="objForm.<?= $campo ?>.name" :url="urlTerceros" @elegir="elegirTercero($event, '<?= $campo ?>')"></selector-tercero>
                    <?= $errorDe($campo) ?>

<?php } ?>
<?php if ($editable) { ?>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading || (intId > 0 && !hayCambios)" @click="save()">{{ intId > 0 ? 'Guardar cambios' : 'Guardar' }}</button>
<?php } ?>
                </section>
            </div>
