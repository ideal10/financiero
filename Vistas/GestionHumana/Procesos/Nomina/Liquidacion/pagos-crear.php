<?php headerAdmin($data); $retroactivo = !empty($data['retroactivo']);?>
<input type="hidden" value = "1" ref="tipoPago">
<?php if($retroactivo){ ?>
<input type="hidden" value="1" ref="retroactivo">
<p class="nota-ayuda">Escoja una nómina que se liquidó antes del aumento. Se paga la diferencia del sueldo, las incapacidades y los auxilios. Las vacaciones, primas y bonificaciones se ajustan en una preliquidación.</p>
<p v-for="aviso in arrAvisos" :key="aviso" class="nota-ayuda nota-ayuda--alerta" role="status">{{ aviso }} Revise que no se paguen dos veces.</p>
<?php } ?>
<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label">Fecha:</label>
        <input type="date" v-model="txtFecha">
    </div>
    <div class="form-control">
        <label class="form-label"><?= $retroactivo ? "Nóminas liquidadas:" : "Preliquidaciones:" ?></label>
        <select v-model="selectNovedad" @change="getSelectedNovedad">
            <option value="">Seleccione</option>
            <option v-for="(data,index) in arrNovedades" :value="data.id">{{data.id+" - "+data.nombre+" - "+data.vigencia+" - "+data.descripcion}}</option>
        </select>
    </div>
</div>
<div class="d-flex flex-wrap gap-2 p-1">
    <norma-consulta v-for="(norma, clave) in objNormas" :key="clave" :etiqueta="'Norma: ' + norma.titulo" :norma="norma"></norma-consulta>
</div>
<!--TABS-->
<div ref="rTabs" class="nav-tabs p-1">
    <div class="nav-item active" @click="showTab(1);">Pagos</div>
    <div class="nav-item" @click="showTab(2);"><?= $retroactivo ? "Aportes parafiscales" : "Descuentos" ?></div>
</div>
<div ref="rTabsContent" class="nav-tabs-content">
    <div class="nav-content active">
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
        </div>
    </div>
    <div class="nav-content">
        <div class="overflow-auto" style="height:60vh">
            <table class="table fw-normal">
                <?php if($retroactivo){ ?>
                <thead class="text-center">
                    <tr>
                        <th>Aportes parafiscales</th>
                        <th>Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(data,index) in arrParafiscales" :key="index">
                        <td>{{data.nombre}}</td>
                        <td class="text-right">{{formatMoney(data.valor)}}</td>
                    </tr>
                </tbody>
                <?php }else{ ?>
                <thead class="text-center">
                    <tr>
                        <th>Empleado</th>
                        <th>CC/NIT</th>
                        <th>Cuota</th>
                        <th>Descripción</th>
                        <th>Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(data,index) in arrDescuentos" :key="index">
                        <td v-if="data.type != 'total'">{{data.nombre}}</td>
                        <td v-if="data.type != 'total'">{{data.documento}}</td>
                        <td class="text-center" v-if="data.type != 'total'">{{data.cuota}}</td>
                        <td v-if="data.type != 'total'">{{data.descripcion}}</td>
                        <td class="text-right" v-if="data.type != 'total'">{{formatMoney(data.valor)}}</td>
                        <td colspan="4" v-if="data.type == 'total'" class="bg-secondary fw-bold text-right">Total</td>
                        <td v-if="data.type == 'total'" class="fw-bold text-right">{{formatMoney(data.valor)}}</td>
                    </tr>
                </tbody>
                <?php } ?>
            </table>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>
