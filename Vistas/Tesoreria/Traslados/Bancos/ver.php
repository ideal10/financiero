<?php
/**
 * Traslados bancarios > Ver: el formulario si se puede cambiar, o la ficha de
 * solo consulta, y el comprobante guardado. Datos y métodos:
 * assets/js/Tesoreria/Traslados/traslados_bancos.js.
 *
 * @var array<string, mixed> $data  editable y periodo_abierto, entre otros
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$nombreDocumento = 'Traslado bancario';
$campoValor = 'total';
$seccion = 'Tesorería › Traslados';
$datosPropios = ['Movimiento' => 'objDocumento.movement', 'Vigencia' => 'objDocumento.fiscal_year'];
$textoGuardar = 'Guardar cambios';
?>
    <input type="hidden" value="<?= $data['editable'] ? '1' : '' ?>" ref="editable">
    <input type="hidden" value="<?= $data['periodo_abierto'] ? '1' : '' ?>" ref="periodoAbierto">
<?php
require dirname(__DIR__, 2).'/_documento/identidad.php';
if ($data['editable']) {
    require dirname(__DIR__, 2).'/_documento/modal_cuentas.php';
    require __DIR__.'/_modal_pendientes.php';
}
require __DIR__.'/_modal_reversion.php';
?>
    <template v-if="objDocumento">
        <div class="d-flex align-items-center barra-estado">
<?php if ($data['editable']) { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Puede cambiar la fecha, el concepto y los traslados. Al guardar se vuelve a escribir su comprobante contable.</p>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } else { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">{{ textoSoloConsulta }}</p>
<?php } ?>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php if ($data['editable']) {
    require __DIR__.'/_formulario.php';
} else { ?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos del traslado</h2></header>
                    <dl class="datos-rubro">
                        <div class="datos-rubro__completo"><dt>Concepto</dt><dd>{{ objDocumento.concept || '—' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                        <div v-if="objDocumento.counterpart"><dt>Número en la otra entidad</dt><dd>{{ objDocumento.counterpart }}</dd></div>
                        <div v-if="objDocumento.user_name"><dt>Lo registró</dt><dd>{{ objDocumento.user_name }}</dd></div>
                        <div v-if="objDocumento.returned_by"><dt>Lo devolvió el traslado</dt><dd><a :href="urlVer(objDocumento.returned_by)">{{ objDocumento.returned_by }}</a></dd></div>
                        <div v-if="objDocumento.reversal" class="datos-rubro__completo"><dt>Reversado el {{ fechaCorta(objDocumento.reversal.date) }}</dt><dd>{{ objDocumento.reversal.concept }}</dd></div>
                    </dl>
                </section>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Traslados <span class="panel-formulario__contador">{{ objDocumento.lines.length }}</span></h2>
                        <span v-if="objDocumento.is_pending_return" class="badge badge-warning">SSF por devolver</span>
                    </header>
                    <p v-if="!objDocumento.lines.length" class="panel-formulario__vacio">No tiene traslados.</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th class="text-nowrap" style="width: 1%">N.º de transacción</th>
                                    <th>Sale de</th>
                                    <th>Entra a</th>
                                    <th style="width: 1%">Fondos</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(linea, index) in objDocumento.lines" :key="index">
                                    <td>{{ linea.transaction }}</td>
                                    <td>{{ linea.origin.number }}<div class="celda-secundaria">{{ linea.origin.holder_name }}</div><div class="celda-secundaria">CC {{ conNombre(linea.origin.cost_center, linea.origin.cost_center_name) }}</div></td>
                                    <td>{{ linea.destination.number }}<div class="celda-secundaria">{{ linea.destination.holder_name }}</div><div class="celda-secundaria">CC {{ conNombre(linea.destination.cost_center, linea.destination.cost_center_name) }}</div></td>
                                    <td class="text-center text-nowrap">{{ nombreFondos(linea) }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="4" class="text-right">Total:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(objDocumento.total) }}</td>
                                </tr>
                            </tfoot>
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
