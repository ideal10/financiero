<?php headerAdmin($data);?>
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
        <span :class="[txtEstado == 'S' && txtNom == 0  ? 'badge-success' : txtEstado=='P' ? 'badge-primary' : txtNom > 0 && txtEstado == 'S' ? 'badge-warning' : 'badge-danger']"class="badge">{{ txtEstado == 'S' && txtNom==0 ? 'Activo' : txtEstado=='P' ? 'Pagado' : txtNom > 0 && txtEstado == 'S' ? 'Liquidado' : 'Inactivo' }}</span>
    </div>
    <div class="form-control w-25">
        <label class="form-label">Fecha <span class="text-danger fw-bolder">*</span>:</label>
        <input type="date" v-model="txtFecha">
    </div>
    <div class="form-control" v-if="txtNom == 0">
        <label class="form-label">Preliquidaciones <span class="text-danger fw-bolder">*</span>:</label>
        <select v-model="selectNovedad" disabled>
            <option value="">Seleccione</option>
            <option v-for="(data,index) in arrNovedades" :value="data.id">{{data.id+" - "+data.nombre+" - "+data.vigencia+" - "+data.descripcion}}</option>
        </select>
    </div>
    <div class="form-control" v-if="txtNom != 0">
        <label class="form-label">Preliquidación <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" disabled v-model="selectNovedad">
    </div>
</div>
<div class="overflow-auto" style="height:60vh">
    <table class="table fw-normal">
        <thead class="text-center">
            <tr>
                <th rowspan="2">Empleado</th>
                <th rowspan="2">CC/NIT</th>
                <th rowspan="2">Pagos en el mes</th>
                <th rowspan="2">Factor salarial</th>
                <th colspan="3">Ingresos no constitutivos de renta</th>
                <th rowspan="2">Total ingresos no constitutivos</th>
                <th rowspan="2">Neto</th>
                <th rowspan="2">Derecho a dependientes</th>
                <th rowspan="2">Deducciones</th>
                <th rowspan="2">Neto menos deducciones</th>
                <th rowspan="2">Renta exenta 25%</th>
                <th rowspan="2">Limite general</th>
                <th rowspan="2">Base gravable</th>
                <th rowspan="2">Porcentaje</th>
                <th rowspan="2">Retención</th>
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
                <td>
                    <div class="d-flex" >
                        <div class="form-control" style="width:150px;">
                            <select v-model="data.dependiente" @change="getSelectedNovedad()">
                                <option value="S">Si</option>
                                <option value="N">No</option>
                            </select>
                        </div>
                    </div>
                </td>
                <td class="text-right">{{formatMoney(data.deducciones)}}</td>
                <td class="text-right">{{formatMoney(data.total_neto)}}</td>
                <td class="text-right">{{formatMoney(data.renta_exenta)}}</td>
                <td class="text-right">{{formatMoney(data.limite)}}</td>
                <td class="text-right">{{formatMoney(data.base_retencion)}}</td>
                <td class="text-center">{{data.porcentaje}}%</td>
                <td class="text-right">{{formatMoney(data.total_retenido)}}</td>
                <td>
                    <div class="d-flex" >
                        <div class="form-control" style="width:150px;">
                            <input type="text" class="text-right" v-model="data.retencion_formato" @keyup="updateRetencion()">
                        </div>
                    </div>
                </td>
                <td>
                    <div class="d-flex">
                        <div class="form-control" style="width:150px;">
                            <select v-model="data.tipo_pago">
                                <option v-for="(variable,i) in data.variables" :value="variable.codigo" :key="i">{{variable.codigo+"-"+variable.nombre}}</option>
                            </select>
                        </div>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>
