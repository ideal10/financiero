<?php
/**
 * Los pasos, el resumen, los ingresos y el comprobante que quedaría: lo usan
 * Crear y Ver cuando la liquidación se puede cambiar.
 *
 * @var string $textoGuardar  el botón del resumen
 */
?>
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos de la liquidación</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>A quién y por qué se liquida</p>
                    <div class="panel-formulario__rejilla">
                        <selector-tercero class="selector-catalogo--ancho" requerido :documento="objTercero?.document" :nombre="objTercero?.name" :url="urlTerceros" @elegir="objTercero = $event"></selector-tercero>
                        <div class="form-control">
                            <label class="form-label" for="fecha">Fecha<span class="text-danger">*</span></label>
                            <input type="date" id="fecha" v-model="strFecha">
                        </div>
                        <div class="form-control">
                            <span class="form-label">Causación contable<span class="text-danger">*</span></span>
                            <div class="segmentado" role="radiogroup" aria-label="Causación contable">
                                <button v-for="(nombre, codigo) in { 1: 'Sí', 2: 'No' }" :key="codigo" type="button" role="radio" :aria-checked="strCausacion == codigo" :class="{ 'segmentado--activo': strCausacion == codigo }" @click="elegirCausacion(String(codigo))">{{ nombre }}</button>
                            </div>
                        </div>
                        <div class="form-control">
                            <span class="form-label">Medio de pago<span class="text-danger">*</span></span>
                            <div class="segmentado" role="radiogroup" aria-label="Medio de pago">
                                <button v-for="(nombre, codigo) in { CSF: 'Con situación de fondos', SSF: 'Sin situación de fondos' }" :key="codigo" type="button" role="radio" :title="nombre" :aria-checked="strMedioPago === codigo" :class="{ 'segmentado--activo': strMedioPago === codigo }" @click="strMedioPago = codigo">{{ codigo }}</button>
                            </div>
                        </div>
                        <p v-if="strErrorFecha" class="nota-ayuda nota-ayuda--alerta campo-ancho" role="alert">{{ strErrorFecha }}</p>
                        <p v-if="strAvisoCausacion" class="nota-ayuda nota-ayuda--alerta campo-ancho" role="alert">
                            {{ strAvisoCausacion }}
                            <button v-if="strCausacion !== causacionParametrizada" type="button" class="btn btn-sm btn-primary" @click="elegirCausacion(causacionParametrizada)">Usar lo parametrizado: {{ causacionParametrizada === '1' ? 'Sí' : 'No' }}</button>
                        </p>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="concepto">Concepto<span class="text-danger">*</span></label>
                            <textarea id="concepto" class="formulario-textarea" rows="2" :maxlength="strCausacion === '1' ? <?= $data['concepto_maximo']['con'] ?> : <?= $data['concepto_maximo']['sin'] ?>" v-model="strConcepto"></textarea>
                        </div>
                    </div>

                    <p class="panel-formulario__paso"><span>2</span>Ingresos que se liquidan</p>
                    <div class="panel-formulario__rejilla">
                        <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objIngreso }" role="button" tabindex="0" @click="abrirModal('ingresos')" @keyup.enter="abrirModal('ingresos')">
                            <span class="selector-catalogo__etiqueta">Ingreso<span class="text-danger">*</span></span>
                            <span v-if="objIngreso" class="selector-catalogo__valor"><strong>{{ objIngreso.code }}</strong>{{ objIngreso.name }}{{ isCompuesto ? ' · compuesto' : '' }} · {{ objIngreso.accounted ? 'con' : 'sin' }} causación</span>
                            <span v-else class="selector-catalogo__vacio">Clic para buscar el ingreso</span>
                        </div>
                    </div>
                    <div class="formulario-fila">
                        <div class="form-control campo-lg">
                            <label class="form-label" for="seccion">Sección presupuestal<span class="text-danger">*</span></label>
                            <select id="seccion" v-model="strSeccion">
                                <option value="">Seleccione</option>
                                <option v-for="seccion in arrSecciones" :key="seccion.code" :value="seccion.code">{{ seccion.code }} - {{ seccion.name }}</option>
                            </select>
                        </div>
                        <div class="form-control campo-lg">
                            <label class="form-label" for="fuente">Fuente<span v-if="fuentesIngreso.length" class="text-danger">*</span></label>
                            <select id="fuente" v-model="strFuente" :disabled="!fuentesIngreso.length">
                                <option value="">{{ textoFuente }}</option>
                                <option v-for="fuente in fuentesIngreso" :key="fuente.code" :value="fuente.code">{{ fuente.code }} - {{ fuente.name }}</option>
                            </select>
                        </div>
                        <div class="form-control campo-md">
                            <label class="form-label" for="valor">Valor<span class="text-danger">*</span></label>
                            <input type="text" id="valor" ref="valor" class="text-right" inputmode="decimal" placeholder="0.00" autocomplete="off" :value="strValor" @input="strValor = enMiles($event)" @keyup.enter="agregarIngreso()">
                        </div>
                        <div class="form-control campo-accion">
                            <button type="button" class="btn btn-primary" @click="agregarIngreso()">Agregar ingreso</button>
                        </div>
                    </div>
<?php if ($data['parametriza']) { ?>
                    <p v-if="objIngreso" class="nota-ayuda">¿La causación, el rubro o las cuentas de este ingreso no son los correctos? Puede modificar sus parámetros en otra pestaña: al volver aquí se detecta el cambio y lo actualiza sin perder lo que lleva. <?= $enlaceParametros('objIngreso.code', 'Modificar parámetros del ingreso {{ objIngreso.code }}') ?></p>
<?php } ?>
                    <p v-if="isCompuesto && objIngreso.sources.length > 1" class="nota-ayuda">El valor se reparte en {{ objIngreso.sources.length }} líneas, con el porcentaje, la fuente y la sección que tiene cada una en la parametrización del ingreso.</p>
                </section>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div><dt>Total</dt><dd>${{ $formatNumber(total) }}</dd></div>
                        <div><dt>Vigencia</dt><dd>{{ strFecha.split('-')[0] || '—' }}</dd></div>
                        <div v-if="arrIngresos.length && strLetras" class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                    </dl>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <p v-if="strErrorRevision && arrIngresos.length" class="nota-ayuda nota-ayuda--alerta">{{ strErrorRevision }}</p>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading || isRevisando || !hayCambios" @click="save()"><?= $textoGuardar ?></button>
                </section>
            </div>

            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Ingresos <span class="panel-formulario__contador">{{ arrIngresos.length }}</span></h2>
                </header>
                <p v-if="strAvisoEjecucion" class="nota-ayuda">{{ strAvisoEjecucion }}</p>
                <p v-if="!arrIngresos.length" class="panel-formulario__vacio">Agregue los ingresos en el paso 2.</p>
                <div v-else class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Ingreso</th>
                                <th>Sección presupuestal</th>
                                <th>Rubro presupuestal</th>
                                <th style="width: 1%">Valor</th>
                                <th style="width: 1%"></th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(linea, index) in arrIngresos" :key="index">
                                <td>{{ linea.income }}<div class="celda-secundaria">{{ linea.income_name }}</div><?php if ($data['parametriza']) { ?><?= $enlaceParametros('linea.income', 'Modificar parámetros') ?><?php } ?></td>
                                <td>{{ linea.section }}<div class="celda-secundaria">{{ linea.section_name }}</div></td>
                                <td><template v-if="linea.rubro"><span class="text-nowrap">{{ codigoRubro(linea.rubro, linea.section, strMedioPago) }}</span><div class="celda-secundaria">{{ linea.rubro_name }}</div></template><span v-else class="celda-secundaria">No afecta el presupuesto</span></td>
                                <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                <td class="text-center"><button type="button" class="btn btn-sm btn-danger" :aria-label="'Quitar ' + linea.income_name" title="Quitar el ingreso" @click="arrIngresos.splice(index, 1)">X</button></td>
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

            <section v-if="isVistaPrevia" class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Comprobante contable que quedará</h2>
                    <span v-if="strCausacion === '1' && arrIngresos.length && !isRevisando" class="badge" :class="strErrorRevision ? 'badge-danger' : 'badge-success'">{{ strErrorRevision ? 'Por revisar' : arrComprobante.length ? 'Cuadrado' : 'No aplica' }}</span>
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
