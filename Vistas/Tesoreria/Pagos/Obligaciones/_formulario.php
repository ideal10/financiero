<?php
/**
 * La obligación en cuatro pasos (compromiso, valor, retenciones y revisar): el
 * indicador arriba, un solo paso a la vista y abajo los totales con los botones.
 * Lo usan Crear y Ver cuando se puede cambiar.
 *
 * @var array<string, mixed> $data  retenciones: las que se pueden agregar
 * @var string $textoGuardar  el botón del último paso
 * @var bool $conGuardado  si hay un comprobante guardado que mostrar mientras no haya cambios
 */
use Modules\Tesoreria\Obligacion\NuevaObligacion;

?>
    <input type="hidden" ref="retenciones" value="<?= htmlspecialchars((string) json_encode($data['retenciones'], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>">
    <nav aria-label="Pasos de la obligación">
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
                <header class="panel-formulario__encabezado"><h2>¿Qué compromiso va a obligar?</h2></header>
                <div class="panel-formulario__rejilla">
                    <elegir-fecha v-model="strFecha" :abierto="isPeriodoAbierto" :revisada="strFechaRevisada" :revisando="isRevisando"></elegir-fecha>
                    <div class="selector-catalogo campo-ancho" :class="{ 'selector-catalogo--elegido': objRp, 'selector-catalogo--bloqueado': objDocumento }" role="button" tabindex="0" :aria-disabled="objDocumento !== null" @click="abrirRps()" @keyup.enter="abrirRps()">
                        <span class="selector-catalogo__etiqueta">Registro presupuestal (RP)<span class="text-danger">*</span></span>
                        <span v-if="objRp" class="selector-catalogo__valor" :title="objRp.description"><strong>RP {{ objRp.number }}</strong>{{ objRp.description }}</span>
                        <span v-else class="selector-catalogo__vacio">Clic para buscar un RP con saldo</span>
                    </div>
                </div>
                <dl v-if="objRp" class="datos-rubro">
                    <div><dt>Fecha del RP</dt><dd>{{ fechaCorta(objRp.date) }}</dd></div>
                    <div><dt>CDP</dt><dd>{{ objRp.cdp }}</dd></div>
                    <div v-if="objRp.contract"><dt>Contrato</dt><dd>{{ objRp.contract }}</dd></div>
                    <div><dt>Valor del RP</dt><dd>${{ $formatNumber(objRp.value) }}</dd></div>
                    <div><dt>Saldo por obligar</dt><dd>${{ $formatNumber(objRp.balance) }}</dd></div>
                </dl>
            </section>
            <section v-if="objRp" class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>¿A quién y por qué concepto?</h2></header>
                <div class="panel-formulario__rejilla">
                    <selector-tercero class="campo-ancho" requerido :documento="strTercero" :nombre="strNombreTercero" :url="urlTerceros" @elegir="elegirTercero"></selector-tercero>
                    <div class="form-control campo-ancho">
                        <label class="form-label d-flex" for="concepto"><span>Concepto<span class="text-danger">*</span></span>
                            <span class="formulario-contador">{{ strConcepto.length }} / <?= NuevaObligacion::CONCEPT_LENGTH ?></span>
                        </label>
                        <textarea id="concepto" class="formulario-textarea" rows="3" maxlength="<?= NuevaObligacion::CONCEPT_LENGTH ?>" v-model="strConcepto"></textarea>
                    </div>
                    <div class="form-control">
                        <span class="form-label">¿Es un anticipo?</span>
                        <div class="segmentado" role="radiogroup" aria-label="¿Es un anticipo?">
                            <button v-for="[valor, nombre] in [[false, 'No'], [true, 'Sí']]" :key="nombre" type="button" role="radio" :aria-checked="isAnticipo === valor" :class="{ 'segmentado--activo': isAnticipo === valor }" @click="isAnticipo = valor">{{ nombre }}</button>
                        </div>
                    </div>
                    <div class="form-control">
                        <span class="form-label" title="Los viáticos y gastos de viaje que el tercero debe legalizar">¿Es una comisión?</span>
                        <div class="segmentado" role="radiogroup" aria-label="¿Es una comisión?">
                            <button v-for="[valor, nombre] in [[false, 'No'], [true, 'Sí']]" :key="nombre" type="button" role="radio" :aria-checked="isComision === valor" :class="{ 'segmentado--activo': isComision === valor }" @click="isComision = valor">{{ nombre }}</button>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <div v-show="intPaso === 2" class="pantalla-paneles paso-formulario">
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>¿Cuánto va a obligar de cada rubro? <span class="panel-formulario__contador">{{ arrRubros.length }}</span></h2>
                    <span v-if="arrRubros.length" class="d-flex gap-1">
                        <button type="button" class="btn btn-sm btn-primary" title="Pone en cada rubro todo su saldo" @click="obligarSaldo()">Obligar todo el saldo</button>
                        <button type="button" class="btn btn-sm btn-white" title="Deja todos los rubros sin valor" @click="vaciarRubros()">Dejar en cero</button>
                    </span>
                </header>
                <div class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Rubro</th>
                                <th v-if="hayCuentasPorRevisar" style="width: 18rem">Cuentas contables</th>
                                <th style="width: 1%">Saldo por obligar</th>
                                <th style="width: 12rem">Valor a obligar</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="rubro in arrRubros" :key="rubro.line">
                                <td>{{ rubro.rubro }}<div class="celda-secundaria">{{ rubro.rubro_name || rubro.account_name }}</div><div class="celda-secundaria">{{ conNombre(rubro.section, rubro.section_name) }} · {{ rubro.validity_name }} · {{ rubro.medium }}</div></td>
                                <td v-if="hayCuentasPorRevisar">
                                    <span v-if="!rubro.accounts.length" class="text-danger">Sin cuentas en el destino de compra</span>
                                    <template v-else-if="rubro.accounts.length === 1">Débito {{ rubro.accounts[0].debit }}<div class="celda-secundaria">Crédito {{ rubro.accounts[0].credit }}</div></template>
                                    <div v-else class="form-control">
                                        <select v-model="rubro.par" :aria-label="'Cuentas del rubro ' + rubro.account">
                                            <option value="">Seleccione</option>
                                            <option v-for="par in rubro.accounts" :key="par.debit + '|' + par.credit" :value="par.debit + '|' + par.credit">Débito {{ par.debit }} · Crédito {{ par.credit }}</option>
                                        </select>
                                    </div>
                                    <div v-if="!rubro.posted" class="celda-secundaria">No se contabiliza: así quedó en el destino de compra</div>
                                </td>
                                <td class="text-right text-nowrap">${{ $formatNumber(rubro.balance) }}</td>
                                <td>
                                    <div class="form-control">
                                        <input type="text" class="text-right" inputmode="decimal" placeholder="0.00" autocomplete="off" :aria-label="'Valor a obligar del rubro ' + rubro.account" :aria-invalid="excedeSaldo(rubro)" :value="rubro.valor" @input="rubro.valor = enMiles($event)">
                                    </div>
                                    <div v-if="excedeSaldo(rubro)" class="text-danger text-right">Supera el saldo</div>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td :colspan="hayCuentasPorRevisar ? 2 : 1" class="text-right">Total:</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(suma(arrRubros, 'balance')) }}</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(total) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </section>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado"><h2>IVA</h2></header>
                <div class="panel-formulario__rejilla">
                    <div class="form-control">
                        <label class="form-label" for="iva">IVA incluido<span class="text-danger">*</span></label>
                        <input type="text" id="iva" class="text-right" inputmode="decimal" placeholder="Escriba 0 si no lleva" autocomplete="off" :aria-invalid="objRp !== null && !isIvaEscrito" aria-describedby="avisoIva" :value="strIva" @input="strIva = enMiles($event)">
                        <span v-if="objRp && !isIvaEscrito" id="avisoIva" class="text-danger">Escriba el IVA, o 0 si no lleva</span>
                    </div>
                    <div v-if="numIva > 0" class="form-control">
                        <span class="form-label">¿El IVA es descontable?</span>
                        <div class="segmentado" role="radiogroup" aria-label="¿El IVA es descontable?">
                            <button v-for="[valor, nombre] in [[false, 'No'], [true, 'Sí']]" :key="nombre" type="button" role="radio" :aria-checked="isIvaDescontable === valor" :class="{ 'segmentado--activo': isIvaDescontable === valor }" @click="isIvaDescontable = valor">{{ nombre }}</button>
                        </div>
                    </div>
                    <div v-if="numIva > 0 && isIvaDescontable" class="selector-catalogo campo-ancho" :class="{ 'selector-catalogo--elegido': objCuentaIva }" role="button" tabindex="0" @click="abrirCuentas()" @keyup.enter="abrirCuentas()">
                        <span class="selector-catalogo__etiqueta">Cuenta del IVA descontable<span class="text-danger">*</span></span>
                        <span v-if="objCuentaIva" class="selector-catalogo__valor"><strong>{{ objCuentaIva.account }}</strong>{{ objCuentaIva.name }}</span>
                        <span v-else class="selector-catalogo__vacio">Clic para buscar la cuenta</span>
                    </div>
                </div>
            </section>
            <section class="panel-formulario" :class="{ 'panel-formulario--plegado': !isOtrosVisible }">
                <template v-if="isOtrosVisible">
                    <header class="panel-formulario__encabezado"><h2>Otros valores que suman a la base de las retenciones</h2></header>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control">
                            <label class="form-label" for="pagoAnterior" title="Lo que se pagó en otra vigencia y también es base de las retenciones de esta obligación">Pago de vigencia anterior</label>
                            <input type="text" id="pagoAnterior" class="text-right" inputmode="decimal" placeholder="0.00" autocomplete="off" :value="strPagoAnterior" @input="strPagoAnterior = enMiles($event)">
                        </div>
                    </div>
                    <template v-if="arrPagos.length">
                        <p class="panel-formulario__paso panel-formulario__paso--simple">Obligaciones anteriores del RP: marque las que esta amortiza</p>
                        <div class="overflow-auto">
                            <table class="table fw-normal">
                                <thead>
                                    <tr class="text-center">
                                        <th style="width: 1%">Amortizar</th>
                                        <th style="width: 1%">Obligación</th>
                                        <th style="width: 1%">Fecha</th>
                                        <th>Tercero</th>
                                        <th style="width: 1%">Valor</th>
                                        <th style="width: 1%">Por amortizar</th>
                                        <th style="width: 12rem">Valor que amortiza</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="pago in arrPagos" :key="pago.order">
                                        <td class="text-center"><input type="checkbox" :checked="pago.marcado" :disabled="!puedeAmortizar(pago)" :title="puedeAmortizar(pago) ? '' : 'Un anticipo solo amortiza otros anticipos'" :aria-label="'Amortizar la obligación ' + pago.order" @change="marcarPago(pago)"></td>
                                        <td class="text-center">{{ pago.order }}<div v-if="pago.is_advance" class="celda-secundaria">Anticipo</div></td>
                                        <td class="text-center text-nowrap">{{ fechaCorta(pago.date) }}</td>
                                        <td>{{ conNombre(pago.third_party, pago.third_party_name) }}</td>
                                        <td class="text-right text-nowrap">${{ $formatNumber(pago.value) }}</td>
                                        <td class="text-right text-nowrap">${{ $formatNumber(pago.available) }}</td>
                                        <td><div class="form-control"><input type="text" class="text-right" inputmode="decimal" autocomplete="off" :disabled="!pago.marcado" :aria-label="'Valor que se amortiza de la obligación ' + pago.order" :value="pago.valor" @input="pago.valor = enMiles($event)"></div></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </template>
                </template>
                <button v-if="!hayOtrosValores" type="button" class="panel-formulario__plegar" :aria-expanded="isOtrosVisible" @click="isOtrosAbierto = !isOtrosAbierto">
                    <span>{{ isOtrosVisible ? 'Ocultar' : '¿Tiene un pago de vigencia anterior o amortiza otra obligación?' }}</span>
                    <svg :class="{ 'panel-formulario__flecha--abierta': isOtrosVisible }" class="panel-formulario__flecha" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
            </section>
        </div>

        <div v-show="intPaso === 3" class="pantalla-paneles paso-formulario">
            <p v-if="strSinValor" class="nota-ayuda nota-ayuda--alerta" role="alert">{{ strSinValor }}</p>
            <section class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>Retenciones que se aplican <span class="panel-formulario__contador">{{ arrRetenciones.length }}</span></h2>
                    <button v-if="cambiosRetenciones.length" type="button" class="btn btn-sm btn-white" title="Deja solo las sugeridas, con lo calculado" @click="volverASugeridas()">Volver a las sugeridas</button>
                </header>
                <p class="m-0">
                    <template v-if="arrSugeridas.length">La radicación del destino de compra del RP {{ objRp?.number }} sugiere <strong>{{ arrSugeridas.length }}</strong>. Puede ajustarlas, quitarlas o agregar otras.</template>
                    <template v-else>La radicación del destino de compra del RP {{ objRp?.number }} no sugiere retenciones. Agréguelas si aplican.</template>
                    <strong v-if="cambiosRetenciones.length"> Frente a lo sugerido: {{ cambiosRetenciones.join(', ') }}.</strong>
                </p>
                <p v-if="!filasRetenciones.length" class="panel-formulario__vacio">La obligación no tiene retenciones.</p>
                <div v-else class="overflow-auto">
                    <table class="table fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Retención</th>
                                <th style="width: 1%">Origen</th>
                                <th style="width: 1%">%</th>
                                <th style="width: 12rem">Base</th>
                                <th style="width: 12rem">Valor</th>
                                <th style="width: 1%">Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="{ retencion, origen, clase, aplicada } in filasRetenciones" :key="retencion.id">
                                <td><component :is="aplicada ? 'span' : 'del'">{{ conNombre(retencion.code, retencion.name) }}</component><div class="celda-secundaria">{{ aplicada ? textoRetencion(retencion) : 'La sugiere el destino de compra, pero no se va a descontar' }}</div></td>
                                <td class="text-center"><span class="badge text-nowrap" :class="clase">{{ origen }}</span></td>
                                <td class="text-center">{{ retencion.percentage }}</td>
                                <template v-if="aplicada">
                                    <td v-if="!seAjusta(retencion)" class="text-right text-nowrap">${{ mostrarCalculo(retencion, 'base') }}</td>
                                    <td v-else><div class="form-control"><input type="text" class="text-right" inputmode="decimal" autocomplete="off" :aria-label="'Base de ' + retencion.name" :value="retencion.base || mostrarCalculo(retencion, 'base')" @input="retencion.base = enMiles($event)"></div></td>
                                    <td v-if="!seAjusta(retencion)" class="text-right text-nowrap">${{ mostrarCalculo(retencion, 'value') }}</td>
                                    <td v-else><div class="form-control"><input type="text" class="text-right" inputmode="decimal" autocomplete="off" :aria-label="'Valor de ' + retencion.name" :value="retencion.valor || mostrarCalculo(retencion, 'value')" @input="retencion.valor = enMiles($event)"></div></td>
                                </template>
                                <td v-else colspan="2" class="text-center">—</td>
                                <td class="text-center text-nowrap">
                                    <template v-if="aplicada">
                                        <button v-if="!seAjusta(retencion)" type="button" class="btn btn-sm btn-white" title="Escribir la base o el valor a mano" @click="retencion.ajustar = true">Ajustar</button>
                                        <button v-else-if="retencion.percentage > 0 || retencion.base || retencion.valor" type="button" class="btn btn-sm btn-white" title="Volver a la base y al valor calculados" @click="calcularRetencion(retencion)">Calcular</button>
                                        <button type="button" class="btn btn-sm btn-danger" :aria-label="'Quitar ' + retencion.name" title="Quitar" @click="quitarRetencion(retencion)">X</button>
                                    </template>
                                    <button v-else type="button" class="btn btn-sm btn-primary" :aria-label="'Aplicar ' + retencion.name" title="Volver a aplicarla, como la sugiere el destino de compra" @click="aplicarRetencion(retencion.id)">Aplicar</button>
                                </td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="fw-bold">
                                <td colspan="4" class="text-right">Total retenido:</td>
                                <td class="text-right text-nowrap">${{ $formatNumber(objCalculo.retenido) }}</td>
                                <td></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <div class="formulario-fila">
                    <div class="form-control campo-xl">
                        <label class="form-label" for="retencion">Agregar otra retención que no está en el destino de compra</label>
                        <select id="retencion" v-model="strRetencion" @change="agregarRetencion()">
                            <option value="">Seleccione</option>
                            <option v-for="retencion in retencionesDisponibles" :key="retencion.id" :value="retencion.id">{{ retencion.code }} - {{ retencion.name }}{{ retencion.percentage ? ' (' + retencion.percentage + ' %)' : ' (valor fijo)' }}</option>
                        </select>
                    </div>
                </div>
            </section>
        </div>

        <div v-show="intPaso === 4" class="pantalla-paneles paso-formulario">
            <p v-for="aviso in avisos" :key="aviso" class="nota-ayuda nota-ayuda--alerta" role="alert">{{ aviso }}</p>
            <section v-if="objRp" class="panel-formulario">
                <header class="panel-formulario__encabezado">
                    <h2>{{ isVistaPrevia ? 'Lo que va a guardar' : 'Datos de la obligación' }}</h2>
                    <span v-if="isAnticipo || isComision" class="panel-formulario__contador">{{ [isAnticipo ? 'Anticipo' : '', isComision ? 'Comisión' : ''].filter((clase) => clase).join(' y ') }}</span>
                </header>
                <div class="neto-pagar" :class="{ 'resumen-modificacion--cargando': isRevisando }">
                    <div class="neto-pagar__valor">
                        <span class="neto-pagar__titulo">Neto a pagar</span>
                        <strong>${{ $formatNumber(objCalculo.neto) }}</strong>
                        <span v-if="objCalculo.neto > 0 && strLetras" class="neto-pagar__letras">{{ strLetras }}</span>
                    </div>
                    <dl class="neto-pagar__cuenta">
                        <div><dt>Valor de la obligación<span class="celda-secundaria">{{ numIva > 0 ? 'Incluye IVA de $' + $formatNumber(numIva) : 'Sin IVA' }}</span></dt><dd>${{ $formatNumber(total) }}</dd></div>
                        <div><dt>Menos retenciones ({{ arrRetenciones.length }})<span class="celda-secundaria">Sobre una base de ${{ $formatNumber(objCalculo.base) }}</span><span v-if="cambiosRetenciones.length" class="celda-secundaria">Frente a lo sugerido: {{ cambiosRetenciones.join(', ') }}</span></dt><dd>−${{ $formatNumber(objCalculo.retenido) }}</dd></div>
                    </dl>
                </div>
                <dl class="datos-rubro">
                    <div><dt>Fecha</dt><dd>{{ fechaCorta(strFecha) }}</dd></div>
                    <div><dt>RP</dt><dd>{{ objRp.number }}</dd></div>
                    <div><dt>CDP</dt><dd>{{ objRp.cdp }}</dd></div>
                    <div v-if="objRp.contract"><dt>Contrato</dt><dd>{{ objRp.contract }}</dd></div>
                </dl>
                <dl class="datos-rubro">
                    <div class="datos-rubro__completo"><dt>Se le paga a</dt><dd><strong>{{ strNombreTercero || strTercero }}</strong> · {{ strTercero }}</dd></div>
                    <div class="datos-rubro__completo"><dt>Concepto</dt><dd>{{ strConcepto }}</dd></div>
                </dl>
            </section>
<?php
require dirname(__DIR__, 2).'/Recaudos/RecaudoIngresosInternos/_comprobante_previo.php';
if ($conGuardado) {
    ?>
            <template v-if="!isVistaPrevia">
<?php require dirname(__DIR__, 2).'/_documento/contabilidad.php'; ?>
            </template>
<?php } ?>
        </div>
    </div>
    <section class="panel-formulario pie-pasos" aria-label="Totales y botones">
        <dl v-if="objRp" class="datos-rubro">
            <div><dt>Obligación</dt><dd>${{ $formatNumber(total) }}</dd></div>
            <div><dt>Retenciones</dt><dd>${{ $formatNumber(objCalculo.retenido) }}</dd></div>
            <div><dt>Neto a pagar</dt><dd class="fw-bold">${{ $formatNumber(objCalculo.neto) }}</dd></div>
            <div><dt>Le queda al RP</dt><dd :class="{ 'text-danger': saldoFinal < 0 }">${{ $formatNumber(saldoFinal) }}</dd></div>
        </dl>
        <div class="pie-pasos__botones">
            <span v-if="strFaltaPaso" class="text-danger" role="alert">{{ strFaltaPaso }}</span>
            <button v-if="intPaso > 1" type="button" class="btn btn-white" @click="irPaso(intPaso - 1)">Atrás</button>
            <button v-if="intPaso < pasos.length" type="button" class="btn btn-primary" @click="irPaso(intPaso + 1)">Siguiente: {{ pasos[intPaso].nombre.toLowerCase() }}</button>
            <button v-else type="button" class="btn btn-primary" :disabled="isLoading || isRevisando || !hayCambios" @click="save()"><?= $textoGuardar ?></button>
        </div>
    </section>
