<?php
/**
 * El formulario de Crear y de Ver de Horas mensuales y Periodos. Quien no puede
 * editar lo ve sin campos. Datos y métodos: assets/js/Parametrizacion/Nomina/lista_nomina.js
 * y assets/js/Parametrizacion/parametro_comun.js.
 *
 * @var array{editable: bool, lista: Modules\GestionHumana\ListaNomina\ListaNomina} $data
 */
$lista = $data['lista'];
$errorDe = static fn (string $campo): string => '<span v-if="objErrores.'.$campo.'" class="text-danger">{{ objErrores.'.$campo.' }}</span>';
?>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2><?= $lista->tieneNombre() ? 'El periodo' : 'Las horas' ?></h2>
                    <norma-consulta :norma="objOpciones.normas?.<?= $lista->norma()->value ?>"></norma-consulta>
                </header>
<?php if ($data['editable']) { ?>
                <div class="panel-formulario__rejilla">
<?php if ($lista->tieneNombre()) { ?>
                    <div class="form-control campo-doble">
                        <label class="form-label" for="nombre">Nombre<span class="text-danger">*</span></label>
                        <input type="text" id="nombre" maxlength="30" autocomplete="off" placeholder="Ej. Quincenal" v-model="objForm.nombre" @input="limpiarError('nombre')">
                        <?= $errorDe('nombre') ?>

                    </div>
<?php } ?>
                    <div class="form-control">
                        <label class="form-label" for="numero"><?= $lista->etiqueta() ?><span class="text-danger">*</span></label>
                        <input type="text" id="numero" class="text-right" inputmode="numeric" maxlength="3" autocomplete="off" placeholder="De 1 a <?= $lista->maximo() ?>" :value="objForm.numero" @input="escribirNumero($event)">
                        <?= $errorDe('numero') ?>

                    </div>
                </div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-primary" :disabled="isLoading || (intId > 0 && !hayCambios)" @click="save()">{{ intId > 0 ? 'Guardar cambios' : 'Guardar' }}</button>
                </div>
<?php } else { ?>
                <dl class="datos-rubro">
<?php if ($lista->tieneNombre()) { ?>
                    <div><dt>Nombre</dt><dd>{{ objForm.nombre }}</dd></div>
<?php } ?>
                    <div><dt><?= $lista->etiqueta() ?></dt><dd>{{ objForm.numero }}</dd></div>
                </dl>
<?php } ?>
            </section>
