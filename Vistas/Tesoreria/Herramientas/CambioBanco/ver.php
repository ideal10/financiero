<?php
/**
 * Cambio de banco > Ver: en qué cuenta está el documento, el formulario para
 * pasarlo a otra, cómo queda su comprobante y los cambios que ya tuvo. Datos y
 * métodos: assets/js/Tesoreria/Herramientas/cambio_banco.js.
 *
 * @var array<string, mixed> $data  documento (el TipoDocumento), editable y motivo_consulta, entre otros
 */
use Modules\Tesoreria\CambioBanco\DocumentoBanco;
use Modules\Tesoreria\CambioBanco\SolicitudCambio;

$ficha = $data['documento']->ficha();
$html = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
headerAdmin(['titulo_pagina' => '', 'nombre_tipo_pagina' => ''] + $data);
$nombreDocumento = $ficha->name;
$campoValor = 'value';
$seccion = 'Tesorería › Herramientas › Cambio de banco';
$datosPropios = ['Tercero' => 'conNombre(objDocumento.third_party, objDocumento.third_party_name)'];
$data['titulo_pagina'] = $ficha->name;
$saldoMinimo = $ficha->isPayment ? 'objDocumento.amount' : '-Infinity';
?>
    <input type="hidden" id="tipoDocumento" value="<?= $data['documento']->value ?>" data-articulo="<?= $html($ficha->article) ?>" data-plural="<?= $html(mb_strtolower($ficha->plural)) ?>" data-pago="<?= $ficha->isPayment ? '1' : '' ?>" data-numero="<?= $ficha->bankNumber === '' ? '' : '1' ?>">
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
            <p class="nota-ayuda nota-ayuda--en-linea">Escoja la cuenta correcta y diga por qué. Cambian el documento y su comprobante contable, con la misma fecha y el mismo valor.</p>
            <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
<?php } else { ?>
            <p class="nota-ayuda nota-ayuda--en-linea">Solo consulta<?= $data['motivo_consulta'] === '' ? '' : ': '.$html($data['motivo_consulta']) ?>.</p>
<?php } ?>
        </div>
        <div class="page-scroll-body">
            <div class="pantalla-paneles">
                <p v-if="isDescuadrado" class="nota-ayuda nota-ayuda--alerta" role="alert">El documento dice que está en la cuenta {{ objDocumento.stored_account || 'sin registrar' }}, pero su comprobante contable quedó en la {{ objDocumento.account }}. Al cambiar el banco los dos quedan en la misma.</p>
<?php if ($data['editable']) { ?>
                <div class="paneles-formulario">
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado">
                            <h2>A qué cuenta pasa</h2>
                            <span class="badge" :class="objDocumento.remaining === 1 ? 'badge-warning' : 'badge-info'">{{ objDocumento.remaining === 1 ? 'Es el último cambio' : 'Quedan ' + objDocumento.remaining + ' de <?= DocumentoBanco::MAX_CHANGES ?> cambios' }}</span>
                        </header>
                        <div class="panel-formulario__rejilla">
<?php if ($ficha->isPayment) { ?>
                            <div class="form-control">
                                <span class="form-label">Forma de pago<span class="text-danger">*</span></span>
                                <div class="segmentado" role="radiogroup" aria-label="Forma de pago">
<?php foreach (SolicitudCambio::METHODS as $forma => $nombre) { ?>
                                    <button type="button" role="radio" :aria-checked="strForma === '<?= $forma ?>'" :class="{ 'segmentado--activo': strForma === '<?= $forma ?>' }" @click="elegirForma('<?= $forma ?>')"><?= $nombre ?></button>
<?php } ?>
                                </div>
                            </div>
                            <div class="form-control">
                                <label class="form-label" for="referencia">{{ strForma === 'cheque' ? 'N.º de cheque' : 'N.º de la transferencia' }}<span v-if="strForma === 'cheque'" class="text-danger">*</span></label>
                                <input type="text" id="referencia" autocomplete="off" maxlength="<?= SolicitudCambio::REFERENCE_LENGTH ?>" v-model="strReferencia">
                            </div>
<?php } ?>
                            <div class="selector-catalogo campo-ancho" :class="{ 'selector-catalogo--elegido': objCuenta }" role="button" tabindex="0" @click="abrirCuentas()" @keyup.enter="abrirCuentas()">
                                <span class="selector-catalogo__etiqueta">Cuenta bancaria<span class="text-danger">*</span></span>
                                <span v-if="objCuenta" class="selector-catalogo__valor"><strong>{{ objCuenta.number }}</strong>{{ objCuenta.holder_name }} · {{ objCuenta.account }} · Saldo en libros ${{ $formatNumber(objCuenta.balance) }}</span>
                                <span v-else class="selector-catalogo__vacio">Clic para buscar la cuenta</span>
                            </div>
                            <div class="form-control campo-ancho">
                                <label class="form-label d-flex" for="causa"><span>Causa del cambio<span class="text-danger">*</span></span>
                                    <span class="formulario-contador">{{ strCausa.length }} / <?= SolicitudCambio::REASON_LENGTH ?></span>
                                </label>
                                <textarea id="causa" class="formulario-textarea" rows="2" maxlength="<?= SolicitudCambio::REASON_LENGTH ?>" placeholder="Por ejemplo: el banco lo aplicó en otra cuenta, según el extracto de marzo" v-model="strCausa"></textarea>
                            </div>
                        </div>
                        <p v-for="aviso in avisos" :key="aviso" class="nota-ayuda nota-ayuda--alerta" role="alert">{{ aviso }}</p>
                    </section>
<?php } ?>
                    <section class="panel-formulario">
                        <header class="panel-formulario__encabezado">
                            <h2>Dónde está hoy</h2>
<?php if ($ficha->url !== '') { ?>
                            <a class="btn btn-white btn-sm" target="_blank" :href="'<?= URL ?>/<?= $ficha->url ?>' + objDocumento.number">Abrir el documento</a>
<?php } ?>
                        </header>
                        <dl class="datos-rubro">
                            <div class="datos-rubro__completo"><dt>Cuenta bancaria</dt><dd>{{ conNombre(objDocumento.account_number, objDocumento.bank_name) }}</dd></div>
                            <div><dt>Cuenta contable</dt><dd>{{ objDocumento.account || '—' }}</dd></div>
                            <div><dt>Saldo en libros</dt><dd>${{ $formatNumber(objDocumento.balance) }}</dd></div>
<?php if ($ficha->isPayment) { ?>
                            <div><dt>Forma de pago</dt><dd>{{ [objDocumento.method_label, objDocumento.reference].filter(Boolean).join(' ') || '—' }}</dd></div>
<?php } else { ?>
                            <div v-if="objDocumento.method_label"><dt>Recaudado en</dt><dd>{{ objDocumento.method_label }}</dd></div>
<?php } ?>
<?php if ($ficha->related !== null) { ?>
                            <div><dt><?= $html($ficha->related[0]) ?></dt><dd>{{ objDocumento.related || '—' }}</dd></div>
<?php } ?>
                            <div class="datos-rubro__completo"><dt>Concepto</dt><dd>{{ objDocumento.concept || '—' }}</dd></div>
                        </dl>
                    </section>
<?php if ($data['editable']) { ?>
                </div>
<?php } ?>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>{{ isOtraCuenta ? 'Cómo queda el comprobante contable' : 'Comprobante contable' }} <span class="panel-formulario__contador">{{ objDocumento.accounting_entries.length }}</span></h2>
                    </header>
                    <p v-if="!objDocumento.accounting_entries.length" class="panel-formulario__vacio">No tiene comprobante contable: solo cambia el documento.</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Cuenta</th>
                                    <th>Detalle</th>
                                    <th style="width: 1%">Débito</th>
                                    <th style="width: 1%">Crédito</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(linea, index) in objDocumento.accounting_entries" :key="index" :class="{ 'fila-seleccionada': linea.moves && isOtraCuenta }">
                                    <td v-if="linea.moves && isOtraCuenta"><s>{{ linea.account }}</s> → <strong>{{ objCuenta.account }}</strong><div class="celda-secundaria">{{ objCuenta.account_name }}</div></td>
                                    <td v-else>{{ linea.account }}<div class="celda-secundaria">{{ linea.name }}</div></td>
                                    <td>{{ linea.detail }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.debit) }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.credit) }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Cambios que ha tenido <span class="panel-formulario__contador">{{ objDocumento.changes.length }} de <?= DocumentoBanco::MAX_CHANGES ?></span></h2>
                    </header>
                    <p v-if="!objDocumento.changes.length" class="panel-formulario__vacio">Nunca se le ha cambiado el banco.</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%">N.º</th>
                                    <th style="width: 1%">Fecha</th>
                                    <th>Estaba en</th>
                                    <th>Pasó a</th>
                                    <th>Causa</th>
                                    <th>Usuario</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cambio in objDocumento.changes" :key="cambio.order">
                                    <td class="text-center">{{ cambio.order }}</td>
                                    <td class="text-center text-nowrap">{{ fechaCorta(cambio.date.slice(0, 10)) || '—' }}</td>
                                    <td>{{ cambio.previous_number || cambio.previous_account || '—' }}<div class="celda-secundaria">{{ cambio.previous_payment }}</div></td>
                                    <td>{{ cambio.new_number || cambio.new_account }}<div class="celda-secundaria">{{ cambio.new_payment }}</div></td>
                                    <td>{{ cambio.reason || '—' }}</td>
                                    <td>{{ cambio.user }}</td>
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
