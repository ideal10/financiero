<?php
/**
 * Los pasos, el resumen, la lista de traslados (si hay más de uno) y el
 * comprobante que quedaría: lo usan Crear y Ver cuando se puede cambiar.
 *
 * @var string $textoGuardar  el botón del resumen
 */
use Modules\Tesoreria\TrasladoBancario\Traslado;

?>
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos del traslado</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>Cuándo se hizo y por qué</p>
                    <div class="panel-formulario__rejilla">
                        <elegir-fecha v-model="strFecha" :abierto="isPeriodoAbierto" :revisada="strFechaRevisada" :revisando="isRevisando"></elegir-fecha>
                        <div class="form-control campo-ancho">
                            <label class="form-label d-flex" for="concepto"><span>Concepto<span class="text-danger">*</span></span>
                                <span class="formulario-contador">{{ strConcepto.length }} / <?= Traslado::CONCEPT_LENGTH ?></span>
                            </label>
                            <textarea id="concepto" class="formulario-textarea" rows="2" maxlength="<?= Traslado::CONCEPT_LENGTH ?>" placeholder="Para qué se traslada el dinero. Sale en el comprobante contable y en el PDF" v-model="strConcepto"></textarea>
                        </div>
                    </div>

                    <p class="panel-formulario__paso"><span>2</span>Qué clase de traslado es</p>
                    <div v-if="objDocumento === null" class="opciones-tarjeta mb-2" role="radiogroup" aria-label="A quién se traslada">
                        <button type="button" role="radio" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': !isExterno }" :aria-checked="!isExterno" @click="cambiarTipo(false)"><strong>Entre cuentas propias</strong><span>De un banco a otro de esta entidad</span></button>
                        <button type="button" role="radio" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': isExterno }" :aria-checked="isExterno" :disabled="!arrEntidades.length" @click="cambiarTipo(true)"><strong>A otra entidad</strong><span>{{ arrEntidades.length ? 'Queda guardado también en la base de esa entidad' : 'No hay otras entidades en la red' }}</span></button>
                    </div>
                    <div v-if="isExterno" class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label" for="entidad">Entidad de destino<span class="text-danger">*</span></label>
                            <select id="entidad" :value="strEntidad" @change="cambiarEntidad($event)">
                                <option value="">Seleccione</option>
                                <option v-for="entidad in arrEntidades" :key="entidad.code" :value="entidad.code">{{ entidad.code }} - {{ entidad.name }}</option>
                            </select>
                        </div>
                    </div>
                    <div v-else class="opciones-tarjeta mb-2" role="radiogroup" aria-label="Con qué fondos">
                        <button v-for="opcion in opcionesFondos" :key="opcion.codigo" type="button" role="radio" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': strFondos === opcion.codigo }" :aria-checked="strFondos === opcion.codigo" @click="cambiarFondos(opcion.codigo)"><strong>{{ opcion.nombre }}</strong><span>{{ opcion.detalle }}</span></button>
                    </div>
                    <div v-if="strFondos === 'DEV'" class="panel-formulario__rejilla">
                        <div class="selector-catalogo campo-ancho" :class="{ 'selector-catalogo--elegido': intDevuelve }" role="button" tabindex="0" @click="abrirPendientes()" @keyup.enter="abrirPendientes()">
                            <span class="selector-catalogo__etiqueta">Traslado SSF que se devuelve<span class="text-danger">*</span></span>
                            <span v-if="intDevuelve" class="selector-catalogo__valor"><strong>{{ intDevuelve }}</strong>Las cuentas y el valor del paso 3 salen de este traslado, al revés</span>
                            <span v-else class="selector-catalogo__vacio">Clic para buscar el traslado: llena el paso 3</span>
                        </div>
                    </div>

                    <p class="panel-formulario__paso"><span>3</span>{{ isVarios ? 'Traslado ' + (posicionEscrita + 1) + ': de qué cuenta a cuál' : 'De qué cuenta a cuál, y cuánto' }}</p>
                    <div class="panel-formulario__rejilla">
                        <div class="selector-catalogo selector-catalogo--doble" :class="{ 'selector-catalogo--elegido': objOrigen }" role="button" tabindex="0" @click="abrirCuentas('origen')" @keyup.enter="abrirCuentas('origen')">
                            <span class="selector-catalogo__etiqueta">Sale de la cuenta<span class="text-danger">*</span></span>
                            <span v-if="objOrigen" class="selector-catalogo__valor" :title="textoCuenta(objOrigen)"><strong>{{ objOrigen.number }}</strong>{{ textoBanco(objOrigen) }}</span>
                            <span v-else class="selector-catalogo__vacio">Clic para buscar la cuenta de origen</span>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="centroOrigen">Centro de costo de origen<span class="text-danger">*</span></label>
                            <select id="centroOrigen" v-model="strCentroOrigen" @change="copiarCentro()">
                                <option value="">Seleccione</option>
                                <option v-for="centro in arrCentros" :key="centro.code" :value="centro.code">{{ centro.code }} - {{ centro.name }}</option>
                            </select>
                        </div>
                        <div class="selector-catalogo selector-catalogo--doble" :class="{ 'selector-catalogo--elegido': objDestino }" role="button" tabindex="0" @click="abrirCuentas('destino')" @keyup.enter="abrirCuentas('destino')">
                            <span class="selector-catalogo__etiqueta">Entra a la cuenta<span class="text-danger">*</span></span>
                            <span v-if="objDestino" class="selector-catalogo__valor" :title="textoCuenta(objDestino)"><strong>{{ objDestino.number }}</strong>{{ textoBanco(objDestino) }}</span>
                            <span v-else class="selector-catalogo__vacio">{{ isExterno && !strEntidad ? 'Primero elija la entidad de destino' : 'Clic para buscar la cuenta de destino' }}</span>
                        </div>
                        <div class="form-control">
                            <label class="form-label" for="centroDestino">Centro de costo de destino<span class="text-danger">*</span></label>
                            <select id="centroDestino" v-model="strCentroDestino">
                                <option value="">Seleccione</option>
                                <option v-for="centro in centrosDestino" :key="centro.code" :value="centro.code">{{ centro.code }} - {{ centro.name }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="formulario-fila">
                        <div class="form-control campo-md">
                            <label class="form-label" for="transaccion">N.º de transacción<span class="text-danger">*</span></label>
                            <input type="text" id="transaccion" ref="transaccion" maxlength="<?= Traslado::TRANSACTION_LENGTH ?>" autocomplete="off" placeholder="El que dio el banco" v-model="strTransaccion">
                        </div>
                        <div class="form-control campo-md">
                            <label class="form-label" for="valor">Valor<span class="text-danger">*</span></label>
                            <input type="text" id="valor" class="text-right" inputmode="decimal" placeholder="0.00" autocomplete="off" :value="strValor" @input="strValor = enMiles($event)">
                        </div>
                        <div class="form-control campo-accion">
                            <button type="button" class="btn btn-white" title="Para registrar varios traslados en el mismo documento" @click="agregarOtro()">Agregar otro traslado</button>
                        </div>
                    </div>
                </section>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div><dt>Total</dt><dd>${{ $formatNumber(total) }}</dd></div>
                        <div><dt>Traslados</dt><dd>{{ lineasDocumento.length }}</dd></div>
                        <div v-if="lineasDocumento.length && strLetras" class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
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

            <section v-if="isVarios" class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Traslados de este documento <span class="panel-formulario__contador">{{ lineasDocumento.length }}</span></h2>
                </header>
                <div class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th class="text-nowrap" style="width: 1%">N.º de transacción</th>
                                <th>Sale de</th>
                                <th>Entra a</th>
                                <th style="width: 1%">Fondos</th>
                                <th style="width: 1%">Valor</th>
                                <th style="width: 1%">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(linea, index) in lineasDocumento" :key="index" :class="{ 'fila-seleccionada': index === posicionEscrita }">
                                <td>{{ linea.transaction }}</td>
                                <td>{{ linea.origin.number }}<div class="celda-secundaria">{{ linea.origin.holder_name }} · CC {{ linea.origin_cc }}</div><span v-if="!linea.origin.account" class="badge badge-danger">Ya no está activa: elija otra</span></td>
                                <td>{{ linea.destination.number }}<div class="celda-secundaria">{{ linea.destination.holder_name }} · CC {{ linea.destination_cc }}</div><span v-if="!linea.destination.account" class="badge badge-danger">Ya no está activa: elija otra</span></td>
                                <td class="text-center text-nowrap">{{ nombreFondos(linea) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                <td class="text-center text-nowrap">
                                    <button type="button" class="btn btn-sm btn-primary" :disabled="index === posicionEscrita" :title="index === posicionEscrita ? 'Es el que está en el paso 3' : null" :aria-label="'Cambiar el traslado ' + linea.transaction" @click="editarLinea(index)">Cambiar</button>
                                    <button type="button" class="btn btn-sm btn-danger" :aria-label="'Quitar el traslado ' + linea.transaction" title="Quitar" @click="quitarLinea(index)">X</button>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="4" class="text-right">Total:</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(total) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

<?php require dirname(__DIR__, 2).'/Recaudos/RecaudoIngresosInternos/_comprobante_previo.php'; ?>
