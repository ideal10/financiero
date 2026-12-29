
<?php
headerAdmin($data);
getModal("modalTerceros");
getModal("modalCuentasBancarias");
?>

<div>
    <div class="d-flex">
        <div class="form-control w-15">
            <label class="form-label m-0">Fecha:<span class="text-danger fw-bolder">*</span></label>
            <input type="date" class="text-center" v-model="objEgreso.fecha" :disabled="objEgreso.estado !== 'S'">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li>
            </ul>
        </div>

        <div class="form-control w-15">
            <label class="form-label m-0">Vigencia:</label>
            <input type="text" v-model="objEgreso.vigencia" disabled>
        </div>

        <div class="form-control w-15">
            <label class="form-label m-0">Tipo egreso:</label>
            <input type="text" :value="objEgreso.tipo_egreso" disabled>
        </div>

        <div class="form-control w-15">
            <label class="form-label m-0">No. egreso:</label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="nextItem('prev')">&lt;</button>
                <input type="text" class="text-center" v-model="intConsecutivo" disabled>
                <button type="button" class="btn btn-primary" @click="nextItem('next')">&gt;</button>
            </div>
        </div>

        <div class="form-control w-35">
            <label class="form-label m-0">Tercero:<span class="text-danger fw-bolder">*</span></label>
            <div class="d-flex">
                <input type="text" class="w-60 bg-warning cursor-pointer" v-model="objEgreso.tercero" @dblclick="objEgreso.estado === 'S' && (isModalTercero=true, getSearch(1,'terceros'))" readonly>
                <input type="text" v-model="objEgreso.nombre_tercero" disabled>
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.tercero" :key="index">{{data}}</li>
            </ul>
        </div>

        <div class="form-control w-40">
            <label class="form-label m-0">Detalle Orden de Pago:<span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="objEgreso.detalleordenp" :disabled="objEgreso.estado !== 'S'">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.detalle" :key="index">{{data}}</li>
            </ul>
        </div>

        <div class="form-control w-15">
            <label class="form-label m-0">Estado:</label>
            <span class="badge" :class="objEgreso.estado == 'S' ? 'badge-success' : 'badge-danger'" style="height: 28px;"> {{objEgreso.estado == "S" ? "Activo" : "Anulado"}}</span>
        </div>
    </div>

    <h2 class="titulos m-0">Informacion del egreso</h2>

    <div v-if="objEgreso.tipo_egreso === 'apertura'" class="d-flex">
        <div class="form-control w-35">
            <label class="form-label m-0">Acto administrativo:</label>
            <input type="text" :value="objEgreso.actoadministrativo + ' - ' + objEgreso.nombre_acto" disabled>
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0">Valor acuerdo:</label>
            <input type="text" :value="$formatNumber(objEgreso.valoracto)" disabled>
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0">Forma de pago:<span class="text-danger fw-bolder">*</span></label>
            <select v-model="formaPago" class="form-select" :disabled="objEgreso.estado !== 'S'">
                <option value="cheque">Cheque</option>
                <option value="transferencia">Transferencia</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.formapago" :key="index"> {{data}} </li>
            </ul>
        </div>

        <div class="form-control w-15">
            <label class="form-label m-0 text-nowrap">No. Cheque / Transferencia:<span class="text-danger fw-bolder">*</span></label>
            <input type="text" maxlength="20" v-model="numFormaPago" :disabled="objEgreso.estado !== 'S'">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.numformapago" :key="index">{{data}}</li>
            </ul>
        </div>
    </div>

    <div v-if="objEgreso.tipo_egreso === 'apertura'" class="d-flex">
        <div class="form-control w-60">
            <label class="form-label m-0">Cuenta bancaria:<span class="text-danger fw-bolder">*</span></label>
            <div class="d-flex">
                <input type="text" class="w-35 bg-warning cursor-pointer" v-model="objEgreso.cuentabanco" @dblclick="objEgreso.estado === 'S' && (isModalCuentasBancarias=true, getSearch(1,'bancos'))" readonly>
                <input type="text" v-model="objEgreso.nombre_cuenta" disabled>
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.cuentabanco" :key="index">{{data}}</li>
            </ul>
        </div>

        <div v-if="objEgreso.estado === 'S'" class="form-control w-15">
            <label class="form-label m-0">Centro de costo:<span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectCentroCosto">
                <option value="" disabled>Seleccione</option>
                <option v-for="item in arrCentroCostos" :value="item.id_cc">{{item.id_cc + "-" + item.nombre}} </option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.centroCosto" :key="index">{{data}}</li>
            </ul>
        </div>

        <div v-if="objEgreso.estado === 'S'" class="form-control w-25">
            <label class="form-label m-0">Valor apertura:<span class="text-danger fw-bolder">*</span></label>
            <input type="text" class="text-right" @input="formatInputNumber(this, 'valor_formato', 'valor')" v-model="valor_formato">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.valor" :key="index">{{data}}</li>
            </ul>
        </div>

        <div v-if="objEgreso.estado === 'S'" class="form-control justify-between text-center w-15">
            <label class="form-label m-0"></label>
            <button type="button" class="btn btn-primary" @click="add()">Agregar Detalle</button>
        </div>
    </div>

    <div v-if="objEgreso.tipo_egreso === 'reintegro'" class="d-flex">
        <div class="form-control w-25">
            <label class="form-label m-0">Reintegro:</label>
            <input type="text"
                :value="objEgreso.reintegro + ' - ' + objEgreso.nombre_reintegro"
                disabled>
        </div>

        <div class="form-control w-35">
            <label class="form-label m-0">Valor reintegro:</label>
            <input type="text" :value="$formatNumber(objEgreso.valor_reintegro)" disabled>
        </div>

        <div class="form-control w-15">
            <label class="form-label m-0">Forma de pago:<span class="text-danger fw-bolder">*</span></label>
            <select v-model="formaPago" class="form-select" :disabled="objEgreso.estado !== 'S'">
                <option value="cheque">Cheque</option>
                <option value="transferencia">Transferencia</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.formapago" :key="index"> {{data}} </li>
            </ul>
        </div>

        <div class="form-control w-15">
            <label class="form-label m-0 text-nowrap">No. Cheque / Transferencia:<span class="text-danger fw-bolder">*</span></label>
            <input type="text" maxlength="20" v-model="numFormaPago" :disabled="objEgreso.estado !== 'S'">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.numformapago" :key="index">{{data}}</li>
            </ul>
        </div>

        <div class="form-control w-35">
            <label class="form-label m-0">Cuenta bancaria:<span class="text-danger fw-bolder">*</span></label>
            <div class="d-flex">
                <input type="text" class="w-35 bg-warning cursor-pointer" v-model="objEgreso.cuentabanco" @dblclick="objEgreso.estado === 'S' && (isModalCuentasBancarias=true, getSearch(1,'bancos'))" readonly>
                <input type="text" v-model="objEgreso.nombre_cuenta" disabled>
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.cuentabanco" :key="index">{{data}}</li>
            </ul>
        </div>
    </div>

    <h2 class="titulos m-0">Detalle</h2>

    <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
        <li class="text-danger" v-for="(data,index) in errores.detalles" :key="index">{{data}}</li>
    </ul>
     <div class="table-responsive overflow-auto" style="height:max(33vh, calc(100vh - 387px))">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Centro de costo</th>
                    <th>Nombre centro de costo</th>
                    <th v-if="objEgreso.tipo_egreso === 'reintegro'">Detalle</th>
                    <th>Valor</th>
                    <th v-if="objEgreso.tipo_egreso === 'apertura' && objEgreso.estado === 'S'">Opciones </th>
                </tr>
            </thead>

            <tbody>
                <tr v-for="(data,index) in detalles" :key="data.id || index">
                    <td class="text-center">{{data.cc}}</td>
                    <td>{{data.nombre_centro_costo}}</td>
                    <td v-if="objEgreso.tipo_egreso === 'reintegro'"> {{data.detalle_odp}} </td>
                    <td class="text-end">
                        <div v-if="objEgreso.tipo_egreso === 'apertura' && objEgreso.estado === 'S'" class="form-control">
                            <input v-if="objEgreso.estado === 'S'" type="text" class="text-right" @input="formatInputNumber(data,'valor_formato','valor')" v-model="data.valor_formato">
                        </div>
                        <span v-else>{{$formatNumber(data.valor)}}</span>
                    </td>
                    <td v-if="objEgreso.tipo_egreso === 'apertura' && objEgreso.estado === 'S'" class="text-center">
                        <boton @click="eliminarFila(index)" btn="eliminar"></boton>
                    </td>
                </tr>

                <tr>
                    <th v-if="objEgreso.tipo_egreso === 'reintegro'" colspan="2"></th>
                    <th v-else></th>
                    <th class="text-end">Total:</th>
                    <th class="text-end">{{$formatNumber(detalles.reduce((total, item) => total + Number(item.valor || 0), 0))}} </th>
                    <th v-if="objEgreso.tipo_egreso === 'apertura' && objEgreso.estado === 'S'"></th>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php
footerAdmin($data);
?>
