<?php
/**
 * El formulario de Crear y de Ver de Periodos. Quien no puede editar lo ve sin campos.
 * Datos y métodos: assets/js/Parametrizacion/Nomina/periodos.js y
 * assets/js/Parametrizacion/parametro_comun.js.
 *
 * @var array{editable: bool} $data
 */

use Modules\GestionHumana\PeriodoPago\PeriodoPago;

$errorDe = static fn (string $campo): string => '<span v-if="objErrores.'.$campo.'" class="text-danger">{{ objErrores.'.$campo.' }}</span>';
?>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>El periodo</h2>
                    <norma-consulta :norma="objOpciones.normas?.periodo_pago"></norma-consulta>
                </header>
<?php if ($data['editable']) { ?>
                <div class="panel-formulario__rejilla">
                    <div class="form-control campo-doble">
                        <label class="form-label" for="nombre">Nombre<span class="text-danger">*</span></label>
                        <input type="text" id="nombre" maxlength="30" autocomplete="off" placeholder="Ej. Quincenal" v-model="objForm.nombre" @input="limpiarError('nombre')">
                        <?= $errorDe('nombre') ?>

                    </div>
                    <div class="form-control">
                        <label class="form-label" for="dias">Días<span class="text-danger">*</span></label>
                        <input type="text" id="dias" class="text-right" inputmode="numeric" maxlength="2" autocomplete="off" placeholder="De 1 a <?= PeriodoPago::MAXIMO_DIAS ?>" :value="objForm.dias" @input="escribirDias($event)">
                        <?= $errorDe('dias') ?>

                    </div>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-primary" :disabled="isLoading || (intId > 0 && !hayCambios)" @click="save()">{{ intId > 0 ? 'Guardar cambios' : 'Guardar' }}</button>
                </div>
<?php } else { ?>
                <dl class="datos-rubro">
                    <div><dt>Nombre</dt><dd>{{ objForm.nombre }}</dd></div>
                    <div><dt>Días</dt><dd>{{ objForm.dias }}</dd></div>
                </dl>
<?php } ?>
            </section>
