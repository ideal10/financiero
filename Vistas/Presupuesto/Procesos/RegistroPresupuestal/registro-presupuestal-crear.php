<?php headerAdmin($data);getModal("Presupuesto/modalCdpNomina");?>
<p class="ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label mb-0" for="">Fecha <span class="text-danger fw-bolder">*</span>:</label>
        <input  type="date" v-model="strFecha">
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">CDP <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" class="bg-warning cursor-pointer text-center" readonly :value="objCdp.codigo" @dblclick="isModalCdpNomina=true;getSearch(1,'cdps_nomina');">
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Fecha CDP:</label>
        <input  type="date" :value="objCdp.fecha" class="text-center" disabled>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Contrato:</label>
        <input  type="text" v-model="strContrato">
    </div>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="" >Solicita <span class="text-danger fw-bolder">*</span>:</label>
    <input  type="text" :value="objCdp.solicita" disabled>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="" >Objeto <span class="text-danger fw-bolder">*</span>:</label>
    <textarea row="5" v-model="objCdp.nombre"></textarea>
</div>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label mb-0" for="">Tercero <span class="text-danger fw-bolder">*</span>:</label>
        <div class="d-flex">
            <input type="text" class="bg-warning cursor-pointer w-25" readonly :value="objTercero.codigo" @dblclick="isModalTercero=true;">
            <input type="text" :value="objTercero.nombre" disabled>
        </div>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Banco:</label>
        <div class="d-flex">
            <input type="text" class="bg-warning cursor-pointer w-25" readonly :value="objBanco.cuenta" @dblclick="isModalBanco=true;">
            <input type="text" :value="objBanco.nombre" disabled>
        </div>
    </div>
</div>
<div class="table-responsive overflow-auto" style="height:40vh">

    <table class="table table-hover fw-normal" v-for="(data,index) in arrDetalle">
        <!-- <thead>
            
        </thead> -->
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
                            <option v-for="(banco,j) in data.bancos" :key="j">{{banco.cuenta+"-"+banco.nombre}}</option>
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
        </tbody>
    </table>
    <!-- <tr class="text-right fw-bold">
        <td colspan="8">Total:</td>
        <td>{{totalRp}}</td>
    </tr> -->
</div>

<!-- Modales -->
<div v-show="isModalTercero" class="modal z-2">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar tercero</h5>
                <button type="button" @click="isModalTercero=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="overflow-auto max-vh-50 overflow-x-hidden" >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th class="text-center">Documento</th>
                                <th>Nombre</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrTerceros" :key="index" @dblclick="selectItem(data,'terceros')">
                                <td class="text-center">{{data.codigo}}</td>
                                <td>{{data.nombre}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div v-show="isModalBanco" class="modal z-2">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar bancos</h5>
                <button type="button" @click="isModalBanco=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="overflow-auto max-vh-50 overflow-x-hidden" >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th class="text-center">Cuenta</th>
                                <th>Nombre</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrBancos" :key="index" @dblclick="selectItem(data,'bancos')">
                                <td>{{data.cuenta}}</td>
                                <td>{{data.nombre}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>
