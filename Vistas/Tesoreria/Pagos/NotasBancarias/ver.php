<?php
/**
 * Notas bancarias > Ver: el formulario si se puede cambiar, o la ficha de solo
 * consulta, con los rubros que afectó y su comprobante. Datos y métodos:
 * assets/js/Tesoreria/Pagos/notas_bancarias.js.
 *
 * @var array<string, mixed> $data  editable, motivo_consulta y parametriza, entre otros
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$nombreDocumento = 'Nota bancaria';
$campoValor = 'total';
$seccion = 'Tesorería › Pago';
$datosPropios = ['Cobrado por el banco' => "'$' + \$formatNumber(objDocumento.expenses)", 'Abonado por el banco' => "'$' + \$formatNumber(objDocumento.incomes)"];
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
            <p class="nota-ayuda nota-ayuda--en-linea">Puede cambiar la fecha, el concepto y los movimientos. Al guardar se vuelven a escribir su presupuesto y su comprobante contable.</p>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } else { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Solo consulta<?= $data['motivo_consulta'] === '' ? '' : ': '.htmlspecialchars($data['motivo_consulta'], ENT_QUOTES, 'UTF-8') ?>.</p>
<?php } ?>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php if ($data['editable']) {
    require __DIR__.'/_formulario.php';
} else { ?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos de la nota</h2></header>
                    <dl class="datos-rubro">
                        <div class="datos-rubro__completo"><dt>Concepto</dt><dd>{{ objDocumento.concept || '—' }}</dd></div>
                        <div v-if="objDocumento.annulment" class="datos-rubro__completo"><dt>Anulación</dt><dd>{{ fechaCorta(objDocumento.annulment.date) }} · {{ objDocumento.annulment.user }}: {{ objDocumento.annulment.reason }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                        <div v-if="objDocumento.created_by" class="datos-rubro__completo"><dt>Hecha por</dt><dd>{{ objDocumento.created_by }}</dd></div>
                    </dl>
                </section>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Movimientos <span class="panel-formulario__contador">{{ objDocumento.lines.length }}</span></h2>
                    </header>
                    <p v-if="!objDocumento.lines.length" class="panel-formulario__vacio">No tiene movimientos.</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">Ítem</th>
                                    <th>Doc. banco</th>
                                    <th>Cuenta bancaria</th>
                                    <th>Gasto o ingreso</th>
                                    <th>Centro de costo</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(linea, index) in objDocumento.lines" :key="index">
                                    <td class="text-center">{{ index + 1 }}</td>
                                    <td>{{ linea.document }}</td>
                                    <td>{{ linea.bank_account }}<div class="celda-secundaria">{{ linea.bank_name }}</div></td>
                                    <td>{{ conNombre(linea.charge, linea.charge_name) }}<div class="celda-secundaria">{{ esGasto(linea) ? 'Cobrado por el banco' : 'Abonado por el banco' }}</div>
<?php if ($data['parametriza']) { ?>
                                        <button type="button" class="btn btn-white btn-sm" title="Abre el código en otra pestaña: con qué cuenta y rubro se registra" :aria-label="'Parametrizar ' + linea.charge" @click="parametrizar(linea.charge)">Parametrizar</button>
<?php } ?>
                                    </td>
                                    <td>{{ conNombre(linea.cost_center, linea.cost_center_name) }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="5" class="text-right">Total:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(objDocumento.total) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
<?php
    require __DIR__.'/_presupuesto.php';
} ?>
                <template v-if="!isVistaPrevia">
<?php require dirname(__DIR__, 2).'/_documento/contabilidad.php'; ?>
                </template>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
