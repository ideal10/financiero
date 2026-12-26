<?php
/**
 * Consignaciones > Ver: el formulario si se puede cambiar, o la ficha de solo
 * consulta, y el comprobante guardado. Datos y métodos:
 * assets/js/Tesoreria/Traslados/consignaciones.js.
 *
 * @var array<string, mixed> $data  editable y periodo_abierto, entre otros
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$nombreDocumento = 'Consignación';
$campoValor = 'total';
$seccion = 'Tesorería › Traslados';
$datosPropios = ['Vigencia' => 'objDocumento.fiscal_year', 'Consignaciones' => 'objDocumento.lines.length'];
$textoGuardar = 'Guardar cambios';
?>
    <input type="hidden" value="<?= $data['editable'] ? '1' : '' ?>" ref="editable">
<?php
require dirname(__DIR__, 2).'/_documento/identidad.php';
if ($data['editable']) {
    require dirname(__DIR__, 2).'/_documento/modal_cuentas.php';
}
?>
    <template v-if="objDocumento">
        <div class="d-flex align-items-center barra-estado">
<?php if ($data['editable']) { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Puede cambiar la fecha, el concepto y las consignaciones. Al guardar se vuelve a escribir su comprobante contable.</p>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } else { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Solo consulta{{ objDocumento.status !== 'S' ? ': está anulada' : '<?= $data['periodo_abierto'] ? '' : ': su fecha está en un periodo cerrado' ?>' }}.</p>
<?php } ?>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php if ($data['editable']) {
    require __DIR__.'/_formulario.php';
} else { ?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos de la consignación</h2></header>
                    <dl class="datos-rubro">
                        <div class="datos-rubro__completo"><dt>Concepto</dt><dd>{{ objDocumento.concept || '—' }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                    </dl>
                </section>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Consignaciones <span class="panel-formulario__contador">{{ objDocumento.lines.length }}</span></h2>
                    </header>
                    <p v-if="!objDocumento.lines.length" class="panel-formulario__vacio">No tiene consignaciones.</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th class="text-nowrap" style="width: 1%">N.º de consignación</th>
                                    <th>Cuenta bancaria</th>
                                    <th>Centro de costo</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(linea, index) in objDocumento.lines" :key="index">
                                    <td>{{ linea.transaction }}</td>
                                    <td>{{ linea.account_number }}<div class="celda-secundaria">{{ linea.holder_name }}</div></td>
                                    <td>{{ conNombre(linea.cost_center, linea.cost_center_name) }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="3" class="text-right">Total:</td>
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
