<?php
/**
 * Recaudo por clasificar > Ver: el formulario si se puede cambiar, o la ficha
 * de solo consulta; la identificación manual, y el comprobante guardado. Datos
 * y métodos: assets/js/Tesoreria/Recaudos/recaudo_por_clasificar.js.
 *
 * @var array<string, mixed> $data  editable, periodo_abierto e identifica (si puede guardar la identificación manual), entre otros
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$nombreDocumento = 'Recaudo';
$campoValor = 'total';
$seccion = 'Tesorería › Recaudo';
$datosPropios = ['Identificado con' => 'textoIdentificacion'];
$textoGuardar = 'Guardar cambios';
?>
    <input type="hidden" value="<?= $data['editable'] ? '1' : '' ?>" ref="editable">
<?php require dirname(__DIR__, 2).'/_documento/identidad.php'; ?>
<?php
if ($data['editable']) {
    require dirname(__DIR__, 2).'/_documento/modal_cuentas.php';
}
?>
    <template v-if="objDocumento">
        <div class="d-flex align-items-center barra-estado">
<?php if ($data['editable']) { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Puede cambiarlo mientras esté pendiente de identificar. Al guardar se vuelve a escribir su comprobante contable.</p>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } else { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Solo consulta{{ objDocumento.status !== 'S' ? ': está ' + objDocumento.status_label.toLowerCase() : '<?= $data['periodo_abierto'] ? '' : ': su fecha está en un periodo cerrado' ?>' }}.</p>
<?php } ?>
        </div>
<?php if ($data['editable']) {
    require __DIR__.'/_aviso_parametros.php';
} ?>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
<?php if ($data['editable']) {
    require __DIR__.'/_formulario.php';
} else { ?>
                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>De dónde llegó el dinero</h2></header>
                        <dl class="datos-rubro">
                            <div class="datos-rubro__completo"><dt>Contribuyente</dt><dd><strong>{{ objDocumento.third_party_name || '—' }}</strong><div v-if="objDocumento.third_party" class="celda-secundaria">CC/NIT {{ objDocumento.third_party }}</div></dd></div>
                        </dl>
                        <dl class="datos-rubro">
                            <div class="datos-rubro__completo"><dt>Concepto</dt><dd>{{ objDocumento.concept || '—' }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Cuenta bancaria</dt><dd>{{ objDocumento.bank_account_number || '—' }}<div v-if="objDocumento.bank_account" class="celda-secundaria">{{ objDocumento.bank_name }} · Cuenta contable {{ objDocumento.bank_account }}</div></dd></div>
                        </dl>
                        <dl class="datos-rubro datos-rubro--fondo">
                            <div><dt>Fecha</dt><dd>{{ fechaCorta(objDocumento.date) }}</dd></div>
                            <div><dt>Vigencia</dt><dd>{{ objDocumento.fiscal_year }}</dd></div>
                            <div><dt>Centro de costo</dt><dd>{{ conNombre(objDocumento.cost_center, objDocumento.cost_center_name) }}</dd></div>
                        </dl>
                    </section>

                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado">
                            <h2>Identificación</h2>
                            <span class="badge" :class="claseEstado(objDocumento.status)">{{ objDocumento.status_label }}</span>
                        </header>
                        <div class="resumen-modificacion">
                            <div class="resumen-modificacion__cifra" :class="{ 'resumen-modificacion__cifra--completa': objDocumento.status === 'I', 'resumen-modificacion__cifra--error': !['S', 'I'].includes(objDocumento.status) }">
                                <span>{{ { S: 'Valor por identificar', I: 'Valor identificado' }[objDocumento.status] ?? 'Valor del recaudo' }}</span>
                                <strong>${{ $formatNumber(objDocumento.total) }}</strong>
                            </div>
                        </div>
                        <dl class="datos-rubro">
                            <div class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Identificado con</dt><dd>{{ textoIdentificacion }}</dd></div>
                        </dl>
                        <a v-if="objDocumento.identification" class="btn btn-primary btn-sm" :href="urlIdentificado + objDocumento.identification">Ver ingreso identificado {{ objDocumento.identification }}</a>
                    </section>
                </div>

                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Ingresos <span class="panel-formulario__contador">{{ objDocumento.lines.length }}</span></h2>
                    </header>
                    <p v-if="strAvisoEjecucion" class="nota-ayuda">{{ strAvisoEjecucion }}</p>
                    <p v-if="!objDocumento.lines.length" class="panel-formulario__vacio">El recaudo no tiene ingresos.</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Ingreso</th>
                                    <th>Rubro presupuestal</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(linea, index) in objDocumento.lines" :key="index">
                                    <td>{{ linea.code }}<div class="celda-secundaria">{{ linea.name }}</div></td>
                                    <td><span class="celda-secundaria">No afecta el presupuesto</span></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="2" class="text-right">Total:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(objDocumento.total) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
<?php } ?>
<?php if ($data['identifica']) { ?>
                <section v-if="isManualDisponible" class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Identificación manual</h2></header>
                    <p class="nota-ayuda">Solo si se clasificó por fuera del sistema: guarda el número del comprobante con que se hizo y deja el recaudo identificado, sin cambiar la contabilidad. Si no, use <a :href="urlIdentificar">Identificar recaudo por clasificar</a>.</p>
                    <div class="formulario-fila">
                        <div class="form-control campo-lg">
                            <span class="form-label">Estado</span>
                            <div class="segmentado" role="radiogroup" aria-label="Identificación manual">
                                <button type="button" role="radio" :aria-checked="!isManual" :class="{ 'segmentado--activo': !isManual }" @click="isManual = false">Por identificar</button>
                                <button type="button" role="radio" :aria-checked="isManual" :class="{ 'segmentado--activo': isManual }" @click="isManual = true">Identificar manual</button>
                            </div>
                        </div>
                        <div class="form-control campo-md">
                            <label class="form-label" for="comprobanteManual">N.º de comprobante</label>
                            <input type="text" id="comprobanteManual" inputmode="numeric" autocomplete="off" v-model="strComprobante" :disabled="!isManual">
                        </div>
                        <div class="form-control campo-accion">
                            <button type="button" class="btn btn-primary" :disabled="!isManual || isLoading" @click="guardarIdentificacion()">Guardar identificación manual</button>
                        </div>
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
