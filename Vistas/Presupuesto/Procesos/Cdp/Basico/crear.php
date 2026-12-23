<?php headerAdmin(['seccion' => 'Presupuesto › Procesos'] + $data); ?>
<?php require __DIR__.'/_modales.php'; ?>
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
        <h2 class="titulos m-0 mt-2">Certificado de disponibilidad presupuestal</h2>
        <div class="d-flex flex-wrap">
            <div class="form-control w-10">
                <label class="form-label">Consecutivo:</label>
                <input type="text" class="text-center" :value="intConsecutivo" disabled>
            </div>
            <div class="form-control w-15">
                <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" v-model="strFecha" @change="cambiarFecha()">
            </div>
            <div class="form-control w-10">
                <label class="form-label">Vigencia:</label>
                <input type="text" class="text-center" :value="vigencia" disabled>
            </div>
            <div class="form-control w-65">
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

<?php require dirname(__DIR__).'/_rubro.php'; ?>

        <h2 class="titulos m-0 mt-2">Detalle del CDP<span v-if="arrLineas.length">: {{ arrLineas.length }} {{ arrLineas.length == 1 ? 'línea' : 'líneas' }}</span></h2>
        <div class="table-responsive" style="height: auto;">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Rubro</th>
                        <th>Fuente</th>
                        <th>Dependencia</th>
                        <th>Vigencia del gasto / medio de pago</th>
                        <th>Complementarios</th>
                        <th class="text-nowrap" style="width: 1%;">Valor</th>
                        <th style="width: 1%;"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(linea, index) in arrLineas" :key="index">
                        <td>
                            <small class="text-secondary">{{ linea.names.expense_type }}</small><br>
                            <template v-if="linea.project">
                                {{ linea.project }} - {{ linea.names.proyecto }}<br>
                                <small>Programático: {{ linea.program }} - {{ linea.names.programatico }}</small><br>
                                <small>Cuenta: {{ linea.account }} - {{ linea.names.cuenta }}</small>
                            </template>
                            <template v-else>{{ linea.account }} - {{ linea.names.cuenta }}</template>
                        </td>
                        <td>{{ linea.source }}<span v-if="linea.names.fuente"> - {{ linea.names.fuente }}</span></td>
                        <td>{{ linea.budget_section }} - {{ linea.names.budget_section }}</td>
                        <td>{{ linea.names.expense_validity }}<br><small>{{ linea.payment_method }}</small></td>
                        <td class="text-nowrap">
                            <small v-if="linea.cpc">CPC: {{ linea.cpc }}<br></small>
                            <small>DIVIPOLA: {{ linea.divipola }}</small><br>
                            <small>CHIP: {{ linea.chip }}</small>
                        </td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.value) }}</td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-danger" title="Quitar la línea" @click="arrLineas.splice(index, 1)">Eliminar</button>
                        </td>
                    </tr>
                    <tr v-if="!arrLineas.length">
                        <td colspan="7" class="text-center">Agregue las cuentas que se certifican.</td>
                    </tr>
                    <tr class="fw-bold bg-gray">
                        <td colspan="5" class="text-right">Total:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(totalLineas) }}</td>
                        <td></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Reversar (401 total, 402 parcial) -->
    <div v-show="strTipoMovimiento != '201'">
        <h2 class="titulos m-0 mt-2">Reversión</h2>
        <div class="d-flex flex-wrap">
            <div class="form-control w-15">
                <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" v-model="strFechaReversion" @change="limpiarReversion()">
            </div>
            <div class="form-control w-10">
                <label class="form-label">Vigencia:</label>
                <input type="text" class="text-center" :value="vigenciaReversion" disabled>
            </div>
            <div class="form-control w-15">
                <label class="form-label">N° CDP<span class="text-danger fw-bolder">*</span>:</label>
                <input type="text" class="text-center colordobleclik" title="Doble clic para buscar el CDP" v-model="strCdpReversion" @change="getCdp()" @dblclick="abrirModal('cdp')" autocomplete="off">
            </div>
            <div class="form-control w-15">
                <label class="form-label">Fecha del CDP:</label>
                <input type="text" class="text-center" :value="objCdp ? fechaDmy(objCdp.date) : ''" disabled>
            </div>
            <div class="form-control w-45">
                <label class="form-label">Solicita:</label>
                <input type="text" :value="objCdp ? objCdp.requestedBy : ''" disabled>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Objeto del CDP:</label>
                <textarea class="form-textarea" rows="2" :value="objCdp ? objCdp.purpose : ''" disabled></textarea>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label">Descripción de la reversión<span class="text-danger fw-bolder">*</span>:</label>
                <textarea class="form-textarea" rows="2" v-model="strDescripcion"></textarea>
            </div>
        </div>

        <h2 class="titulos m-0 mt-2">Detalle a reversar<span v-if="arrLineasReversion.length">: {{ arrLineasReversion.length }} {{ arrLineasReversion.length == 1 ? 'línea' : 'líneas' }}</span></h2>
        <div class="table-responsive" style="height: auto;">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Rubro</th>
                        <th>Fuente</th>
                        <th>Dependencia</th>
                        <th>Vigencia del gasto / medio de pago</th>
                        <th>Complementarios</th>
                        <th class="text-nowrap" style="width: 1%;">Saldo</th>
                        <th class="text-nowrap" style="width: 12%;">Valor a reversar</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="linea in arrLineasReversion" :key="linea.id">
                        <td>
                            <small class="text-secondary">{{ linea.expenseType }}</small><br>
                            <template v-if="linea.project">
                                {{ linea.project }}<br>
                                <small>Programático: {{ linea.program }}</small><br>
                                <small>Cuenta: {{ linea.account }}</small>
                            </template>
                            <template v-else>{{ linea.account }}</template>
                        </td>
                        <td>{{ linea.source }}</td>
                        <td class="text-center">{{ linea.budgetSection }}</td>
                        <td class="text-center">{{ linea.expenseValidity }}<br><small>{{ linea.paymentMethod }}</small></td>
                        <td>
                            <small v-if="linea.productOrService">CPC: {{ linea.productOrService }}<span v-if="linea.cpcName"> - {{ linea.cpcName }}</span><br></small>
                            <small class="text-nowrap">DIVIPOLA: {{ linea.divipola }}</small><br>
                            <small class="text-nowrap">CHIP: {{ linea.chip }}</small>
                        </td>
                        <td class="text-right text-nowrap">${{ $formatNumber(linea.balance) }}</td>
                        <td>
                            <input type="text" class="text-right" :value="conMiles(objValoresReversion[linea.id])" inputmode="decimal" @input="escribirMonto($event, objValoresReversion, linea.id)" @change="validarValorReversion(linea)">
                        </td>
                    </tr>
                    <tr v-if="!arrLineasReversion.length">
                        <td colspan="7" class="text-center">Escoja el CDP que se reversa.</td>
                    </tr>
                    <tr v-else class="fw-bold bg-gray">
                        <td colspan="6" class="text-right">Total a reversar:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(totalReversion) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
<?php footerAdmin($data); ?>
