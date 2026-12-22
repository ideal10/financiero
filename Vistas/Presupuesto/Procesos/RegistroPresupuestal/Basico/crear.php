<?php
/**
 * Presupuesto > Registro presupuestal > Básico: el tipo de movimiento en
 * tarjetas; para crear, el CDP o el contrato, los datos del RP y sus rubros;
 * para reversar, el RP y lo que se le quita. A la derecha, el resumen con lo que falta para
 * guardar. Estilos: "Pantallas en paneles" y "RP básico" de css/style.css;
 * datos y métodos: assets/js/Presupuesto/Procesos/RegistroPresupuestal/rp_basico.js.
 */
headerAdmin($data);
?>
    <div v-show="strModal != ''" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ tituloModal }}</h5>
                    <button type="button" @click="cerrarModal()" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div v-if="strModal != 'banco' && strModal != 'cpc'" class="form-control">
                        <input ref="buscarModal" type="search" :placeholder="strModal == 'tercero' ? 'Documento o nombre del tercero' : 'Buscar'" v-model="strBuscarModal" @keyup.enter="buscarModal()" @search="buscarModal()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table v-if="strModal == 'cdp'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 10%;">CDP</th>
                                    <th>Objeto</th>
                                    <th class="text-nowrap" style="width: 1%;">Saldo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cdp in arrCdps" :key="cdp.number" class="cursor-pointer" title="Clic para escoger el CDP" @click="elegirCdp(cdp.number)">
                                    <td class="text-center">{{ cdp.number }}</td>
                                    <td>{{ cdp.purpose }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(cdp.balance) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <table v-if="strModal == 'contrato'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%;">Contrato</th>
                                    <th style="width: 1%;">CDP</th>
                                    <th>Tercero</th>
                                    <th class="text-nowrap" style="width: 1%;">Fecha registro</th>
                                    <th>Objeto</th>
                                    <th class="text-nowrap" style="width: 1%;">Valor</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="registro in contratosFiltrados" :key="registro.code" class="cursor-pointer" title="Clic para escoger el contrato" @click="elegirContrato(registro)">
                                    <td class="text-center text-nowrap">{{ registro.contract }}</td>
                                    <td class="text-center">{{ registro.cdp }}</td>
                                    <td>{{ registro.thirdParty }} - {{ registro.thirdPartyName }}</td>
                                    <td class="text-center">{{ fechaDmy(registro.date) }}</td>
                                    <td>{{ registro.purpose }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(registro.value) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <table v-if="strModal == 'tercero'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 20%;">Documento</th>
                                    <th>Nombre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="tercero in arrTerceros" :key="tercero.document" class="cursor-pointer" title="Clic para escoger el tercero" @click="elegirTercero(tercero.document)">
                                    <td class="text-center">{{ tercero.document }}</td>
                                    <td>{{ tercero.name }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <table v-if="strModal == 'banco'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 20%;">Tipo de cuenta</th>
                                    <th>Banco</th>
                                    <th style="width: 25%;">Número de cuenta</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cuenta in arrCuentasBanco" :key="cuenta.number" class="cursor-pointer" title="Clic para escoger la cuenta" @click="elegirCuentaBanco(cuenta)">
                                    <td class="text-center">{{ cuenta.type }}</td>
                                    <td>{{ cuenta.bankName }}</td>
                                    <td class="text-center">{{ cuenta.number }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <table v-if="strModal == 'rp'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 10%;">RP</th>
                                    <th>Objeto</th>
                                    <th class="text-nowrap" style="width: 1%;">Fecha</th>
                                    <th class="text-nowrap" style="width: 1%;">Saldo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="rp in rpsFiltrados" :key="rp.number" class="cursor-pointer" title="Clic para escoger el RP" @click="elegirRp(rp.number)">
                                    <td class="text-center">{{ rp.number }}</td>
                                    <td>{{ rp.purpose }}</td>
                                    <td class="text-center">{{ fechaDmy(rp.date) }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(rp.balance) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <template v-if="strModal == 'cpc' && objLineaCpc">
                            <p class="fw-normal">Cuenta {{ objLineaCpc.account }} - {{ objLineaCpc.names.account }}. Valor del rubro: <b>${{ $formatNumber(valorLinea(objLineaCpc)) }}</b></p>
                            <div class="form-control">
                                <input type="search" placeholder="Código o nombre del CPC" v-model="strBuscarModal" @keyup.enter="buscarModal()" @search="buscarModal()">
                            </div>
                            <table class="table table-hover fw-normal">
                                <thead>
                                    <tr class="text-center">
                                        <th style="width: 15%;">Código CPC</th>
                                        <th>Nombre CPC</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="cpc in arrCpc" :key="cpc.code" class="cursor-pointer" title="Clic para agregar el CPC" @click="agregarCpc(cpc)">
                                        <td class="text-center">{{ cpc.code }}</td>
                                        <td>{{ cpc.name }}</td>
                                    </tr>
                                </tbody>
                            </table>
                            <p class="panel-formulario__paso panel-formulario__paso--simple">CPC de la cuenta</p>
                            <table class="table fw-normal">
                                <thead>
                                    <tr class="text-center">
                                        <th style="width: 15%;">Código CPC</th>
                                        <th>Nombre CPC</th>
                                        <th style="width: 20%;">Valor</th>
                                        <th style="width: 1%;"></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr v-for="(cpc, codigo) in objLineaCpc.cpcs" :key="codigo">
                                        <td class="text-center">{{ codigo }}</td>
                                        <td>{{ cpc.name }}</td>
                                        <td><input type="text" class="text-right" :value="conMiles(cpc.value)" inputmode="decimal" @input="escribirMonto($event, cpc, 'value')"></td>
                                        <td><button type="button" class="btn btn-danger btn-sm" @click="quitarCpc(codigo)">Quitar</button></td>
                                    </tr>
                                    <tr v-if="!Object.keys(objLineaCpc.cpcs).length">
                                        <td colspan="4" class="text-center">Escoja con un clic los CPC entre los que se reparte el valor del rubro.</td>
                                    </tr>
                                    <tr v-else class="fw-bold bg-gray">
                                        <td colspan="2" class="text-right">Total:</td>
                                        <td class="text-right text-nowrap">${{ $formatNumber(totalCpc(objLineaCpc)) }}</td>
                                        <td></td>
                                    </tr>
                                </tbody>
                            </table>
                        </template>
                        <p v-if="isLoading" class="text-center fw-normal">Cargando…</p>
                        <p v-else-if="listaModalVacia" class="text-center fw-normal">No hay resultados con esa búsqueda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

<div class="pantalla-paneles">
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">{{ ayudaMovimiento }}</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>

    <div class="opciones-tarjeta" role="radiogroup" aria-label="Tipo de movimiento">
        <button v-for="tipo in arrTiposMovimiento" :key="tipo.code" type="button" role="radio" class="opciones-tarjeta__opcion"
            :class="{ 'opciones-tarjeta__opcion--activa': strTipoMovimiento == tipo.code }" :aria-checked="strTipoMovimiento == tipo.code" @click="strTipoMovimiento = tipo.code">
            <strong>{{ descripciones[tipo.code]?.nombre ?? tipo.name }}</strong>
            <span>{{ tipo.code }} · {{ descripciones[tipo.code]?.detalle ?? tipo.name }}</span>
        </button>
    </div>

    <!-- Crear (201) -->
    <div v-if="esCreacion" class="paneles-formulario">
        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <h2>Registro presupuestal</h2>
                <span class="panel-formulario__etiqueta" title="El número definitivo se asigna al guardar">RP {{ intConsecutivo || '…' }} de {{ vigencia }}</span>
            </header>

            <p class="panel-formulario__paso"><span>1</span>{{ strOrigen == 'contract' ? 'Fecha y contrato registrado' : 'Fecha y CDP' }}</p>
            <div class="panel-formulario__rejilla">
                <div class="form-control">
                    <label class="form-label" for="rp-fecha">Fecha del RP<span class="text-danger">*</span></label>
                    <input id="rp-fecha" type="date" v-model="strFecha" @change="cambiarFecha()">
                </div>
                <template v-if="strOrigen == 'contract'">
                <div class="selector-catalogo selector-catalogo--doble" :class="{ 'selector-catalogo--elegido': objRegistro }"
                    role="button" tabindex="0" @click="abrirModal('contrato')" @keydown.enter.prevent="abrirModal('contrato')" @keydown.space.prevent="abrirModal('contrato')">
                    <span class="selector-catalogo__etiqueta">Contrato registrado<span class="text-danger">*</span></span>
                    <span v-if="objRegistro" class="selector-catalogo__valor"><strong>Registro {{ objRegistro.code }}</strong>{{ objRegistro.contract }} · CDP {{ objRegistro.cdp }}</span>
                    <span v-else class="selector-catalogo__vacio">Clic para buscar el contrato</span>
                </div>
                </template>
                <template v-else>
                <div class="form-control">
                    <label class="form-label" for="rp-cdp">Número de CDP<span class="text-danger">*</span></label>
                    <div class="campo-con-boton">
                        <input id="rp-cdp" type="text" v-model="strCdp" inputmode="numeric" placeholder="Escriba el número" @change="getCdp()" autocomplete="off">
                        <button type="button" class="btn btn-primary" @click="abrirModal('cdp')">Buscar</button>
                    </div>
                </div>
                </template>
            </div>
            <dl v-if="objCdp" class="datos-rubro rp-basico__origen">
                <div><dt>CDP</dt><dd>{{ objCdp.number }} del {{ fechaDmy(objCdp.date) }}</dd></div>
                <div><dt>Solicita</dt><dd :title="objCdp.requestedBy">{{ objCdp.requestedBy || 'Sin registrar' }}</dd></div>
                <div v-if="objRegistro"><dt>Valor del contrato</dt><dd>${{ $formatNumber(objRegistro.value) }}</dd></div>
                <div><dt>Saldo del CDP</dt><dd>${{ $formatNumber(saldoCdp) }}</dd></div>
                <div v-if="objCdp.payroll"><dt>Nómina</dt><dd title="El CDP tiene nómina aprobada: el RP queda ligado a ella">Queda ligado a la nómina</dd></div>
            </dl>

            <p class="panel-formulario__paso"><span>2</span>Beneficiario</p>
            <div class="panel-formulario__rejilla">
                <div class="form-control">
                    <label class="form-label" for="rp-tercero">Documento del tercero<span class="text-danger">*</span></label>
                    <div class="campo-con-boton">
                        <input id="rp-tercero" type="text" v-model="strTercero" placeholder="Escriba el documento" @change="getTercero()" autocomplete="off">
                        <button type="button" class="btn btn-primary" @click="abrirModal('tercero')">Buscar</button>
                    </div>
                    <span v-if="strNombreTercero" class="rp-basico__tercero">{{ strNombreTercero }}</span>
                </div>
                <div class="selector-catalogo selector-catalogo--doble" :class="{ 'selector-catalogo--elegido': objCuentaBanco }"
                    role="button" tabindex="0" @click="abrirCuentasBanco()" @keydown.enter.prevent="abrirCuentasBanco()" @keydown.space.prevent="abrirCuentasBanco()">
                    <span class="selector-catalogo__etiqueta">Cuenta bancaria<span class="text-danger">*</span></span>
                    <span v-if="objCuentaBanco" class="selector-catalogo__valor"><strong>{{ objCuentaBanco.number }}</strong>{{ objCuentaBanco.type }} {{ objCuentaBanco.bankName }}</span>
                    <span v-else class="selector-catalogo__vacio">{{ !strNombreTercero ? 'Escoja primero el tercero' : arrCuentasBanco.length ? 'Clic para escoger una de sus ' + arrCuentasBanco.length + ' cuentas' : 'El tercero no tiene cuentas registradas' }}</span>
                </div>
            </div>

            <p class="panel-formulario__paso"><span>3</span>Compromiso</p>
            <div class="panel-formulario__rejilla">
                <div class="form-control">
                    <label class="form-label" for="rp-contrato">Número de contrato<span class="text-danger">*</span></label>
                    <input id="rp-contrato" type="text" v-model="strContrato" maxlength="10" title="Hasta 10 caracteres">
                </div>
                <div class="form-control campo-doble">
                    <label class="form-label" for="rp-objeto">Objeto<span class="text-danger">*</span></label>
                    <textarea id="rp-objeto" class="form-textarea" rows="3" v-model="strObjeto" placeholder="Se copia del CDP y se puede cambiar"></textarea>
                </div>
            </div>
        </section>

        <section class="panel-formulario rp-basico__resumen">
            <header class="panel-formulario__encabezado">
                <h2>Resumen</h2>
                <span v-if="arrLineas.length" class="panel-formulario__contador">{{ arrLineas.length }} {{ arrLineas.length == 1 ? 'rubro' : 'rubros' }}</span>
            </header>
            <div class="resumen-modificacion">
                <div class="resumen-modificacion__cifra" :class="{ 'resumen-modificacion__cifra--completa': totalRp > 0 }">
                    <span>Valor del RP</span>
                    <strong>${{ $formatNumber(totalRp) }}</strong>
                    <span class="barra-avance" :title="porcentaje(totalRp, saldoCdp) + ' % del saldo del CDP'"><span :style="{ width: porcentaje(totalRp, saldoCdp) + '%' }"></span></span>
                </div>
                <div class="resumen-modificacion__cifra">
                    <span>Queda en el CDP</span>
                    <strong>${{ $formatNumber(saldoCdp - totalRp) }}</strong>
                </div>
                <div v-if="objRegistro" class="resumen-modificacion__cifra rp-basico__contrato" :class="diferenciaContrato ? 'resumen-modificacion__cifra--error' : 'resumen-modificacion__cifra--completa'">
                    <span>Valor del contrato registrado</span>
                    <strong>${{ $formatNumber(objRegistro.value) }}</strong>
                    <span>{{ diferenciaContrato ? 'El RP tiene $' + $formatNumber(Math.abs(diferenciaContrato)) + (diferenciaContrato > 0 ? ' de más' : ' de menos') : 'Igual al valor del RP' }}</span>
                </div>
            </div>
            <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                    <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                </li>
            </ul>
            <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading" @click="save()">Guardar RP</button>
        </section>
    </div>

    <section v-if="esCreacion" class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Rubros del CDP</h2>
            <div v-if="arrLineas.length" class="d-flex gap-1">
                <button type="button" class="btn btn-white" title="Poner en cada rubro todo su saldo" @click="registrarTodo()">Registrar todo el saldo</button>
                <button type="button" class="btn btn-white" title="Dejar todos los rubros en cero" @click="ponerEnCero()">Poner en cero</button>
            </div>
        </header>
        <div v-if="!arrLineas.length" class="panel-formulario__vacio">
            <strong>{{ isLoading ? 'Cargando…' : (strOrigen == 'contract' ? 'Escoja el contrato registrado' : 'Escoja el CDP que se registra') }}</strong>
            <span v-if="!isLoading">Aquí aparecen sus rubros con el saldo en la fecha del RP.</span>
        </div>
        <div v-else class="overflow-auto">
            <table class="table fw-normal rp-basico__tabla">
                <thead>
                    <tr>
                        <th>Rubro</th>
                        <th>Fuente</th>
                        <th>Dependencia</th>
                        <th class="text-center">Vig. gasto</th>
                        <th class="text-center">Medio</th>
                        <th>CPC</th>
                        <th class="text-right">Saldo</th>
                        <th class="text-right rp-basico__valor">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="linea in arrLineas" :key="linea.id" :class="{ 'rp-basico__fila--cero': valorLinea(linea) == 0 }">
                        <td>
                            <div class="fw-bold text-nowrap">{{ linea.account }}</div>
                            <div class="celda-secundaria">{{ linea.names.account }}</div>
                            <div v-if="linea.project" class="celda-secundaria">Proyecto {{ linea.project }}<template v-if="linea.names.project"> - {{ linea.names.project }}</template></div>
                            <div v-if="linea.program" class="celda-secundaria">Indicador {{ linea.program }}</div>
                        </td>
                        <td>{{ linea.source }}<div class="celda-secundaria">{{ linea.names.source }}</div></td>
                        <td>{{ linea.budgetSection }}<div class="celda-secundaria">{{ linea.names.budgetSection }}</div></td>
                        <td class="text-center" :title="linea.names.expenseValidity">{{ linea.expenseValidity }}</td>
                        <td class="text-center">{{ linea.paymentMethod }}</td>
                        <td>
                            <template v-if="linea.productOrService">{{ linea.productOrService }}<div class="celda-secundaria">{{ linea.names.cpc }}</div></template>
                            <template v-else-if="linea.cpcClassifier">
                                <div v-for="(cpc, codigo) in linea.cpcs" :key="codigo" class="celda-secundaria">{{ codigo }} - {{ cpc.name }}: ${{ $formatNumber(cpc.value) }}</div>
                                <button type="button" class="btn btn-sm" :class="Object.keys(linea.cpcs).length ? 'btn-white' : 'btn-primary'" @click="abrirCpc(linea)">{{ Object.keys(linea.cpcs).length ? 'Cambiar CPC' : 'Agregar CPC' }}</button>
                            </template>
                            <span v-else class="celda-secundaria">No lleva</span>
                        </td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.balance) }}</td>
                        <td>
                            <label class="campo-moneda">
                                <span>$</span>
                                <input type="text" :value="conMiles(objValores[linea.id])" inputmode="decimal" placeholder="0" :aria-label="'Valor de ' + linea.account" @input="escribirMonto($event, objValores, linea.id)" @change="validarValor(linea)">
                            </label>
                        </td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <td colspan="6" class="text-right">Total</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(saldoCdp) }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(totalRp) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    <!-- Reversar (401 total, 402 parcial) -->
    <div v-if="esReversion" class="paneles-formulario">
        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <h2>{{ strTipoMovimiento == '401' ? 'Reversión total' : 'Reversión parcial' }}</h2>
                <span class="panel-formulario__etiqueta">Vigencia {{ vigenciaReversion }}</span>
            </header>

            <p class="panel-formulario__paso"><span>1</span>Fecha y RP que se reversa</p>
            <div class="panel-formulario__rejilla">
                <div class="form-control">
                    <label class="form-label" for="reversion-fecha">Fecha de la reversión<span class="text-danger">*</span></label>
                    <input id="reversion-fecha" type="date" v-model="strFechaReversion" @change="cambiarFechaReversion()">
                </div>
                <div class="form-control">
                    <label class="form-label" for="reversion-rp">Número de RP<span class="text-danger">*</span></label>
                    <div class="campo-con-boton">
                        <input id="reversion-rp" type="text" v-model="strRpReversion" inputmode="numeric" placeholder="Escriba el número" @change="getRp()" autocomplete="off">
                        <button type="button" class="btn btn-primary" @click="abrirModal('rp')">Buscar</button>
                    </div>
                </div>
            </div>
            <template v-if="objRp">
                <dl class="datos-rubro rp-basico__origen">
                    <div><dt>RP</dt><dd>{{ objRp.number }} del {{ fechaDmy(objRp.date) }}</dd></div>
                    <div><dt>CDP</dt><dd>{{ objRp.cdp }}</dd></div>
                    <div><dt>Tercero</dt><dd :title="objRp.thirdParty + ' - ' + objRp.thirdPartyName">{{ objRp.thirdParty }} - {{ objRp.thirdPartyName }}</dd></div>
                    <div class="rp-basico__objeto"><dt>Objeto</dt><dd>{{ objRp.purpose }}</dd></div>
                </dl>
            </template>

            <p class="panel-formulario__paso"><span>2</span>Motivo</p>
            <div class="form-control p-0">
                <label class="form-label" for="reversion-descripcion">Descripción<span class="text-danger">*</span></label>
                <textarea id="reversion-descripcion" class="form-textarea" rows="3" v-model="strDescripcion" placeholder="Por qué se reversa el RP"></textarea>
            </div>
        </section>

        <section class="panel-formulario rp-basico__resumen">
            <header class="panel-formulario__encabezado">
                <h2>Resumen</h2>
                <span v-if="arrLineasReversion.length" class="panel-formulario__contador">{{ arrLineasReversion.length }} {{ arrLineasReversion.length == 1 ? 'rubro' : 'rubros' }}</span>
            </header>
            <div class="resumen-modificacion">
                <div class="resumen-modificacion__cifra" :class="{ 'resumen-modificacion__cifra--error': totalReversion > 0 }">
                    <span>Se reversa</span>
                    <strong>${{ $formatNumber(totalReversion) }}</strong>
                </div>
                <div class="resumen-modificacion__cifra">
                    <span>Queda en el RP</span>
                    <strong>${{ $formatNumber(saldoRp - totalReversion) }}</strong>
                </div>
            </div>
            <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                    <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                </li>
            </ul>
            <button type="button" class="btn btn-danger rp-basico__guardar" :disabled="isLoading" @click="save()">Reversar RP</button>
        </section>
    </div>

    <section v-if="esReversion" class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Rubros del RP</h2>
            <span v-if="arrLineasReversion.length" class="panel-formulario__etiqueta">{{ strTipoMovimiento == '401' ? 'Se reversa todo el saldo' : 'Escriba cuánto se reversa de cada uno' }}</span>
        </header>
        <div v-if="!arrLineasReversion.length" class="panel-formulario__vacio">
            <strong>{{ isLoading ? 'Cargando…' : 'Escoja el RP que se reversa' }}</strong>
            <span v-if="!isLoading">Aquí aparecen sus rubros con el saldo que se puede reversar.</span>
        </div>
        <div v-else class="overflow-auto">
            <table class="table fw-normal rp-basico__tabla">
                <thead>
                    <tr>
                        <th>Rubro</th>
                        <th>Tipo de gasto</th>
                        <th>Fuente</th>
                        <th class="text-center">Dependencia</th>
                        <th class="text-center">Vig. gasto</th>
                        <th class="text-center">Medio</th>
                        <th>CPC</th>
                        <th class="text-right">Saldo</th>
                        <th class="text-right rp-basico__valor">Se reversa</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="linea in arrLineasReversion" :key="linea.id">
                        <td>
                            <div class="fw-bold text-nowrap">{{ linea.account }}</div>
                            <div v-if="linea.project" class="celda-secundaria">Proyecto {{ linea.project }}</div>
                            <div v-if="linea.program" class="celda-secundaria">Indicador {{ linea.program }}</div>
                        </td>
                        <td>{{ linea.expenseType }}</td>
                        <td>{{ linea.source }}</td>
                        <td class="text-center">{{ linea.budgetSection }}</td>
                        <td class="text-center">{{ linea.expenseValidity }}</td>
                        <td class="text-center">{{ linea.paymentMethod }}</td>
                        <td>{{ linea.productOrService }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.balance) }}</td>
                        <td class="text-right text-nowrap">
                            <label v-if="strTipoMovimiento == '402'" class="campo-moneda">
                                <span>$</span>
                                <input type="text" :value="conMiles(objValoresReversion[linea.id])" inputmode="decimal" placeholder="0" :aria-label="'Valor a reversar de ' + linea.account" @input="escribirMonto($event, objValoresReversion, linea.id)" @change="validarValorReversion(linea)">
                            </label>
                            <strong v-else>${{ $formatNumber(Math.max(linea.balance, 0)) }}</strong>
                        </td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr class="fw-bold">
                        <td colspan="7" class="text-right">Total</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(saldoRp) }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(totalReversion) }}</td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>
</div>
<?php footerAdmin($data); ?>
