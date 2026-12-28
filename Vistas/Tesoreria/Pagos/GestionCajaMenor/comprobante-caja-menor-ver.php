<?php
headerAdmin($data);
getModal("modalTerceros");
getModal("Contabilidad/modalCuentasContables",$data);
?>
<div>
    <div class="d-flex">

        <div class="form-control w-15">
            <label class="form-label m-0">No. comprobante:</label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="nextItem('prev')">&lt;</button>
                <input type="text" class="text-center" v-model="objComprobante.id_cajamenor" disabled>
                <button type="button" class="btn btn-primary" @click="nextItem('next')">&gt;</button>
            </div>
        </div>
        <div class="form-control w-15">
            <label class="form-label m-0">Fecha:<span class="text-danger fw-bolder">*</span></label>
            <input type="date" class="text-center" v-model="objComprobante.fecha" :disabled="objComprobante.tiene_egreso == 1 || objComprobante.estado !== '1' || objComprobante.finaliza == 1 ">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li>
            </ul>
        </div>

        <div class="form-control w-75">
            <label class="form-label m-0">Objeto:<span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="objComprobante.objeto" :disabled="objComprobante.tiene_egreso == 1 || objComprobante.estado !== '1' || objComprobante.finaliza == 1 ">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.objeto" :key="index">{{data}}</li>
            </ul>
        </div>
        
        <div class="form-control w-15">
            <label for="finaliza" class="form-label m-0">Liberar:</label>
            <div class="d-flex">
                <label for="finaliza" class="form-switch">
                    <input type="checkbox" id="finaliza" v-model="objComprobante.finaliza" :true-value="1" :false-value="0" :disabled="objComprobante.tiene_egreso == 1 || objComprobante.estado !== '1'">
                    <span></span>
                </label>
            </div>
        </div>

        <div class="form-control w-15">
            <label class="form-label m-0">Estado:</label>
                <span class="badge" :class="objComprobante.estado == 1 ? 'badge-success' : 'badge-danger'" style= "height: 28px;">{{objComprobante.estado == 1 ? "Activo" : "Anulado"}}</span>
        </div>
    </div>

    <h2 class="titulos m-0">Información del comprobante</h2>    
    <div class="d-flex">
            <div class="form-control">
                <label class="form-label m-0">Tercero <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text" class="bg-warning cursor-pointer w-50" v-model="objTerceros.cedulanit" @dblclick="isModalTercero=true;getSearch(1,'terceros')" :disabled="objComprobante.tiene_egreso == 1 || objComprobante.estado !== '1' || objComprobante.finaliza == 1 ">
                    <input type="text" :value="objTerceros.nombre" disabled>
                </div>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.tercero" :key="index">{{data}}</li></ul>
            </div>
            <div class="form-control">
               <label class="form-label m-0">Cuenta:<span class="text-danger fw-bolder">*</span></label>
                <div class="d-flex">
                    <input type="number" class="w-50 bg-warning cursor-pointer" v-model="objCuentasContables.cuenta" @dblclick="isModalCuentasContables=true; getSearch(1,'cuentas_contables')" readonly :disabled="objComprobante.tiene_egreso == 1 || objComprobante.estado !== '1' || objComprobante.finaliza == 1 ">
                    <input type="text" v-model="objCuentasContables.nombre_cuenta" disabled>
                </div>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.cuentaContable" :key="index">{{data}} </li>
                </ul>
            </div>
            <div class="form-control">
                <label class="form-label m-0 ">Cuenta Caja<span class="text-danger fw-bolder">*</span></label>
                <div class="d-flex">
                    <input type="text" class="w-50 bg-warning cursor-pointer" v-model="objCuentasCaja.cuenta_caja" @dblclick="isModalCuentasCaja=true; getSearch(1,'cuentas_caja')" readonly :disabled="objComprobante.tiene_egreso == 1 || objComprobante.estado !== '1' || objComprobante.finaliza == 1 ">
                    <input type="text" v-model="objCuentasCaja.nombre_cuenta_caja" disabled>
                </div>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.cuentaCaja" :key="index">{{data}} </li>
                </ul>
            </div>
    </div>

    <div class="d-flex">

        <div class="form-control w-15">
            <label class="form-label m-0">Centro Costo <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="selectCentroCosto" :disabled="objComprobante.tiene_egreso == 1 || objComprobante.estado !== '1' || objComprobante.finaliza == 1 ">
                <option v-for="item in arrCentroCostos" :value="item.id_cc">{{item.id_cc+"-"+item.nombre}}</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.centroCosto" :key="index">{{data}}</li>
            </ul>
        </div>

        <div class="form-control w-60">
            <label class="form-label m-0">Detalle Orden de Pago:<span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="txtDetalle" :disabled="objComprobante.tiene_egreso == 1 || objComprobante.estado !== '1' || objComprobante.finaliza == 1 ">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.detalle" :key="index">{{data}}</li>
            </ul>
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0">Valor:<span class="text-danger fw-bolder">*</span></label>
            <input type="text" class="text-right" @input = "formatInputNumber(this, 'valor_formato', 'valor')" v-model="valor_formato" :disabled="objComprobante.tiene_egreso == 1 || objComprobante.estado !== '1' || objComprobante.finaliza == 1 ">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.valor" :key="index">{{data}}</li>
            </ul>
        </div>

       
        
        <div class="form-control justify-between text-center w-15">
            <label class="form-label m-0"></label>
            <button type="button" class="btn btn-primary" @click="add()" :disabled="objComprobante.tiene_egreso == 1 || objComprobante.estado !== '1' || objComprobante.finaliza == 1 ">Agregar Detalle</button>
        </div>

    </div>


    <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
        <li class="text-danger" v-for="(data,index) in errores.detalles" :key="index">{{data}}</li>
    </ul>
    <div class="table-responsive overflow-auto" style="height:33vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 15%;">Tercero</th>
                    <th style="width: 15%;">Detalle</th>
                    <th style="width: 15%;">Centro costo</th>
                    <th style="width: 15%;">No.Cuenta</th>
                    <th style="width: 15%;">Cuenta Caja</th>
                    <th style="width: 15%;">Valor</th>
                    <th style="width: 10%;">Opciones</th>
                </tr>
            </thead>

            <tbody>
                <tr v-for="(data,index) in detalles" :key="index">
                    <td>{{data.tercero}}</td>
                    <td>{{data.detalle}}</td>
                    <td class="text-center"> {{data.cc}} - {{data.nombre_centro_costo}} </td>
                    <td>{{data.conceptocontable}}</td>
                    <td>{{data.cuenta_cja}}</td>
                    <td>
                        <div class="form-control">
                            <input type="text" class="text-right" v-model="data.valor_formato" @input="formatInputNumber(data,'valor_formato','valor')" >
                        </div>
                    </td>
                    <td class="text-center">
                        <boton @click="eliminarFila(index)" btn="eliminar" :disabled="objComprobante.tiene_egreso == 1 || objComprobante.estado !== '1' || objComprobante.finaliza == 1 "></boton>
                    </td>

                </tr>

                <tr class="text-center">
                    <th colspan="3" class="text-end">Total:</th>
                    <th class="text-end">{{$formatNumber(detalles.reduce((total,item) => total + Number(item.valor),0))}} </th>
                    <th colspan="3"></th>
                </tr>
            </tbody>
        </table>
    </div>

    <div v-show="isModalCuentasCaja" class="modal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">Seleccionar cuenta caja</h5>
                    <button type="button" @click="isModalCuentasCaja=false" class="btn btn-close">
                        <div></div><div></div>
                    </button>
                </div>
                

                <div class="modal-body">

                    <div class="d-flex">
                        <div class="form-control">
                            <label class="form-label">Buscar:</label>
                            <input type="search" placeholder="Buscar por No.cuenta o nombre" v-model="searchCuenta" @keyup.enter="getSearch(1,'cuentas_caja')">
                        </div>
                        <div class="form-control justify-between w-25">
                            <div></div>
                            <button type="button" @click="getSearch(1,'cuentas_caja')" class="btn btn-primary">Buscar</button>
                        </div>
                    </div>

                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">

                            <thead>
                                <tr class="text-center">
                                    <th>Cuenta</th>
                                    <th>Descripcion</th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr v-for="(item,index) in arrData" :key="index" @dblclick="selectItem(item, 'cuentas_caja')" class="cursor-pointer">
                                    <td class="text-center">{{item.cuenta}}</td>
                                    <td>{{item.nombre}}</td>
                                </tr>
                            </tbody>

                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>

</div>


<?php
footerAdmin($data);
?>