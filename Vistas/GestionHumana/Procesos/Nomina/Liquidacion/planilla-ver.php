<?php headerAdmin($data);?>
<input type="hidden" value = "2" ref="tipoPago">
<div class="d-flex">
    <div class="form-control w-50">
        <label class="form-label" for="">Código:</label>
        <div class="d-flex">
            <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
            <input type="text"  style="text-align:center;" v-model="txtConsecutivo" @change="nextItem()">
            <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
        </div>
    </div>
    <div class="form-control w-25">
        <label class="form-label">Estado:</label>
        <span :class="[txtEstado == 'S'  ? 'badge-success' : txtEstado == 'P' ? 'badge-primary' : 'badge-danger']" class="badge">{{ txtEstado == 'S' ? 'Activo'  : txtEstado=='P' ? 'Aprobado' : 'Anulado'}}</span>
    </div>
    <div class="form-control">
        <label class="form-label">Fecha:</label>
        <input type="date" disabled v-model="txtFecha">
    </div>
    <div class="form-control">
        <label class="form-label">Vigencia:</label>
        <input type="text" disabled v-model="txtVigencia">
    </div>
    <div class="form-control">
        <label class="form-label">Mes:</label>
        <input type="text" disabled v-model="txtMes">
    </div>
</div>
<div class="overflow-auto" style="height:60vh">
    <table class="table fw-normal">
        <thead class="text-center">
            <tr>
                <th>Tipo</th>
                <th>Empleado</th>
                <th>CC/NIT</th>
                <th>Básico</th>
                <th>Dias liquidados</th>
                <th>IBC</th>
                <th>Base Parafiscales</th>
                <th>Base ARP</th>
                <th>ARP</th>
                <th>Salud empleado</th>
                <th>Salud empresa</th>
                <th class="bg-blue text-white">Total salud</th>
                <th>Pensión empleado</th>
                <th>FSP</th>
                <th>Pensión empresa</th>
                <th class="bg-blue text-white">Total pensión</th>
                <th>CCF</th>
                <th>SENA</th>
                <th>ICBF</th>
                <th>Inst. Técnico</th>
                <th>ESAP</th>
                <th class="bg-blue text-white">Neto empresa</th>
                <th class="bg-blue text-white">Neto empleado</th>
                <th class="bg-blue text-white">Neto</th>
            </tr>
        </thead>
        <tbody ref="tableData">
            <tr :class="[data.type=='total' ? 'bg-secondary' : '']" v-for="(data,index) in arrLiquidacion">
                <td v-if="data.type!='total'">{{data.nombre}}</td>
                <td v-if="data.type!='total'">{{data.nombre_tercero}}</td>
                <td v-if="data.type!='total'">{{data.documento}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.salario)}}</td>
                <td v-if="data.type!='total'" class="text-center">{{data.dias}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_ibc)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_ibc_para)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_ibc_arl)}}</td>
                <td v-if="data.type!='total'" class="text-right">
                    <div class="d-flex" style="width:150px;">
                        <div class="form-control">
                            <input type="text" class="text-right"  v-model="data.valor_arl_formato" @keyup="updateValores">
                        </div>
                    </div>
                </td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.salud_empleado)}}</td>
                <td v-if="data.type!='total'" class="text-right">
                    <div class="d-flex" style="width:150px;">
                        <div class="form-control">
                            <input type="text" class="text-right"  v-model="data.valor_salud_empresa_formato" @keyup="updateValores">
                        </div>
                    </div>
                </td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_total_salud)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.pension_empleado)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.fondo_empleado)}}</td>
                <td v-if="data.type!='total'" class="text-right">
                    <div class="d-flex" style="width:150px;">
                        <div class="form-control">
                            <input type="text" class="text-right"  v-model="data.valor_pension_empresa_formato" @keyup="updateValores">
                        </div>
                    </div>
                </td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_total_pension)}}</td>

                <td v-if="data.type!='total'" class="text-right">
                    <div class="d-flex" style="width:150px;">
                        <div class="form-control">
                            <input type="text" class="text-right"  v-model="data.valor_aporte_ccf_formato" @keyup="updateValores">
                        </div>
                    </div>
                </td>
                <td v-if="data.type!='total'" class="text-right">
                    <div class="d-flex" style="width:150px;">
                        <div class="form-control">
                            <input type="text" class="text-right"  v-model="data.valor_aporte_sena_formato" @keyup="updateValores">
                        </div>
                    </div>
                </td>
                <td v-if="data.type!='total'" class="text-right">
                    <div class="d-flex" style="width:150px;">
                        <div class="form-control">
                            <input type="text" class="text-right"  v-model="data.valor_aporte_icbf_formato" @keyup="updateValores">
                        </div>
                    </div>
                </td>
                <td v-if="data.type!='total'" class="text-right">
                    <div class="d-flex" style="width:150px;">
                        <div class="form-control">
                            <input type="text" class="text-right"  v-model="data.valor_aporte_inst_formato" @keyup="updateValores">
                        </div>
                    </div>
                </td>
                <td v-if="data.type!='total'" class="text-right">
                    <div class="d-flex" style="width:150px;">
                        <div class="form-control">
                            <input type="text" class="text-right"  v-model="data.valor_aporte_esap_formato" @keyup="updateValores">
                        </div>
                    </div>
                </td>

                <td v-if="data.type!='total'" class="text-right ">{{formatMoney(data.valor_neto)}}</td>
                <td v-if="data.type!='total'" class="text-right ">{{formatMoney(data.valor_empleado)}}</td>
                <td v-if="data.type!='total'" class="text-right ">{{formatMoney(data.resultado)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold" colspan="8">Total</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_arl)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.valor_total_salud_empleado)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_salud_empresa)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold bg-blue text-white">{{formatMoney(data.total.valor_total_salud)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.valor_total_pension_empleado)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.valor_total_fondo_empleado)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_pension_empresa)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold bg-blue text-white">{{formatMoney(data.total.valor_total_pension)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_aporte_ccf)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_aporte_sena)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_aporte_icbf)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_aporte_inst)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_aporte_esap)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold bg-blue text-white">{{formatMoney(data.total.total_neto)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold bg-blue text-white">{{formatMoney(data.total.total_empleado)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold bg-blue text-white">{{formatMoney(data.total.total_resultado)}}</td>
            </tr>
            <tr class="bg-secondary fw-bold" v-if="arrLiquidacion.length > 0">
                <td class="text-right" colspan="8">Neto</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_arl)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.valor_neto_salud_empleado)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_salud_empresa)}}</td>
                <td class="text-right bg-blue text-white">{{formatMoney(arrNeto.valor_neto_salud)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.valor_neto_pension_empleado)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.valor_neto_fondo_empleado)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_pension_empresa)}}</td>
                <td class="text-right bg-blue text-white">{{formatMoney(arrNeto.valor_neto_pension)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_ccf)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_sena)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_icbf)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_inst)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_esap)}}</td>
                <td class="text-right bg-blue text-white">{{formatMoney(arrNeto.neto_total_pagado)}}</td>
                <td class="text-right bg-blue text-white">{{formatMoney(arrNeto.neto_empleado)}}</td>
                <td class="text-right bg-blue text-white">{{formatMoney(arrNeto.neto_resultado)}}</td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>