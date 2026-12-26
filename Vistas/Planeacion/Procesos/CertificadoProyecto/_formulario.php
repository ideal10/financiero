<?php
/**
 * El formulario de Ver: la fecha, el objeto y los recursos certificados; a la
 * derecha, el resumen y lo que falta. Crear usa _certificar.php. Datos y métodos:
 * assets/js/Planeacion/Procesos/certificado_proyecto.js.
 *
 * @var array<string, mixed> $data  editable; solicitaCdp: si puede hacer solicitudes de CDP y está vigente
 */
$editable = $data['editable'];
$errorDe = static fn (string $campo): string => '<span v-if="errores.'.$campo.'" class="text-danger">{{ errores.'.$campo.' }}</span>';
?>
                <div class="paneles-formulario">
                    <div class="pantalla-paneles">
                        <section class="panel-formulario">
                            <header class="panel-formulario__encabezado"><h2>Datos del certificado</h2></header>
<?php if ($editable) { ?>
                            <div class="panel-formulario__rejilla">
                                <elegir-fecha v-model="strFecha" :minima="fechaMinima" :maxima="fechaMaxima"></elegir-fecha>
                                <?= $errorDe('fecha') ?>

                                <div class="form-control campo-ancho">
                                    <label class="form-label" for="objeto">Objeto<span class="text-danger">*</span></label>
                                    <textarea id="objeto" rows="3" maxlength="900" v-model="strObjeto"></textarea>
                                    <?= $errorDe('objeto') ?>

                                </div>
                            </div>
<?php } else { ?>
                            <dl class="datos-rubro datos-rubro--fondo">
                                <div class="datos-rubro__completo"><dt>Objeto</dt><dd>{{ strObjeto }}</dd></div>
                            </dl>
<?php } ?>
                        </section>

                        <section v-for="proyecto in objSolicitud?.detalle ?? []" :key="proyecto.id" class="panel-formulario">
                            <header class="panel-formulario__encabezado">
                                <h2>{{ proyecto.bpin || 'Sin proyecto' }} - {{ proyecto.objeto }}</h2>
                                <span class="panel-formulario__contador">{{ dinero(proyecto.total_proyecto) }}</span>
                            </header>
                            <p class="celda-secundaria">Programa {{ proyecto.programa.codigo }} - {{ proyecto.programa.nombre }}</p>
                            <section v-for="indicador in proyecto.indicadores_seleccionados" :key="indicador.codigo" class="panel-formulario">
                                <header class="panel-formulario__encabezado">
                                    <h2>{{ indicador.codigo }} - {{ indicador.nombre }}</h2>
                                    <span class="panel-formulario__contador">{{ indicador.unidad }}</span>
                                </header>
                                <template v-for="meta in indicador.metas_seleccionadas" :key="meta.llave">
                                    <p class="panel-formulario__paso panel-formulario__paso--simple">Meta {{ meta.codigo }} - {{ meta.nombre }}</p>
                                    <dl class="datos-rubro">
                                        <div><dt>Cantidad programada</dt><dd>{{ meta.cantidad_programada ?? '—' }}</dd></div>
                                        <div><dt>Cantidad certificada</dt><dd>{{ meta.cantidad ?? '—' }}</dd></div>
                                    </dl>
                                    <div class="overflow-auto">
                                        <table class="table fw-normal">
                                            <thead>
                                                <tr class="text-center">
                                                    <th>Fuente</th>
                                                    <th style="width: 1%">Medio de pago</th>
                                                    <th style="width: 1%">Valor</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr v-for="fuente in meta.fuentes_seleccionadas" :key="fuente.llave">
                                                    <td>{{ fuente.codigo }}<div class="celda-secundaria">{{ fuente.nombre }}</div></td>
                                                    <td class="text-center">{{ fuente.medio_pago }}</td>
                                                    <td class="text-right text-nowrap">{{ dinero(fuente.valor) }}</td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </template>
                                <p class="panel-formulario__paso panel-formulario__paso--simple">Actividades ({{ indicador.actividades.length }})</p>
                                <ul v-if="indicador.actividades.length" class="lista-rubros">
                                    <li v-for="(actividad, k) in indicador.actividades" :key="k"><div class="lista-rubros__cuerpo">{{ actividad.descripcion }}</div></li>
                                </ul>
                            </section>
                        </section>

<?php require __DIR__.'/_vigencias_futuras.php'; ?>
                    </div>

                    <section class="panel-formulario rp-basico__resumen">
                        <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                        <dl v-if="objSolicitud" class="datos-rubro datos-rubro--fondo">
                            <div><dt>Solicitud</dt><dd><a :href="urlSolicitud" target="_blank" rel="noopener" title="Abrir la solicitud en otra pestaña">{{ objSolicitud.id }}</a></dd></div>
                            <div><dt>Fecha de la solicitud</dt><dd>{{ dmy(objSolicitud.fecha_solicitud) }}</dd></div>
                            <div><dt>Vence</dt><dd>{{ dmy(objSolicitud.fecha_vencimiento) }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Área que solicita</dt><dd>{{ objSolicitud.nombre_solicita || '—' }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Solicitudes de CDP</dt><dd>
                                <template v-for="(cdp, k) in arrSolicitudesCdp" :key="cdp.number">{{ k ? ', ' : '' }}<a :href="urlSolicitudCdp + 'ver/' + cdp.number + '?vigencia=' + cdp.year" target="_blank" rel="noopener" title="Abrir la solicitud de CDP en otra pestaña">{{ cdp.number }}</a></template>
                                <template v-if="!arrSolicitudesCdp.length">Ninguna amarrada</template>
<?php if ($data['solicitaCdp'] ?? false) { ?>
                                · <a :href="urlSolicitudCdp + 'crear?certificado=' + intCodigo">Solicitar CDP</a>
<?php } ?>
                            </dd></div>
                            <div class="datos-rubro__completo"><dt>Valor</dt><dd><strong>{{ dinero(objSolicitud.total) }}</strong></dd></div>
                        </dl>
                        <p v-else class="panel-formulario__vacio">El certificado no tiene solicitud.</p>
<?php if ($editable) { ?>
                        <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                            <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                                <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                            </li>
                        </ul>
                        <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading" @click="save()">Guardar cambios</button>
<?php } ?>
                    </section>
                </div>
