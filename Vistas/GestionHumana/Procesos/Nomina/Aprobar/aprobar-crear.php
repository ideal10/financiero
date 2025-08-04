<?php headerAdmin($data);?>
<div class="d-flex w-50">
    <div class="form-control">
        <label class="form-label">Tipo de movimiento:</label>
        <select v-model="selectMovimiento">
            <option value="201">Crear documento</option>
            <option value="401">Reversar documento</option>
        </select>
    </div>
</div>
<div v-if="selectMovimiento == '201'">
    <p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
    <div class="d-flex">
        <div class="form-control w-50">
            <label class="form-label">Fecha <span class="text-danger fw-bolder">*</span>:</label>
            <input type="date" v-model="txtFecha">
        </div>
        <div class="form-control w-50">
            <label class="form-label">Liquidaciones <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="selectLiquidacion" @change="setLiquidacion">
                <option value="">Seleccione</option>
                <option v-for="(data,index) in arrLiquidaciones" :key="index" :value="data.nomina">{{data.nomina}}</option>
            </select>
        </div>
        <div class="form-control">
            <label class="form-label">Solicitud CDP</label>
            <div class="d-flex">
                <input disabled type="number" class="w-25 text-center" v-model="objLiquidacion.solicitud">
                <input disabled type="text" class="text-right" v-model="objLiquidacion.format_solicitud">
            </div>
        </div>
        <div class="form-control">
            <label class="form-label">CDP</label>
            <div class="d-flex">
                <input disabled type="number" class="w-25 text-center" v-model="objLiquidacion.cdp">
                <input disabled type="text" class="text-right" v-model="objLiquidacion.format_cdp">
            </div>
        </div>
        <div class="form-control">
            <label class="form-label">RP</label>
            <div class="d-flex">
                <input disabled type="number" class="w-25 text-center" v-model="objLiquidacion.rp">
                <input disabled type="text" class="text-right" v-model="objLiquidacion.format_rp">
            </div>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Descripción:</label>
            <input type="text" v-model="objLiquidacion.descripcion" disabled>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Tercero <span class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex">
                <input type="text" class="w-25 bg-warning cursor-pointer" v-model="objTercero.codigo" @dblclick="isModalTercero=true;" @change="search('cod_tercero')" >
                <input type="text" v-model="objTercero.nombre" disabled>
            </div>
        </div>
    </div>
</div>
<div v-else>
    <h2 class="titulos m-0">Reversar liquidación aprobada</h2>
    <p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Fecha <span class="text-danger fw-bolder">*</span>:</label>
            <input type="date" v-model="txtFechaRev">
        </div>
        <div class="form-control pb-3">
            <label class="form-label">Aprobadas <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="selectRevLiquidacion">
                <option value="">Seleccione</option>
                <option v-for="(data,index) in arrAprobados" :key="index" :value="data.id">{{"Aprobación "+data.id+" - liquidacion "+data.nomina}}</option>
            </select>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Descripción <span class="text-danger fw-bolder">*</span>:</label>
            <textarea rows="3" v-model="txtDescripcionRev"></textarea>
        </div>
    </div>
</div>
<div v-show="isModalTercero" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar terceros</h5>
                <button type="button" @click="isModalTercero=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-column">
                    <div class="form-control m-0 mb-3">
                        <input type="search" placeholder="Buscar" v-model="txtSearchTercero" @keyup="search('modal_tercero')" id="labelInputName">
                    </div>
                    <div class="form-control m-0 mb-3">
                        <label class="form-label" for="labelInputName">Resultados: <span class="fw-bold">{{txtResultadosTerceros}}</span></label>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Nombre</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrTercerosCopy" :key="index" @dblclick="selectItem(data)">
                                <td>{{data.codigo}}</td>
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
