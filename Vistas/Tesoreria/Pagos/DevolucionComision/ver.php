<?php
/**
 * Devolución de comisión > Ver. Datos y métodos:
 * assets/js/Tesoreria/documento_comun.js.
 */
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$nombreDocumento = 'Devolución';
$campoValor = 'value';
$seccion = 'Tesorería › Recaudo';
$datosPropios = ['Obligación' => 'objDocumento.obligation'];
require dirname(__DIR__, 2).'/_documento/identidad.php';
?>
    <template v-if="objDocumento">
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Obligación {{ objDocumento.obligation }}</h2></header>
                        <dl class="datos-rubro datos-rubro--fondo">
                            <div class="datos-rubro__completo"><dt>Beneficiario</dt><dd>{{ conNombre(objDocumento.third_party, objDocumento.third_party_name) }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Objeto</dt><dd>{{ objDocumento.purpose || '—' }}</dd></div>
                            <div><dt>Valor obligación</dt><dd>${{ $formatNumber(objDocumento.obligation_value) }}</dd></div>
                            <div><dt>Legalizado a hoy</dt><dd>${{ $formatNumber(objDocumento.settled) }}</dd></div>
                            <div><dt>Devuelto a hoy</dt><dd>${{ $formatNumber(objDocumento.refunded) }}</dd></div>
                            <div><dt>{{ objDocumento.pending < 0 ? 'Se pasa por' : 'Pendiente' }}</dt><dd :class="{ 'text-danger': objDocumento.pending < 0 }">${{ $formatNumber(Math.abs(objDocumento.pending)) }}</dd></div>
                        </dl>
                    </section>
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado"><h2>Devolución</h2></header>
                        <dl class="datos-rubro datos-rubro--fondo">
                            <div class="datos-rubro__completo"><dt>Cuenta bancaria</dt><dd>{{ conNombre(objDocumento.bank_account_number, objDocumento.bank_name) }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Detalle</dt><dd>{{ objDocumento.detail || '—' }}</dd></div>
                            <div><dt>Valor devolución</dt><dd>${{ $formatNumber(objDocumento.value) }}</dd></div>
                            <div class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                        </dl>
                    </section>
                </div>
<?php require dirname(__DIR__, 2).'/_documento/contabilidad.php'; ?>
            </div>
        </div>
    </template>
    <p v-else class="panel-formulario__vacio">{{ strError || 'Cargando…' }}</p>
<?php footerAdmin($data); ?>
