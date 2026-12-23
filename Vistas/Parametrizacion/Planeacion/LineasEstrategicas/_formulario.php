<?php
/**
 * El formulario de Crear y de Ver, en dos pasos, y, a la derecha, el resumen con
 * los planes indicativos que tienen la línea.
 * Datos y métodos: assets/js/Parametrizacion/Planeacion/lineas_estrategicas.js
 * y parametro_comun.js.
 */
$editable = $data['editable'];
$errorDe = fn (string $campo): string => '<span v-if="objErrores.'.$campo.'" class="text-danger">{{ objErrores.'.$campo.' }}</span>';
?>
            <div class="paneles-formulario<?= $editable ? '' : ' paneles-formulario--uno' ?>">
<?php if ($editable) { ?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos de la línea</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>Identificación</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="plan">Plan de desarrollo<span class="text-danger">*</span></label>
                            <select id="plan" v-model="objForm.plan" :disabled="strFijo !== ''" @change="limpiarError('plan')">
                                <option value="">Seleccione</option>
                                <option v-for="plan in objOpciones.planes" :key="plan.id" :value="plan.id">{{ plan.nombre }}</option>
                            </select>
                            <span v-if="strFijo" class="celda-secundaria">{{ strFijo }}</span>
                            <?= $errorDe('plan') ?>

                        </div>
                        <div class="form-control campo-ancho">
                            <label class="form-label d-flex" for="nombre">Nombre<span class="text-danger">*</span>
                                <span class="formulario-contador">{{ objForm.nombre.length }} / 100</span>
                            </label>
                            <input type="text" id="nombre" v-model="objForm.nombre" maxlength="100" placeholder="Se guarda en mayúsculas" @input="limpiarError('nombre')">
                            <?= $errorDe('nombre') ?>

                        </div>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="descripcion">Descripción<span class="text-danger">*</span></label>
                            <textarea id="descripcion" rows="4" v-model="objForm.descripcion" placeholder="El alcance y el propósito de la línea" @input="limpiarError('descripcion')"></textarea>
                            <?= $errorDe('descripcion') ?>

                        </div>
                    </div>
                    <p class="panel-formulario__paso"><span>2</span>Prioridad y color</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control">
                            <label class="form-label" for="prioridad">Prioridad<span class="text-danger">*</span></label>
                            <select id="prioridad" v-model="objForm.prioridad" @change="limpiarError('prioridad')">
                                <option value="">Seleccione</option>
                                <option v-for="(nombre, codigo) in objOpciones.prioridades" :key="codigo" :value="Number(codigo)">{{ codigo }} - {{ nombre }}</option>
                            </select>
                            <?= $errorDe('prioridad') ?>

                        </div>
                        <div class="form-control">
                            <label class="form-label" for="color">Color<span class="text-danger">*</span></label>
                            <input type="color" id="color" v-model="objForm.color" title="Identifica la línea en las listas" @input="limpiarError('color')">
                            <?= $errorDe('color') ?>

                        </div>
                    </div>
                </section>
<?php } ?>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div class="datos-rubro__completo"><dt>Línea</dt><dd><span class="badge" :style="{ backgroundColor: objForm.color }" :title="objForm.color">&nbsp;&nbsp;</span> {{ objForm.nombre.toUpperCase() || '—' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Plan de desarrollo</dt><dd>{{ nombrePlan || '—' }}</dd></div>
                        <div><dt>Prioridad</dt><dd>{{ nombrePrioridad(objForm.prioridad) }}</dd></div>
<?php if (! $editable) { ?>
                        <div class="datos-rubro__completo"><dt>Descripción</dt><dd>{{ objForm.descripcion }}</dd></div>
<?php } ?>
                    </dl>
<?php if ($editable) { ?>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading" @click="save()">{{ intId > 0 ? 'Guardar cambios' : 'Guardar' }}</button>
<?php } ?>
                    <template v-if="intId > 0">
                        <header class="panel-formulario__encabezado">
                            <h2>Dónde se usa</h2>
                            <span class="panel-formulario__contador">{{ usos.length }} plan(es) indicativo(s)</span>
                        </header>
                        <ul v-if="usos.length" class="lista-rubros">
                            <li v-for="plan in usos" :key="plan.id">
                                <div class="lista-rubros__cuerpo">
                                    <a :href="'<?= URL ?>/planeacion/procesos/plan-indicativo/ver/' + plan.id"><strong>{{ plan.programa }}</strong></a>
                                    <div class="lista-rubros__datos">
                                        <span>Código {{ plan.id }}</span>
                                        <span>{{ plan.sector }}</span>
                                        <span v-if="plan.estado !== 'S'">Inactivo</span>
                                    </div>
                                </div>
                            </li>
                        </ul>
                        <div v-else class="panel-formulario__vacio"><span>Todavía no está en ningún plan indicativo.</span></div>
                    </template>
                </section>
            </div>
