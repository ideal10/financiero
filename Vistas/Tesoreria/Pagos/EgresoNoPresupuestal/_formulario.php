<?php
/**
 * Los pasos, el resumen, lo que se paga, las retenciones que se practican, los
 * rubros que afectan y el comprobante que quedaría: lo usan Crear y Ver cuando se puede cambiar.
 *
 * @var string $textoGuardar  el botón del resumen
 */
use Modules\Tesoreria\EgresoNoPresupuestal\ArchivoResolucion;
use Modules\Tesoreria\EgresoNoPresupuestal\EgresoNoPresupuestal;

?>
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos del egreso</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>A quién, cuándo y por qué se paga</p>
                    <div class="panel-formulario__rejilla">
                        <selector-tercero class="selector-catalogo--ancho" etiqueta="Tercero" requerido :documento="objTercero?.document" :nombre="objTercero?.name" :url="urlTerceros" @elegir="objTercero = $event"></selector-tercero>
                        <elegir-fecha v-model="strFecha" :abierto="isPeriodoAbierto" :revisada="strFechaRevisada" :revisando="isRevisando"></elegir-fecha>
                        <div class="form-control campo-ancho">
                            <label class="form-label d-flex" for="concepto"><span>Concepto<span class="text-danger">*</span></span>
                                <span class="formulario-contador">{{ strConcepto.length }} / <?= EgresoNoPresupuestal::CONCEPT_LENGTH ?></span>
                            </label>
                            <textarea id="concepto" class="formulario-textarea" rows="2" maxlength="<?= EgresoNoPresupuestal::CONCEPT_LENGTH ?>" placeholder="Por qué se paga. Sale en el comprobante contable y en el PDF" v-model="strConcepto"></textarea>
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
                                <input type="text" id="documento" maxlength="<?= EgresoNoPresupuestal::DOCUMENT_LENGTH ?>" autocomplete="off" v-model="strDocumento">
                            </div>
                        </template>
                        <div v-if="strForma === 'medio'" class="form-control campo-ancho">
                            <label class="form-label" for="medio">Medio de pago<span class="text-danger">*</span></label>
                            <select id="medio" v-model="strMedio">
                                <option value="">Seleccione</option>
                                <option v-for="medio in arrMedios" :key="medio.id" :value="medio.id">{{ medio.name }} · {{ medio.account }}</option>
                            </select>
                        </div>
                    </div>
                    <p v-if="strBancoAnterior && isPorBanco && !objCuenta" class="nota-ayuda nota-ayuda--alerta">Se pagó de {{ strBancoAnterior }}, que ya no está activa para esta forma de pago: elija otra para poder guardar.</p>

                    <p class="panel-formulario__paso"><span>3</span>Resolución que ordena el pago (opcional)</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-doble">
                            <label class="form-label" for="resolucion">Número</label>
                            <input type="text" id="resolucion" maxlength="<?= EgresoNoPresupuestal::RESOLUTION_LENGTH ?>" autocomplete="off" v-model="strResolucion">
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="fechaResolucion">Fecha</label>
                            <input type="date" id="fechaResolucion" v-model="strFechaResolucion">
                        </div>
                    </div>
                    <label class="archivo-adjunto" :class="{ 'archivo-adjunto--elegido': objArchivo }">
                        <input type="file" ref="archivo" accept="<?= '.'.implode(',.', ArchivoResolucion::EXTENSIONS) ?>" @change="elegirArchivo($event)">
                        <template v-if="objArchivo">
                            <strong class="archivo-adjunto__nombre" :title="objArchivo.name">{{ objArchivo.name }}</strong>
                            <span>Clic para cambiarlo</span>
                        </template>
                        <template v-else>
                            <strong>{{ strArchivoGuardado ? 'Reemplazar el archivo' : 'Adjuntar el archivo' }}</strong>
                            <span><?= strtoupper(implode(', ', ArchivoResolucion::EXTENSIONS)) ?> · hasta <?= intdiv(ArchivoResolucion::MAX_BYTES, 1024 * 1024) ?> MB</span>
                        </template>
                    </label>
                    <button v-if="objArchivo" type="button" class="btn btn-danger btn-sm archivo-adjunto__quitar" @click="quitarArchivo()">Quitar el archivo elegido</button>
                    <p v-else-if="strArchivoGuardado" class="celda-secundaria m-0">
                        Guardado: <a v-if="strUrlArchivo" :href="strUrlArchivo" target="_blank" rel="noopener">{{ strArchivoGuardado }}</a><span v-else>{{ strArchivoGuardado }} (no se encuentra)</span>
                        <button type="button" class="btn btn-danger btn-sm" @click="strArchivoGuardado = ''">Quitar</button>
                    </p>
                </section>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div><dt>Lo que se paga</dt><dd>${{ $formatNumber(total) }}</dd></div>
                        <div><dt>Retenciones</dt><dd>${{ $formatNumber(retenido) }}</dd></div>
                        <div><dt>Neto que sale</dt><dd>${{ $formatNumber(neto) }}</dd></div>
                        <div v-if="arrLineas.length && strLetras && neto > 0" class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                    </dl>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <p v-if="strErrorRevision" class="nota-ayuda nota-ayuda--alerta" role="alert">{{ strErrorRevision }}</p>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading || isRevisando || !puedeGuardar" @click="save()"><?= $textoGuardar ?></button>
                </section>
            </div>

            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Lo que se paga <span class="panel-formulario__contador">{{ arrLineas.length }}</span></h2>
                </header>
                <div class="formulario-fila">
                    <div class="selector-catalogo campo-xl" :class="{ 'selector-catalogo--elegido': objConcepto }" role="button" tabindex="0" @click="abrirConceptos()" @keyup.enter="abrirConceptos()">
                        <span class="selector-catalogo__etiqueta">Retención o ingreso<span class="text-danger">*</span></span>
                        <span v-if="objConcepto" class="selector-catalogo__valor"><strong>{{ nombreTipo(objConcepto.kind) }} {{ objConcepto.code }}</strong>{{ objConcepto.name }}</span>
                        <span v-else class="selector-catalogo__vacio">Clic para buscar lo que se paga</span>
                    </div>
                    <div class="form-control campo-lg">
                        <label class="form-label" for="centro">Centro de costo<span class="text-danger">*</span></label>
                        <select id="centro" v-model="strCentro">
                            <option value="">Seleccione</option>
                            <option v-for="centro in arrCentros" :key="centro.code" :value="centro.code">{{ centro.code }} - {{ centro.name }}</option>
                        </select>
                    </div>
                    <div class="form-control campo-md">
                        <label class="form-label" for="valor">Valor<span class="text-danger">*</span></label>
                        <input type="text" id="valor" ref="valor" class="text-right" inputmode="decimal" placeholder="0.00" autocomplete="off" :value="strValor" @input="strValor = enMiles($event)" @keyup.enter="agregarLinea()">
                    </div>
                    <div class="form-control campo-accion">
                        <button type="button" class="btn btn-primary" @click="agregarLinea()">{{ intLinea === null ? 'Agregar' : 'Cambiar' }}</button>
                    </div>
                    <div v-if="intLinea !== null" class="form-control campo-accion">
                        <button type="button" class="btn btn-white" @click="limpiarLinea()">Cancelar</button>
                    </div>
                </div>
                <p v-if="!arrLineas.length" class="panel-formulario__vacio">Agregue cada retención o ingreso que se le paga al tercero.</p>
                <div v-else class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th style="width: 1%">Tipo</th>
                                <th>Concepto</th>
                                <th>Centro de costo</th>
                                <th style="width: 1%">Valor</th>
                                <th style="width: 1%">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(linea, index) in arrLineas" :key="index" :class="{ 'fila-seleccionada': index === intLinea }">
                                <td>{{ nombreTipo(linea.kind) }}</td>
                                <td>{{ conNombre(linea.code, linea.name) }}</td>
                                <td>{{ conNombre(linea.cost_center, linea.cost_center_name) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                <td class="text-center text-nowrap">
                                    <button type="button" class="btn btn-sm btn-primary" :aria-label="'Cambiar ' + linea.name" @click="editarLinea(index)">Cambiar</button>
                                    <button type="button" class="btn btn-sm btn-danger" :aria-label="'Quitar ' + linea.name" title="Quitar" @click="quitarLinea(index)">X</button>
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

            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Retenciones que se practican al pagar <span class="panel-formulario__contador">{{ arrRetenciones.length }}</span></h2>
                    <span class="panel-formulario__etiqueta">Opcional: se descuentan de lo que sale</span>
                </header>
                <div class="formulario-fila">
                    <div class="form-control campo-xl">
                        <label class="form-label" for="retencion">Retención</label>
                        <select id="retencion" v-model="strRetencion">
                            <option value="">Seleccione</option>
                            <option v-for="retencion in retencionesLibres" :key="retencion.id" :value="retencion.id">{{ retencion.code }} - {{ retencion.name }}</option>
                        </select>
                    </div>
                    <div class="form-control campo-md">
                        <label class="form-label" for="valorRetencion">Valor</label>
                        <input type="text" id="valorRetencion" class="text-right" inputmode="decimal" placeholder="0.00" autocomplete="off" :value="strValorRetencion" @input="strValorRetencion = enMiles($event)" @keyup.enter="agregarRetencion()">
                    </div>
                    <div class="form-control campo-accion">
                        <button type="button" class="btn btn-primary" @click="agregarRetencion()">Agregar</button>
                    </div>
                </div>
                <div v-if="arrRetenciones.length" class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Retención</th>
                                <th style="width: 1%">Presupuesto</th>
                                <th style="width: 1%">Valor</th>
                                <th style="width: 1%">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(retencion, index) in arrRetenciones" :key="retencion.id">
                                <td>{{ conNombre(retencion.code, retencion.name) }}</td>
                                <td class="text-center text-nowrap">{{ textoAfecta(retencion) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(retencion.value) }}</td>
                                <td class="text-center"><button type="button" class="btn btn-sm btn-danger" :aria-label="'Quitar ' + retencion.name" title="Quitar" @click="arrRetenciones.splice(index, 1)">X</button></td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="2" class="text-right">Total:</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(retenido) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

<?php
require __DIR__.'/_presupuesto.php';
require dirname(__DIR__, 2).'/Recaudos/RecaudoIngresosInternos/_comprobante_previo.php';
?>
