<?php headerAdmin($data); ?>
    <div v-show="strModal != ''" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ tituloModal }}</h5>
                    <button type="button" @click="cerrarModal()" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div v-if="strModal != 'banco' && strModal != 'cpc'" class="form-control">
                        <input type="search" :placeholder="strModal == 'tercero' ? 'Documento o nombre del tercero' : 'Buscar'" v-model="strBuscarModal" @keyup.enter="buscarModal()" @search="buscarModal()">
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
                                <tr v-for="cdp in arrCdps" :key="cdp.number" class="cursor-pointer" title="Doble clic para escoger el CDP" @dblclick="elegirCdp(cdp.number)">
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
                                <tr v-for="registro in contratosFiltrados" :key="registro.code" class="cursor-pointer" title="Doble clic para escoger el contrato" @dblclick="elegirContrato(registro)">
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
                                <tr v-for="tercero in arrTerceros" :key="tercero.document" class="cursor-pointer" title="Doble clic para escoger el tercero" @dblclick="elegirTercero(tercero.document)">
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
                                <tr v-for="cuenta in arrCuentasBanco" :key="cuenta.number" class="cursor-pointer" title="Doble clic para escoger la cuenta" @dblclick="elegirCuentaBanco(cuenta)">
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
                                <tr v-for="rp in rpsFiltrados" :key="rp.number" class="cursor-pointer" title="Doble clic para escoger el RP" @dblclick="elegirRp(rp.number)">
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
                                    <tr v-for="cpc in arrCpc" :key="cpc.code" class="cursor-pointer" title="Doble clic para agregar el CPC" @dblclick="agregarCpc(cpc)">
                                        <td class="text-center">{{ cpc.code }}</td>
                                        <td>{{ cpc.name }}</td>
                                    </tr>
                                </tbody>
                            </table>
                            <h2 class="titulos m-0 mt-2">CPC de la cuenta</h2>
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
                                        <td colspan="4" class="text-center">Escoja con doble clic los CPC entre los que se reparte el valor del rubro.</td>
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

    <div class="d-flex flex-wrap">
        <div class="form-control w-35">
            <label class="form-label">Tipo de movimiento:</label>
            <select v-model="strTipoMovimiento">
                <option v-for="tipo in arrTiposMovimiento" :key="tipo.code" :value="tipo.code">{{ tipo.code }} - {{ tipo.name }}</option>
            </select>
        </div>
        <div class="d-flex align-items-center" style="margin-left: auto; padding: 0 8px;">
            <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
        </div>
    </div>

    <!-- Crear (201) -->
    <div v-show="strTipoMovimiento == '201'">
        <h2 class="titulos m-0 mt-2">Registro presupuestal</h2>
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" v-model="strFecha" @change="cambiarFecha()">
            </div>
            <div class="form-control" style="width: 10%;">
                <label class="form-label">Vigencia:</label>
                <input type="text" class="text-center" :value="vigencia" disabled>
            </div>
            <div class="form-control" style="width: 10%;">
                <label class="form-label">Consecutivo:</label>
                <input type="text" class="text-center" :value="intConsecutivo" title="El número definitivo se asigna al guardar" disabled>
            </div>
            <div v-if="strOrigen == 'contract'" class="form-control w-15">
                <label class="form-label">Reg. contrato<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="text-center colordobleclik cursor-pointer" title="Doble clic para escoger el contrato registrado" :value="objRegistro ? objRegistro.code : ''" @dblclick="abrirModal('contrato')" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Número CDP<span class="text-danger fw-bolder">*</span>:</label>
                <input v-if="strOrigen == 'contract'" type="text" class="text-center" :value="strCdp" disabled>
                <input v-else type="text" class="text-center colordobleclik" title="Doble clic para buscar el CDP" v-model="strCdp" @change="getCdp()" @dblclick="abrirModal('cdp')" autocomplete="off">
            </div>
            <div class="form-control w-15">
                <label class="form-label">Contrato<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="text-center" v-model="strContrato" maxlength="10">
            </div>
            <div class="form-control" style="width: 10%;">
                <label class="form-label">Nómina:</label>
                <input type="checkbox" :checked="objCdp && objCdp.payroll" title="El CDP tiene nómina aprobada: el RP queda ligado a ella" disabled>
            </div>
        </div>
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Fecha CDP:</label>
                <input type="text" class="text-center" :value="objCdp ? fechaDmy(objCdp.date) : ''" disabled>
            </div>
            <div class="form-control w-85">
                <label class="form-label">Solicita:</label>
                <input type="text" :value="objCdp ? objCdp.requestedBy : ''" disabled>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Objeto<span class="text-danger fw-bolder">*</span>:</label>
                <textarea class="form-textarea" rows="2" v-model="strObjeto"></textarea>
            </div>
        </div>
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Tercero<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="colordobleclik" title="Doble clic para buscar el tercero" v-model="strTercero" @change="getTercero()" @dblclick="abrirModal('tercero')" autocomplete="off">
            </div>
            <div class="form-control w-40">
                <label class="form-label">Nombre:</label>
                <input type="text" :value="strNombreTercero" disabled>
            </div>
            <div class="form-control w-45">
                <label class="form-label">Cuenta bancaria<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="colordobleclik cursor-pointer" title="Doble clic para escoger la cuenta del tercero" :value="objCuentaBanco ? objCuentaBanco.number + ' ' + objCuentaBanco.type + ' ' + objCuentaBanco.bankName : ''" @dblclick="abrirCuentasBanco()" readonly>
            </div>
        </div>

        <h2 class="titulos m-0 mt-2">Detalle del CDP<span v-if="arrLineas.length">: {{ arrLineas.length }} {{ arrLineas.length == 1 ? 'línea' : 'líneas' }}</span></h2>
        <div class="table-responsive" style="height: auto;">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Dependencia</th>
                        <th style="width: 1%;">Medio pago</th>
                        <th>Vig. del gasto</th>
                        <th>Cuenta CCPET</th>
                        <th>Proyecto</th>
                        <th>Indicador producto</th>
                        <th>Fuente</th>
                        <th>CPC</th>
                        <th class="text-nowrap" style="width: 1%;">Saldo</th>
                        <th class="text-nowrap" style="width: 12%;">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="linea in arrLineas" :key="linea.id">
                        <td>{{ linea.budgetSection }} - {{ linea.names.budgetSection }}</td>
                        <td class="text-center">{{ linea.paymentMethod }}</td>
                        <td>{{ linea.expenseValidity }} - {{ linea.names.expenseValidity }}</td>
                        <td>{{ linea.account }}<span v-if="linea.names.account"> - {{ linea.names.account }}</span></td>
                        <td>{{ linea.project }}<span v-if="linea.names.project"> - {{ linea.names.project }}</span></td>
                        <td>{{ linea.program }}</td>
                        <td>{{ linea.source }}<span v-if="linea.names.source"> - {{ linea.names.source }}</span></td>
                        <td>
                            <template v-if="linea.productOrService">{{ linea.productOrService }}<span v-if="linea.names.cpc"> - {{ linea.names.cpc }}</span></template>
                            <template v-else-if="linea.cpcClassifier">
                                <span v-for="(cpc, codigo) in linea.cpcs" :key="codigo" class="d-block">{{ codigo }} - {{ cpc.name }}: ${{ $formatNumber(cpc.value) }}</span>
                                <button type="button" class="btn btn-primary btn-sm" @click="abrirCpc(linea)">{{ Object.keys(linea.cpcs).length ? 'Cambiar CPC' : 'Agregar CPC' }}</button>
                            </template>
                        </td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.balance) }}</td>
                        <td>
                            <input type="text" class="text-right" :value="conMiles(objValores[linea.id])" inputmode="decimal" @input="escribirMonto($event, objValores, linea.id)" @change="validarValor(linea)">
                        </td>
                    </tr>
                    <tr v-if="!arrLineas.length">
                        <td colspan="10" class="text-center">{{ isLoading ? 'Cargando…' : (strOrigen == 'contract' ? 'Escoja el contrato registrado.' : 'Escoja el CDP que se registra.') }}</td>
                    </tr>
                    <tr v-else class="fw-bold bg-gray">
                        <td colspan="9" class="text-right">Total:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(totalRp) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Reversar (401 total, 402 parcial) -->
    <div v-show="strTipoMovimiento == '401' || strTipoMovimiento == '402'">
        <h2 class="titulos m-0 mt-2">Reversión</h2>
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" v-model="strFechaReversion" @change="cambiarFechaReversion()">
            </div>
            <div class="form-control w-15">
                <label class="form-label">Vigencia:</label>
                <input type="text" class="text-center" :value="vigenciaReversion" disabled>
            </div>
            <div class="form-control w-15">
                <label class="form-label">N° RP<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="text-center colordobleclik" title="Doble clic para buscar el RP" v-model="strRpReversion" @change="getRp()" @dblclick="abrirModal('rp')" autocomplete="off">
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Descripción<span class="text-danger fw-bolder">*</span>:</label>
                <textarea class="form-textarea" rows="2" v-model="strDescripcion"></textarea>
            </div>
        </div>

        <h2 class="titulos m-0 mt-2">RP que se reversa</h2>
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Fecha RP:</label>
                <input type="text" class="text-center" :value="objRp ? fechaDmy(objRp.date) : ''" disabled>
            </div>
            <div class="form-control" style="width: 10%;">
                <label class="form-label">CDP:</label>
                <input type="text" class="text-center" :value="objRp ? objRp.cdp : ''" disabled>
            </div>
            <div class="form-control w-75">
                <label class="form-label">Tercero:</label>
                <input type="text" :value="objRp ? objRp.thirdParty + ' - ' + objRp.thirdPartyName : ''" disabled>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Objeto:</label>
                <textarea class="form-textarea" rows="2" :value="objRp ? objRp.purpose : ''" disabled></textarea>
            </div>
        </div>

        <h2 class="titulos m-0 mt-2">Detalle a reversar<span v-if="arrLineasReversion.length">: {{ arrLineasReversion.length }} {{ arrLineasReversion.length == 1 ? 'línea' : 'líneas' }}</span></h2>
        <div class="table-responsive" style="height: auto;">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Tipo de gasto</th>
                        <th>Sec. presupuestal</th>
                        <th>Medio pago</th>
                        <th>Vig. del gasto</th>
                        <th>Proyecto</th>
                        <th>Programático</th>
                        <th>Cuenta</th>
                        <th>Fuente</th>
                        <th>CPC</th>
                        <th class="text-nowrap" style="width: 1%;">Saldo</th>
                        <th class="text-nowrap" style="width: 12%;">Valor a reversar</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="linea in arrLineasReversion" :key="linea.id">
                        <td>{{ linea.expenseType }}</td>
                        <td class="text-center">{{ linea.budgetSection }}</td>
                        <td class="text-center">{{ linea.paymentMethod }}</td>
                        <td class="text-center">{{ linea.expenseValidity }}</td>
                        <td>{{ linea.project }}</td>
                        <td>{{ linea.program }}</td>
                        <td>{{ linea.account }}</td>
                        <td>{{ linea.source }}</td>
                        <td>{{ linea.productOrService }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.balance) }}</td>
                        <td>
                            <input v-if="strTipoMovimiento == '402'" type="text" class="text-right" :value="conMiles(objValoresReversion[linea.id])" inputmode="decimal" @input="escribirMonto($event, objValoresReversion, linea.id)" @change="validarValorReversion(linea)">
                            <input v-else type="text" class="text-right" :value="$formatNumber(Math.max(linea.balance, 0))" title="La reversión total reversa todo el saldo de la cuenta" disabled>
                        </td>
                    </tr>
                    <tr v-if="!arrLineasReversion.length">
                        <td colspan="11" class="text-center">Escoja el RP que se reversa.</td>
                    </tr>
                    <tr v-else class="fw-bold bg-gray">
                        <td colspan="10" class="text-right">Total a reversar:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(totalReversion) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
<?php footerAdmin($data); ?>
