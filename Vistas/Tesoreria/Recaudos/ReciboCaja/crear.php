<?php
/**
 * Recibo de caja > Crear, en pasos, con el resumen de lo que falta, los rubros
 * que afecta y el comprobante que quedaría. Datos y métodos:
 * assets/js/Tesoreria/Recaudos/recibo_caja_crear.js.
 *
 * @var array<string, mixed> $data  puede_guardar, entre otros
 */
use Modules\Tesoreria\ReciboCaja\ConceptoRecibo;

headerAdmin(['seccion' => 'Tesorería › Recaudo'] + $data);
require __DIR__.'/_modal_liquidaciones.php';
require dirname(__DIR__, 2).'/_documento/modal_cuentas.php';
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Elija qué se recauda, su liquidación y dónde entró el dinero. Abajo ve los rubros y el comprobante antes de guardar. Los campos con (*) son obligatorios.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="page-scroll-body">
        <div class="pantalla-paneles">
            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado"><h2>Datos del recibo</h2></header>
                    <p class="panel-formulario__paso"><span>1</span>Qué se recauda</p>
                    <div class="opciones-tarjeta" role="radiogroup" aria-label="Tipo de recaudo">
                        <button v-for="(tipo, codigo) in tipos" :key="codigo" type="button" role="radio" class="opciones-tarjeta__opcion"
                            :class="{ 'opciones-tarjeta__opcion--activa': strTipo === codigo }" :aria-checked="strTipo === codigo" @click="elegirTipo(codigo)">
                            <strong>{{ tipo.nombre }}</strong>
                            <span>{{ tipo.detalle }}</span>
                        </button>
                    </div>
                    <div class="formulario-fila">
                        <div class="form-control campo-md">
                            <label class="form-label" for="liquidacion">Número de liquidación<span class="text-danger">*</span></label>
                            <input type="text" id="liquidacion" ref="liquidacion" inputmode="numeric" autocomplete="off" :placeholder="strTipo ? 'Escríbalo y pulse Enter' : 'Elija qué se recauda'" :disabled="!strTipo" v-model.lazy.trim="strLiquidacion">
                        </div>
                        <div class="form-control campo-accion">
                            <button type="button" class="btn btn-primary" :disabled="!strTipo" @click="abrirLiquidaciones()">Buscar pendientes</button>
                        </div>
                    </div>
                    <p v-if="strErrorLiquidacion" class="nota-ayuda nota-ayuda--alerta" role="alert">{{ strErrorLiquidacion }} <button v-if="strTipo === '1'" type="button" class="btn btn-white btn-sm" :disabled="isRevisando" @click="revisar()">Volver a consultar</button></p>
                    <div v-if="objLiquidacion" class="datos-rubro--fondo">
                        <dl class="datos-rubro">
                            <div><dt>Liquidación</dt><dd><a :href="urlLiquidacion" target="_blank" rel="noopener" title="Abrir la liquidación en otra pestaña">{{ objLiquidacion.number }}</a></dd></div>
                            <div><dt>Valor de la liquidación</dt><dd>${{ $formatNumber(objLiquidacion.value) }}</dd></div>
                            <div v-if="strTipo === '2'"><dt>Cuota que se paga</dt><dd>{{ objLiquidacion.installment }} de {{ objLiquidacion.installments }}</dd></div>
                        </dl>
                        <dl v-if="isOtroContribuyente" class="datos-rubro mt-2">
                            <div class="datos-rubro__completo"><dt>Contribuyente de la liquidación</dt><dd>{{ conNombre(objLiquidacion.third_party, objLiquidacion.third_party_name) }}</dd></div>
                        </dl>
                    </div>
                    <template v-if="objLiquidacion">
                        <div class="panel-formulario__rejilla">
                            <selector-tercero class="selector-catalogo--ancho" etiqueta="Contribuyente" :documento="objContribuyente.document" :nombre="objContribuyente.name" :url="urlTerceros" @elegir="objOtroContribuyente = $event"></selector-tercero>
                        </div>
                        <p v-if="isOtroContribuyente" class="nota-ayuda">El recibo y su comprobante quedan a nombre de este tercero; la liquidación no cambia. <button type="button" class="btn btn-white btn-sm" @click="objOtroContribuyente = null">Usar el de la liquidación</button></p>
                    </template>

                    <p class="panel-formulario__paso"><span>2</span>Dónde y cuándo entró el dinero</p>
                    <div class="opciones-tarjeta" role="radiogroup" aria-label="Dónde entró el dinero">
                        <button v-for="(modo, codigo) in modos" :key="codigo" type="button" role="radio" class="opciones-tarjeta__opcion"
                            :class="{ 'opciones-tarjeta__opcion--activa': strModo === codigo }" :aria-checked="strModo === codigo" @click="elegirModo(codigo)">
                            <strong>{{ modo.nombre }}</strong>
                            <span>{{ modo.detalle }}</span>
                        </button>
                    </div>
                    <div class="panel-formulario__rejilla">
                        <div v-if="strModo === 'banco'" class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objCuenta }" role="button" tabindex="0" @click="abrirCuentas()" @keyup.enter="abrirCuentas()">
                            <span class="selector-catalogo__etiqueta">Cuenta bancaria<span class="text-danger">*</span></span>
                            <span v-if="objCuenta" class="selector-catalogo__valor" :title="textoCuenta(objCuenta)"><strong>{{ objCuenta.number }}</strong>{{ objCuenta.account_name }} · {{ objCuenta.account }}</span>
                            <span v-else class="selector-catalogo__vacio">Clic para buscar la cuenta en que entró</span>
                        </div>
                        <div v-else-if="strModo === 'caja'" class="form-control campo-ancho">
                            <label class="form-label" for="caja">Caja<span class="text-danger">*</span></label>
                            <select id="caja" v-model="intCaja" :disabled="!arrCajas.length">
                                <option :value="null">Seleccione</option>
                                <option v-for="caja in arrCajas" :key="caja.id" :value="caja.id">{{ caja.name }} · {{ conNombre(caja.account, caja.account_name) }}</option>
                            </select>
                        </div>
                        <div v-else class="selector-catalogo selector-catalogo--ancho selector-catalogo--bloqueado">
                            <span class="selector-catalogo__etiqueta">Caja o cuenta bancaria<span class="text-danger">*</span></span>
                            <span class="selector-catalogo__vacio">Elija primero si entró por caja o por banco</span>
                        </div>
                        <elegir-fecha v-model="strFecha" :abierto="objLiquidacion ? isPeriodoAbierto : null" :revisada="strFechaRevisada" :revisando="isRevisando" :minima="objLiquidacion?.date"></elegir-fecha>
                        <template v-if="vigencias.length > 1">
                            <p class="nota-ayuda campo-doble">La fecha es de otro año: elija con qué vigencia se registra el recibo.</p>
                            <div class="form-control">
                                <span class="form-label">Vigencia<span class="text-danger">*</span></span>
                                <div class="segmentado" role="radiogroup" aria-label="Vigencia">
                                    <button v-for="anio in vigencias" :key="anio" type="button" role="radio" :aria-checked="strVigencia === anio" :class="{ 'segmentado--activo': strVigencia === anio }" @click="strVigenciaElegida = anio">{{ anio }}</button>
                                </div>
                            </div>
                        </template>
                    </div>
                    <p v-if="isFechaAnterior" class="nota-ayuda nota-ayuda--alerta" role="alert">La fecha del recibo no puede ser anterior a la de la liquidación ({{ fechaCorta(objLiquidacion.date) }}).</p>
<?php $reciboAviso = 'último recibo';
require __DIR__.'/_aviso_fecha.php'; ?>
                    <template v-if="objLiquidacion">
                        <div class="formulario-fila">
                            <div class="form-control campo-lg">
                                <span class="form-label">Cuánto pagó</span>
                                <div class="segmentado" role="radiogroup" aria-label="Cuánto pagó">
                                    <button v-for="(nombre, codigo) in pagos" :key="codigo" type="button" role="radio" :aria-checked="strPago === codigo" :class="{ 'segmentado--activo': strPago === codigo }" @click="elegirPago(codigo)">{{ nombre }}</button>
                                </div>
                            </div>
                            <div v-if="strPago" class="form-control campo-md">
                                <label class="form-label" for="recibido">Valor recibido<span class="text-danger">*</span></label>
                                <input type="text" id="recibido" ref="recibido" inputmode="decimal" autocomplete="off" class="text-right" placeholder="0.00" :value="strRecibido" @input="strRecibido = enMiles($event)">
                            </div>
                            <div v-if="strPago === 'mayor'" class="form-control campo-lg">
                                <span class="form-label">El mayor valor queda como<span class="text-danger">*</span></span>
                                <div class="segmentado" role="radiogroup" aria-label="Cómo queda el mayor valor">
                                    <button v-for="(nombre, codigo) in destinosMayor" :key="codigo" type="button" role="radio" :aria-checked="strDestinoMayor === codigo" :class="{ 'segmentado--activo': strDestinoMayor === codigo }" @click="strDestinoMayor = codigo">{{ nombre }}</button>
                                </div>
                            </div>
                        </div>
                        <p v-if="strPago" class="nota-ayuda" :class="{ 'nota-ayuda--alerta': strErrorPago }" :role="strErrorPago ? 'alert' : null">{{ strErrorPago || textoPago }}</p>
                    </template>
                    <template v-if="strModo === 'banco' && objCuenta && objLiquidacion">
                        <div v-if="arrOtrasCuentas.length" class="overflow-auto">
                            <table class="table fw-normal">
                                <thead>
                                    <tr class="text-center">
                                        <th>Cuenta bancaria</th>
                                        <th style="width: 30%">Valor que entró</th>
                                        <th style="width: 1%"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>{{ objCuenta.number }}<div class="celda-secundaria">{{ objCuenta.holder_name }} · {{ objCuenta.account_name }}</div></td>
                                        <td class="text-right text-nowrap" :class="{ 'text-danger': dblPrincipal <= 0 }" title="Lo recibido menos lo de las otras cuentas">${{ $formatNumber(dblPrincipal) }}</td>
                                        <td></td>
                                    </tr>
                                    <tr v-for="(cuenta, index) in arrOtrasCuentas" :key="cuenta.account">
                                        <td>{{ cuenta.number }}<div class="celda-secundaria">{{ cuenta.holder_name }} · {{ cuenta.account_name }}</div></td>
                                        <td><input type="text" inputmode="decimal" autocomplete="off" class="text-right" placeholder="0.00" :aria-label="'Valor que entró a la cuenta ' + cuenta.number" :value="cuenta.valor" @input="cuenta.valor = enMiles($event)"></td>
                                        <td><button type="button" class="btn btn-white btn-danger-hover btn-sm" :aria-label="'Quitar la cuenta ' + cuenta.number" @click="arrOtrasCuentas.splice(index, 1)">Quitar</button></td>
                                    </tr>
                                </tbody>
                                <tfoot>
                                    <tr class="fw-bold">
                                        <td class="text-right">Total recibido:</td>
                                        <td class="text-right text-nowrap">${{ $formatNumber(dblRecibido) }}</td>
                                        <td></td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                        <p class="nota-ayuda">
                            {{ arrOtrasCuentas.length ? 'La primera cuenta se lleva lo que no esté en las otras.' : 'Si el dinero de esta liquidación entró en varias cuentas, agréguelas.' }}
                            <button type="button" class="btn btn-white btn-sm" @click="abrirOtraCuenta()">Agregar otra cuenta</button>
                        </p>
                    </template>
                    <p v-if="strModo === 'caja' && isCargado && !arrCajas.length" class="nota-ayuda nota-ayuda--alerta" role="alert">No hay cajas activas: créelas en Parametrización › Parámetros Tesorería.</p>

                    <p class="panel-formulario__paso"><span>3</span>Descripción</p>
                    <div class="panel-formulario__rejilla">
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="concepto">Concepto</label>
                            <textarea id="concepto" class="formulario-textarea" rows="2" maxlength="<?= ConceptoRecibo::LENGTH ?>" placeholder="Si lo deja vacío, se guarda el de la liquidación" v-model="strConcepto"></textarea>
                        </div>
                        <div class="form-control campo-ancho">
                            <label class="form-label" for="nota">Nota para revelaciones (opcional)</label>
                            <textarea id="nota" class="formulario-textarea" rows="2" maxlength="900" v-model="strNota"></textarea>
                        </div>
                    </div>
                </section>

                <section class="panel-formulario rp-basico__resumen">
                    <header class="panel-formulario__encabezado"><h2>Resumen</h2></header>
                    <dl class="datos-rubro datos-rubro--fondo">
                        <div><dt>Total del recibo</dt><dd>${{ $formatNumber(dblTotal) }}</dd></div>
                        <div v-if="strPago && isPagoListo"><dt>{{ strPago === 'mayor' ? 'Mayor valor pagado' : 'Menor valor pagado' }}</dt><dd>${{ $formatNumber(dblDiferencia) }}</dd></div>
                        <div><dt>Recibo siguiente</dt><dd>{{ intConsecutivo || '—' }}</dd></div>
                        <div><dt>Vigencia</dt><dd>{{ strVigencia || '—' }}</dd></div>
                        <div v-if="objLiquidacion && strLetras" class="datos-rubro__completo"><dt>Son</dt><dd>{{ strLetras }}</dd></div>
                    </dl>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <p v-if="strErrorRevision" class="nota-ayuda nota-ayuda--alerta" role="alert">{{ strErrorRevision }}</p>
<?php if ($data['puede_guardar']) { ?>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading || isRevisando || !hayCambios" @click="save()">Guardar recibo</button>
<?php } else { ?>
                    <p class="nota-ayuda">Su usuario puede consultar esta pantalla, pero no guardar recibos.</p>
<?php } ?>
                </section>
            </div>

            <div class="paneles-formulario">
                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Ingresos que se recaudan <span class="panel-formulario__contador">{{ arrIngresos.length }}</span></h2>
                    </header>
                    <p v-if="!arrIngresos.length" class="panel-formulario__vacio">{{ objLiquidacion ? 'La liquidación no tiene ingresos.' : 'Elija la liquidación en el paso 1.' }}</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Ingreso</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(linea, index) in arrIngresos" :key="index">
                                    <td>{{ linea.code || '—' }}<div class="celda-secundaria">{{ linea.name }}</div></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <template v-if="strPago && isPagoListo">
                                    <tr>
                                        <td class="text-right">Liquidado:</td>
                                        <td class="text-right text-nowrap">${{ $formatNumber(objLiquidacion.total) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="text-right">{{ strPago === 'mayor' ? 'Mayor valor pagado:' : 'Menor valor pagado:' }}</td>
                                        <td class="text-right text-nowrap">{{ strPago === 'mayor' ? '' : '-' }}${{ $formatNumber(dblDiferencia) }}</td>
                                    </tr>
                                </template>
                                <tr class="fw-bold">
                                    <td class="text-right">Total:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(dblTotal) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>

                <section class="panel-formulario">
                    <header class="panel-formulario__encabezado">
                        <h2>Ejecución presupuestal de ingresos <span class="panel-formulario__contador">{{ arrPresupuesto.length }}</span></h2>
                    </header>
                    <p v-if="!arrPresupuesto.length" class="panel-formulario__vacio">{{ textoSinRubros }}</p>
                    <div v-else class="overflow-auto">
                        <table class="table fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Rubro presupuestal</th>
                                    <th>Fuente</th>
                                    <th style="width: 1%">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(fila, index) in arrPresupuesto" :key="index">
                                    <td>{{ fila.rubro || '—' }}<div class="celda-secundaria">{{ fila.rubro_name }}</div></td>
                                    <td>{{ fila.source || '—' }}<div class="celda-secundaria">{{ fila.source_name }}</div></td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(fila.value) }}</td>
                                </tr>
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="2" class="text-right">Total:</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(suma(arrPresupuesto, 'value')) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
            </div>
<?php require dirname(__DIR__).'/RecaudoIngresosInternos/_comprobante_previo.php'; ?>
        </div>
    </div>
<?php footerAdmin($data); ?>
