<?php
/**
 * Los pasos, el resumen, los ingresos y el comprobante que quedaría: lo usan
 * Crear y Ver cuando el recaudo se puede cambiar.
 *
 * El ingreso no se escoge: es el que la entidad fijó para los recaudos por
 * clasificar.
 *
 * @var string $textoGuardar  el botón del resumen
 */
$enlaceParametros = $data['parametriza']
    ? static fn (string $ingreso, string $texto): string => '<a class="btn btn-white btn-sm" :href="urlParametros('.$ingreso.')" target="_blank" rel="noopener" title="Abre los parámetros del ingreso en otra pestaña, sin perder lo que lleva aquí">'.$texto.'</a>'
    : static fn (string $ingreso, string $texto): string => '';
?>
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos del recaudo</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>De dónde llegó el dinero</p>
                    <div class="panel-formulario__rejilla">
                        <selector-tercero class="selector-catalogo--ancho" etiqueta="Contribuyente" quitable :documento="objTercero?.document" :nombre="objTercero?.name" :url="urlTerceros" @elegir="objTercero = $event" @quitar="objTercero = null"></selector-tercero>
                        <div class="selector-catalogo selector-catalogo--doble" :class="{ 'selector-catalogo--elegido': objCuenta }" role="button" tabindex="0" @click="abrirCuentas()" @keyup.enter="abrirCuentas()">
                            <span class="selector-catalogo__etiqueta">Cuenta bancaria<span class="text-danger">*</span></span>
                            <span v-if="objCuenta" class="selector-catalogo__valor" :title="textoCuenta(objCuenta)"><strong>{{ objCuenta.number }}</strong>{{ objCuenta.account_name }} · {{ objCuenta.account }}</span>
                            <span v-else class="selector-catalogo__vacio">Clic para buscar la cuenta en que entró</span>
                        </div>
                        <label class="selector-catalogo" :class="{ 'selector-catalogo--elegido': strFecha }" for="fecha" @click="$refs.fecha.showPicker?.()">
                            <span class="selector-catalogo__etiqueta">Fecha<span class="text-danger">*</span></span>
                            <input type="date" id="fecha" ref="fecha" class="selector-catalogo__campo" v-model="strFecha">
                        </label>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="concepto">Concepto</label>
                            <textarea id="concepto" class="formulario-textarea" rows="2" maxlength="<?= \Modules\Tesoreria\RecaudoPorClasificar\Recaudo::CONCEPT_LENGTH ?>" placeholder="Lo que dice el extracto" v-model="strConcepto"></textarea>
                        </div>
                    </div>

                    <p class="panel-formulario__paso"><span>2</span>Ingresos que quedan por clasificar</p>
                    <dl v-if="objIngreso" class="datos-rubro datos-rubro--fondo">
                        <div class="datos-rubro__completo"><dt>Ingreso</dt><dd><strong>{{ objIngreso.code }}</strong> {{ objIngreso.name }} <?= $enlaceParametros('objIngreso.code', 'Modificar parámetros') ?></dd></div>
                        <div class="datos-rubro__completo"><dt>Rubro presupuestal</dt><dd><template v-if="objIngreso.rubros.length"><div v-for="rubro in objIngreso.rubros" :key="rubro.rubro">{{ codigoRubro(rubro.rubro) }}<div class="celda-secundaria">{{ rubro.rubro_name }}</div></div><div class="celda-secundaria">Lo tiene parametrizado, pero este recaudo no lo afecta.</div></template><template v-else>Ninguno: no afecta el presupuesto</template></dd></div>
                        <div class="datos-rubro__completo"><dt>Causación contable</dt><dd>Siempre: las cuentas son las de la parametrización del ingreso</dd></div>
                    </dl>
                    <p v-else-if="isCatalogoCargado" class="nota-ayuda nota-ayuda--alerta" role="alert">La entidad no tiene definido el ingreso de los recaudos por clasificar (dominio INGRESOS_IDENTIFICAR). Pida al administrador que lo configure.</p>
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
                            <input type="text" id="valor" ref="valor" class="text-right" inputmode="decimal" placeholder="0.00" autocomplete="off" :value="strValor" @input="strValor = enMiles($event)" @keyup.enter="agregarIngreso()">
                        </div>
                        <div class="form-control campo-accion">
                            <button type="button" class="btn btn-primary" :disabled="!objIngreso" @click="agregarIngreso()">Agregar ingreso</button>
                        </div>
                    </div>
                </section>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div><dt>Total</dt><dd>${{ $formatNumber(total) }}</dd></div>
                        <div><dt>Vigencia</dt><dd>{{ objDocumento?.fiscal_year || strVigencia || '—' }}</dd></div>
                        <div v-if="arrIngresos.length && strLetras" class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                    </dl>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <p v-if="strErrorRevision" class="nota-ayuda nota-ayuda--alerta" role="alert">{{ strErrorRevision }}</p>
                    <p v-if="strAvisoVacios" class="nota-ayuda">{{ strAvisoVacios }}</p>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading || isRevisando || !hayCambios" @click="save()"><?= $textoGuardar ?></button>
                </section>
            </div>

            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Ingresos <span class="panel-formulario__contador">{{ arrIngresos.length }}</span></h2>
                </header>
                <p class="nota-ayuda">{{ strAvisoEjecucion }}</p>
                <p v-if="!arrIngresos.length" class="panel-formulario__vacio">Agregue el valor que entró en el paso 2.</p>
                <div v-else class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Ingreso</th>
                                <th>Rubro presupuestal</th>
                                <th style="width: 1%">Valor</th>
                                <th style="width: 1%"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(linea, index) in arrIngresos" :key="index">
                                <td>{{ linea.code }}<div class="celda-secundaria">{{ linea.name }}</div></td>
                                <td><span class="celda-secundaria">No afecta el presupuesto</span></td>
                                <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                <td class="text-center"><button type="button" class="btn btn-sm btn-danger" :aria-label="'Quitar el ingreso de $' + $formatNumber(linea.value)" title="Quitar el ingreso" @click="arrIngresos.splice(index, 1)">X</button></td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="2" class="text-right">Total:</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(total) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>

            <section v-if="isVistaPrevia" class="panel-formulario">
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
