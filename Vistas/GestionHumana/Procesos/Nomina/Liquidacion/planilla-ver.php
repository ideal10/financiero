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
<div class="d-flex flex-wrap gap-2 p-1">
    <norma-consulta v-for="(norma, clave) in objNormas" :key="clave" :etiqueta="'Norma: ' + norma.titulo" :norma="norma"></norma-consulta>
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
            <tr :class="[data.type=='total' ? 'bg-blue-light' : '']" v-for="(data,index) in arrLiquidacion">
                <td v-if="data.type!='total'">{{data.nombre}}</td>
                <td v-if="data.type!='total'">{{data.nombre_tercero}}</td>
                <td v-if="data.type!='total'">{{data.documento}}</td>
                <td v-if="data.type!='total'" class="text-right">{{$formatNumber(data.salario)}}</td>
                <td v-if="data.type!='total'" class="text-center">{{data.dias}}</td>
                <td v-if="data.type!='total'" class="text-right">{{$formatNumber(data.valor_ibc)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{$formatNumber(data.valor_ibc_para)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{$formatNumber(data.valor_ibc_arl)}}</td>
                <td v-if="data.type!='total'" class="text-right">
                    <div class="d-flex" style="width:150px;">
                        <div class="form-control">
                            <input type="text" class="text-right" @input="formatInputNumber(data,'valor_arl_formato','valor_arl')" v-model="data.valor_arl_formato">
                        </div>
                    </div>
                </td>
                <td v-if="data.type!='total'" class="text-right">{{$formatNumber(data.salud_empleado)}}</td>
                <td v-if="data.type!='total'" class="text-right">
                    <div class="d-flex" style="width:150px;">
                        <div class="form-control">
                            <input type="text" class="text-right" @input="formatInputNumber(data,'valor_salud_empresa_formato','valor_salud_empresa')" v-model="data.valor_salud_empresa_formato" >
                        </div>
                    </div>
                </td>
                <td v-if="data.type!='total'" class="text-right">{{$formatNumber(data.valor_total_salud)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{$formatNumber(data.pension_empleado)}}</td>
                <td v-if="data.type!='total'" class="text-right">{{$formatNumber(data.fondo_empleado)}}</td>
                <td v-if="data.type!='total'" class="text-right">
                    <div class="d-flex" style="width:150px;">
                        <div class="form-control">
                            <input type="text" class="text-right"  @input="formatInputNumber(data,'valor_pension_empresa_formato','valor_pension_empresa')"  v-model="data.valor_pension_empresa_formato">
                        </div>
                    </div>
                </td>
                <td v-if="data.type!='total'" class="text-right">{{$formatNumber(data.valor_total_pension)}}</td>
                <td v-if="data.type!='total'" class="text-right">
                    <div class="d-flex" style="width:150px;">
                        <div class="form-control">
                            <input type="text" class="text-right"  @input="formatInputNumber(data,'valor_aporte_ccf_formato','valor_aporte_ccf')" v-model="data.valor_aporte_ccf_formato">
                        </div>
                    </div>
                </td>
                <td v-if="data.type!='total'" class="text-right">
                    <div class="d-flex" style="width:150px;">
                        <div class="form-control">
                            <input type="text" class="text-right"  @input="formatInputNumber(data,'valor_aporte_sena_formato','valor_aporte_sena')" v-model="data.valor_aporte_sena_formato">
                        </div>
                    </div>
                </td>
                <td v-if="data.type!='total'" class="text-right">
                    <div class="d-flex" style="width:150px;">
                        <div class="form-control">
                            <input type="text" class="text-right"  @input="formatInputNumber(data,'valor_aporte_icbf_formato','valor_aporte_icbf')"  v-model="data.valor_aporte_icbf_formato">
                        </div>
                    </div>
                </td>
                <td v-if="data.type!='total'" class="text-right">
                    <div class="d-flex" style="width:150px;">
                        <div class="form-control">
                            <input type="text" class="text-right"  @input="formatInputNumber(data,'valor_aporte_inst_formato','valor_aporte_inst')" v-model="data.valor_aporte_inst_formato">
                        </div>
                    </div>
                </td>
                <td v-if="data.type!='total'" class="text-right">
                    <div class="d-flex" style="width:150px;">
                        <div class="form-control">
                            <input type="text" class="text-right"  @input="formatInputNumber(data,'valor_aporte_esap_formato','valor_aporte_esap')" v-model="data.valor_aporte_esap_formato">
                        </div>
                    </div>
                </td>

                <td v-if="data.type!='total'" class="text-right ">{{$formatNumber(data.valor_neto)}}</td>
                <td v-if="data.type!='total'" class="text-right ">{{$formatNumber(data.valor_empleado)}}</td>
                <td v-if="data.type!='total'" class="text-right ">{{$formatNumber(data.resultado)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold" colspan="8">Total</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{$formatNumber(data.total.total_arl)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{$formatNumber(data.total.valor_total_salud_empleado)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{$formatNumber(data.total.total_salud_empresa)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold bg-blue text-white">{{$formatNumber(data.total.valor_total_salud)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{$formatNumber(data.total.valor_total_pension_empleado)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{$formatNumber(data.total.valor_total_fondo_empleado)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{$formatNumber(data.total.total_pension_empresa)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold bg-blue text-white">{{$formatNumber(data.total.valor_total_pension)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{$formatNumber(data.total.total_aporte_ccf)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{$formatNumber(data.total.total_aporte_sena)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{$formatNumber(data.total.total_aporte_icbf)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{$formatNumber(data.total.total_aporte_inst)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold">{{$formatNumber(data.total.total_aporte_esap)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold bg-blue text-white">{{$formatNumber(data.total.total_neto)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold bg-blue text-white">{{$formatNumber(data.total.total_empleado)}}</td>
                <td v-if="data.type=='total'" class="text-right fw-bold bg-blue text-white">{{$formatNumber(data.total.total_resultado)}}</td>
            </tr>
            <tr class="bg-blue-light fw-bold" v-if="arrLiquidacion.length > 0">
                <td class="text-right" colspan="8">Neto</td>
                <td class="text-right">{{$formatNumber(totales.neto_arl)}}</td>
                <td class="text-right">{{$formatNumber(totales.neto_salud_empleado)}}</td>
                <td class="text-right">{{$formatNumber(totales.neto_salud_empresa)}}</td>
                <td class="text-right bg-blue text-white">{{$formatNumber(totales.neto_salud)}}</td>
                <td class="text-right">{{$formatNumber(totales.neto_pension_empleado)}}</td>
                <td class="text-right">{{$formatNumber(totales.neto_fsp)}}</td>
                <td class="text-right">{{$formatNumber(totales.neto_pension_empresa)}}</td>
                <td class="text-right bg-blue text-white">{{$formatNumber(totales.neto_pension)}}</td>
                <td class="text-right">{{$formatNumber(totales.neto_ccf)}}</td>
                <td class="text-right">{{$formatNumber(totales.neto_sena)}}</td>
                <td class="text-right">{{$formatNumber(totales.neto_icbf)}}</td>
                <td class="text-right">{{$formatNumber(totales.neto_inst)}}</td>
                <td class="text-right">{{$formatNumber(totales.neto_esap)}}</td>
                <td class="text-right bg-blue text-white">{{$formatNumber(totales.neto_total_pagado)}}</td>
                <td class="text-right bg-blue text-white">{{$formatNumber(totales.neto_empleado)}}</td>
                <td class="text-right bg-blue text-white">{{$formatNumber(totales.neto_resultado)}}</td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>