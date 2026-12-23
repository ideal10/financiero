<?php
/**
 * El valor, el IVA, las retenciones y el neto (objValores).
 */
?>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div><dt>Valor sin IVA</dt><dd>${{ $formatNumber(objValores.valor) }}</dd></div>
                        <div><dt>IVA</dt><dd>${{ $formatNumber(objValores.iva) }}</dd></div>
                        <div><dt>Retenciones</dt><dd>${{ $formatNumber(objValores.retenciones) }}</dd></div>
                        <div><dt>Neto</dt><dd><strong>${{ $formatNumber(objValores.neto) }}</strong></dd></div>
                        <div><dt>Vigencia</dt><dd>{{ strFecha.split('-')[0] || '—' }}</dd></div>
                        <div v-if="strLetras" class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                    </dl>
