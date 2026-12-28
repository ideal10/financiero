<?php
/**
 * Los pasos, el resumen, los movimientos agregados, los rubros y el
 * comprobante que quedarían: lo usan Crear y Ver cuando se puede cambiar.
 *
 * @var string $textoGuardar  el botón del resumen
 * @var array{parametriza: bool} $data  si puede abrir los códigos en Recursos › Notas Bancarias
 */
use Modules\Tesoreria\NotaBancaria\NuevaNotaBancaria;

?>
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos de la nota</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>Cuándo fue y por qué concepto</p>
                    <div class="panel-formulario__rejilla">
                        <elegir-fecha v-model="strFecha" :abierto="isPeriodoAbierto" :revisada="strFechaRevisada" :revisando="isRevisando"></elegir-fecha>
                        <div class="form-control campo-ancho">
                            <label class="form-label d-flex" for="concepto"><span>Concepto<span class="text-danger">*</span></span>
                                <span class="formulario-contador">{{ strConcepto.length }} / <?= NuevaNotaBancaria::CONCEPT_LENGTH ?></span>
                            </label>
                            <textarea id="concepto" class="formulario-textarea" rows="2" maxlength="<?= NuevaNotaBancaria::CONCEPT_LENGTH ?>" placeholder="Por ejemplo: gastos bancarios del mes de marzo, cuenta de rentas propias" v-model="strConcepto"></textarea>
                        </div>
                    </div>

                    <p class="panel-formulario__paso"><span>2</span>{{ intLinea === null ? 'Qué movió el banco' : 'Cambie el movimiento ' + (intLinea + 1) }}</p>
                    <div class="panel-formulario__rejilla">
                        <div class="selector-catalogo selector-catalogo--doble" :class="{ 'selector-catalogo--elegido': objCuenta }" role="button" tabindex="0" @click="abrirCuentas()" @keyup.enter="abrirCuentas()">
                            <span class="selector-catalogo__etiqueta">Cuenta bancaria<span class="text-danger">*</span></span>
                            <span v-if="objCuenta" class="selector-catalogo__valor" :title="textoCuenta(objCuenta)"><strong>{{ objCuenta.number }}</strong>{{ objCuenta.holder_name }} · {{ objCuenta.account }}</span>
                            <span v-else class="selector-catalogo__vacio">Clic para buscar la cuenta</span>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="documento">Documento del banco<span class="text-danger">*</span></label>
                            <input type="text" id="documento" ref="documento" maxlength="<?= NuevaNotaBancaria::DOCUMENT_LENGTH ?>" autocomplete="off" placeholder="El del extracto" v-model="strDocumento">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="centro">Centro de costo<span class="text-danger">*</span></label>
                            <select id="centro" v-model="strCentro">
                                <option value="">Seleccione</option>
                                <option v-for="centro in arrCentros" :key="centro.code" :value="centro.code">{{ centro.code }} - {{ centro.name }}</option>
                            </select>
                        </div>
                        <div class="form-control campo-doble">
                            <label class="form-label" for="gasto">Gasto o ingreso bancario<span class="text-danger">*</span></label>
                            <select id="gasto" ref="gasto" v-model="strGasto" :disabled="!arrGastos.length">
                                <option value="">{{ strCentro === '' ? 'Primero seleccione el centro de costo' : 'Seleccione' }}</option>
                                <optgroup v-for="grupo in gruposGastos" :key="grupo.nombre" :label="grupo.nombre">
                                    <option v-for="gasto in grupo.gastos" :key="gasto.code" :value="gasto.code" :disabled="gasto.account === ''">{{ gasto.code }} - {{ gasto.name }}{{ gasto.account === '' ? ' (sin cuenta contable)' : '' }}</option>
                                </optgroup>
                            </select>
<?php if ($data['parametriza']) { ?>
                            <span v-if="strGasto !== ''"><button type="button" class="btn btn-white btn-sm mt-1" title="Abre el código en otra pestaña, sin perder lo que lleva aquí" @click="parametrizar(strGasto)">Parametrizar {{ strGasto }}</button></span>
<?php } ?>
                        </div>
                        <p v-if="gastosSinCuenta.length" class="nota-ayuda nota-ayuda--alerta campo-ancho">
                            {{ textoSinCuenta }}
<?php if ($data['parametriza']) { ?>
                            <button v-if="gastosSinCuenta.length > 5" type="button" class="btn btn-white btn-sm" @click="parametrizar('')">Ver los códigos</button>
                            <template v-else>
                                <button v-for="gasto in gastosSinCuenta" :key="gasto.code" type="button" class="btn btn-white btn-sm me-1" :title="gasto.name" @click="parametrizar(gasto.code)">Parametrizar {{ gasto.code }}</button>
                            </template>
<?php } else { ?>
                            Pídale a quien administra Recursos › Notas Bancarias que lo corrija.
<?php } ?>
                        </p>
                    </div>
                    <div class="formulario-fila">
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
                        <div><dt>Cobrado por el banco</dt><dd>${{ $formatNumber(totalGastos) }}</dd></div>
                        <div><dt>Abonado por el banco</dt><dd>${{ $formatNumber(totalIngresos) }}</dd></div>
                        <div class="datos-rubro__completo"><dt>Valor de la nota</dt><dd>${{ $formatNumber(total) }}</dd></div>
                        <div v-if="arrLineas.length && strLetras" class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                    </dl>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <p v-if="strErrorRevision" class="nota-ayuda nota-ayuda--alerta" role="alert">{{ strErrorRevision }}</p>
                    <p v-for="aviso in avisos" :key="aviso" class="nota-ayuda nota-ayuda--alerta" role="alert">{{ aviso }}</p>
<?php if ($data['parametriza']) { ?>
                    <p v-if="codigosSinRubro.length"><button v-for="codigo in codigosSinRubro" :key="codigo" type="button" class="btn btn-white btn-sm me-1" title="Abre el código en otra pestaña, sin perder lo que lleva aquí" @click="parametrizar(codigo)">Parametrizar {{ codigo }}</button></p>
<?php } ?>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading || isRevisando || !hayCambios" @click="save()"><?= $textoGuardar ?></button>
                </section>
            </div>

            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Movimientos <span class="panel-formulario__contador">{{ arrLineas.length }}</span></h2>
                </header>
                <p v-if="!arrLineas.length" class="panel-formulario__vacio">Agregue en el paso 2 cada movimiento del banco.</p>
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
                                <th style="width: 1%">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(linea, index) in arrLineas" :key="index" :class="{ 'fila-seleccionada': index === intLinea }">
                                <td class="text-center">{{ index + 1 }}</td>
                                <td>{{ linea.document }}</td>
                                <td>{{ linea.bank_account }}<div class="celda-secundaria">{{ linea.bank_name }}</div></td>
                                <td>{{ conNombre(linea.charge, linea.charge_name) }}<div class="celda-secundaria">{{ esGasto(linea) ? 'Cobrado por el banco' : 'Abonado por el banco' }}</div></td>
                                <td>{{ conNombre(linea.cost_center, linea.cost_center_name) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                <td class="text-center text-nowrap">
                                    <button type="button" class="btn btn-sm btn-primary" :aria-label="'Cambiar el movimiento ' + (index + 1)" @click="editarLinea(index)">Cambiar</button>
                                    <button type="button" class="btn btn-sm btn-danger" :aria-label="'Quitar el movimiento ' + (index + 1)" title="Quitar" @click="quitarLinea(index)">X</button>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="5" class="text-right">Total:</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(total) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

<?php
require __DIR__.'/_presupuesto.php';
require dirname(__DIR__, 2).'/Recaudos/RecaudoIngresosInternos/_comprobante_previo.php';
