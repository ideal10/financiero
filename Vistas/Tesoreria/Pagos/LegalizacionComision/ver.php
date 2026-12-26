<?php
/**
 * Legalización de comisión > Ver: el formulario si se puede cambiar, o la ficha de
 * solo consulta, y el comprobante guardado. Datos y métodos:
 * assets/js/Tesoreria/Pagos/legalizacion_comision.js.
 *
 * @var array<string, mixed> $data  editable y periodo_abierto, entre otros
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$nombreDocumento = 'Legalización';
$campoValor = 'value';
$seccion = 'Tesorería › Pagos';
$datosPropios = [
    'Beneficiario' => 'objDocumento.third_party_name || objDocumento.third_party',
    'Obligación' => 'objDocumento.obligation',
];
$textoGuardar = 'Guardar cambios';
$isNueva = false;
?>
    <input type="hidden" value="<?= $data['editable'] ? '1' : '' ?>" ref="editable">
<?php
require dirname(__DIR__, 2).'/_documento/identidad.php';
if ($data['editable']) {
    require __DIR__.'/_modales.php';
}
?>
    <template v-if="objDocumento">
        <div class="d-flex align-items-center barra-estado">
<?php if ($data['editable']) { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Puede cambiar todo menos el número y la obligación. Al guardar se vuelve a escribir su comprobante contable.</p>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } else { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Solo consulta{{ objDocumento.status !== 'S' ? ': está anulada' : '<?= $data['periodo_abierto'] ? '' : ': su fecha está en un periodo cerrado' ?>' }}.</p>
<?php } ?>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <p v-if="objDocumento.pending > 0 && !hayCambios" class="nota-ayuda nota-ayuda--alerta">Quedan ${{ $formatNumber(objDocumento.pending) }} sin legalizar ni devolver. Si no se gastaron, registre su devolución en Recaudo › Devolución por Comisión.</p>
                <p v-if="objDocumento.pending < 0 && !hayCambios" class="nota-ayuda nota-ayuda--alerta">Entre lo legalizado y lo devuelto hay ${{ $formatNumber(-objDocumento.pending) }} más de lo que se pagó: revise la devolución de la comisión.</p>
<?php if ($data['editable']) {
    require __DIR__.'/_formulario.php';
} else { ?>
                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Legalización</h2></header>
                        <dl class="datos-rubro">
                            <div class="datos-rubro__completo"><dt>Detalle</dt><dd>{{ objDocumento.detail || '—' }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                        </dl>
                    </section>
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Obligación {{ objDocumento.obligation }}</h2></header>
                        <dl class="datos-rubro datos-rubro--fondo">
                            <div class="datos-rubro__completo"><dt>Beneficiario</dt><dd>{{ conNombre(objDocumento.third_party, objDocumento.third_party_name) }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Objeto</dt><dd>{{ objDocumento.purpose || '—' }}</dd></div>
                            <div><dt>Se le pagó</dt><dd>${{ $formatNumber(objDocumento.net) }}</dd></div>
                            <div><dt>Ha devuelto</dt><dd>${{ $formatNumber(objDocumento.refunded) }}</dd></div>
                            <div><dt>Por legalizar ese día</dt><dd>${{ $formatNumber(objDocumento.settleable) }}</dd></div>
                        </dl>
                    </section>
                </div>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Gastos de la comisión <span class="panel-formulario__contador">{{ objDocumento.expenses.length }}</span></h2>
                    </header>
                    <p v-if="!objDocumento.expenses.length" class="panel-formulario__vacio">No tiene gastos.</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Tercero</th>
                                    <th>Concepto</th>
                                    <th style="width: 1%">Cuenta</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(gasto, index) in objDocumento.expenses" :key="index">
                                    <td>{{ conNombre(gasto.third_party, gasto.third_party_name) }}</td>
                                    <td>{{ conNombre(gasto.concept, gasto.concept_name) }}</td>
                                    <td>{{ gasto.account }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(gasto.value) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="3" class="text-right">Total:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(objDocumento.value) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Anexos <span class="panel-formulario__contador">{{ objDocumento.attachments.length }}</span></h2>
                    </header>
                    <p v-if="!objDocumento.attachments.length" class="panel-formulario__vacio">No tiene anexos.</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Documento</th>
                                    <th style="width: 1%">Archivo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="anexo in objDocumento.attachments" :key="anexo.id">
                                    <td>{{ anexo.name }}</td>
                                    <td class="text-center text-nowrap"><a v-if="anexo.url" :href="anexo.url" target="_blank" rel="noopener" class="btn btn-sm btn-primary">Abrir</a><template v-else>No se encuentra</template></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
<?php } ?>
                <template v-if="!isVistaPrevia">
<?php require dirname(__DIR__, 2).'/_documento/contabilidad.php'; ?>
                </template>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
