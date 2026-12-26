<?php
/**
 * Reversión de liquidación > Ver: la liquidación con su detalle a la izquierda,
 * la reversión a la derecha y debajo su asiento contable. Métodos:
 * assets/js/Tesoreria/documento_comun.js.
 *
 * @var array<string, mixed> $data  url_liquidacion: el Ver de la liquidación, sin el número; tipo_comprobante: el de la reversión
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
require __DIR__.'/_rutas.php';
$nombreDocumento = 'Liquidación';
$campoValor = 'value';
$seccion = 'Tesorería › Recaudo';
$datosPropios = ['Comprobante' => "'".(int) $data['tipo_comprobante']." - ' + objDocumento.number"];
require dirname(__DIR__, 2).'/_documento/identidad.php';
?>
    <template v-if="objDocumento">
        <p v-if="strFallaContable" class="nota-ayuda nota-ayuda--alerta">La liquidación está reversada, pero su comprobante de reversión {{ strFallaContable }}. Avise a contabilidad.</p>
        <p v-else class="nota-ayuda">La liquidación quedó sin efecto y no se puede recaudar. {{ objDocumento.can_annul ? 'Si la reversó por error, use Anular reversión: vuelve a quedar pendiente de recaudo.' : 'Solo puede consultarla e imprimirla.' }}</p>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado">
                            <h2>Liquidación reversada <span class="panel-formulario__contador">{{ objDocumento.lines.length }}</span></h2>
                            <a class="btn btn-primary btn-sm" :href="'<?= htmlspecialchars($data['url_liquidacion'], ENT_QUOTES, 'UTF-8') ?>' + objDocumento.number">Ver liquidación</a>
                        </header>
                        <dl class="datos-rubro datos-rubro--fondo">
                            <div class="datos-rubro__completo"><dt>Concepto</dt><dd>{{ objDocumento.liquidation_concept || '—' }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Tercero</dt><dd>{{ conNombre(objDocumento.third_party, objDocumento.third_party_name) }}</dd></div>
                        </dl>
                        <p v-if="!objDocumento.lines.length" class="panel-formulario__vacio">La liquidación no tiene detalle.</p>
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
                                        <td class="text-right text-nowrap">${{ $formatNumber(suma(objDocumento.lines, 'value')) }}</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </section>

                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado">
                            <h2>Reversión</h2>
                        </header>
                        <div class="resumen-modificacion">
                            <div class="resumen-modificacion__cifra resumen-modificacion__cifra--error">
                                <span>Valor reversado</span>
                                <strong>${{ $formatNumber(objDocumento.value) }}</strong>
                                <span>{{ strLetras }}</span>
                            </div>
                        </div>
                        <dl class="datos-rubro datos-rubro--fondo">
                            <div class="datos-rubro__completo"><dt>Motivo</dt><dd>{{ objDocumento.concept || '—' }}</dd></div>
                            <div><dt>Se liquidó el</dt><dd>{{ fechaCorta(objDocumento.liquidation_date) }}</dd></div>
                            <div><dt>Se reversó el</dt><dd>{{ fechaCorta(objDocumento.date) }}</dd></div>
                        </dl>
                    </section>
                </div>
<?php require dirname(__DIR__, 2).'/_documento/contabilidad.php'; ?>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
