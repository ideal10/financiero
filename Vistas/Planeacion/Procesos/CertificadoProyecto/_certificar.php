<?php
/**
 * La solicitud que se certifica en Crear: la fecha, el objeto y la cantidad de
 * cada meta, con lo que quedaría en cada fuente.
 */
$errorDe = static fn (string $campo): string => '<span v-if="errores.'.$campo.'" class="text-danger" role="alert">{{ errores.'.$campo.' }}</span>';
?>
        <section class="tareas-detalle" ref="detalle" aria-label="Solicitud que se certifica">
            <div v-if="!objSolicitud" class="panel-formulario__vacio">
                <strong>Ninguna solicitud abierta</strong>
                <span>Escoja una de la lista para revisarla y certificarla aquí.</span>
            </div>
            <template v-else>
                <button type="button" class="btn btn-sm btn-primary tareas-detalle__volver" @click="volverALista()">‹ Volver a la lista</button>
                <div class="pantalla-paneles">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado">
                            <h2>Certificar la solicitud <a :href="urlSolicitud" target="_blank" rel="noopener" title="Abrir la solicitud en otra pestaña">{{ objSolicitud.id }}</a></h2>
                            <button type="button" class="btn btn-primary" :disabled="isLoading || sinCupo.length > 0" @click="save()">Expedir certificado</button>
                        </header>
                        <?= $errorDe('solicitud') ?>
                        <?= $errorDe('cupo') ?>

                        <p v-if="sinCupo.length" class="nota-ayuda nota-ayuda--alerta">No se puede certificar: el presupuesto que queda no alcanza en {{ sinCupo.length === 1 ? 'una fuente' : sinCupo.length + ' fuentes' }}. Corrija la solicitud o adicione el presupuesto.</p>
                        <dl class="datos-rubro datos-rubro--fondo">
                            <div><dt>Valor</dt><dd><strong>{{ dinero(objSolicitud.total) }}</strong></dd></div>
                            <div><dt>Área que solicita</dt><dd>{{ objSolicitud.nombre_solicita || '—' }}</dd></div>
                            <div><dt>Solicitada</dt><dd>{{ dmy(objSolicitud.fecha_solicitud) }}</dd></div>
                            <div><dt>Vence</dt><dd>{{ dmy(objSolicitud.fecha_vencimiento) }}</dd></div>
                        </dl>
                        <div class="panel-formulario__rejilla">
                            <elegir-fecha v-model="strFecha" :minima="fechaMinima" :maxima="fechaMaxima"></elegir-fecha>
                            <?= $errorDe('fecha') ?>

                            <div class="form-control campo-ancho">
                                <label class="form-label" for="objeto">Objeto<span class="text-danger">*</span></label>
                                <textarea id="objeto" rows="2" maxlength="900" v-model="strObjeto"></textarea>
                                <?= $errorDe('objeto') ?>

                            </div>
                        </div>
                    </section>

                    <?= $errorDe('cantidades') ?>

                    <template v-for="proyecto in objSolicitud.detalle" :key="proyecto.id">
                        <section v-for="indicador in proyecto.indicadores_seleccionados" :key="indicador.codigo" class="panel-formulario">
                            <header class="panel-formulario__encabezado">
                                <h2>{{ indicador.codigo }} - {{ indicador.nombre }}</h2>
                                <span class="badge" :class="alcanza(indicador) ? 'badge-success' : 'badge-danger'">{{ alcanza(indicador) ? 'Alcanza' : 'No alcanza' }}</span>
                            </header>
                            <p class="celda-secundaria">Proyecto {{ proyecto.bpin || 'sin BPIN' }} - {{ proyecto.objeto }} · Programa {{ proyecto.programa.codigo }} - {{ proyecto.programa.nombre }}</p>
                            <template v-for="meta in indicador.metas_seleccionadas" :key="meta.llave">
                                <p class="panel-formulario__paso panel-formulario__paso--simple">Meta {{ meta.codigo }} - {{ meta.nombre }}</p>
                                <div class="panel-formulario__rejilla">
                                    <div class="form-control">
                                        <label class="form-label" :for="'cantidad' + meta.llave">Cantidad que se certifica<span class="text-danger">*</span></label>
                                        <input type="text" inputmode="decimal" class="text-right" :id="'cantidad' + meta.llave" :value="meta.cantidad" @input="escribirCantidad(meta, $event)">
                                        <span v-if="!(Number(meta.cantidad_programada) > 0)" class="text-danger">La meta no tiene cantidad programada en {{ objSolicitud.vigencia }}: revísela en el plan indicativo.</span>
                                        <span v-else-if="!cantidadValida(meta)" class="text-danger">Mayor que cero y hasta {{ meta.cantidad_programada }}.</span>
                                    </div>
                                    <dl class="datos-rubro campo-doble">
                                        <div><dt>Programada en {{ objSolicitud.vigencia }}</dt><dd>{{ meta.cantidad_programada ?? 'Sin programar' }} <span class="celda-secundaria">{{ indicador.unidad }}</span></dd></div>
                                    </dl>
                                </div>
                                <div class="overflow-auto">
                                    <table class="table fw-normal">
                                        <thead>
                                            <tr class="text-center">
                                                <th>Fuente</th>
                                                <th style="width: 1%">Disponible</th>
                                                <th style="width: 1%">Se certifica</th>
                                                <th style="width: 1%" title="Descuenta todo lo que esta solicitud pide del mismo rubro">Quedaría</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="fuente in meta.fuentes_seleccionadas" :key="fuente.llave">
                                                <td>{{ fuente.codigo }} · {{ fuente.medio_pago }}<div class="celda-secundaria">{{ fuente.nombre }}</div></td>
                                                <td class="text-right text-nowrap">{{ dinero(fuente.disponible) }}</td>
                                                <td class="text-right text-nowrap">{{ dinero(fuente.valor) }}</td>
                                                <td class="text-right text-nowrap" :class="{ 'text-danger': !fuente.alcanza }">{{ dinero(fuente.quedaria) }}</td>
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
                    </template>

<?php require __DIR__.'/_vigencias_futuras.php'; ?>
                </div>
            </template>
        </section>
