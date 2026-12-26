<?php
/**
 * Recaudo transferencia SGR > Crear, en pasos, con el resumen de lo que falta y
 * el comprobante que quedaría. Datos y métodos:
 * assets/js/Tesoreria/Recaudos/recaudo_transferencia_sgr.js.
 *
 * @var array<string, mixed> $data  parametriza: si puede abrir los parámetros de las retenciones, entre otros
 */
use Modules\Tesoreria\RecaudoTransferenciaSgr\NuevoRecaudoSgr;

headerAdmin(['seccion' => 'Tesorería › Recaudo'] + $data);
require dirname(__DIR__, 2).'/_documento/modal_cuentas.php';
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Registre lo que llegó al banco por el Sistema General de Regalías y sus retenciones de ingresos propios. Los campos con (*) son obligatorios.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos del recaudo</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>De dónde llegó el dinero</p>
                    <div class="panel-formulario__rejilla">
                        <selector-tercero class="selector-catalogo--ancho" etiqueta="Contribuyente" requerido :documento="objTercero?.document" :nombre="objTercero?.name" :url="urlTerceros" @elegir="objTercero = $event"></selector-tercero>
                        <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objCuenta }" role="button" tabindex="0" @click="abrirCuentas()" @keyup.enter="abrirCuentas()">
                            <span class="selector-catalogo__etiqueta">Cuenta bancaria<span class="text-danger">*</span></span>
                            <span v-if="objCuenta" class="selector-catalogo__valor" :title="textoCuenta(objCuenta)"><strong>{{ objCuenta.number }}</strong>{{ objCuenta.account_name }} · {{ objCuenta.account }}</span>
                            <span v-else class="selector-catalogo__vacio">Clic para buscar la cuenta en que entró</span>
                        </div>
                        <elegir-fecha v-model="strFecha" :abierto="isPeriodoAbierto" :revisada="strFechaRevisada" :revisando="isRevisando"></elegir-fecha>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="concepto">Concepto<span class="text-danger">*</span></label>
                            <textarea id="concepto" class="formulario-textarea" rows="2" maxlength="200" placeholder="Descripción del recaudo" v-model="strConcepto"></textarea>
                        </div>
                    </div>
                    <div class="formulario-fila">
                        <div class="form-control campo-lg">
                            <span class="form-label">Destino<span class="text-danger">*</span></span>
                            <div class="segmentado" role="radiogroup" aria-label="Destino">
<?php foreach (NuevoRecaudoSgr::DESTINATIONS as $codigo => $nombre) { ?>
                                <button type="button" role="radio" :aria-checked="strDestino === '<?= $codigo ?>'" :class="{ 'segmentado--activo': strDestino === '<?= $codigo ?>' }" @click="strDestino = '<?= $codigo ?>'"><?= $nombre ?></button>
<?php } ?>
                            </div>
                        </div>
                        <div class="form-control campo-lg">
                            <label class="form-label" for="centro">Centro de costo<span class="text-danger">*</span></label>
                            <select id="centro" v-model="strCentro">
                                <option value="">Seleccione</option>
                                <option v-for="centro in arrCentros" :key="centro.code" :value="centro.code">{{ centro.code }} - {{ centro.name }}</option>
                            </select>
                        </div>
                    </div>

                    <p class="panel-formulario__paso"><span>2</span>Ingresos</p>
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label" for="fuente">Fuente de recurso<span class="text-danger">*</span></label>
                            <select id="fuente" v-model="strFuente">
                                <option value="">Seleccione</option>
                                <option v-for="fuente in arrFuentes" :key="fuente.code" :value="fuente.code">{{ fuente.code }} - {{ fuente.name }}{{ fuente.account ? ' · ' + fuente.account : ' (sin cuenta contable)' }}</option>
                            </select>
                        </div>
                        <div class="form-control campo-md">
                            <label class="form-label" for="valorIngreso">Valor<span class="text-danger">*</span></label>
                            <input type="text" id="valorIngreso" class="text-right" inputmode="decimal" placeholder="0.00" autocomplete="off" :value="strValorIngreso" @input="strValorIngreso = enMiles($event)" @keyup.enter="agregarIngreso()">
                        </div>
                        <div class="form-control campo-accion">
                            <button type="button" class="btn btn-primary" @click="agregarIngreso()">Agregar ingreso</button>
                        </div>
                    </div>

                    <p class="panel-formulario__paso"><span>3</span>Retenciones de ingresos propios{{ strDestino === 'M' ? ' (obligatorias en un recaudo municipal)' : ' (opcionales)' }}</p>
                    <p v-if="strDestino === ''" class="nota-ayuda">Escoja primero el destino: las retenciones que se ofrecen dependen de él.</p>
                    <template v-else>
                        <div class="formulario-fila">
                            <div class="form-control campo-xl">
                                <label class="form-label" for="retencion">Retención</label>
                                <select id="retencion" v-model="strRetencion">
                                    <option value="">{{ arrOpciones.length ? 'Seleccione' : 'No hay retenciones para este destino' }}</option>
                                    <option v-for="retencion in arrOpciones" :key="retencion.id" :value="retencion.id">{{ retencion.code }} - {{ retencion.name }}{{ retencion.issue ? ' (sin parametrizar)' : '' }}</option>
                                </select>
                            </div>
                            <div class="form-control campo-md">
                                <label class="form-label" for="valorRetencion">Valor</label>
                                <input type="text" id="valorRetencion" class="text-right" inputmode="decimal" placeholder="0.00" autocomplete="off" :value="strValorRetencion" @input="strValorRetencion = enMiles($event)" @keyup.enter="agregarRetencion()">
                            </div>
                            <div class="form-control campo-accion">
                                <button type="button" class="btn btn-primary" :disabled="!!objRetencion?.issue" @click="agregarRetencion()">Agregar retención</button>
                            </div>
                        </div>
                        <p v-if="objRetencion?.issue" class="nota-ayuda nota-ayuda--alerta" role="alert">{{ objRetencion.issue }}<?php if ($data['parametriza']) { ?> <a class="btn btn-white btn-sm" :href="urlRetencion(objRetencion.code)" target="_blank" rel="noopener" title="Abre la retención en otra pestaña, sin perder lo que lleva aquí">Modificar parámetros</a><?php } ?></p>
                    </template>
                </section>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div><dt>Total recaudo</dt><dd>${{ $formatNumber(total) }}</dd></div>
                        <div><dt>Retenciones</dt><dd>${{ $formatNumber(totalRetenciones) }}</dd></div>
                        <div v-if="strDestino === 'M' && diferencia !== 0"><dt>Diferencia</dt><dd>${{ $formatNumber(diferencia) }}</dd></div>
                        <div><dt>Vigencia</dt><dd>{{ strVigencia || '—' }}</dd></div>
                        <div v-if="arrIngresos.length && strLetras" class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                    </dl>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <p v-if="strErrorFecha" class="nota-ayuda nota-ayuda--alerta" role="alert">{{ strErrorFecha }}</p>
                    <p v-if="strErrorRevision" class="nota-ayuda nota-ayuda--alerta" role="alert">{{ strErrorRevision }}</p>
                    <p v-if="strAvisoContable" class="nota-ayuda">{{ strAvisoContable }}</p>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading || isRevisando || !hayCambios" @click="save()">Guardar recaudo</button>
                </section>
            </div>

            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Ingresos <span class="panel-formulario__contador">{{ arrIngresos.length }}</span></h2>
                    </header>
                    <p v-if="!arrIngresos.length" class="panel-formulario__vacio">Agregue una fuente de recurso y su valor en el paso 2.</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Fuente de recurso</th>
                                    <th style="width: 1%">Valor</th>
                                    <th style="width: 1%"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(linea, index) in arrIngresos" :key="index">
                                    <td>{{ linea.code }}<div class="celda-secundaria">{{ linea.name }}</div></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                    <td class="text-center"><button type="button" class="btn btn-sm btn-danger" :aria-label="'Quitar ' + linea.name" title="Quitar el ingreso" @click="arrIngresos.splice(index, 1)">X</button></td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td class="text-right">Total:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(total) }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>

                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Retenciones <span class="panel-formulario__contador">{{ arrRetenciones.length }}</span></h2>
                    </header>
                    <p v-if="!arrRetenciones.length" class="panel-formulario__vacio">No lleva retenciones.</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Retención</th>
                                    <th style="width: 1%">Valor</th>
                                    <th style="width: 1%"></th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(linea, index) in arrRetenciones" :key="index">
                                    <td>{{ linea.code }}<div class="celda-secundaria">{{ linea.name }}</div></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                    <td class="text-center"><button type="button" class="btn btn-sm btn-danger" :aria-label="'Quitar ' + linea.name" title="Quitar la retención" @click="arrRetenciones.splice(index, 1)">X</button></td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td class="text-right">Total:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(totalRetenciones) }}</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
            </div>

            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Comprobante contable que quedará</h2>
                    <span v-if="arrComprobante.length && !isRevisando" class="badge badge-success">Cuadrado</span>
                </header>
                <p v-if="!arrComprobante.length" class="panel-formulario__vacio">{{ textoSinComprobante }}</p>
                <div v-else class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Cuenta</th>
                                <th class="text-nowrap" style="width: 1%">Centro de costo</th>
                                <th>Detalle</th>
                                <th style="width: 1%">Débito</th>
                                <th style="width: 1%">Crédito</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(linea, index) in arrComprobante" :key="index">
                                <td>{{ linea.account }}<div class="celda-secundaria">{{ linea.name || 'La cuenta no existe en el plan de cuentas' }}</div></td>
                                <td class="text-center">{{ linea.cost_center }}</td>
                                <td>{{ linea.detail }}</td>
                                <td class="text-right text-nowrap">{{ linea.debit ? '$' + $formatNumber(linea.debit) : '' }}</td>
                                <td class="text-right text-nowrap">{{ linea.credit ? '$' + $formatNumber(linea.credit) : '' }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="3" class="text-right">Total:</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(suma(arrComprobante, 'debit')) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(suma(arrComprobante, 'credit')) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
        </div>
    </div>
<?php footerAdmin($data); ?>
