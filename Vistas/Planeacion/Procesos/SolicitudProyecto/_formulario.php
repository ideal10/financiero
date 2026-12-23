<?php
/**
 * El formulario de Crear y de Ver: los datos, los recursos de cada proyecto y
 * las vigencias futuras; a la derecha, el resumen y lo que falta. Datos y
 * métodos: assets/js/Planeacion/Procesos/solicitud_proyecto.js.
 *
 * @var array<string, mixed> $data  editable
 */
$editable = $data['editable'];
$errorDe = static fn (string $campo): string => '<span v-if="errores.'.$campo.'" class="text-danger">{{ errores.'.$campo.' }}</span>';
?>
                <div class="paneles-formulario">
                    <div class="pantalla-paneles">
                        <section class="panel-formulario">
                            <header class="panel-formulario__encabezado"><h2>Datos de la solicitud</h2></header>
<?php if ($editable) { ?>
                            <p class="panel-formulario__paso"><span>1</span>Quién solicita y para qué</p>
                            <div class="panel-formulario__rejilla">
                                <div class="form-control">
                                    <label class="form-label" for="fecha">Fecha<span class="text-danger">*</span></label>
                                    <input type="date" id="fecha" v-model="strFecha" @change="cambiarFecha()">
                                    <?= $errorDe('fecha') ?>

                                </div>
                                <div class="form-control campo-doble">
                                    <label class="form-label" for="solicita">Área que solicita<span class="text-danger">*</span></label>
                                    <select id="solicita" v-model="intSolicita">
                                        <option value="">Seleccione</option>
                                        <option v-for="area in arrAreas" :key="area.code" :value="area.code">{{ area.name }}</option>
                                    </select>
                                    <?= $errorDe('solicita') ?>

                                </div>
                                <div class="form-control campo-ancho">
                                    <label class="form-label" for="objeto">Objeto<span class="text-danger">*</span></label>
                                    <textarea id="objeto" rows="3" v-model="strObjeto"></textarea>
                                    <?= $errorDe('objeto') ?>

                                </div>
                            </div>
                            <p class="panel-formulario__paso"><span>2</span>Proyectos y recursos ({{ arrProyectos.length }})</p>
                            <p class="nota-ayuda">Agregue el proyecto y escriba el valor solo en los recursos que necesita. Disponible es el presupuesto de {{ strFecha.slice(0, 4) }} que queda por certificar.</p>
                            <?= $errorDe('renglones') ?>
                            <?= $errorDe('actividades') ?>

                            <div class="panel-formulario__rejilla">
                                <div class="selector-catalogo campo-ancho" role="button" tabindex="0" @click="abrirProyectos()" @keyup.enter="abrirProyectos()">
                                    <span class="selector-catalogo__etiqueta">Agregar proyecto<span class="text-danger">*</span></span>
                                    <span class="selector-catalogo__vacio">Clic para buscar entre los proyectos inscritos</span>
                                </div>
                            </div>
<?php } else { ?>
                            <dl class="datos-rubro datos-rubro--fondo">
                                <div class="datos-rubro__completo"><dt>Área que solicita</dt><dd>{{ arrAreas.find((area) => area.code === intSolicita)?.name || '—' }}</dd></div>
                                <div class="datos-rubro__completo"><dt>Objeto</dt><dd>{{ strObjeto }}</dd></div>
                            </dl>
<?php } ?>
                        </section>

                        <section v-for="proyecto in arrProyectos" :key="proyecto.id" class="panel-formulario">
                            <header class="panel-formulario__encabezado">
                                <h2>{{ proyecto.bpin || 'Sin proyecto' }} - {{ proyecto.objeto }}</h2>
                                <span class="panel-formulario__contador">{{ dinero(totalProyecto(proyecto)) }}</span>
<?php if ($editable) { ?>
                                <app-button btn="eliminar" size="sm" title="Quitar el proyecto" aria-label="Quitar el proyecto" @click="quitarProyecto(proyecto)"></app-button>
<?php } ?>
                            </header>
                            <p class="celda-secundaria">Programa {{ proyecto.programa }}</p>
                            <p v-if="!proyecto.indicadores.length" class="nota-ayuda nota-ayuda--alerta">El proyecto no tiene recursos en el banco para {{ strFecha.slice(0, 4) }}.</p>
                            <section v-for="(indicador, i) in proyecto.indicadores" :key="indicador.codigo" class="panel-formulario">
                                <header class="panel-formulario__encabezado">
                                    <h2>{{ indicador.codigo }} - {{ indicador.nombre }}</h2>
                                    <span class="panel-formulario__contador">{{ dinero(totalIndicador(indicador)) }}</span>
                                </header>
                                <template v-if="estaAbierto(panel(proyecto, indicador))">
                                    <div class="overflow-auto">
                                        <table class="table fw-normal">
                                            <thead>
                                                <tr class="text-center">
                                                    <th>Meta</th>
                                                    <th>Fuente</th>
<?php if ($editable) { ?>
                                                    <th style="width: 1%">Disponible</th>
<?php } ?>
                                                    <th style="width: <?= $editable ? '10rem' : '1%' ?>">Valor</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <tr v-for="renglon in renglonesVisibles(indicador)" :key="renglon.meta + renglon.fuente + renglon.medio_pago">
                                                    <td>{{ renglon.meta }}<div class="celda-secundaria">{{ renglon.nombre_meta }}</div></td>
                                                    <td>{{ renglon.fuente }} · {{ renglon.medio_pago }}<div class="celda-secundaria">{{ renglon.nombre_fuente }}</div></td>
<?php if ($editable) { ?>
                                                    <td class="text-right text-nowrap">{{ renglon.disponible === null ? '—' : dinero(renglon.disponible) }}</td>
                                                    <td>
                                                        <div class="form-control"><input type="text" inputmode="decimal" class="text-right" placeholder="0" :value="renglon.valor" :aria-label="'Valor de la fuente ' + renglon.fuente" @input="escribirValor(renglon, $event)"></div>
                                                        <span v-if="!renglon.enBanco" class="text-danger">No está en el banco: borre el valor.</span>
                                                        <span v-else-if="excede(renglon)" class="text-danger">Supera lo disponible.</span>
                                                    </td>
<?php } else { ?>
                                                    <td class="text-right text-nowrap">{{ dinero(renglon.valor.replace(/,/g, '')) }}</td>
<?php } ?>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    <p class="panel-formulario__paso panel-formulario__paso--simple">Actividades ({{ indicador.actividades.length }})</p>
                                    <ul v-if="indicador.actividades.length" class="lista-rubros">
                                        <li v-for="(actividad, k) in indicador.actividades" :key="k">
                                            <div class="lista-rubros__cuerpo">
<?php if ($editable) { ?>
                                                <div class="form-control"><input type="text" v-model="actividad.descripcion" :aria-label="'Actividad ' + (k + 1)"></div>
<?php } else { ?>
                                                {{ actividad.descripcion }}
<?php } ?>
                                            </div>
<?php if ($editable) { ?>
                                            <app-button btn="eliminar" size="sm" title="Quitar la actividad" aria-label="Quitar la actividad" @click="quitarActividad(indicador, actividad)"></app-button>
<?php } ?>
                                        </li>
                                    </ul>
<?php if ($editable) { ?>
                                    <div class="panel-formulario__rejilla">
                                        <div class="form-control campo-doble">
                                            <label class="form-label" :for="'actividad' + proyecto.id + '_' + i">Actividad nueva</label>
                                            <input type="text" :id="'actividad' + proyecto.id + '_' + i" v-model="indicador.nueva" @keyup.enter="agregarActividad(indicador)">
                                        </div>
                                        <div class="form-control">
                                            <span class="form-label">&nbsp;</span>
                                            <button type="button" class="btn btn-primary" @click="agregarActividad(indicador)">Agregar actividad</button>
                                        </div>
                                    </div>
<?php } ?>
                                </template>
                                <button type="button" class="panel-formulario__plegar" :aria-expanded="estaAbierto(panel(proyecto, indicador))" @click="alternar(panel(proyecto, indicador))">
                                    <span>{{ estaAbierto(panel(proyecto, indicador)) ? 'Ocultar recursos y actividades' : 'Ver recursos y actividades' }}</span>
                                    <svg :class="{ 'panel-formulario__flecha--abierta': estaAbierto(panel(proyecto, indicador)) }" class="panel-formulario__flecha" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </button>
                            </section>
                        </section>

                        <section<?= $editable ? '' : ' v-if="arrFuturas.length || strAcuerdo"' ?> class="panel-formulario">
                            <header class="panel-formulario__encabezado">
                                <h2>Vigencias futuras<?= $editable ? ' (opcional)' : '' ?></h2>
                                <span class="panel-formulario__contador">{{ dinero(totalFuturas) }}</span>
                            </header>
<?php if ($editable) { ?>
                            <p class="panel-formulario__paso"><span>3</span>Solo si un acuerdo compromete años posteriores</p>
                            <div class="panel-formulario__rejilla">
                                <div class="form-control">
                                    <label class="form-label" for="acuerdo">N.º del acuerdo<span v-if="arrFuturas.length" class="text-danger">*</span></label>
                                    <input type="text" id="acuerdo" v-model="strAcuerdo">
                                    <?= $errorDe('acuerdo') ?>

                                </div>
                                <div class="form-control campo-doble">
                                    <label class="form-label" for="objetoFuturas">Objeto del acuerdo</label>
                                    <input type="text" id="objetoFuturas" v-model="strObjetoFuturas">
                                </div>
                            </div>
                            <?= $errorDe('futuras') ?>

<?php } else { ?>
                            <dl class="datos-rubro datos-rubro--fondo">
                                <div><dt>N.º del acuerdo</dt><dd>{{ strAcuerdo || '—' }}</dd></div>
                                <div class="datos-rubro__completo"><dt>Objeto</dt><dd>{{ strObjetoFuturas || '—' }}</dd></div>
                            </dl>
<?php } ?>
                            <div v-if="arrFuturas.length" class="overflow-auto">
                                <table class="table fw-normal">
                                    <thead>
                                        <tr class="text-center">
                                            <th style="width: 6rem">Año</th>
                                            <th>Sector</th>
                                            <th>Fuente</th>
                                            <th>Proyecto</th>
                                            <th style="width: 10rem">Valor</th>
<?php if ($editable) { ?>
                                            <th style="width: 1%"></th>
<?php } ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(futura, k) in arrFuturas" :key="k">
<?php if ($editable) { ?>
                                            <td><div class="form-control"><input type="text" inputmode="numeric" maxlength="4" v-model.trim="futura.vigencia" aria-label="Año"></div></td>
                                            <td><div class="form-control"><input type="text" v-model="futura.sector" aria-label="Sector"></div></td>
                                            <td><div class="form-control"><input type="text" v-model="futura.fuente" aria-label="Fuente"></div></td>
                                            <td><div class="form-control"><input type="text" v-model="futura.proyecto" aria-label="Proyecto"></div></td>
                                            <td><div class="form-control"><input type="text" inputmode="decimal" class="text-right" placeholder="0" :value="futura.valor" aria-label="Valor" @input="escribirValor(futura, $event)"></div></td>
                                            <td><app-button btn="eliminar" size="sm" title="Quitar la vigencia" aria-label="Quitar la vigencia" @click="arrFuturas.splice(k, 1)"></app-button></td>
<?php } else { ?>
                                            <td class="text-center">{{ futura.vigencia }}</td>
                                            <td>{{ futura.sector }}</td>
                                            <td>{{ futura.fuente }}</td>
                                            <td>{{ futura.proyecto }}</td>
                                            <td class="text-right text-nowrap">${{ futura.valor }}</td>
<?php } ?>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
<?php if ($editable) { ?>
                            <div class="d-flex"><button type="button" class="btn btn-primary" @click="agregarFutura()">Agregar vigencia</button></div>
<?php } ?>
                        </section>
                    </div>

                    <section class="panel-formulario rp-basico__resumen">
                        <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                        <dl class="datos-rubro datos-rubro--fondo">
                            <div><dt>Fecha</dt><dd>{{ dmy(strFecha) || '—' }}</dd></div>
                            <div><dt>Vence</dt><dd>{{ dmy(<?= $editable ? 'vencimiento' : 'strVencimiento' ?>) || '—' }}</dd></div>
                            <div><dt>Proyectos</dt><dd>{{ arrProyectos.length }}</dd></div>
                            <div><dt>Recursos</dt><dd>{{ renglones.length }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Total solicitado</dt><dd><strong>{{ dinero(total) }}</strong></dd></div>
                            <div v-if="objCertificado" class="datos-rubro__completo"><dt>Certificado</dt><dd><a :href="urlCertificado" title="Abrir el certificado">{{ objCertificado.consecutivo }} de {{ objCertificado.vigencia }}</a></dd></div>
                        </dl>
<?php if ($editable) { ?>
                        <p v-if="excedidos" class="nota-ayuda nota-ayuda--alerta">{{ excedidos === 1 ? 'Un recurso supera' : excedidos + ' recursos superan' }} lo disponible. La solicitud se puede guardar, pero no certificar.</p>
                        <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                            <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                                <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                            </li>
                        </ul>
                        <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading" @click="save()">{{ intConsecutivo > 0 ? 'Guardar cambios' : 'Guardar' }}</button>
<?php } ?>
                    </section>
                </div>
