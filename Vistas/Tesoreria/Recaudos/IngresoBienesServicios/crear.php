<?php headerAdmin($data); ?>
    <div v-show="strModal != ''" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cuentas bancarias</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" placeholder="Tercero, razón social, cuenta o número" v-model="strBuscarModal" @keyup.enter="buscarCuentas()" @search="buscarCuentas()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Razón social</th>
                                    <th>Cuenta</th>
                                    <th>Cuenta contable</th>
                                    <th>Cuenta bancaria</th>
                                    <th>Tipo cuenta</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(cuenta, index) in arrModal" :key="index" class="cursor-pointer" style="text-transform: uppercase;" @dblclick="elegirCuenta(cuenta)">
                                    <td>{{ cuenta.holder_name }}</td>
                                    <td>{{ cuenta.account_name }}</td>
                                    <td class="text-center">{{ cuenta.account }}</td>
                                    <td class="text-center">{{ cuenta.number }}</td>
                                    <td class="text-center">{{ cuenta.type }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="!isLoading && arrModal.length == 0" class="text-center fw-normal">No hay coincidencias en la búsqueda.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="d-flex justify-end align-items-center barra-estado" style="padding: 0 8px;">
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div class="d-flex flex-wrap">
        <div class="form-control w-15">
            <label class="form-label">No recibo:</label>
            <input type="text" class="text-center" :value="intConsecutivo" readonly>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
            <input type="date" v-model="strFecha">
        </div>
        <div class="form-control w-15">
            <label class="form-label">Vigencia:</label>
            <input type="text" class="text-center" :value="strVigencia" readonly>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Recaudo:</label>
            <input type="text" value="Bienes y Servicios" readonly>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Recaudado en<span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="strModo" @change="cambiarModo()">
                <option value="">Seleccione...</option>
                <option value="caja">Caja</option>
                <option value="banco">Banco</option>
            </select>
        </div>
        <div class="form-control w-25">
            <label class="form-label">No liquidación:</label>
            <select v-model="strLiquidacion" @change="cambiarLiquidacion()">
                <option value="">Seleccione...</option>
                <option v-for="liquidacion in arrLiquidaciones" :key="liquidacion.number" :value="liquidacion.number">{{ liquidacion.number }} - {{ liquidacion.concept }}</option>
            </select>
        </div>
    </div>
    <div v-if="strModo == 'banco'" class="d-flex flex-wrap">
        <div class="form-control w-50">
            <label class="form-label">Cuenta<span class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex">
                <input type="text" class="w-30 me-1 colordobleclik" title="Doble clic para buscar la cuenta bancaria" v-model="objCuenta.numero" @dblclick="abrirCuentas()" autocomplete="off">
                <input type="text" :value="objCuenta.nombre" readonly>
            </div>
        </div>
    </div>
    <div class="d-flex flex-wrap">
        <div class="form-control w-50">
            <label class="form-label">Contribuyente:</label>
            <div class="d-flex">
                <input type="text" class="w-30 me-1" :value="objLiquidacion.third_party" readonly>
                <input type="text" :value="objLiquidacion.third_party_name" readonly>
            </div>
        </div>
        <div class="form-control w-50">
            <label class="form-label">Concepto:</label>
            <input type="text" v-model="strConcepto">
        </div>
    </div>
    <div class="d-flex flex-wrap">
        <div class="form-control w-25">
            <label class="form-label">Valor:</label>
            <input type="text" class="text-right" :value="'$' + $formatNumber(objLiquidacion.value)" readonly>
        </div>
        <div class="form-control w-25">
            <label class="form-label">Retenciones:</label>
            <input type="text" class="text-right" :value="'$' + $formatNumber(totalRetenciones)" readonly>
        </div>
        <div class="form-control w-25">
            <label class="form-label">IVA:</label>
            <input type="text" class="text-right" :value="'$' + $formatNumber(objLiquidacion.vat.total)" readonly>
        </div>
        <div class="form-control w-25">
            <label class="form-label">Total:</label>
            <input type="text" class="text-right fw-bold" :value="'$' + $formatNumber(totalIngreso)" readonly>
        </div>
    </div>
    <div class="nav-tabs p-1 mt-2">
        <div class="nav-item" :class="{ active: strTab == 'orden' }" @click="strTab = 'orden'">Orden de pago</div>
        <div class="nav-item" :class="{ active: strTab == 'retenciones' }" @click="strTab = 'retenciones'">Retenciones</div>
        <div class="nav-item" :class="{ active: strTab == 'iva' }" @click="strTab = 'iva'">IVA</div>
    </div>
    <div v-show="strTab == 'orden'">
        <h2 class="titulos m-0">Detalle recaudo<span v-if="objLiquidacion.lines.length">: {{ objLiquidacion.lines.length }} {{ objLiquidacion.lines.length == 1 ? 'ingreso' : 'ingresos' }}</span></h2>
        <div class="table-responsive" style="height: auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th class="text-nowrap" style="width: 1%;">Código</th>
                        <th>Ingreso</th>
                        <th class="text-nowrap" style="width: 1%;">Centro de costo</th>
                        <th class="text-nowrap" style="width: 1%;">Fuente</th>
                        <th class="text-nowrap" style="width: 1%;">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(linea, index) in objLiquidacion.lines" :key="index">
                        <td class="text-center">{{ linea.income_code }}</td>
                        <td>{{ linea.income_name }}</td>
                        <td class="text-center">{{ linea.cost_center }}</td>
                        <td class="text-center text-nowrap">{{ linea.source }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.total) }}</td>
                    </tr>
                    <tr v-if="!objLiquidacion.lines.length">
                        <td colspan="5" class="text-center">Seleccione la liquidación que se recauda.</td>
                    </tr>
                    <tr class="fw-bold bg-gray">
                        <td colspan="4" class="text-right">Total:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(totalLineas) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Son:</label>
                <input type="text" :value="strLetras" readonly>
            </div>
        </div>
    </div>
    <div v-show="strTab == 'retenciones'">
        <div class="d-flex flex-wrap">
            <div class="form-control w-50">
                <label class="form-label">Retención y descuento:</label>
                <select v-model="objRetencion.id" @change="elegirRetencion()">
                    <option value="">Seleccione ...</option>
                    <option v-for="retencion in arrRetencionesDisponibles" :key="retencion.id" :value="retencion.id">{{ retencion.code }} - {{ retencion.name }}</option>
                </select>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Porcentaje:</label>
                <input type="text" class="text-right" v-model="objRetencion.porcentaje">
            </div>
            <div class="form-control w-15">
                <label class="form-label">Valor:</label>
                <input type="text" class="text-right" v-model="objRetencion.valor" inputmode="decimal" @input="objRetencion.valor = soloDecimal(objRetencion.valor)" @keyup.enter="agregarRetencion()">
            </div>
            <div class="form-control justify-end" style="width: auto;">
                <button type="button" class="btn btn-primary" @click="agregarRetencion()">Agregar</button>
            </div>
        </div>
        <h2 class="titulos m-0 mt-2">Retenciones<span v-if="arrRetenciones.length">: {{ arrRetenciones.length }}</span></h2>
        <div class="table-responsive" style="height: auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Descuento</th>
                        <th class="text-nowrap" style="width: 1%;">%</th>
                        <th class="text-nowrap" style="width: 1%;">Valor</th>
                        <th style="width: 1%;"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(retencion, index) in arrRetenciones" :key="index">
                        <td>{{ retencion.name }}</td>
                        <td class="text-right text-nowrap">{{ retencion.percentage }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(retencion.value) }}</td>
                        <td class="text-center">
                            <button v-if="retencion.type == 'N'" type="button" class="btn btn-sm btn-danger" title="Quitar la retención" @click="eliminarRetencion(index)">Eliminar</button>
                            <span v-else class="badge badge-primary" title="Viene de la liquidación y no se puede quitar">Liquidación</span>
                        </td>
                    </tr>
                    <tr v-if="!arrRetenciones.length">
                        <td colspan="4" class="text-center">Sin retenciones.</td>
                    </tr>
                    <tr class="fw-bold bg-gray">
                        <td colspan="2" class="text-right">Total:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(totalRetenciones) }}</td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
    <div v-show="strTab == 'iva'">
        <div class="table-responsive" style="height: auto">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Concepto</th>
                        <th class="text-nowrap" style="width: 1%;">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(iva, index) in objLiquidacion.vat.rows" :key="index">
                        <td>{{ iva.name }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(iva.value) }}</td>
                    </tr>
                    <tr v-if="!objLiquidacion.vat.rows.length">
                        <td colspan="2" class="text-center">Sin IVA.</td>
                    </tr>
                    <tr class="fw-bold bg-gray">
                        <td class="text-right">Total:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(objLiquidacion.vat.total) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
<?php footerAdmin($data); ?>
