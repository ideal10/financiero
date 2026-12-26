<?php
/**
 * Los pasos, el resumen, las consignaciones agregadas y el comprobante que
 * quedaría: lo usan Crear y Ver cuando se puede cambiar.
 *
 * @var string $textoGuardar  el botón del resumen
 */
use Modules\Tesoreria\Consignacion\Consignacion;

?>
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos de la consignación</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>Cuándo se consignó y por qué concepto</p>
                    <div class="panel-formulario__rejilla">
                        <elegir-fecha v-model="strFecha" :abierto="isPeriodoAbierto" :revisada="strFechaRevisada" :revisando="isRevisando"></elegir-fecha>
                        <div class="form-control campo-ancho">
                            <label class="form-label d-flex" for="concepto"><span>Concepto<span class="text-danger">*</span></span>
                                <span class="formulario-contador">{{ strConcepto.length }} / <?= Consignacion::CONCEPT_LENGTH ?></span>
                            </label>
                            <textarea id="concepto" class="formulario-textarea" rows="2" maxlength="<?= Consignacion::CONCEPT_LENGTH ?>" placeholder="De qué es el dinero que se consignó. Sale en el comprobante contable y en el PDF" v-model="strConcepto"></textarea>
                        </div>
                    </div>

                    <p class="panel-formulario__paso"><span>2</span>{{ intLinea === null ? 'A qué cuentas entró' : 'Cambie la consignación ' + arrLineas[intLinea].transaction }}</p>
                    <div class="panel-formulario__rejilla">
                        <div class="selector-catalogo selector-catalogo--doble" :class="{ 'selector-catalogo--elegido': objCuenta }" role="button" tabindex="0" @click="abrirCuentas()" @keyup.enter="abrirCuentas()">
                            <span class="selector-catalogo__etiqueta">Cuenta bancaria<span class="text-danger">*</span></span>
                            <span v-if="objCuenta" class="selector-catalogo__valor" :title="textoCuenta(objCuenta)"><strong>{{ objCuenta.number }}</strong>{{ objCuenta.holder_name }} · {{ objCuenta.account }}</span>
                            <span v-else class="selector-catalogo__vacio">Clic para buscar la cuenta en que se consignó</span>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="transaccion">N.º de consignación<span class="text-danger">*</span></label>
                            <input type="text" id="transaccion" ref="transaccion" maxlength="<?= Consignacion::TRANSACTION_LENGTH ?>" autocomplete="off" placeholder="El del recibo del banco" v-model="strTransaccion">
                        </div>
                    </div>
                    <div class="formulario-fila">
                        <div class="form-control campo-lg">
                            <label class="form-label" for="centro">Centro de costo<span class="text-danger">*</span></label>
                            <select id="centro" v-model="strCentro">
                                <option value="">Seleccione</option>
                                <option v-for="centro in arrCentros" :key="centro.code" :value="centro.code">{{ centro.code }} - {{ centro.name }}</option>
                            </select>
                        </div>
                        <div class="form-control campo-md">
                            <label class="form-label" for="valor">Valor<span class="text-danger">*</span></label>
                            <input type="text" id="valor" class="text-right" inputmode="decimal" placeholder="0.00" autocomplete="off" :value="strValor" @input="strValor = enMiles($event)" @keyup.enter="agregarLinea()">
                        </div>
                        <div class="form-control campo-accion">
                            <button type="button" class="btn btn-primary" @click="agregarLinea()">{{ intLinea === null ? 'Agregar' : 'Cambiar' }}</button>
                        </div>
                        <div v-if="intLinea !== null" class="form-control campo-accion">
                            <button type="button" class="btn btn-white" @click="limpiarLinea()">Cancelar</button>
                        </div>
                    </div>
                </section>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div><dt>Total</dt><dd>${{ $formatNumber(total) }}</dd></div>
                        <div><dt>Consignaciones</dt><dd>{{ arrLineas.length }}</dd></div>
                        <div v-if="arrLineas.length && strLetras" class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                    </dl>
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
                    <h2>Consignaciones <span class="panel-formulario__contador">{{ arrLineas.length }}</span></h2>
                </header>
                <p v-if="!arrLineas.length" class="panel-formulario__vacio">Agregue en el paso 2 cada consignación que se hizo.</p>
                <div v-else class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th class="text-nowrap" style="width: 1%">N.º de consignación</th>
                                <th>Cuenta bancaria</th>
                                <th>Centro de costo</th>
                                <th style="width: 1%">Valor</th>
                                <th style="width: 1%">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(linea, index) in arrLineas" :key="index" :class="{ 'fila-seleccionada': index === intLinea }">
                                <td>{{ linea.transaction }}</td>
                                <td>{{ linea.number }}<div class="celda-secundaria">{{ linea.holder_name }}</div><span v-if="!linea.account" class="badge badge-danger">Ya no está activa: elija otra</span></td>
                                <td>{{ conNombre(linea.cost_center, linea.cost_center_name) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                <td class="text-center text-nowrap">
                                    <button type="button" class="btn btn-sm btn-primary" :aria-label="'Cambiar la consignación ' + linea.transaction" @click="editarLinea(index)">Cambiar</button>
                                    <button type="button" class="btn btn-sm btn-danger" :aria-label="'Quitar la consignación ' + linea.transaction" title="Quitar" @click="quitarLinea(index)">X</button>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="3" class="text-right">Total:</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(total) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

<?php require dirname(__DIR__, 2).'/Recaudos/RecaudoIngresosInternos/_comprobante_previo.php'; ?>
