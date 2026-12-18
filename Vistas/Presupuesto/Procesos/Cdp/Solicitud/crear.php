<?php headerAdmin($data); ?>
    <div v-show="strModal != ''" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ strModal == 'solicitud' ? 'Solicitudes de CDP pendientes' : 'CDP con saldo' }}</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input v-if="strModal == 'solicitud'" type="search" placeholder="Número u objeto de la solicitud" v-model="strBuscarSolicitud">
                        <input v-else type="search" placeholder="Número u objeto del CDP" v-model="strBuscarModal" @keyup.enter="buscarCdps()" @search="buscarCdps()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table v-if="strModal == 'solicitud'" class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 1%;">Solicitud</th>
                                    <th style="width: 1%;">Vigencia</th>
                                    <th class="text-nowrap" style="width: 1%;">Fecha solicitud</th>
                                    <th class="text-nowrap" style="width: 1%;">Vencimiento</th>
                                    <th>Área solicitante</th>
                                    <th>Objeto</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="solicitud in solicitudesFiltradas" :key="solicitud.id" class="cursor-pointer" title="Doble clic para escoger la solicitud" @dblclick="elegirSolicitud(solicitud)">
                                    <td class="text-center">{{ solicitud.number }}</td>
                                    <td class="text-center">{{ solicitud.fiscalYear }}</td>
                                    <td class="text-center">{{ fechaDmy(solicitud.requestDate) }}</td>
                                    <td class="text-center">{{ fechaDmy(solicitud.expiryDate) }}</td>
                                    <td>{{ solicitud.areaName }}</td>
                                    <td>{{ solicitud.purpose }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <table v-else class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th style="width: 20%;">Número</th>
                                    <th>Objeto</th>
                                    <th class="text-nowrap" style="width: 1%;">Saldo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cdp in arrCdps" :key="cdp.number" class="cursor-pointer" title="Doble clic para escoger el CDP" @dblclick="elegirCdp(cdp)">
                                    <td class="text-center">{{ cdp.number }}</td>
                                    <td>{{ cdp.purpose }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(cdp.balance) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="isLoading" class="text-center fw-normal">Cargando…</p>
                        <p v-else-if="strModal == 'solicitud' && !solicitudesFiltradas.length" class="text-center fw-normal">No hay solicitudes pendientes con esa búsqueda.</p>
                        <p v-else-if="strModal == 'cdp' && !arrCdps.length" class="text-center fw-normal">No hay CDP con saldo con esa búsqueda.</p>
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

    <!-- Crear (201) desde una solicitud -->
    <div v-show="strTipoMovimiento == '201'">
        <h2 class="titulos m-0 mt-2">Solicitud de CDP</h2>
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Solicitud<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="text-center colordobleclik cursor-pointer" title="Doble clic para escoger la solicitud" :value="objSolicitud ? objSolicitud.number : ''" @dblclick="abrirSolicitudes()" readonly>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Fecha solicitud:</label>
                <input type="text" class="text-center" :value="objSolicitud ? fechaDmy(objSolicitud.requestDate) : ''" disabled>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Fecha de vencimiento:</label>
                <input type="text" class="text-center" :value="objSolicitud ? fechaDmy(objSolicitud.expiryDate) : ''" disabled>
            </div>
            <div class="form-control w-55">
                <label class="form-label">Área solicitante:</label>
                <input type="text" :value="objSolicitud ? objSolicitud.areaName : ''" disabled>
            </div>
        </div>

        <h2 class="titulos m-0 mt-2">Certificado de disponibilidad presupuestal</h2>
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" v-model="strFecha">
            </div>
            <div class="form-control w-15">
                <label class="form-label">Vigencia:</label>
                <input type="text" class="text-center" :value="vigencia" disabled>
            </div>
            <div class="form-control w-70">
                <label class="form-label">Solicita:</label>
                <input type="text" v-model="strSolicita">
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Objeto<span class="text-danger fw-bolder">*</span>:</label>
                <textarea class="form-textarea" rows="2" v-model="strObjeto"></textarea>
            </div>
        </div>

        <h2 class="titulos m-0 mt-2">Cuenta CCPET y clasificadores complementarios<span v-if="arrLineas.length">: {{ arrLineas.length }} {{ arrLineas.length == 1 ? 'línea' : 'líneas' }}</span></h2>
        <div class="table-responsive" style="height: auto;">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Sector</th>
                        <th>Programa</th>
                        <th>Subprograma</th>
                        <th>Producto</th>
                        <th>Indicador producto</th>
                        <th>Proyecto</th>
                        <th>Cuenta CCPET</th>
                        <th>Fuente</th>
                        <th>CPC</th>
                        <th style="width: 1%;">Medio pago</th>
                        <th>Vig. del gasto</th>
                        <th class="text-nowrap" style="width: 1%;">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(linea, index) in arrLineas" :key="index">
                        <td>{{ linea.names.sector }}</td>
                        <td>{{ linea.names.plan }}</td>
                        <td>{{ linea.names.subprogram }}</td>
                        <td>{{ linea.names.product }}</td>
                        <td>{{ linea.program }}<span v-if="linea.program"> - {{ linea.names.program }}</span></td>
                        <td>{{ linea.project }}<span v-if="linea.project"> - {{ linea.names.project }}</span></td>
                        <td>{{ linea.account }} - {{ linea.names.account }}</td>
                        <td>{{ linea.source }}<span v-if="linea.names.source"> - {{ linea.names.source }}</span></td>
                        <td>{{ linea.cpc }}<span v-if="linea.names.cpc"> - {{ linea.names.cpc }}</span></td>
                        <td class="text-center">{{ linea.paymentMethod }}</td>
                        <td>{{ linea.names.expenseValidity }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                    </tr>
                    <tr v-if="!arrLineas.length">
                        <td colspan="12" class="text-center">{{ isLoading ? 'Cargando…' : 'Escoja la solicitud de CDP: sus cuentas se certifican tal como se solicitaron.' }}</td>
                    </tr>
                    <tr v-else class="fw-bold bg-gray">
                        <td colspan="11" class="text-right">Total:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(totalLineas) }}</td>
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
                <input type="date" v-model="strFechaReversion" @change="limpiarReversion()">
            </div>
            <div class="form-control w-15">
                <label class="form-label">Vigencia:</label>
                <input type="text" class="text-center" :value="vigenciaReversion" disabled>
            </div>
            <div class="form-control w-15">
                <label class="form-label">N° CDP<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="text-center colordobleclik" title="Doble clic para buscar el CDP" v-model="strCdpReversion" @change="getCdp()" @dblclick="abrirCdps()" autocomplete="off">
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Descripción<span class="text-danger fw-bolder">*</span>:</label>
                <textarea class="form-textarea" rows="2" v-model="strDescripcion"></textarea>
            </div>
        </div>

        <h2 class="titulos m-0 mt-2">CDP que se reversa</h2>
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
                <label class="form-label">Objeto:</label>
                <textarea class="form-textarea" rows="2" :value="objCdp ? objCdp.purpose : ''" disabled></textarea>
            </div>
        </div>

        <h2 class="titulos m-0 mt-2">Detalle a reversar<span v-if="arrLineasReversion.length">: {{ arrLineasReversion.length }} {{ arrLineasReversion.length == 1 ? 'línea' : 'líneas' }}</span></h2>
        <div class="table-responsive" style="height: auto;">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Tipo de gasto</th>
                        <th>Dependencia</th>
                        <th>Medio pago</th>
                        <th>Vig. del gasto</th>
                        <th>Proyecto</th>
                        <th>Programático</th>
                        <th>Cuenta</th>
                        <th>Fuente</th>
                        <th>CPC</th>
                        <th>Detalle sectorial</th>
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
                        <td>{{ linea.productOrService }}<span v-if="linea.cpcName"> - {{ linea.cpcName }}</span></td>
                        <td class="text-center">{{ linea.sectoralDetail }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.balance) }}</td>
                        <td>
                            <input type="text" class="text-right" :value="conMiles(objValoresReversion[linea.id])" inputmode="decimal" @input="escribirMonto($event, objValoresReversion, linea.id)" @change="validarValorReversion(linea)">
                        </td>
                    </tr>
                    <tr v-if="!arrLineasReversion.length">
                        <td colspan="12" class="text-center">Escoja el CDP que se reversa.</td>
                    </tr>
                    <tr v-else class="fw-bold bg-gray">
                        <td colspan="11" class="text-right">Total a reversar:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(totalReversion) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
<?php footerAdmin($data); ?>
