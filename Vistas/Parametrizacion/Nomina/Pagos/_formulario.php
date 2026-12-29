<?php
/**
 * El formulario de Crear y de Ver: sobre qué cotiza el pago, sus conceptos
 * contables y las variables que provisiona. Quien no puede editar lo ve sin
 * campos. Datos y métodos: assets/js/Parametrizacion/Nomina/variables_pago.js y
 * assets/js/Parametrizacion/parametro_comun.js.
 *
 * @var array{editable: bool} $data
 */
$editable = $data['editable'];
$errorDe = static fn (string $campo): string => '<span v-if="objErrores.'.$campo.'" class="text-danger">{{ objErrores.'.$campo.' }}</span>';
$marcas = ['salud' => 'Paga salud', 'pension' => 'Paga pensión', 'arl' => 'Paga ARL', 'parafiscales' => 'Paga parafiscales', 'provisiona' => 'Provisiona'];
$conceptos = [
    'funcionamiento' => 'Funcionamiento', 'temp_funcionamiento' => 'Temporal funcionamiento', 'inversion' => 'Inversión', 'temp_inversion' => 'Inversión temporal',
    'comercio' => 'Gastos de comercialización', 'temp_comercio' => 'Temporal gastos de comercialización', 'servicios' => 'Viáticos',
];
?>
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>El pago</h2>
                        <span class="d-flex gap-1">
                            <norma-consulta etiqueta="Norma de salud y pensión" :norma="objOpciones.normas?.base_cotizacion"></norma-consulta>
                            <norma-consulta etiqueta="Norma de ARL" :norma="objOpciones.normas?.arl"></norma-consulta>
                            <norma-consulta etiqueta="Norma de parafiscales" :norma="objOpciones.normas?.parafiscales"></norma-consulta>
                        </span>
                    </header>
<?php if ($editable) { ?>
                    <div class="form-control">
                        <label class="form-label" for="nombre">Nombre<span class="text-danger">*</span></label>
                        <input type="text" id="nombre" maxlength="200" autocomplete="off" v-model="objForm.nombre" @input="limpiarError('nombre')">
                        <?= $errorDe('nombre') ?>

                    </div>
                    <p class="panel-formulario__paso panel-formulario__paso--simple">Sobre este pago</p>
                    <div class="contrato-marcas">
<?php foreach ($marcas as $campo => $nombre) { ?>
                        <label class="contrato-marca" for="<?= $campo ?>"><span class="form-switch"><input type="checkbox" id="<?= $campo ?>" v-model="objForm.<?= $campo ?>"><span></span></span><?= $nombre ?></label>
<?php } ?>
                    </div>
<?php } else { ?>
                    <dl class="datos-rubro">
<?php foreach ($marcas as $campo => $nombre) { ?>
                        <div><dt><?= $nombre ?></dt><dd>{{ objForm.<?= $campo ?> ? 'Sí' : 'No' }}</dd></div>
<?php } ?>
                    </dl>
<?php } ?>
                    <template v-if="objForm.provisiona">
                        <p class="panel-formulario__paso panel-formulario__paso--simple">Variables que provisiona</p>
<?php if ($editable) { ?>
                        <div class="form-control">
                            <label class="form-label" for="provision">Agregar una variable</label>
                            <select id="provision" v-model="strProvision" @change="agregarProvision()">
                                <option value="">Seleccione</option>
                                <option v-for="variable in arrPorProvisionar" :key="variable.codigo" :value="variable.codigo">{{ variable.codigo }} - {{ variable.nombre }}</option>
                            </select>
                            <?= $errorDe('provisiones') ?>

                        </div>
<?php } ?>
                        <ul v-if="objForm.provisiones.length" class="lista-rubros">
                            <li v-for="codigo in objForm.provisiones" :key="codigo">
                                <div class="lista-rubros__cuerpo">{{ codigo }} - {{ nombreVariable(codigo) }}</div>
<?php if ($editable) { ?>
                                <button type="button" class="lista-rubros__quitar" title="Quitar" :aria-label="'Quitar la variable ' + codigo" @click="quitarProvision(codigo)">✕</button>
<?php } ?>
                            </li>
                        </ul>
                        <p v-else class="panel-formulario__vacio">Todavía no tiene variables.</p>
                    </template>
                </section>

                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Conceptos contables</h2></header>
<?php if ($editable) { ?>
<?php foreach ($conceptos as $campo => $nombre) { ?>
                    <div class="form-control">
                        <label class="form-label" for="<?= $campo ?>"><?= $nombre ?></label>
                        <select id="<?= $campo ?>" v-model="objForm.<?= $campo ?>" @change="limpiarError('<?= $campo ?>')">
                            <option value="">Ninguno</option>
                            <option v-for="concepto in conElGuardado(objOpciones.conceptos?.<?= $campo ?>, objForm.<?= $campo ?>)" :key="concepto.codigo" :value="concepto.codigo">{{ concepto.codigo }} - {{ concepto.nombre }}</option>
                        </select>
                        <?= $errorDe($campo) ?>

                    </div>
<?php } ?>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading || (intId > 0 && !hayCambios)" @click="save()">{{ intId > 0 ? 'Guardar cambios' : 'Guardar' }}</button>
<?php } else { ?>
                    <dl class="datos-rubro">
<?php foreach ($conceptos as $campo => $nombre) { ?>
                        <div class="datos-rubro__completo"><dt><?= $nombre ?></dt><dd>{{ nombreConcepto('<?= $campo ?>', objForm.<?= $campo ?>) }}</dd></div>
<?php } ?>
                    </dl>
<?php } ?>
                </section>
            </div>
