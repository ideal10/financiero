<?php
/**
 * El formulario de Crear y de Ver, en tres pasos, y, a la derecha, el resumen con
 * lo que ya tiene cargado el plan.
 * Datos y métodos: assets/js/Parametrizacion/Planeacion/plan_desarrollo.js
 * y parametro_comun.js.
 */
$editable = $data['editable'];
$errorDe = fn (string $campo): string => '<span v-if="objErrores.'.$campo.'" class="text-danger">{{ objErrores.'.$campo.' }}</span>';
?>
            <div class="paneles-formulario<?= $editable ? '' : ' paneles-formulario--uno' ?>">
<?php if ($editable) { ?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos del plan</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>Identificación</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-ancho">
                            <label class="form-label d-flex" for="nombre">Nombre<span class="text-danger">*</span>
                                <span class="formulario-contador">{{ objForm.nombre.length }} / 100</span>
                            </label>
                            <input type="text" id="nombre" v-model="objForm.nombre" maxlength="100" placeholder="Se guarda en mayúsculas" @input="limpiarError('nombre')">
                            <?= $errorDe('nombre') ?>

                        </div>
                        <div class="form-control">
                            <label class="form-label" for="periodo">Periodo de gobierno<span class="text-danger">*</span></label>
                            <select id="periodo" v-model="objForm.periodo" :disabled="strFijo !== ''" @change="cambiarPeriodo()">
                                <option value="">Seleccione</option>
                                <option v-for="periodo in objOpciones.periodos" :key="periodo.id" :value="periodo.id">{{ periodo.nombre }}</option>
                            </select>
                            <?= $errorDe('periodo') ?>

                        </div>
                        <div class="form-control">
                            <label class="form-label" for="fechaInicio">Fecha de inicio<span class="text-danger">*</span></label>
                            <input type="date" id="fechaInicio" v-model="objForm.fecha_inicio" @input="limpiarError('fecha_inicio')">
                            <?= $errorDe('fecha_inicio') ?>

                        </div>
                        <div class="form-control">
                            <label class="form-label" for="fechaFinal">Fecha de fin<span class="text-danger">*</span></label>
                            <input type="date" id="fechaFinal" v-model="objForm.fecha_final" @input="limpiarError('fecha_final')">
                            <?= $errorDe('fecha_final') ?>

                        </div>
                        <p v-if="strFijo" class="nota-ayuda campo-ancho">{{ strFijo }}</p>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="mandatario">Mandatario electo<span class="text-danger">*</span></label>
                            <input type="text" id="mandatario" v-model="objForm.mandatario" @input="limpiarError('mandatario')">
                            <?= $errorDe('mandatario') ?>

                        </div>
                    </div>
                    <p class="panel-formulario__paso"><span>2</span>Visión</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="vision">Visión<span class="text-danger">*</span></label>
                            <textarea id="vision" rows="4" v-model="objForm.vision" placeholder="Se guarda en mayúsculas" @input="limpiarError('vision')"></textarea>
                            <?= $errorDe('vision') ?>

                        </div>
                    </div>
                    <p class="panel-formulario__paso"><span>3</span>Objetivos</p>
                    <ol class="lista-rubros">
                        <li v-for="(objetivo, indice) in objForm.objetivos" :key="indice">
                            <div class="lista-rubros__cuerpo">
                                <div class="form-control">
                                    <label class="form-label" :for="'objetivo' + indice">Objetivo {{ indice + 1 }}</label>
                                    <textarea :id="'objetivo' + indice" rows="6" v-model="objForm.objetivos[indice]" @input="limpiarError('objetivos')"></textarea>
                                </div>
                            </div>
                            <button type="button" class="btn btn-primary btn-md" :disabled="indice === 0" title="Subir" @click="moverObjetivo(indice, -1)">↑</button>
                            <button type="button" class="btn btn-primary btn-md" :disabled="indice === objForm.objetivos.length - 1" title="Bajar" @click="moverObjetivo(indice, 1)">↓</button>
                            <app-button btn="eliminar" size="sm" title="Quitar el objetivo" aria-label="Quitar el objetivo" @click="quitarObjetivo(indice)"></app-button>
                        </li>
                    </ol>
                    <?= $errorDe('objetivos') ?>

                    <footer class="panel-formulario__pie">
                        <button type="button" class="btn btn-primary" @click="agregarObjetivo()">Agregar objetivo</button>
                    </footer>
                </section>
<?php } ?>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div class="datos-rubro__completo"><dt>Plan</dt><dd>{{ objForm.nombre.toUpperCase() || '—' }}</dd></div>
                        <div><dt>Periodo</dt><dd>{{ nombrePeriodo || '—' }}</dd></div>
                        <div><dt>Fechas</dt><dd>{{ fecha(objForm.fecha_inicio) }} a {{ fecha(objForm.fecha_final) }}</dd></div>
<?php if (! $editable) { ?>
                        <div class="datos-rubro__completo"><dt>Mandatario</dt><dd>{{ objForm.mandatario }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Visión</dt><dd>{{ objForm.vision }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Objetivos</dt><dd v-for="(objetivo, indice) in objForm.objetivos" :key="indice">{{ indice + 1 }}. {{ objetivo }}</dd></div>
<?php } ?>
                    </dl>
                    <template v-if="usos">
                        <header class="panel-formulario__encabezado"><h2>Lo que tiene cargado</h2></header>
                        <dl class="datos-rubro">
                            <div><dt>Líneas estratégicas</dt><dd>{{ usos.totales.lineas }}</dd></div>
                            <div><dt>Planes indicativos</dt><dd>{{ usos.totales.planes_indicativos }}</dd></div>
                            <div><dt>Indicadores</dt><dd>{{ usos.totales.indicadores }}</dd></div>
                            <div><dt>Metas</dt><dd>{{ usos.totales.metas }}</dd></div>
                            <div><dt>Proyectos</dt><dd>{{ usos.totales.proyectos }}</dd></div>
                            <div><dt>Inscritos</dt><dd>{{ usos.totales.inscritos }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Valor en el banco de proyectos</dt><dd>{{ dinero(usos.totales.valor) }}</dd></div>
                        </dl>
                    </template>
<?php if ($editable) { ?>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading" @click="save()">{{ intId > 0 ? 'Guardar cambios' : 'Guardar' }}</button>
<?php } ?>
                </section>
            </div>
