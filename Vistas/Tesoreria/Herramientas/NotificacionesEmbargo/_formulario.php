<?php
/**
 * Los datos del embargo y el resumen: lo usan Crear y Ver cuando se puede cambiar.
 *
 * @var string $textoGuardar  el botón del resumen
 */
use Modules\Tesoreria\NotificacionEmbargo\ArchivoEmbargo;
use Modules\Tesoreria\NotificacionEmbargo\DatosEmbargo;

?>
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos del embargo</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>A quién embargan y cuándo se notificó</p>
                    <div class="panel-formulario__rejilla">
                        <selector-tercero class="selector-catalogo--ancho" etiqueta="Tercero" requerido :documento="objTercero?.document" :nombre="objTercero?.name" :url="urlTerceros" @elegir="objTercero = $event"></selector-tercero>
                        <elegir-fecha v-model="strFecha" etiqueta="Fecha de notificación" :maxima="strHoy"></elegir-fecha>
                    </div>

                    <p class="panel-formulario__paso"><span>2</span>Qué ordena el oficio</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="entidad">Juzgado o entidad que lo ordena<span class="text-danger">*</span></label>
                            <input type="text" id="entidad" maxlength="<?= DatosEmbargo::ENTITY_LENGTH ?>" autocomplete="off" placeholder="Por ejemplo: Juzgado Segundo Civil Municipal" v-model="strEntidad">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="oficio">N.º del oficio</label>
                            <input type="text" id="oficio" maxlength="<?= DatosEmbargo::NUMBER_LENGTH ?>" autocomplete="off" v-model="strOficio">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="proceso">N.º del proceso</label>
                            <input type="text" id="proceso" maxlength="<?= DatosEmbargo::NUMBER_LENGTH ?>" autocomplete="off" v-model="strProceso">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="limite">Valor del embargo</label>
                            <input type="text" id="limite" class="text-right" inputmode="decimal" autocomplete="off" placeholder="Vacío si no lo dice" :value="strLimite" @input="strLimite = enMiles($event)">
                        </div>
                        <div class="form-control campo-ancho">
                            <label class="form-label d-flex" for="observacion"><span>Observación<span class="text-danger">*</span></span>
                                <span class="formulario-contador">{{ strObservacion.length }} / <?= DatosEmbargo::CONCEPT_LENGTH ?></span>
                            </label>
                            <textarea id="observacion" class="formulario-textarea" rows="3" maxlength="<?= DatosEmbargo::CONCEPT_LENGTH ?>" placeholder="Qué hay que retener y a dónde consignarlo. Lo lee quien obligue o pague a este tercero" v-model="strObservacion"></textarea>
                        </div>
                    </div>

                    <p class="panel-formulario__paso"><span>3</span>El oficio</p>
                    <label class="archivo-adjunto" :class="{ 'archivo-adjunto--elegido': objArchivo }">
                        <input type="file" ref="archivo" accept=".pdf,application/pdf" @change="elegirArchivo($event)">
                        <template v-if="objArchivo">
                            <strong class="archivo-adjunto__nombre" :title="objArchivo.name">{{ objArchivo.name }}</strong>
                            <span>Clic para cambiarlo</span>
                        </template>
                        <template v-else>
                            <strong>{{ objDocumento?.is_file_found ? 'Reemplazar el PDF' : 'Adjuntar el PDF' }}<span v-if="!objDocumento" class="text-danger">*</span></strong>
                            <span>PDF · hasta <?= intdiv(ArchivoEmbargo::MAX_BYTES, 1024 * 1024) ?> MB</span>
                        </template>
                    </label>
                    <button v-if="objArchivo" type="button" class="btn btn-danger btn-sm archivo-adjunto__quitar" @click="quitarArchivo()">Quitar el archivo elegido</button>
                    <p v-else-if="objDocumento?.is_file_found" class="celda-secundaria m-0"><a class="btn btn-white btn-sm" :href="urlArchivo(objDocumento.number)" target="_blank" rel="noopener">Ver el PDF guardado</a></p>
                    <p v-else-if="objDocumento?.has_file" class="nota-ayuda nota-ayuda--alerta">El PDF de esta notificación no se encuentra: adjúntelo otra vez.</p>
                </section>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div class="datos-rubro__completo"><dt>Tercero</dt><dd>{{ conNombre(objTercero?.document, objTercero?.name) }}</dd></div>
                        <div><dt>Valor del embargo</dt><dd>{{ textoValor(limite) }}</dd></div>
                        <div><dt>Por pagarle hoy</dt><dd>{{ objDelTercero ? '$' + $formatNumber(porPagar) : '—' }}</dd></div>
                    </dl>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading || !puedeGuardar" @click="save()"><?= $textoGuardar ?></button>
                </section>
            </div>
