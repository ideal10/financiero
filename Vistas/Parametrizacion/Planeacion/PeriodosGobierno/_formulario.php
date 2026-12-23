<?php
/**
 * El formulario de Crear y de Ver: el primer año, del que sale el último, y, a
 * la derecha, el resumen con los planes de desarrollo del periodo.
 * Datos y métodos: assets/js/Parametrizacion/Planeacion/periodos_gobierno.js
 * y parametro_comun.js.
 */
$editable = $data['editable'];
$errorDe = fn (string $campo): string => '<span v-if="objErrores.'.$campo.'" class="text-danger">{{ objErrores.'.$campo.' }}</span>';
?>
            <div class="paneles-formulario<?= $editable ? '' : ' paneles-formulario--uno' ?>">
<?php if ($editable) { ?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Vigencias</h2></header>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control">
                            <label class="form-label" for="vigenciaInicial">Vigencia inicial<span class="text-danger">*</span></label>
                            <input type="number" id="vigenciaInicial" class="text-center" v-model="objForm.vigencia_inicial" min="2000" max="2096" placeholder="Ej. 2028" :disabled="strFijo !== ''" @input="cambiarInicial()">
                            <?= $errorDe('vigencia_inicial') ?>

                        </div>
                        <div class="form-control">
                            <span class="form-label">Vigencia final</span>
                            <strong>{{ objForm.vigencia_final || 'Cuatro años con la inicial' }}</strong>
                            <?= $errorDe('vigencia_final') ?>

                        </div>
                        <p v-if="strFijo" class="nota-ayuda campo-ancho">{{ strFijo }}</p>
                    </div>
                </section>
<?php } ?>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado">
                        <h2>Dónde se usa</h2>
                        <span v-if="usos" class="panel-formulario__contador">{{ usos.length }} plan(es) de desarrollo</span>
                    </header>
                    <ul v-if="usos && usos.length" class="lista-rubros">
                        <li v-for="plan in usos" :key="plan.id">
                            <div class="lista-rubros__cuerpo">
                                <a :href="'<?= URL ?>/parametrizacion/planeacion/plan-desarrollo/ver/' + plan.id"><strong>{{ plan.nombre }}</strong></a>
                                <div class="lista-rubros__datos">
                                    <span>{{ plan.estado === 'S' ? 'Activo' : 'Inactivo' }}</span>
                                    <span>{{ plan.planes_indicativos }} plan(es) indicativo(s)</span>
                                    <span>{{ plan.proyectos }} proyecto(s)</span>
                                </div>
                            </div>
                        </li>
                    </ul>
                    <div v-else class="panel-formulario__vacio"><span>{{ intId > 0 ? 'Todavía no tiene planes de desarrollo.' : 'Al guardarlo, podrá crear su plan de desarrollo.' }}</span></div>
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
