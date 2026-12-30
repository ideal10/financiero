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
<div class="d-flex flex-wrap gap-2 p-1">
    <norma-consulta v-for="(norma, clave) in objNormas" :key="clave" :etiqueta="'Norma: ' + norma.titulo" :norma="norma"></norma-consulta>
</div>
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
        <tr :class="[data.type=='total' ? 'bg-blue-light' : '']" v-for="(data,index) in arrLiquidacion">
            <td v-if="data.type!='total'">{{data.nombre}}</td>
            <td v-if="data.type!='total'">{{data.nombre_tercero}}</td>
            <td v-if="data.type!='total'">{{data.documento}}</td>
            <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.salario)}}</td>
            <td v-if="data.type!='total'" class="text-center">{{data.dias}}</td>
            <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.total)}}</td>
            <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_ibc)}}</td>
            <td v-if="data.type!='total'" class="text-right">
                <div class="d-flex" style="width:150px;">
                    <div class="form-control">
                        <input type="text" class="text-right"  v-model="data.valor_salud_empleado_formato" @input="formatInputNumber(data,'valor_salud_empleado_formato','valor_salud_empleado')">
                    </div>
                </div>
            </td>
            <td v-if="data.type!='total'" class="text-right">
                <div class="d-flex" style="width:150px;">
                    <div class="form-control">
                        <input type="text" class="text-right"  v-model="data.valor_pension_empleado_formato" @input="formatInputNumber(data,'valor_pension_empleado_formato','valor_pension_empleado')">
                    </div>
                </div>
            </td>
            <td v-if="data.type!='total'" class="text-right">
                <div class="d-flex" style="width:150px;">
                    <div class="form-control">
                        <input type="text" class="text-right"  v-model="data.valor_fondo_formato" @input="formatInputNumber(data,'valor_fondo_formato','valor_fondo')">
                    </div>
                </div>
            </td>
            <td v-if="data.type!='total'" class="text-right">{{$formatNumber(data.valor_retencion)}}</td>
            <td v-if="data.type!='total'" class="text-right">{{$formatNumber(data.valor_descuento)}}</td>
            <td v-if="data.type!='total'" class="text-right">{{formatMoney(data.valor_total_descuentos)}}</td>
            <td v-if="data.type!='total'" class="text-right fw-bold">{{$formatNumber(data.valor_neto)}}</td>

            <td v-if="data.type=='total'" class="text-right fw-bold" colspan="7">Total</td>
            <td v-if="data.type=='total'" class="text-right fw-bold">{{$formatNumber(data.total.total_salud_empleado)}}</td>
            <td v-if="data.type=='total'" class="text-right fw-bold">{{$formatNumber(data.total.total_pension_empleado)}}</td>
            <td v-if="data.type=='total'" class="text-right fw-bold">{{$formatNumber(data.total.total_fondo)}}</td>
            <td v-if="data.type=='total'" class="text-right fw-bold">{{$formatNumber(data.total.total_retencion)}}</td>
            <td v-if="data.type=='total'" class="text-right fw-bold">{{$formatNumber(data.total.total_otros_desc)}}</td>
            <td v-if="data.type=='total'" class="text-right fw-bold">{{$formatNumber(data.total.total_descuentos)}}</td>
            <td v-if="data.type=='total'" class="text-right fw-bold">{{$formatNumber(data.total.total_neto)}}</td>
        </tr>
        <tr class="bg-blue-light fw-bold" v-if="arrLiquidacion.length > 0">
            <td class="text-right" colspan="7">Neto</td>
            <td class="text-right">{{$formatNumber(totales.neto_salud_empleado)}}</td>
            <td class="text-right">{{$formatNumber(totales.neto_pension_empleado)}}</td>
            <td class="text-right">{{$formatNumber(totales.neto_fsp)}}</td>
            <td class="text-right">{{$formatNumber(totales.neto_retencion)}}</td>
            <td class="text-right">{{$formatNumber(totales.neto_otros_descuentos)}}</td>
            <td class="text-right">{{$formatNumber(totales.neto_total_descuentos)}}</td>
            <td class="text-right">{{$formatNumber(totales.neto_total_pagado)}}</td>
        </tr>
    </tbody>
</table>
<?php footerAdmin($data); ?>