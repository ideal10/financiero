<?php
/**
 * Los pasos, el resumen, lo que se paga y el comprobante que quedaría: lo usan
 * Crear y Ver cuando se puede cambiar.
 *
 * @var string $textoGuardar  el botón del resumen
 */
use Modules\Tesoreria\PagoTerceros\PagoTerceros;

?>
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos del pago</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>A quién, cuándo y por qué se paga</p>
                    <div class="panel-formulario__rejilla">
                        <selector-tercero class="selector-catalogo--ancho" etiqueta="Tercero" requerido :documento="objTercero?.document" :nombre="objTercero?.name" :url="urlTerceros" @elegir="objTercero = $event"></selector-tercero>
                        <elegir-fecha v-model="strFecha" etiqueta="Fecha del pago" :abierto="isPeriodoAbierto" :revisada="strFechaRevisada" :revisando="isRevisando"></elegir-fecha>
                        <div class="form-control campo-ancho">
                            <label class="form-label d-flex" for="concepto"><span>Concepto<span class="text-danger">*</span></span>
                                <span class="formulario-contador">{{ strConcepto.length }} / <?= PagoTerceros::CONCEPT_LENGTH ?></span>
                            </label>
                            <textarea id="concepto" class="formulario-textarea" rows="2" maxlength="<?= PagoTerceros::CONCEPT_LENGTH ?>" placeholder="Por qué se paga. Sale en el comprobante contable y en el PDF" v-model="strConcepto"></textarea>
                        </div>
                    </div>

                    <p class="panel-formulario__paso"><span>2</span>De dónde sale el dinero</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-ancho">
                            <span class="form-label">Forma de pago<span class="text-danger">*</span></span>
                            <div class="segmentado" role="radiogroup" aria-label="Forma de pago">
                                <button v-for="(nombre, forma) in formasDePago" :key="forma" type="button" role="radio" :aria-checked="strForma === forma" :class="{ 'segmentado--activo': strForma === forma }" @click="elegirForma(forma)">{{ nombre }}</button>
                            </div>
                        </div>
                        <template v-if="isPorBanco">
                            <div class="selector-catalogo selector-catalogo--doble" :class="{ 'selector-catalogo--elegido': objCuenta }" role="button" tabindex="0" @click="abrirCuentas()" @keyup.enter="abrirCuentas()">
                                <span class="selector-catalogo__etiqueta">Cuenta bancaria<span class="text-danger">*</span></span>
                                <span v-if="objCuenta" class="selector-catalogo__valor" :title="textoCuenta(objCuenta)"><strong>{{ objCuenta.number }}</strong>{{ objCuenta.holder_name }} · {{ objCuenta.account }}</span>
                                <span v-else class="selector-catalogo__vacio">{{ strForma === 'cheque' ? 'Clic para buscar una cuenta corriente' : 'Clic para buscar la cuenta' }}</span>
                            </div>
                            <div class="form-control">
                                <label class="form-label" for="documento">{{ strForma === 'cheque' ? 'N.º del cheque' : 'N.º de la transferencia' }}<span class="text-danger">*</span></label>
                                <input type="text" id="documento" maxlength="<?= PagoTerceros::DOCUMENT_LENGTH ?>" autocomplete="off" v-model="strDocumento">
                            </div>
                        </template>
                    </div>
                    <p v-if="strBancoAnterior && isPorBanco && !objCuenta" class="nota-ayuda nota-ayuda--alerta">Se pagó de {{ strBancoAnterior }}, que ya no está activa para esta forma de pago: elija otra para poder guardar.</p>

                    <p class="panel-formulario__paso"><span>3</span>Qué periodo se paga</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control">
                            <label class="form-label" for="desde">Desde<span class="text-danger">*</span></label>
                            <input type="date" id="desde" v-model="strDesde">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="hasta">Hasta<span class="text-danger">*</span></label>
                            <input type="date" id="hasta" :min="strDesde" v-model="strHasta">
                        </div>
                        <div class="form-control campo-ancho">
                            <span class="form-label">Periodos frecuentes</span>
                            <div class="segmentado" role="radiogroup" aria-label="Periodos frecuentes">
                                <button v-for="periodo in arrPeriodos" :key="periodo.nombre" type="button" role="radio" :aria-checked="isPeriodo(periodo)" :class="{ 'segmentado--activo': isPeriodo(periodo) }" @click="elegirPeriodo(periodo)">{{ periodo.nombre }}</button>
                            </div>
                        </div>
                    </div>
                    <p class="celda-secundaria m-0">Cuenta la fecha del documento en que se retuvo, o la de la liquidación del ingreso si ya se recaudó.</p>
                </section>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div><dt>Liquidado</dt><dd>${{ $formatNumber(numLiquidado) }}</dd></div>
                        <div><dt>Ajuste a miles</dt><dd>${{ $formatNumber(diferencia) }}</dd></div>
                        <div><dt>Valor que se paga</dt><dd>${{ $formatNumber(numPagado) }}</dd></div>
                        <div v-if="numPagado > 0" class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                    </dl>
                    <div class="form-control">
                        <span class="form-label">Ajustar el valor a miles</span>
                        <div class="segmentado" role="radiogroup" aria-label="Ajustar el valor a miles">
                            <button type="button" role="radio" :aria-checked="!isAjuste" :class="{ 'segmentado--activo': !isAjuste }" @click="isAjuste = false">Pagar exacto</button>
                            <button type="button" role="radio" :aria-checked="isAjuste" :class="{ 'segmentado--activo': isAjuste }" @click="isAjuste = true">Ajustar a miles</button>
                        </div>
                    </div>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <p v-if="strErrorRevision" class="nota-ayuda nota-ayuda--alerta" role="alert">{{ strErrorRevision }}</p>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading || isRevisando || !hayCambios" @click="save()"><?= $textoGuardar ?></button>
                </section>
            </div>

            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Lo que se paga <span class="panel-formulario__contador">{{ arrElegidos.length }}</span></h2>
                    <div class="d-flex gap-2">
                        <button v-if="objDocumento && arrElegidos.length" type="button" class="btn btn-white" :disabled="isRecalcular" title="Busca otra vez lo que se debe en el periodo y reemplaza lo guardado" @click="isRecalcular = true">{{ isRecalcular ? 'Liquidado otra vez' : 'Volver a liquidar' }}</button>
                        <button type="button" class="btn btn-primary" @click="abrirConceptos()">Agregar retenciones o ingresos</button>
                    </div>
                </header>
                <p v-for="aviso in arrAvisos" :key="aviso" class="nota-ayuda nota-ayuda--alerta">{{ aviso }}</p>
                <p v-if="!arrElegidos.length" class="panel-formulario__vacio">Agregue las retenciones y los ingresos que se le pagan al tercero.</p>
                <div v-else class="overflow-auto">
                    <table class="table fw-normal">
<?php
$grupos = 'gruposMostrados';
$total = 'numLiquidado';
$quitar = true;
require __DIR__.'/_conceptos.php';
?>
                    </table>
                </div>
            </section>

            <section v-if="arrYaPagados.length" class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>No se incluye porque ya se pagó <span class="panel-formulario__contador">{{ arrYaPagados.length }}</span></h2>
                </header>
                <div class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Concepto</th>
                                <th>Documento</th>
                                <th style="width: 1%">Fecha</th>
                                <th style="width: 1%">Valor</th>
                                <th style="width: 1%">Pago</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(linea, index) in arrYaPagados" :key="index">
                                <td>{{ linea.concept }}</td>
                                <td>{{ linea.source }}</td>
                                <td class="text-center text-nowrap">{{ fechaCorta(linea.date) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                <td class="text-center"><a :href="urlVer(linea.payment)" target="_blank" rel="noopener">{{ linea.payment }}</a></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

<?php require dirname(__DIR__, 2).'/Recaudos/RecaudoIngresosInternos/_comprobante_previo.php'; ?>
