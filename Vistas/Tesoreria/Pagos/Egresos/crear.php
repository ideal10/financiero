<?php
/**
 * Egresos > Crear, en cuatro pasos (obligación, valor, forma de pago y revisar):
 * el indicador arriba, un solo paso a la vista y abajo los totales con los
 * botones. Datos y métodos: assets/js/Tesoreria/Pagos/egresos.js.
 *
 * @var array<string, mixed> $data
 */
use Modules\Tesoreria\Egreso\FormaPago;
use Modules\Tesoreria\Egreso\NuevoEgreso;

headerAdmin(['seccion' => 'Tesorería › Pago'] + $data);
$formas = [
    FormaPago::TRANSFER => 'Desde una cuenta bancaria de la entidad',
    FormaPago::CHEQUE => 'De una cuenta corriente con chequera',
    FormaPago::CASH => 'De la caja de tesorería',
];
require __DIR__.'/_modales.php';
$saldoMinimo = 'objCalculo.neto';
require dirname(__DIR__, 2).'/_documento/modal_cuentas.php';
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">{{ strAyudaPaso }}</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <nav aria-label="Pasos del egreso">
        <ol class="pasos-proceso pasos-proceso--en-linea">
            <li v-for="paso in pasos" :key="paso.numero">
                <button type="button" class="pasos-proceso__paso" :class="{ 'pasos-proceso__paso--hecho': paso.hecho, 'pasos-proceso__paso--actual': paso.numero === intPaso }" :aria-current="paso.numero === intPaso ? 'step' : null" @click="irPaso(paso.numero)">
                    <span class="pasos-proceso__numero" aria-hidden="true">{{ paso.hecho && paso.numero !== intPaso ? '✓' : paso.numero }}</span>
                    <span class="pasos-proceso__texto"><strong>{{ paso.nombre }}</strong><span class="pasos-proceso__resumen">{{ paso.resumen }}</span></span>
                </button>
            </li>
        </ol>
    </nav>
    <div class="page-scroll-body" ref="cuerpo">
        <div v-if="strErrorVisible" class="paso-formulario"><p class="nota-ayuda nota-ayuda--alerta" role="alert">{{ strErrorVisible }}</p></div>

        <div v-show="intPaso === 1" class="pantalla-paneles paso-formulario">
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>¿Qué obligación va a pagar?</h2></header>
                <div class="panel-formulario__rejilla">
                    <elegir-fecha v-model="strFecha" :abierto="isPeriodoAbierto" :revisada="strFechaRevisada" :revisando="isRevisando" :minima="objOrden?.date ?? ''"></elegir-fecha>
                    <div class="selector-catalogo campo-ancho" :class="{ 'selector-catalogo--elegido': objOrden }" role="button" tabindex="0" @click="abrirOrdenes()" @keyup.enter="abrirOrdenes()">
                        <span class="selector-catalogo__etiqueta">Obligación<span class="text-danger">*</span></span>
                        <span v-if="objOrden" class="selector-catalogo__valor" :title="objOrden.concept"><strong>Obligación {{ objOrden.number }}</strong>{{ objOrden.third_party_name || objOrden.third_party }}</span>
                        <span v-else class="selector-catalogo__vacio">Clic para buscar una obligación con saldo por pagar</span>
                    </div>
                    <div v-if="objOrden" class="form-control campo-ancho">
                        <label class="form-label d-flex" for="concepto"><span>Concepto del pago<span class="text-danger">*</span></span>
                            <span class="formulario-contador">{{ strConcepto.length }} / <?= NuevoEgreso::CONCEPT_LENGTH ?></span>
                        </label>
                        <textarea id="concepto" class="formulario-textarea" rows="3" maxlength="<?= NuevoEgreso::CONCEPT_LENGTH ?>" v-model="strConcepto"></textarea>
                    </div>
                </div>
            </section>
            <section v-if="objOrden" class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>La obligación</h2>
                    <span v-if="objOrden.payments.length" class="badge badge-warning">Ya tiene pagos</span>
                </header>
                <dl class="datos-rubro">
                    <div class="datos-rubro__completo"><dt>Se le paga a</dt><dd><strong>{{ objOrden.third_party_name }}</strong> · {{ objOrden.third_party }}</dd></div>
                    <div class="datos-rubro__completo"><dt>Cuenta del beneficiario</dt><dd>{{ objOrden.third_party_account || 'No tiene una registrada' }}</dd></div>
                    <div><dt>Fecha</dt><dd>{{ fechaCorta(objOrden.date) }}</dd></div>
                    <div><dt>RP</dt><dd>{{ objOrden.rp }}</dd></div>
                    <div><dt>Valor</dt><dd>${{ $formatNumber(objOrden.order_value) }}</dd></div>
                    <div><dt>Retenciones</dt><dd>${{ $formatNumber(objOrden.withholdings_value) }}</dd></div>
                    <div><dt>Saldo por pagar</dt><dd class="fw-bold">${{ $formatNumber(objOrden.balance) }}</dd></div>
                </dl>
                <div v-if="objOrden.payments.length" class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Pagos anteriores</th>
                                <th style="width: 1%">Fecha</th>
                                <th style="width: 1%">Valor</th>
                                <th style="width: 1%">Retenciones</th>
                                <th style="width: 1%">Neto</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="pago in objOrden.payments" :key="pago.number">
                                <td>Egreso {{ pago.number }}</td>
                                <td class="text-center text-nowrap">{{ fechaCorta(pago.date) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(pago.gross) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(pago.withheld) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(pago.net) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        <div v-if="objOrden" v-show="intPaso === 2" class="pantalla-paneles paso-formulario">
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>¿Cuánto va a pagar?</h2></header>
                <div class="opciones-tarjeta" role="radiogroup" aria-label="Cuánto va a pagar">
                    <button type="button" class="opciones-tarjeta__opcion" role="radio" :aria-checked="!isParte" :class="{ 'opciones-tarjeta__opcion--activa': !isParte }" @click="isParte = false"><strong>Todo el saldo</strong><span>${{ $formatNumber(objOrden.balance) }} antes de retenciones: la obligación queda pagada</span></button>
                    <button type="button" class="opciones-tarjeta__opcion" role="radio" :aria-checked="isParte" :class="{ 'opciones-tarjeta__opcion--activa': isParte }" @click="isParte = true"><strong>Una parte</strong><span>Usted escribe cuánto; el resto queda por pagar en otro egreso</span></button>
                </div>
                <div v-if="isParte" class="formulario-fila">
                    <div class="form-control campo-md">
                        <label class="form-label" for="repartir">Valor antes de retenciones</label>
                        <input type="text" id="repartir" class="text-right" inputmode="decimal" placeholder="0.00" autocomplete="off" :value="strRepartir" @input="strRepartir = enMiles($event)" @keyup.enter="repartir()">
                    </div>
                    <div class="campo-accion">
                        <button type="button" class="btn btn-primary" title="Lo reparte entre los rubros según el saldo de cada uno" @click="repartir()">{{ arrRubros.length > 1 ? 'Repartir entre los rubros' : 'Aplicar' }}</button>
                    </div>
                </div>
            </section>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>Rubros <span class="panel-formulario__contador">{{ arrRubros.length }}</span></h2></header>
                <div class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Rubro</th>
                                <th>Fuente</th>
                                <th v-if="objOrden.payments.length" style="width: 1%">Ya pagado</th>
                                <th style="width: 1%">Saldo por pagar</th>
                                <th style="width: 12rem">Se paga</th>
                                <th style="width: 1%">Retenciones</th>
                                <th style="width: 1%">Neto</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="rubro in arrRubros" :key="rubro.id">
                                <td>{{ rubro.account }}<div class="celda-secundaria">{{ rubro.account_name }}</div></td>
                                <td>{{ rubro.source }}<div class="celda-secundaria">{{ rubro.source_name }}</div></td>
                                <td v-if="objOrden.payments.length" class="text-right text-nowrap">${{ $formatNumber(rubro.paid) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(rubro.balance) }}</td>
                                <td v-if="!isParte" class="text-right text-nowrap">${{ $formatNumber(rubro.balance) }}</td>
                                <td v-else>
                                    <div class="form-control">
                                        <input type="text" class="text-right" inputmode="decimal" placeholder="0.00" autocomplete="off" :disabled="rubro.balance <= 0" :aria-label="'Lo que paga del rubro ' + rubro.account" :aria-invalid="excedeSaldo(rubro)" :value="rubro.valor" @input="rubro.valor = enMiles($event)">
                                    </div>
                                    <div v-if="excedeSaldo(rubro)" class="text-danger text-right">Supera el saldo</div>
                                </td>
                                <td class="text-right text-nowrap">${{ $formatNumber(objNetos[rubro.id]?.withheld) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(objNetos[rubro.id]?.net) }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td :colspan="objOrden.payments.length ? 3 : 2" class="text-right">Total:</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(objOrden.balance) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(total) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(objCalculo.retenido) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(objCalculo.neto) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <p v-if="isParte && objOrden.withholdings_value > 0" class="m-0">De cada retención de la obligación se descuenta la parte que corresponde a lo pagado; el último pago lleva lo que falte.</p>
            </section>
        </div>

        <div v-if="objOrden" v-show="intPaso === 3" class="pantalla-paneles paso-formulario">
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>¿Con qué se paga?</h2></header>
                <template v-if="objOrden.paid_through_medium">
                    <p class="m-0">La obligación es sin situación de fondos: se paga con un medio de pago.</p>
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label" for="medio">Medio de pago<span class="text-danger">*</span></label>
                            <select id="medio" v-model="strMedio">
                                <option value="">Seleccione</option>
                                <option v-for="medio in arrMedios" :key="medio.id" :value="medio.id">{{ medio.name }} · {{ medio.account || 'sin cuenta contable' }}</option>
                            </select>
                        </div>
                    </div>
                </template>
                <template v-else>
                    <div class="opciones-tarjeta" role="radiogroup" aria-label="Forma de pago">
<?php foreach ($formas as $codigo => $ayuda) { ?>
                        <button type="button" class="opciones-tarjeta__opcion" role="radio" :aria-checked="strTipoPago === '<?= $codigo ?>'" :class="{ 'opciones-tarjeta__opcion--activa': strTipoPago === '<?= $codigo ?>' }" @click="elegirForma('<?= $codigo ?>')"><strong><?= FormaPago::LABELS[$codigo] ?></strong><span><?= $ayuda ?></span></button>
<?php } ?>
                    </div>
                    <div v-if="isConBanco" class="panel-formulario__rejilla">
                        <div class="selector-catalogo campo-ancho" :class="{ 'selector-catalogo--elegido': objCuenta }" role="button" tabindex="0" @click="abrirCuentas()" @keyup.enter="abrirCuentas()">
                            <span class="selector-catalogo__etiqueta">Cuenta bancaria<span class="text-danger">*</span></span>
                            <span v-if="objCuenta" class="selector-catalogo__valor"><strong>{{ objCuenta.number }}</strong>{{ objCuenta.holder_name }} · {{ objCuenta.account }} · Saldo en libros ${{ $formatNumber(objCuenta.balance) }}</span>
                            <span v-else class="selector-catalogo__vacio">Clic para escoger la cuenta de donde sale el pago</span>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="documento">{{ strTipoPago === 'cheque' ? 'N.º de cheque' : 'N.º de la transferencia' }}<span class="text-danger">*</span></label>
                            <input type="text" id="documento" autocomplete="off" maxlength="50" v-model.trim="strDocumento">
                            <span v-if="strTipoPago === 'cheque' && objCuenta && !strChequeSugerido">Esta cuenta no tiene cheques sin usar registrados.</span>
                        </div>
                    </div>
                    <dl v-if="strTipoPago === 'caja'" class="datos-rubro">
                        <div class="datos-rubro__completo"><dt>Cuenta de caja</dt><dd>{{ conNombre(objCaja.account, objCaja.name) }}</dd></div>
                    </dl>
                </template>
            </section>
        </div>

        <div v-if="objOrden" v-show="intPaso === 4" class="pantalla-paneles paso-formulario">
            <p v-for="aviso in arrAvisos" :key="aviso" class="nota-ayuda nota-ayuda--alerta" role="alert">{{ aviso }}</p>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Lo que va a guardar</h2>
                    <span class="badge" :class="objCalculo.queda > 0 ? 'badge-warning' : 'badge-success'">{{ objCalculo.queda > 0 ? 'Pago parcial' : 'La obligación queda pagada' }}</span>
                </header>
                <div class="neto-pagar" :class="{ 'resumen-modificacion--cargando': isRevisando }">
                    <div class="neto-pagar__valor">
                        <span class="neto-pagar__titulo">Neto a pagar</span>
                        <strong>${{ $formatNumber(objCalculo.neto) }}</strong>
                        <span v-if="objCalculo.neto > 0 && strLetras" class="neto-pagar__letras">{{ strLetras }}</span>
                    </div>
                    <dl class="neto-pagar__cuenta">
                        <div><dt>Valor que se paga<span class="celda-secundaria">De un saldo de ${{ $formatNumber(objOrden.balance) }}</span></dt><dd>${{ $formatNumber(total) }}</dd></div>
                        <div><dt>Menos retenciones<span v-for="retencion in arrRetenciones.filter((item) => item.value > 0)" :key="retencion.id" class="celda-secundaria">{{ conNombre(retencion.code, retencion.name) }}: ${{ $formatNumber(retencion.value) }}</span></dt><dd>−${{ $formatNumber(objCalculo.retenido) }}</dd></div>
                    </dl>
                </div>
                <dl class="datos-rubro">
                    <div><dt>Fecha</dt><dd>{{ fechaCorta(strFecha) }}</dd></div>
                    <div><dt>Obligación</dt><dd>{{ objOrden.number }}</dd></div>
                    <div><dt>Forma de pago</dt><dd>{{ strFormaPago }}</dd></div>
                    <div><dt>Queda por pagar</dt><dd>${{ $formatNumber(objCalculo.queda) }}</dd></div>
                </dl>
                <dl class="datos-rubro">
                    <div class="datos-rubro__completo"><dt>Se le paga a</dt><dd><strong>{{ objOrden.third_party_name || objOrden.third_party }}</strong> · {{ objOrden.third_party }}</dd></div>
                    <div class="datos-rubro__completo"><dt>Concepto</dt><dd>{{ strConcepto }}</dd></div>
                </dl>
            </section>
<?php require dirname(__DIR__, 2).'/Recaudos/RecaudoIngresosInternos/_comprobante_previo.php'; ?>
        </div>
    </div>
    <section class="panel-formulario pie-pasos" aria-label="Totales y botones">
        <dl v-if="objOrden" class="datos-rubro">
            <div><dt>Se paga</dt><dd>${{ $formatNumber(total) }}</dd></div>
            <div><dt>Retenciones</dt><dd>${{ $formatNumber(objCalculo.retenido) }}</dd></div>
            <div><dt>Neto a pagar</dt><dd class="fw-bold">${{ $formatNumber(objCalculo.neto) }}</dd></div>
            <div><dt>Queda por pagar</dt><dd :class="{ 'text-danger': saldoFinal < 0 }">${{ $formatNumber(saldoFinal) }}</dd></div>
        </dl>
        <div class="pie-pasos__botones">
            <span v-if="strFaltaPaso" class="text-danger" role="alert">{{ strFaltaPaso }}</span>
            <button v-if="intPaso > 1" type="button" class="btn btn-white" @click="irPaso(intPaso - 1)">Atrás</button>
            <button v-if="!isUltimoPaso" type="button" class="btn btn-primary" @click="irPaso(intPaso + 1)">Siguiente: {{ pasos[intPaso].nombre.toLowerCase() }}</button>
            <button v-else type="button" class="btn btn-primary" :disabled="isLoading || isRevisando" @click="save()">Guardar egreso</button>
        </div>
    </section>
<?php footerAdmin($data); ?>
