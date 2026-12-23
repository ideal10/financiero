<?php
/**
 * El formulario de Crear y de Ver: la solicitud, la fecha, el objeto y la
 * cantidad de cada meta; a la derecha, el resumen y lo que falta. Datos y
 * métodos: assets/js/Planeacion/Procesos/certificado_proyecto.js.
 *
 * @var array<string, mixed> $data  editable
 */
$editable = $data['editable'];
$nuevo = $data['tipo_pagina'] === 1;
$errorDe = static fn (string $campo): string => '<span v-if="errores.'.$campo.'" class="text-danger">{{ errores.'.$campo.' }}</span>';
?>
                <div class="paneles-formulario">
                    <div class="pantalla-paneles">
                        <section class="panel-formulario">
                            <header class="panel-formulario__encabezado"><h2>Datos del certificado</h2></header>
<?php if ($nuevo) { ?>
                            <p class="panel-formulario__paso"><span>1</span>Solicitud que se certifica</p>
                            <div class="panel-formulario__rejilla">
                                <div class="campo-ancho">
                                    <div class="selector-catalogo" :class="{ 'selector-catalogo--elegido': objSolicitud }" role="button" tabindex="0" @click="abrirSolicitudes()" @keyup.enter="abrirSolicitudes()">
                                        <span class="selector-catalogo__etiqueta">Solicitud de proyecto<span class="text-danger">*</span></span>
                                        <span v-if="objSolicitud" class="selector-catalogo__valor" :title="objSolicitud.objeto"><strong>{{ objSolicitud.id }}</strong>{{ objSolicitud.objeto }}</span>
                                        <span v-else class="selector-catalogo__vacio">Clic para buscar entre las pendientes</span>
                                    </div>
                                    <?= $errorDe('solicitud') ?>

                                </div>
                            </div>
                            <p class="panel-formulario__paso"><span>2</span>Fecha y objeto</p>
<?php } ?>
<?php if ($editable) { ?>
                            <div class="panel-formulario__rejilla">
                                <div class="form-control">
                                    <label class="form-label" for="fecha">Fecha<span class="text-danger">*</span></label>
                                    <input type="date" id="fecha" v-model="strFecha" :min="fechaMinima" :max="fechaMaxima">
                                    <?= $errorDe('fecha') ?>

                                </div>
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
<?php if ($nuevo) { ?>
                            <p class="panel-formulario__paso"><span>3</span>Cantidad que se certifica de cada meta</p>
                            <?= $errorDe('cantidades') ?>
                            <?= $errorDe('cupo') ?>

                            <div v-if="!objSolicitud" class="panel-formulario__vacio"><span>Al elegir la solicitud aparecen debajo sus proyectos, metas y fuentes.</span></div>
                            <p v-else class="nota-ayuda">Se propone la cantidad según lo solicitado frente a lo asignado al indicador. Puede cambiarla sin pasar de la programada.</p>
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
<?php if ($nuevo) { ?>
                                    <div class="panel-formulario__rejilla">
                                        <div class="form-control">
                                            <label class="form-label" :for="'cantidad' + meta.llave">Cantidad que se certifica<span class="text-danger">*</span></label>
                                            <input type="text" inputmode="decimal" class="text-right" :id="'cantidad' + meta.llave" :value="meta.cantidad" @input="escribirCantidad(meta, $event)">
                                            <span v-if="!(Number(meta.cantidad_programada) > 0)" class="text-danger">La meta no tiene cantidad programada en {{ objSolicitud.vigencia }}: revísela en el plan indicativo.</span>
                                            <span v-else-if="!cantidadValida(meta)" class="text-danger">Mayor que cero y hasta {{ meta.cantidad_programada }}.</span>
                                        </div>
                                        <dl class="datos-rubro">
                                            <div><dt>Programada en {{ objSolicitud.vigencia }}</dt><dd>{{ meta.cantidad_programada ?? 'Sin programar' }}</dd></div>
                                        </dl>
                                    </div>
<?php } else { ?>
                                    <dl class="datos-rubro">
                                        <div><dt>Cantidad programada</dt><dd>{{ meta.cantidad_programada ?? '—' }}</dd></div>
                                        <div><dt>Cantidad certificada</dt><dd>{{ meta.cantidad ?? '—' }}</dd></div>
                                    </dl>
<?php } ?>
                                    <div class="overflow-auto">
                                        <table class="table fw-normal">
                                            <thead>
                                                <tr class="text-center">
                                                    <th>Fuente</th>
                                                    <th style="width: 1%">Medio de pago</th>
<?php if ($nuevo) { ?>
                                                    <th style="width: 1%">Disponible</th>
<?php } ?>
                                                    <th style="width: 1%">Valor</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr v-for="fuente in meta.fuentes_seleccionadas" :key="fuente.llave">
                                                    <td>{{ fuente.codigo }}<div class="celda-secundaria">{{ fuente.nombre }}</div></td>
                                                    <td class="text-center">{{ fuente.medio_pago }}</td>
<?php if ($nuevo) { ?>
                                                    <td class="text-right text-nowrap" :class="{ 'text-danger': !fuente.alcanza }">{{ dinero(fuente.disponible) }}<div v-if="!fuente.alcanza">No alcanza</div></td>
<?php } ?>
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

                        <section v-if="objSolicitud?.vigencias_futuras.length" class="panel-formulario">
                            <header class="panel-formulario__encabezado">
                                <h2>Vigencias futuras</h2>
                                <span class="panel-formulario__contador">{{ dinero(objSolicitud.total_vigencia_futura) }}</span>
                            </header>
                            <p class="celda-secundaria">Acuerdo {{ objSolicitud.numero_vigencia_futura }} · {{ objSolicitud.objeto_vigencia_futura }}</p>
                            <div class="overflow-auto">
                                <table class="table fw-normal">
                                    <thead>
                                        <tr class="text-center">
                                            <th style="width: 1%">Año</th>
                                            <th>Sector</th>
                                            <th>Fuente</th>
                                            <th>Proyecto</th>
                                            <th style="width: 1%">Valor</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(futura, k) in objSolicitud.vigencias_futuras" :key="k">
                                            <td class="text-center">{{ futura.vigencia }}</td>
                                            <td>{{ futura.sector }}</td>
                                            <td>{{ futura.fuente }}</td>
                                            <td>{{ futura.proyecto }}</td>
                                            <td class="text-right text-nowrap">{{ dinero(futura.valor) }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>

                    <section class="panel-formulario rp-basico__resumen">
                        <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                        <dl v-if="objSolicitud" class="datos-rubro datos-rubro--fondo">
                            <div><dt>Solicitud</dt><dd><a :href="urlSolicitud" target="_blank" rel="noopener" title="Abrir la solicitud en otra pestaña">{{ objSolicitud.id }}</a></dd></div>
                            <div><dt>Fecha de la solicitud</dt><dd>{{ dmy(objSolicitud.fecha_solicitud) }}</dd></div>
                            <div><dt>Vence</dt><dd>{{ dmy(objSolicitud.fecha_vencimiento) }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Área que solicita</dt><dd>{{ objSolicitud.nombre_solicita || '—' }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Valor</dt><dd><strong>{{ dinero(objSolicitud.total) }}</strong></dd></div>
                        </dl>
                        <p v-else class="panel-formulario__vacio">Elija una solicitud.</p>
<?php if ($nuevo) { ?>
                        <p v-if="sinCupo.length" class="nota-ayuda nota-ayuda--alerta">No se puede certificar: el presupuesto que queda no alcanza en {{ sinCupo.length === 1 ? 'una fuente' : sinCupo.length + ' fuentes' }}. Corrija la solicitud o adicione el presupuesto.</p>
<?php } ?>
<?php if ($editable) { ?>
                        <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                            <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                                <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                            </li>
                        </ul>
                        <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading" @click="save()"><?= $nuevo ? 'Expedir certificado' : 'Guardar cambios' ?></button>
<?php } ?>
                    </section>
                </div>
