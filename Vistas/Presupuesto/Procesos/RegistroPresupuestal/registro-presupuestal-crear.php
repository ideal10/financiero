<?php headerAdmin($data);getModal("Presupuesto/modalCdpNomina");?>
<p class="ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label mb-0" for="">Fecha <span class="text-danger fw-bolder">*</span>:</label>
        <input  type="date" v-model="strFecha">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">CDP <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" class="bg-warning cursor-pointer text-center" readonly :value="objCdp.codigo" @dblclick="isModalCdpNomina=true;getSearch(1,'cdps_nomina');">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.cdp" :key="index">{{data}}</li>
            <li class="text-danger" v-for="(data,index) in errores.saldo" :key="index">{{data}}</li>
        </ul>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Fecha CDP:</label>
        <input  type="date" :value="objCdp.fecha" class="text-center" disabled>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Contrato <span class="text-danger fw-bolder">*</span>:</label>
        <input  type="text" v-model="strContrato">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.contrato" :key="index">{{data}}</li></ul>
    </div>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="" >Solicita:</label>
    <input  type="text" :value="objCdp.solicita" disabled>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="" >Objeto <span class="text-danger fw-bolder">*</span>:</label>
    <textarea row="5" v-model="objCdp.nombre"></textarea>
    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.objeto" :key="index">{{data}}</li></ul>
</div>
<div class="table-responsive overflow-auto" style="height:40vh">
    <table class="table table-hover fw-normal" v-for="(data,index) in arrDetalle">
        <tbody>
            <tr>
                <td class="bg-blue-light" style="width:5%">Nombre: </td>
                <td class="bg-blue-light" colspan="4" style="width:25%">{{data.nombre}}</td>
                <td class="bg-blue-light" style="width:5%">Documento: </td>
                <td class="bg-blue-light" >{{data.codigo}}</td>
                <td class="bg-blue-light" style="width:5%">Banco: </td>
                <td class="bg-blue-light" >
                    <div class="form-control">
                        <select v-model="data.banco.cuenta">
                            <option value="">Seleccione</option>
                            <option v-for="(banco,j) in data.bancos" :key="j" :value="banco.cuenta">{{banco.cuenta+"-"+banco.nombre}}</option>
                        </select>
                    </div>
                </td>
            </tr>
            <tr class="text-center">
                <td class="bg-blue-water">Dependencia</td>
                <td class="bg-blue-water">Medio de pago</td>
                <td class="bg-blue-water">Vigencia del gasto</td>
                <td class="bg-blue-water">CCPET</td>
                <td class="bg-blue-water">BPIM</td>
                <td class="bg-blue-water">Indicador</td>
                <td class="bg-blue-water">Fuente</td>
                <td class="bg-blue-water">CPC</td>
                <td class="bg-blue-water">Valor</td>
            </tr>
            <tr v-for="(detalle,k) in data.detalle" :key="k" class="text-center">
                <td>{{detalle.dependencia}}</td>
                <td>{{detalle.medio_pago}}</td>
                <td>{{detalle.vigencia_gasto}}</td>
                <td>{{detalle.cuenta}}</td>
                <td>{{detalle.bpim}}</td>
                <td>{{detalle.indicador}}</td>
                <td>{{detalle.fuente}}</td>
                <td>{{detalle.cpc}}</td>
                <td class="text-right">{{$viewFormatNumber(detalle.valor)}}</td>
            </tr>
            <tr class="text-right fw-bold">
                <td class="bg-blue-light" colspan="8">Total:</td>
                <td class="bg-blue-light">{{$viewFormatNumber(data.total)}}</td>
            </tr>
        </tbody>
    </table>
</div>

<?php footerAdmin($data); ?>
