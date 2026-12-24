<?php
headerAdmin($data);
getModal("modalTerceros");
getModal("Contabilidad/modalCuentasContables",$data);
?>
<div>
    <div class="d-flex">

        <div class="form-control w-15">
            <label class="form-label m-0">Fecha:<span class="text-danger fw-bolder">*</span></label>
            <input type="date" class="text-center" v-model="strFecha">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li>
            </ul>
        </div>

        <div class="form-control">
            <label class="form-label m-0">Objeto:<span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="txtObjeto">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.objeto" :key="index">{{data}}</li>
            </ul>
        </div>

    </div>
    <h2 class="titulos m-0">Información del comprobante</h2>    
    <div class="d-flex">
            <div class="form-control">
                <label class="form-label m-0">Tercero <span class="text-danger fw-bolder">*</span>:</label>
                <div class="d-flex">
                    <input type="text" class="bg-warning cursor-pointer w-50" v-model="objTerceros.cedulanit" @dblclick="isModalTercero=true;getSearch(1,'terceros')">
                    <input type="text" :value="objTerceros.nombre" disabled>
                </div>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.tercero" :key="index">{{data}}</li></ul>
            </div>

            <div class="form-control">
               <label class="form-label m-0">Cuenta:<span class="text-danger fw-bolder">*</span></label>
                <div class="d-flex">
                    <input type="number" class="w-50 bg-warning cursor-pointer" v-model="objCuentasContables.cuenta" @dblclick="isModalCuentasContables=true; getSearch(1,'cuentas_contables')" readonly>
                    <input type="text" v-model="objCuentasContables.nombre_cuenta" disabled>
                </div>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.cuentaContable" :key="index">{{data}} </li>
                </ul>
            </div>

            <div class="form-control">
                <label class="form-label m-0">Cuenta Caja<span class="text-danger fw-bolder">*</span></label>
                <div class="d-flex">
                    <input type="text" class="w-50 bg-warning cursor-pointer" v-model="objCuentasCaja.cuenta_caja" @dblclick="isModalCuentasCaja=true; getSearch(1,'cuentas_caja')" readonly>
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
            <select v-model="selectCentroCosto">
                <option v-for="item in arrCentroCostos" :value="item.id_cc">{{item.id_cc+"-"+item.nombre}}</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.centroCosto" :key="index">{{data}}</li>
            </ul>
        </div>

        <div class="form-control w-60">
            <label class="form-label m-0">Detalle Orden de Pago:<span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="txtDetalle">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.detalle" :key="index">{{data}}</li>
            </ul>
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0">Valor:<span class="text-danger fw-bolder">*</span></label>
            <input type="text" class="text-right" @input = "formatInputNumber(this, 'valor_formato', 'valor')" v-model="valor_formato">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.valor" :key="index">{{data}}</li>
            </ul>
        </div>

        
        <div class="form-control justify-between text-center w-15">
            <label class="form-label m-0"></label>
            <button type="button" class="btn btn-primary" @click="add()">Agregar Detalle</button>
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
                    <td>{{ data.tercero }}</td>
                    <td>{{data.detalle}}</td>
                    <td class="text-center">{{data.cc}} - {{data.nombre_centro_costo}}</td>
                    <td>{{ data.conceptocontable }}</td>
                    <td>{{ data.cuenta_cja }}</td>
                    <td class="text-end">
                        <div class="form-control">
                            <input type="text" class="text-right" @input="formatInputNumber(data,'valor_formato','valor')"  v-model="data.valor_formato">
                        </div>
                    </td>
                    <td class="text-center">
                        <boton @click="eliminarFila(index)" btn="eliminar"></boton>
                    </td>
                </tr>

               <tr class="text-center">
                    <th colspan="4"></th>
                    <th style="text-align: right;">Total:</th>
                    <th style="text-align: right;">{{$formatNumber(detalles.reduce((total, item) => total + Number(item.valor), 0))}} </th>
                    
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