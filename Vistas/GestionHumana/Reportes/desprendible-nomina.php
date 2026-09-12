<?php
    headerAdmin($data);
    getModal("modalContratosLaborales",$data);
    getModal("GestionHumana/modaTiposPagosNomina",$data);
?>
    <div>
        <div class="d-flex">
            <div class="form-control w-25">
                <label class="form-label " for="">Fecha inicial:</label>
                <input type="date" v-model="strFechaInicial" @change="genReporte()" >
            </div>
            <div class="form-control w-25">
                <label class="form-label" for="">Fecha final:</label>
                <input type="date" v-model="strFechaFinal" @change="genReporte()">
            </div>
            <div class="form-control w-25">
                <label class="form-label" for="">Mes:</label>
                <select v-model="intMes" @change="genReporte()">
                    <option value="">Todos</option>
                    <option v-for="(data,index) in arrMeses" :value="data.id" :key="index">{{data.nombre}}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="">Contrato:</label>
                <div class="d-flex">
                    <input type="text" class="w-25 bg-warning cursor-pointer" :value="objContrato.id" readonly @dblclick="isModalContratosLaborales=true;getSearch(1,'contratos_laborales');">
                    <input type="text" v-model="objContrato.nombre_tercero" disabled>
                </div>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control w-25">
                <label class="form-label " for="">CC/NIT:</label>
                <input type="text" :value="objContrato.tercero" disabled>
            </div>
            <div class="form-control w-25">
                <label class="form-label" for="">Dias laborados:</label>
                <input type="text" :value="objContrato.dias" disabled>
            </div>
            <div class="form-control w-25">
                <label class="form-label" for="">Cargo:</label>
                <input type="text" :value="objContrato.nombre_cargo" disabled>
            </div>
            <div class="form-control">
                <label class="form-label" for="">Tipo Pago:</label>
                <div class="d-flex">
                    <input type="text" class="w-25 bg-warning cursor-pointer" :value="objTipoPago.codigo" readonly @dblclick="isModalTiposPagosNomina=true;getSearch(1,'variables_de_pago');">
                    <input type="text" v-model="objTipoPago.nombre" disabled>
                </div>
            </div>
        </div>
    </div>
    <div class="table-responsive" style="height:55vh">
        <table class="table fw-normal" v-for="(cab,i) in arrReporte" :key="i">
            <thead>
                <tr>
                    <th colspan="3" class="text-center bg-primary fw-bold text-white">{{cab.titulo}}</th>
                </tr>
                <tr>
                    <th colspan="3" class="bg-white">{{cab.descripcion}}</th>
                </tr>
                <tr class="bg-secondary fw-bold">
                    <th class="text-center">Detalle</th>
                    <th class="text-center">Ingresos</th>
                    <th class="text-center">Descuentos</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(det,j) in cab.ingresos" :key="det.nombre" >
                    <td style="width:50%">{{det.nombre}}</td>
                    <td class="text-right">{{formatMoney(det.total)}}</td>
                    <td class="text-right">{{formatMoney(0)}}</td>
                </tr>
                <tr>
                    <td class="fw-bold">Total ingresos</td>
                    <td class="fw-bold text-right">{{formatMoney(cab.total_ingresos)}}</td>
                    <td class="text-right">{{formatMoney(0)}}</td>
                </tr>
                <tr v-for="(det,j) in cab.descuentos" :key="det.nombre" v-if="cab.descuentos.length > 0">
                    <td style="width:50%">{{det.nombre}}</td>
                    <td class="text-right">{{formatMoney(0)}}</td>
                    <td class="text-right">-{{formatMoney(det.total)}}</td>
                </tr>
                <tr>
                    <td class="fw-bold">Total descuentos</td>
                    <td class="text-right">{{formatMoney(0)}}</td>
                    <td class="fw-bold text-right">-{{formatMoney(cab.total_descuentos)}}</td>
                </tr>
                <tr>
                    <td colspan="2" class="fw-bold">Total a pagar</td>
                    <td class="fw-bold text-right">{{formatMoney(cab.total_neto)}}</td>
                </tr>
            </tbody>
        </table>
        <table class="table fw-normal" v-if="objContrato.id != ''">
            <thead>
                <tr>
                    <th colspan="2" class="text-center bg-primary fw-bold text-white">Total general</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td style="width:50%" class="fw-bold">Ingresos</td>
                    <td class="text-right fw-bold">{{formatMoney(objContrato.total_ingresos)}}</td>
                </tr>
                <tr>
                    <td style="width:50%" class="fw-bold">Descuentos</td>
                    <td class="text-right fw-bold">-{{formatMoney(objContrato.total_descuentos)}}</td>
                </tr>
                <tr>
                    <td style="width:50%" class="fw-bold">Neto</td>
                    <td class="text-right fw-bold">{{formatMoney(objContrato.neto)}}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
