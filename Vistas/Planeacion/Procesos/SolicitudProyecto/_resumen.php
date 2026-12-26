<?php
/**
 * La solicitud completa, para leer: cuánto pide y en qué proyectos, los datos,
 * los recursos con sus actividades y las vigencias futuras. Es el paso Revisar
 * y la ficha de solo consulta de Ver.
 *
 * @var array<string, mixed> $data  editable
 */
?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2><?= $data['editable'] ? "{{ intConsecutivo > 0 && !hayCambios ? 'Datos de la solicitud' : 'Lo que va a guardar' }}" : 'Datos de la solicitud' ?></h2></header>
                    <div class="neto-pagar">
                        <div class="neto-pagar__valor">
                            <span class="neto-pagar__titulo">Total solicitado</span>
                            <strong>{{ dinero(total) }}</strong>
                        </div>
                        <dl class="neto-pagar__cuenta">
                            <div v-for="proyecto in arrProyectos" :key="proyecto.id"><dt>{{ proyecto.bpin || 'Sin proyecto' }}<span class="celda-secundaria">{{ proyecto.objeto }}</span></dt><dd>{{ dinero(totalProyecto(proyecto)) }}</dd></div>
                            <div v-if="arrFuturas.length"><dt>Vigencias futuras<span class="celda-secundaria">Aparte del total</span></dt><dd>{{ dinero(totalFuturas) }}</dd></div>
                        </dl>
                    </div>
                    <dl class="datos-rubro">
                        <div><dt>Fecha</dt><dd>{{ dmy(strFecha) || '—' }}</dd></div>
                        <div><dt>Vence</dt><dd>{{ dmy(<?= $data['editable'] ? 'vencimiento' : 'strVencimiento' ?>) || '—' }}</dd></div>
                        <div v-if="objCertificado"><dt>Certificado</dt><dd><a :href="urlCertificado" title="Abrir el certificado">{{ objCertificado.consecutivo }} de {{ objCertificado.vigencia }}</a></dd></div>
                    </dl>
                    <dl class="datos-rubro">
                        <div class="datos-rubro__completo"><dt>Área que solicita</dt><dd>{{ nombreArea || '—' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Objeto</dt><dd>{{ strObjeto || '—' }}</dd></div>
                    </dl>
                </section>

                <section v-for="proyecto in arrProyectos" :key="proyecto.id" class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>{{ proyecto.bpin || 'Sin proyecto' }} - {{ proyecto.objeto }}</h2>
                    </header>
                    <p class="celda-secundaria m-0">Programa {{ proyecto.programa }}</p>
                    <div class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Meta</th>
                                    <th>Fuente</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody v-for="indicador in conValor(proyecto)" :key="indicador.codigo">
                                <tr class="fw-bold">
                                    <td colspan="2">{{ indicador.codigo }} - {{ indicador.nombre }}</td>
                                    <td class="text-right text-nowrap">{{ dinero(totalIndicador(indicador)) }}</td>
                                </tr>
                                <tr v-for="renglon in pedidos(indicador)" :key="llave(renglon)">
                                    <td>{{ renglon.meta }}<div class="celda-secundaria">{{ renglon.nombre_meta }}</div></td>
                                    <td>{{ renglon.fuente }} · {{ renglon.medio_pago }}<div class="celda-secundaria">{{ renglon.nombre_fuente }}</div></td>
                                    <td class="text-right text-nowrap">${{ renglon.valor }}</td>
                                </tr>
                                <tr v-if="indicador.actividades.length">
                                    <td colspan="3"><span class="celda-secundaria">Actividades</span><div v-for="(actividad, k) in indicador.actividades" :key="k">{{ k + 1 }}. {{ actividad.descripcion }}</div></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section v-if="arrFuturas.length || strAcuerdo" class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Vigencias futuras <span class="panel-formulario__contador">{{ arrFuturas.length }}</span></h2>
                    </header>
                    <dl class="datos-rubro">
                        <div><dt>N.º del acuerdo</dt><dd>{{ strAcuerdo || '—' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Objeto del acuerdo</dt><dd>{{ strObjetoFuturas || '—' }}</dd></div>
                    </dl>
                    <div v-if="arrFuturas.length" class="overflow-auto">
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
                                <tr v-for="(futura, k) in arrFuturas" :key="k">
                                    <td class="text-center">{{ futura.vigencia }}</td>
                                    <td>{{ futura.sector || '—' }}</td>
                                    <td>{{ futura.fuente || '—' }}</td>
                                    <td>{{ futura.proyecto || '—' }}</td>
                                    <td class="text-right text-nowrap">${{ futura.valor || '0.00' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
