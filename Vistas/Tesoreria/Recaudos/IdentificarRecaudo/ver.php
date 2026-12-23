<?php
/**
 * Identificar recaudo por clasificar > Ver: el recorrido del dinero (recaudo,
 * identificación y comprobante), de qué es a la izquierda, el valor y el
 * banco a la derecha, y debajo la discriminación contable. Métodos:
 * assets/js/Tesoreria/documento_comun.js; el recorrido, en
 * assets/js/Tesoreria/Recaudos/identificar_recaudo.js.
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$nombreDocumento = 'Ingreso';
$campoValor = 'total';
$seccion = 'Tesorería › Recaudo';
$datosPropios = ['Recaudo por clasificar' => "objDocumento.collection || '—'"];
require dirname(__DIR__, 2).'/_documento/identidad.php';
?>
    <template v-if="objDocumento">
        <p v-if="isContabilidadMal" class="nota-ayuda nota-ayuda--alerta">El ingreso está activo, pero su comprobante contable no está bien ({{ arrRecorrido[2].estado.toLowerCase() }}). Avise a contabilidad.</p>
        <p v-else-if="isActivo" class="nota-ayuda">{{ objDocumento.can_annul ? 'Puede imprimirlo o anularlo con los botones de arriba. Si lo anula, el recaudo vuelve a quedar por clasificar.' : 'Solo puede consultarlo e imprimirlo.' }}</p>
        <p v-else class="nota-ayuda nota-ayuda--alerta">Este ingreso está {{ objDocumento.status_label.toLowerCase() }}: ya no identifica el recaudo {{ objDocumento.collection }}.</p>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <ol class="pasos-proceso" aria-label="Recorrido del recaudo">
                    <li v-for="(paso, index) in arrRecorrido" :key="paso.titulo" class="pasos-proceso__paso" :class="{ 'pasos-proceso__paso--hecho': paso.listo }">
                        <span class="pasos-proceso__numero" aria-hidden="true">{{ index + 1 }}</span>
                        <div class="pasos-proceso__texto">
                            <strong>{{ paso.titulo }}</strong>
                            <span>{{ paso.detalle }}</span>
                            <span class="pasos-proceso__estado">{{ paso.estado }}</span>
                        </div>
                        <a v-if="paso.url" class="btn btn-primary btn-sm pasos-proceso__acceso" :href="paso.url">Ver recaudo</a>
                    </li>
                </ol>

                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado">
                            <h2>De qué es el recaudo <span class="panel-formulario__contador">{{ objDocumento.lines.length }}</span></h2>
                        </header>
                        <dl class="datos-rubro datos-rubro--fondo">
                            <div class="datos-rubro__completo"><dt>Concepto</dt><dd>{{ objDocumento.concept || '—' }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Contribuyente</dt><dd>{{ conNombre(objDocumento.third_party, objDocumento.third_party_name) }}</dd></div>
                        </dl>
                        <p v-if="!objDocumento.lines.length" class="panel-formulario__vacio">El ingreso no tiene detalle.</p>
                        <div v-else class="overflow-auto">
                            <table class="table fw-normal">
                                <thead>
                                    <tr class="text-center">
                                        <th style="width: 1%">Código</th>
                                        <th>Ingreso</th>
                                        <th style="width: 1%">Valor</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(linea, index) in objDocumento.lines" :key="index">
                                        <td class="text-center">{{ linea.code }}</td>
                                        <td>{{ linea.name }}</td>
                                        <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                    </tr>
                                </tbody>
                                <tfoot v-if="objDocumento.lines.length > 1">
                                    <tr class="fw-bold">
                                        <td colspan="2" class="text-right">Total:</td>
                                        <td class="text-right text-nowrap">${{ $formatNumber(objDocumento.total) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </section>

                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado">
                            <h2>Resumen</h2>
                            <span class="panel-formulario__etiqueta">Vigencia {{ objDocumento.fiscal_year }}</span>
                        </header>
                        <div class="resumen-modificacion">
                            <div class="resumen-modificacion__cifra" :class="isActivo ? 'resumen-modificacion__cifra--completa' : 'resumen-modificacion__cifra--error'">
                                <span>{{ isActivo ? 'Valor identificado' : 'Valor ' + objDocumento.status_label.toLowerCase() }}</span>
                                <strong>${{ $formatNumber(objDocumento.total) }}</strong>
                                <span>{{ strLetras }}</span>
                            </div>
                        </div>
                        <dl class="datos-rubro datos-rubro--fondo">
                            <div class="datos-rubro__completo"><dt>Entró a la cuenta bancaria</dt><dd>{{ conNombre(objDocumento.bank_account_number, objDocumento.bank_name) }}</dd></div>
                            <div><dt>Cuenta contable</dt><dd>{{ objDocumento.bank_account || '—' }}</dd></div>
                            <div><dt>Centro de costo</dt><dd>{{ conNombre(objDocumento.cost_center, objDocumento.cost_center_name) }}</dd></div>
                        </dl>
                    </section>
                </div>
<?php require dirname(__DIR__, 2).'/_documento/contabilidad.php'; ?>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
