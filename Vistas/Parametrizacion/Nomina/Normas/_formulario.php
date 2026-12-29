<?php
/**
 * El formulario de Crear y de Ver y, a la derecha, cómo queda en el botón Norma.
 * Quien no puede editar solo ve lo segundo. Datos y métodos:
 * assets/js/Parametrizacion/Nomina/normas.js y
 * assets/js/Parametrizacion/parametro_comun.js.
 *
 * @var array{editable: bool} $data
 */
$editable = $data['editable'];
$errorDe = static fn (string $campo): string => '<span v-if="objErrores.'.$campo.'" class="text-danger">{{ objErrores.'.$campo.' }}</span>';
?>
            <div class="paneles-formulario<?= $editable ? '' : ' paneles-formulario--uno' ?>">
<?php if ($editable) { ?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>La norma</h2></header>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-doble">
                            <label class="form-label" for="concepto">Concepto<span class="text-danger">*</span></label>
                            <select id="concepto" v-model="objForm.concepto" @change="cambiarConcepto()">
                                <option value="" disabled>Escoja a qué valor corresponde</option>
                                <option v-for="concepto in objOpciones.conceptos" :key="concepto.clave" :value="concepto.clave">{{ concepto.titulo }}</option>
                            </select>
                            <?= $errorDe('concepto') ?>

                        </div>
                        <div class="form-control">
                            <label class="form-label" for="vigencia">Vigencia</label>
                            <input type="text" id="vigencia" class="text-center" inputmode="numeric" maxlength="4" autocomplete="off" :placeholder="objConcepto && !objConcepto.cambia_cada_anio ? 'Rige siempre' : 'Vacía si rige siempre'" :disabled="objConcepto !== null && !objConcepto.cambia_cada_anio" :value="objForm.vigencia" @input="escribirVigencia($event)">
                            <?= $errorDe('vigencia') ?>

                        </div>
                        <div class="form-control campo-doble">
                            <label class="form-label" for="norma">Norma<span class="text-danger">*</span></label>
                            <input type="text" id="norma" maxlength="150" autocomplete="off" placeholder="Ej. Decreto 1470 de 2025" v-model="objForm.norma" @input="limpiarError('norma')">
                            <?= $errorDe('norma') ?>

                        </div>
                        <div class="form-control">
                            <label class="form-label" for="articulo">Artículo<span class="text-danger">*</span></label>
                            <input type="text" id="articulo" maxlength="100" autocomplete="off" placeholder="Ej. Artículo 1" v-model="objForm.articulo" @input="limpiarError('articulo')">
                            <?= $errorDe('articulo') ?>

                        </div>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="dice">Qué dice<span class="text-danger">*</span></label>
                            <textarea id="dice" rows="3" maxlength="500" placeholder="En una o dos frases, con el valor que fija" v-model="objForm.dice" @input="limpiarError('dice')"></textarea>
                            <?= $errorDe('dice') ?>

                        </div>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="enlace">Enlace a la página oficial<span class="text-danger">*</span></label>
                            <input type="url" id="enlace" maxlength="300" autocomplete="off" placeholder="https://www.funcionpublica.gov.co/…" v-model.trim="objForm.enlace" @input="limpiarError('enlace')">
                            <?= $errorDe('enlace') ?>

                        </div>
                        <p class="nota-ayuda campo-ancho">Se aceptan páginas .gov.co, del SENA y de la ESAP. Ábrala antes de guardar y confirme que muestra ese artículo: el sistema no lo puede revisar.</p>
                    </div>
                </section>
<?php } ?>

                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Así se ve en el botón Norma</h2></header>
                    <template v-if="objConcepto">
                        <strong>{{ objConcepto.titulo }}</strong>
                        <p class="nota-ayuda">{{ objConcepto.porque }}</p>
                        <ul class="lista-rubros">
                            <li>
                                <div class="lista-rubros__cuerpo">
                                    <strong>{{ objForm.norma || 'Norma' }}</strong>
                                    <div class="lista-rubros__datos"><span>{{ objForm.articulo || 'Artículo' }}</span><span>{{ objForm.vigencia ? 'Vigencia ' + objForm.vigencia : 'Rige siempre' }}</span></div>
                                    <div>{{ objForm.dice }}</div>
                                </div>
                                <a v-if="strEnlace" class="btn btn-sm btn-primary text-nowrap" :href="strEnlace" target="_blank" rel="noopener noreferrer" title="Abre la página oficial en otra pestaña">Leer la norma</a>
                            </li>
                        </ul>
                    </template>
                    <div v-else class="panel-formulario__vacio"><span>Escoja el concepto para ver cómo queda.</span></div>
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
