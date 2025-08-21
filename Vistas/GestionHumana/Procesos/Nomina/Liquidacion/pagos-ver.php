<?php headerAdmin($data);?>
<input type="hidden" value = "1" ref="tipoPago">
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
        <span :class="[txtEstado == 'S'  ? 'badge-success' : txtEstado == 'P' ? 'badge-primary' : 'badge-danger']" class="badge">{{ txtEstado == 'S' ? 'Activo'  : txtEstado=='P' ? 'Pagado' : 'Anulado'}}</span>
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
<!-- <div class="overflow-auto" style="height:60vh">
    <table class="table fw-normal">
        <thead class="text-center">
            <tr>
                <th>Tipo</th>
                <th>Empleado</th>
                <th>CC/NIT</th>
                <th>Básico</th>
                <th>Dias liquidados</th>
                <th>Valor</th>
                <th>IBC</th>
                <th>Salud</th>
                <th>Pensión</th>
                <th>FSP</th>
                <th>Retencion en la fuente</th>
                <th>Otras deducciones</th>
                <th>Total deducciones</th>
                <th>Neto a pagar</th>
            </tr>
        </thead>
        <tbody ref="tableData">
            <tr :class="[data.type=='total' ? 'bg-secondary' : '']" v-for="(data,index) in arrLiquidacion">
                <td v-if="data.type!='total'">{{data.nombre}}</td>
                <td v-if="data.type!='total'">{{data.nombre_tercero}}</td>
                <td v-if="data.type!='total'">{{data.documento}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.salario)}}</td>
                <td v-if="data.type!='total'" class="text-center">{{data.dias}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.total)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_ibc)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_salud_empleado)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_pension_empleado)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_fondo)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_retencion)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_descuento)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_total_descuentos)}}</td>
                <td v-if="data.type!='total'" class="text-right fw-bold">{{formatMoney(data.valor_neto)}}</td>

                <td v-if="data.type=='total'" class="text-right fw-bold" colspan="7">Total</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_salud_empleado)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_pension_empleado)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_fondo)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_retencion)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_otros_desc)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_descuentos)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_neto)}}</td>
            </tr>
            <tr class="bg-secondary fw-bold" v-if="arrLiquidacion.length > 0">
                <td class="text-right" colspan="7">Neto</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_salud_empleado)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_pension_empleado)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_fsp)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_retencion)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_otros_descuentos)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_total_descuentos)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_total_pagado)}}</td>
            </tr>
        </tbody>
    </table>
</div> -->
<div class="overflow-auto" style="height:60vh">
    <table class="table fw-normal">
        <thead class="text-center">
            <tr>
                <th>Tipo</th>
                <th>Empleado</th>
                <th>CC/NIT</th>
                <th>Básico</th>
                <th>Dias liquidados</th>
                <th>Valor</th>
                <th>IBC</th>
                <th>ARL</th>
                <th>Salud empleado</th>
                <th>Salud empresa</th>
                <th>Total salud</th>
                <th>Pensión empleado</th>
                <th>Pensión empresa</th>
                <th>Total pensión</th>
                <th>FSP</th>
                <th>Retencion en la fuente</th>
                <th>Otras deducciones</th>
                <th>Total deducciones</th>
                <th>CCF</th>
                <th>SENA</th>
                <th>ICBF</th>
                <th>Inst. Técnico</th>
                <th>ESAP</th>
                <th>Neto a pagar</th>
            </tr>
        </thead>
        <tbody ref="tableData">
            <tr :class="[data.type=='total' ? 'bg-secondary' : '']" v-for="(data,index) in arrLiquidacion">
                <td v-if="data.type!='total'">{{data.nombre}}</td>
                <td v-if="data.type!='total'">{{data.nombre_tercero}}</td>
                <td v-if="data.type!='total'">{{data.documento}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.salario)}}</td>
                <td v-if="data.type!='total'" class="text-center">{{data.dias}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.total)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_ibc)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_arl)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_salud_empleado)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_salud_empresa)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_total_salud)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_pension_empleado)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_pension_empresa)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_total_pension)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_fondo)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_retencion)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_descuento)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_total_descuentos)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_aporte_ccf)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_aporte_sena)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_aporte_icbf)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_aporte_inst)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_aporte_esap)}}</td>
                <td v-if="data.type!='total'" class="text-right fw-bold">{{formatMoney(data.valor_neto)}}</td>

                <td v-if="data.type=='total'" class="text-right fw-bold" colspan="7">Total</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_arl)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_salud_empleado)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_salud_empresa)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_salud)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_pension_empleado)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_pension_empresa)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_pension)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_fondo)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_retencion)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_otros_desc)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_descuentos)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_aporte_ccf)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_aporte_sena)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_aporte_icbf)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_aporte_inst)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_aporte_esap)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{formatMoney(data.total.total_neto)}}</td>
            </tr>
            <tr class="bg-secondary fw-bold" v-if="arrLiquidacion.length > 0">
                <td class="text-right" colspan="7">Neto</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_arl)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_salud_empleado)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_salud_empresa)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_total_salud)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_pension_empleado)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_pension_empresa)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_total_pension)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_fsp)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_retencion)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_otros_descuentos)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_total_descuentos)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_ccf)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_sena)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_icbf)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_inst)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_esap)}}</td>
                <td class="text-right">{{formatMoney(arrNeto.neto_total_pagado)}}</td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>