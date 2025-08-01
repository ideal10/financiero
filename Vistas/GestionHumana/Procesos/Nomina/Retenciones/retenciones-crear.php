<?php headerAdmin($data);?>
<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label">Fecha <span class="text-danger fw-bolder">*</span>:</label>
        <input type="date" v-model="txtFecha">
    </div>
    <div class="form-control">
        <label class="form-label">Preliquidaciones <span class="text-danger fw-bolder">*</span>:</label>
        <select v-model="selectNovedad" @change="getSelectedNovedad">
            <option value="">Seleccione</option>
            <option v-for="(data,index) in arrNovedades" :value="data.id">{{data.id+" - "+data.nombre+" - "+data.vigencia+" - "+data.descripcion}}</option>
        </select>
    </div>
</div>
<div class="overflow-auto" style="height:60vh">
    <table class="table fw-normal">
        <thead class="text-center">
            <tr>
                <th rowspan="2">Empleado</th>
                <th rowspan="2">CC/NIT</th>
                <th rowspan="2">Total devengado</th>
                <th rowspan="2">Factor salarial</th>
                <th colspan="3">Ingresos no constitutivos de renta</th>
                <th rowspan="2">Total ingresos no constitutivos</th>
                <th rowspan="2">Ingresos netos</th>
                <th rowspan="2">Deducciones</th>
                <th rowspan="2">Ingreso neto - deducciones</th>
                <th rowspan="2">25% renta exenta</th>
                <th rowspan="2">subtotal</th>
                <th rowspan="2">Base de retención</th>
                <th rowspan="2">UVT</th>
                <th rowspan="2">Total UVT</th>
                <th rowspan="2">Total retención mensual</th>
                <th rowspan="2">Retención manual</th>
                <th rowspan="2">Tipo pago</th>
            </tr>
            <tr>
                <th>Salud</th>
                <th>Pensión</th>
                <th>FSP</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrData" v-if="arrData.length > 0">
                <td>{{data.nombre}}</td>
                <td>{{data.documento}}</td>
                <td class="text-right">{{formatMoney(data.devengado)}}</td>
                <td class="text-right">{{formatMoney(data.factor)}}</td>
                <td class="text-right">{{formatMoney(data.salud)}}</td>
                <td class="text-right">{{formatMoney(data.pension)}}</td>
                <td class="text-right">{{formatMoney(data.fsp)}}</td>
                <td class="text-right">{{formatMoney(data.total_no_constitutivo)}}</td>
                <td class="text-right">{{formatMoney(data.total_ingreso_neto)}}</td>
                <td class="text-right">{{formatMoney(data.deducciones)}}</td>
                <td class="text-right">{{formatMoney(data.total_neto)}}</td>
                <td class="text-right">{{formatMoney(data.renta_exenta)}}</td>
                <td class="text-right">{{formatMoney(data.subtotal)}}</td>
                <td class="text-right">{{formatMoney(data.base_retencion)}}</td>
                <td class="text-center">{{data.base_uvt}}</td>
                <td class="text-center">{{data.total_uvt_retenido}}</td>
                <td class="text-right">{{formatMoney(data.total_retenido)}}</td>
                <td><div class="d-flex"><div class="form-control"><input type="text" class="text-right" v-model="data.retencion_formato" @keyup="updateRetencion()"></div></div></td>
                <td>
                    <div class="d-flex">
                        <div class="form-control">
                            <select v-model="data.tipo_pago">
                                <option v-for="(variable,i) in data.variables" :value="variable.codigo" :key="i">{{variable.codigo+"-"+variable.nombre}}</option>
                            </select>
                        </div>
                    </div>
                </td>
            </tr>
            <tr v-if="arrData.length == 0">
                <td colspan="20" class="fw-bold text-center">La novedad seleccionada no tiene empleados que aplique retenciones.</td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>
