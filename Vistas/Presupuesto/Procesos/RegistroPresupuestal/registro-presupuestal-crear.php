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
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Dependencia</th>
                <th>Medio de pago</th>
                <th>Vigencia del gasto</th>
                <th>CCPET</th>
                <th>BPIM</th>
                <th>Indicador</th>
                <th>Fuente</th>
                <th>CPC</th>
                <th>Valor</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrDetalle" :key="index" class="text-center"> 
                <td >{{data.dependencia}}</td>
                <td >{{data.medio_pago}}</td>
                <td >{{data.vigencia_gasto}}</td>
                <td >{{data.cuenta}}</td>
                <td >{{data.bpim}}</td>
                <td >{{data.indicador}}</td>
                <td >{{data.fuente}}</td>
                <td >{{data.cpc}}</td>
                <td class="text-right">{{$viewFormatNumber(data.valor)}}</td>
            </tr>
            <tr class="text-right fw-bold">
                <td colspan="8">Total:</td>
                <td>{{totalRp}}</td>
            </tr>
        </tbody>
    </table>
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
