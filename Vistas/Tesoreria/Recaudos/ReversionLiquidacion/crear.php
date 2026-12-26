<?php
/**
 * Reversión de liquidación > Crear (ingresos internos, otros tributos y
 * recaudo transferencia), en pasos y con el resumen de lo que falta. Datos y
 * métodos: assets/js/Tesoreria/Recaudos/reversion_liquidacion.js.
 *
 * @var array<string, mixed> $data  liquidacion: su nombre; url_liquidacion: su Ver, sin el número; tipo_comprobante: el de la reversión
 */
use Modules\Tesoreria\ReversionLiquidacion\NuevaReversion;

headerAdmin(['seccion' => 'Tesorería › Recaudo'] + $data);
require __DIR__.'/_rutas.php';
require __DIR__.'/_modales.php';
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Elija la liquidación de <?= htmlspecialchars($data['liquidacion'], ENT_QUOTES, 'UTF-8') ?> pendiente de recaudo que se va a dejar sin efecto. Se reversa completa. Los campos con (*) son obligatorios.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos de la reversión</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>Liquidación</p>
                    <div class="panel-formulario__rejilla">
                        <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objLiquidacion }" role="button" tabindex="0" @click="abrirModal()" @keyup.enter="abrirModal()">
                            <span class="selector-catalogo__etiqueta">Liquidación que se reversa<span class="text-danger">*</span></span>
                            <span v-if="objLiquidacion" class="selector-catalogo__valor"><strong>{{ objLiquidacion.number }}</strong>{{ objLiquidacion.concept }}</span>
                            <span v-else class="selector-catalogo__vacio">Clic para buscar la liquidación</span>
                        </div>
                    </div>

                    <p class="panel-formulario__paso"><span>2</span>Reversión</p>
                    <div class="panel-formulario__rejilla">
                        <elegir-fecha v-model="strFecha" etiqueta="Fecha de la reversión" :minima="objLiquidacion?.date" :abierto="isPeriodoAbierto" :revisada="strFechaRevisada" :revisando="isRevisando"></elegir-fecha>
                        <p v-if="isFechaAnterior" class="nota-ayuda nota-ayuda--alerta campo-ancho" role="alert">La fecha no puede ser anterior a la de la liquidación ({{ fechaCorta(objLiquidacion.date) }}).</p>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="concepto">Motivo de la reversión<span class="text-danger">*</span></label>
                            <textarea id="concepto" class="formulario-textarea" rows="2" maxlength="<?= NuevaReversion::MAX_CONCEPT ?>" placeholder="Por qué se reversa; queda como concepto del comprobante" v-model="strConcepto"></textarea>
                        </div>
                    </div>
                </section>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado">
                        <h2>Resumen</h2>
                        <a v-if="objLiquidacion" class="btn btn-primary btn-sm" :href="'<?= htmlspecialchars($data['url_liquidacion'], ENT_QUOTES, 'UTF-8') ?>' + objLiquidacion.number" target="_blank" rel="noopener">Ver liquidación</a>
                    </header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div class="datos-rubro__completo"><dt>Tercero</dt><dd>{{ objLiquidacion ? conNombre(objLiquidacion.third_party, objLiquidacion.third_party_name) : '—' }}</dd></div>
                        <div><dt>Fecha de la liquidación</dt><dd>{{ objLiquidacion ? fechaCorta(objLiquidacion.date) : '—' }}</dd></div>
                        <div><dt>Valor que se reversa</dt><dd>${{ $formatNumber(objLiquidacion ? objLiquidacion.value : 0) }}</dd></div>
                        <div><dt>Comprobante</dt><dd>{{ objLiquidacion ? '<?= (int) $data['tipo_comprobante'] ?> - ' + objLiquidacion.number : '—' }}</dd></div>
                        <div v-if="objLiquidacion" class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                    </dl>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading" @click="save()">Reversar liquidación</button>
                </section>
            </div>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Detalle de la liquidación <span class="panel-formulario__contador">{{ objLiquidacion ? objLiquidacion.lines.length : 0 }}</span></h2>
                </header>
                <p v-if="!objLiquidacion || !objLiquidacion.lines.length" class="panel-formulario__vacio">{{ objLiquidacion ? 'La liquidación no tiene detalle.' : 'Elija la liquidación en el paso 1.' }}</p>
                <div v-else class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th style="width: 1%">Código</th>
                                <th>Ingreso</th>
                                <th style="width: 1%">Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(linea, index) in objLiquidacion.lines" :key="index">
                                <td class="text-center">{{ linea.code }}</td>
                                <td>{{ linea.name }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="2" class="text-right">Total:</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(suma(objLiquidacion.lines, 'value')) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Asiento contable que quedará</h2>
                    <span v-if="arrComprobante.length && !isRevisando" class="badge" :class="isCuadrado ? 'badge-success' : 'badge-danger'">{{ isCuadrado ? 'Cuadrado' : 'Descuadrado' }}</span>
                </header>
                <p v-if="arrComprobante.length && strCuentaDeficit" class="nota-ayuda nota-ayuda--alerta">La liquidación es de {{ objLiquidacion.date.slice(0, 4) }}, un año ya cerrado: el ingreso se carga a la cuenta déficit {{ strCuentaDeficit }}.</p>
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
