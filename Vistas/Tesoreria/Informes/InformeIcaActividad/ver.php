<?php
/**
 * Reporte de actividad ICA > Declaraciones > Ver, de solo consulta. Datos y
 * métodos: assets/js/Tesoreria/Informes/declaraciones_ica.js.
 *
 * @var array<string, mixed> $data  consecutivo
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$identidad = [
    'seccion' => 'Tesorería › Informes › ICA',
    'listo' => 'objDocumento',
    'numero' => ['nombre' => 'Declaración', 'ir' => 'irA', 'anterior' => 'objVecinos.previous', 'siguiente' => 'objVecinos.next', 'modelo' => 'strNumero', 'alEscribir' => 'irA(strNumero)'],
    'estado' => ['texto' => 'objDocumento.status_label', 'clase' => 'claseEstado(objDocumento.status)'],
    'datos' => [
        'Fecha' => 'fechaCorta(objDocumento.date)',
        'Año gravable' => "objDocumento.tax_year || '—'",
        'Contribuyente' => 'conNombre(objDocumento.third_party, objDocumento.third_party_name)',
        'Valor a pagar' => "'$' + \$formatNumber(objDocumento.value)",
    ],
];
require dirname(__DIR__, 3).'/Templates/identidad.php';

$renglones = static function (string $lista): void { ?>
                    <table class="table fw-normal">
                        <thead><tr class="text-center"><th style="width: 1%">Renglón</th><th>Concepto</th><th style="width: 1%">Valor</th></tr></thead>
                        <tbody>
                            <tr v-for="fila in <?= $lista ?>" :key="fila.line" :class="{ 'fw-bold bg-gray': fila.is_total }">
                                <td class="text-center">{{ fila.line }}</td>
                                <td>{{ fila.name }}</td>
                                <td class="text-right text-nowrap">{{ fila.line === 18 ? '' : '$' }}{{ $formatNumber(fila.value) }}</td>
                            </tr>
                        </tbody>
                    </table>
<?php };
?>
    <template v-if="objDocumento">
        <div class="d-flex align-items-center barra-estado">
            <p class="nota-ayuda nota-ayuda--en-linea">Solo consulta. Los renglones son los del formulario único de ICA.</p>
            <label class="d-flex align-items-center gap-1" for="ceros"><input type="checkbox" id="ceros" v-model="isCeros"> Mostrar los renglones en cero</label>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <p v-for="aviso in objDocumento.notices" :key="aviso" class="nota-ayuda" role="alert"><strong>Atención:</strong> {{ aviso }}</p>
                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Contribuyente</h2></header>
                        <dl class="datos-rubro">
                            <div><dt>{{ objDocumento.contact.type || 'Documento' }}</dt><dd>{{ objDocumento.third_party || '—' }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Nombre</dt><dd>{{ objDocumento.third_party_name || 'No está en Terceros' }}</dd></div>
                            <div v-if="objDocumento.contact.establishment" class="datos-rubro__completo"><dt>Establecimiento</dt><dd>{{ objDocumento.contact.establishment }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Dirección</dt><dd>{{ objDocumento.contact.address || '—' }}</dd></div>
                            <div><dt>Teléfono</dt><dd>{{ objDocumento.contact.phone || '—' }}</dd></div>
                            <div><dt>Correo</dt><dd>{{ objDocumento.contact.email || '—' }}</dd></div>
                        </dl>
                    </section>
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Declaración</h2></header>
                        <dl class="datos-rubro">
                            <div><dt>Tipo</dt><dd>{{ objDocumento.kind || '—' }}</dd></div>
                            <div><dt>Impuesto sobre</dt><dd>{{ objDocumento.income_type || '—' }}</dd></div>
                            <div><dt>Establecimientos</dt><dd>{{ objDocumento.establishments }}</dd></div>
                            <div><dt>Cuotas</dt><dd>{{ objDocumento.installments }}</dd></div>
                            <div v-if="objDocumento.is_consortium"><dt>Consorcio o unión temporal</dt><dd>Sí</dd></div>
                            <div v-if="objDocumento.is_trust"><dt>Por patrimonio autónomo</dt><dd>Sí</dd></div>
                            <div v-if="objDocumento.reversal_date"><dt>Reversada el</dt><dd>{{ fechaCorta(objDocumento.reversal_date) }}</dd></div>
                            <div v-if="objDocumento.reversal_reason" class="datos-rubro__completo"><dt>Causa de la reversión</dt><dd>{{ objDocumento.reversal_reason }}</dd></div>
                        </dl>
                    </section>
                </div>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Recibos de caja <span class="panel-formulario__contador">{{ objDocumento.receipts.length }}</span></h2>
                        <span v-if="objDocumento.balance > 0" class="badge badge-warning">Por pagar: ${{ $formatNumber(objDocumento.balance) }}</span>
                    </header>
                    <p v-if="!objDocumento.receipts.length" class="panel-formulario__vacio">Esta declaración no tiene recibos de caja.</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead><tr class="text-center"><th>Recibo</th><th>Fecha</th><th>Estado</th><th>Valor</th></tr></thead>
                            <tbody>
                                <tr v-for="recibo in objDocumento.receipts" :key="recibo.number">
                                    <td class="text-center"><a :href="urlRecibo(recibo.number)" target="_blank" rel="noopener" title="Abrir el recibo de caja en otra ventana">{{ recibo.number }}</a></td>
                                    <td class="text-center">{{ fechaCorta(recibo.date) }}</td>
                                    <td class="text-center"><span class="badge" :class="recibo.is_active ? 'badge-success' : 'badge-danger'">{{ recibo.is_active ? 'Activo' : 'Anulado' }}</span></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(recibo.value) }}</td>
                                </tr>
                            </tbody>
                            <tfoot><tr class="fw-bold bg-gray"><td colspan="3" class="text-right">Recibido:</td><td class="text-right text-nowrap">${{ $formatNumber(objDocumento.received) }}</td></tr></tfoot>
                        </table>
                    </div>
                </section>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Actividades gravadas <span class="panel-formulario__contador">{{ objDocumento.activities.length }}</span></h2></header>
                    <p v-if="!objDocumento.activities.length" class="panel-formulario__vacio">Esta declaración se guardó sin actividades.</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead><tr class="text-center"><th style="width: 1%">CIIU</th><th>Actividad</th><th style="width: 1%">Ingresos gravables</th><th style="width: 1%">Tarifa por mil</th><th style="width: 1%">Impuesto</th></tr></thead>
                            <tbody>
                                <tr v-for="actividad in objDocumento.activities" :key="actividad.code">
                                    <td class="text-center">{{ actividad.code }}</td>
                                    <td>{{ actividad.name || '—' }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(actividad.income) }}</td>
                                    <td class="text-center">{{ actividad.rate }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(actividad.tax) }}</td>
                                </tr>
                            </tbody>
                            <tfoot><tr class="fw-bold bg-gray"><td colspan="2" class="text-right">Total:</td><td class="text-right text-nowrap">${{ $formatNumber(suma(objDocumento.activities, 'income')) }}</td><td></td><td class="text-right text-nowrap">${{ $formatNumber(suma(objDocumento.activities, 'tax')) }}</td></tr></tfoot>
                        </table>
                    </div>
                </section>
                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Liquidación privada</h2></header>
                        <p v-if="!objDocumento.settlement.length" class="panel-formulario__vacio">Esta declaración se guardó sin su liquidación.</p>
                        <div v-else class="overflow-auto">
<?php $renglones('visibles(objDocumento.settlement)'); ?>
                        </div>
                    </section>
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Base gravable</h2></header>
                        <p v-if="!objDocumento.base.length" class="panel-formulario__vacio">Las declaraciones anteriores a 2018 no guardaban la base gravable.</p>
                        <div v-else class="overflow-auto">
<?php $renglones('visibles(objDocumento.base)'); ?>
                        </div>
                    </section>
                </div>
                <section v-if="objDocumento.penalties.length" class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Sanciones</h2></header>
                    <div class="overflow-auto">
                        <table class="table fw-normal">
                            <thead><tr class="text-center"><th>Sanción</th><th style="width: 1%">Porcentaje</th><th style="width: 1%">Valor</th></tr></thead>
                            <tbody>
                                <tr v-for="(sancion, indice) in objDocumento.penalties" :key="indice">
                                    <td>{{ sancion.name }}</td>
                                    <td class="text-center">{{ sancion.rate }}%</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(sancion.value) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
