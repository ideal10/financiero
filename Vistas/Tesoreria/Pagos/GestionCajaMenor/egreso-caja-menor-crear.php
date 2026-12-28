<?php
headerAdmin($data);
getModal("modalTerceros");
getModal("modalCuentasBancarias");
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

        <div class="form-control w-15">
                <label class="form-label m-0" for="">Vigencia <span class="text-danger fw-bolder">*</span></label>
                <select v-model="vigencia">
                    <option value="" disabled>Seleccione</option>
                    <option v-for="item in arrVigencias" :value="item.vigencia">{{ item.vigencia }}</option>
                </select>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.vigencia" :key="index">{{data}}</li>
                </ul>
        </div>

        <div class="form-control w-15">
            <label class="form-label m-0">Tipo egreso:<span class="text-danger fw-bolder">*</span></label>
            <select v-model="tipoEgreso" @change="cambiarTipoEgreso">>
                <option value="">Seleccione</option>
                <option value="apertura">Apertura</option>
                <option value="reintegro">Reintegro</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.tipo_egreso" :key="index">{{data}}</li>
            </ul>
        </div>

        <div class="form-control w-40">
            <label class="form-label m-0">Tercero <span class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex">
                <input type="text" class="bg-warning cursor-pointer w-50" v-model="objTerceros.cedulanit" @dblclick="isModalTercero=true;getSearch(1,'terceros')">
                <input type="text" :value="objTerceros.nombre" disabled>
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.tercero" :key="index">{{data}}</li></ul>
        </div>

        <div class="form-control w-55">
            <label class="form-label m-0">Detalle Orden de Pago:<span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="txtDetalleEgreso">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                <li class="text-danger" v-for="(data,index) in errores.detalle" :key="index">{{data}}</li>
            </ul>
        </div>

    </div>

    <div v-if="tipoEgreso !== ''">

        <h2 class="titulos m-0">Información del egreso</h2>

        <div v-if="tipoEgreso === 'apertura'" class="d-flex">
            <div class="form-control w-35">
                <label class="form-label m-0" for="">Acto Administrativo: <span class="text-danger fw-bolder">*</span></label>
                <input type="text" class="bg-warning cursor-pointer" v-model="txtActoAdministrativo"  readonly @dblclick="isModalActoAdministrativo=true"/>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.actoadministrativo" :key="index">{{data}}</li>
                </ul>
            </div>
            <div class="form-control w-25">
                <label class="form-label m-0">Valor Acuerdo:</label>
                <input type="text" :value="$formatNumber(valorAcuerdo)" disabled>
            </div>

            <div class="form-control w-25">
                <label class="form-label m-0">Forma de Pago:<span class="text-danger fw-bolder">*</span></label>
                <select v-model="formaPago">
                    <option value="">Seleccione</option>
                    <option value="cheque">Cheque</option>
                    <option value="transferencia">Transferencia</option>
                </select>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.formapago" :key="index"> {{data}} </li>
                </ul>
            </div>

            <div class="form-control w-15">
                <label class="form-label m-0 text-nowrap"> No. Cheque / Transferencia:<span class="text-danger fw-bolder">*</span> </label>
                <input type="text" maxlength="20" v-model="numFormaPago">
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.numformapago" :key="index">{{data}}</li>
                </ul>
            </div>

        </div>

        <div v-if="tipoEgreso === 'apertura'" class="d-flex">

            <div class="form-control w-60">
                <label class="form-label m-0">Cuenta Bancaria:<span class="text-danger fw-bolder">*</span></label>
                <div class="d-flex">
                    <input type="text" class="w-35 bg-warning cursor-pointer" v-model="objCuentasBancarias.cuenta_banco" @dblclick="isModalCuentasBancarias=true; getSearch(1,'bancos')" readonly>
                    <input type="text" v-model="objCuentasBancarias.nombre" disabled>
                </div>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.cuentabanco" :key="index">{{data}}</li>
                </ul>
            </div>

            <div class="form-control w-15">
                <label class="form-label m-0">Centro Costo <span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="selectCentroCosto">
                    <option v-for="item in arrCentroCostos" :value="item.id_cc">{{item.id_cc+"-"+item.nombre}}</option>
                </select>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.centroCosto" :key="index">{{data}}</li>
                </ul>
            </div>

            <div class="form-control w-25">
                <label class="form-label m-0">Valor apertura:<span class="text-danger fw-bolder">*</span></label>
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

        <div v-if="tipoEgreso === 'reintegro'" class="d-flex">
            <div class="form-control w-25">
                <label class="form-label m-0" for="">Reintegro: <span class="text-danger fw-bolder">*</span></label>
                <input type="text" class="bg-warning cursor-pointer" v-model="txtReintegro"  readonly @dblclick="isModalReintegro=true"/>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.reintegro" :key="index">{{data}}</li>
                </ul>
            </div>

            <div class="form-control w-35">
                <label class="form-label m-0">Valor Reintegro:</label>
                <input type="text" :value="$formatNumber(valorReintegro)" disabled>
            </div>

            <div class="form-control w-15">
                <label class="form-label m-0">Forma de Pago:<span class="text-danger fw-bolder">*</span></label>
                <select v-model="formaPago">
                    <option value="">Seleccione</option>
                    <option value="cheque">Cheque</option>
                    <option value="transferencia">Transferencia</option>
                </select>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.formapago" :key="index"> {{data}} </li>
                </ul>
            </div>

            <div class="form-control w-15">
                <label class="form-label m-0 text-nowrap"> No. Cheque / Transferencia:<span class="text-danger fw-bolder">*</span> </label>
                <input type="text" maxlength="20" v-model="numFormaPago">
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.numformapago" :key="index">{{data}}</li>
                </ul>
            </div>

            <div class="form-control w-35">
                <label class="form-label m-0">Cuenta Bancaria:<span class="text-danger fw-bolder">*</span></label>
                <div class="d-flex">
                    <input type="text" class="w-35 bg-warning cursor-pointer" v-model="objCuentasBancarias.cuenta_banco" @dblclick="isModalCuentasBancarias=true; getSearch(1,'bancos')" readonly>
                    <input type="text" v-model="objCuentasBancarias.nombre" disabled>
                </div>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
                    <li class="text-danger" v-for="(data,index) in errores.cuentabanco" :key="index">{{data}}</li>
                </ul>
            </div>

        </div>

    </div>


    <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
        <li class="text-danger" v-for="(data,index) in errores.detalles" :key="index">{{data}}</li>
    </ul>
    <div class="table-responsive overflow-auto" style="height:max(33vh, calc(100vh - 350px))">
        <table class="table table-hover fw-normal">

            <thead>
                <tr class="text-center">
                    <th>Centro costo</th>
                    <th>Nombre Centro costo</th>
                    <th>Detalle</th>
                    <th>Valor</th>
                    <th v-if="tipoEgreso === 'apertura'">Opciones</th>
                    <th v-else>IVA descontable</th>
                </tr>
            </thead>

            <tbody>
                <tr v-for="(data,index) in detalles" :key="index">
                    <td class="text-center">{{data.cc}}</td>
                    <td>{{data.nombre_centro_costo}}</td>
                    <td>{{ data.detalle_odp || data.detalle || '' }}</td>
                    <td v-if="tipoEgreso !== 'total'" class="text-end">
                        <div class="form-control">
                            <input type="text" class="text-right" @input="formatInputNumber(data,'valor_formato','valor')" v-model="data.valor_formato" :disabled="tipoEgreso !== 'apertura'">
                        </div>
                    </td>
                    <td v-if="tipoEgreso === 'apertura'" class="text-center">
                        <boton @click="eliminarFila(index)" btn="eliminar"></boton>
                    </td>
                    <td v-else class="text-center"> {{data.conceptocontable}}</td>
                </tr>

                <tr class="text-center">
                    <th colspan="2" class="text-end">Total:</th>
                    <th class="text-end">{{$formatNumber(detalles.reduce((total, item) => total + Number(item.valor), 0))}}</th>
                    <th></th>
                </tr>
            </tbody>
        </table>
    </div>

    <div v-show="isModalActoAdministrativo" class="modal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">Seleccionar acto administrativo</h5>
                    <button type="button" @click="isModalActoAdministrativo=false" class="btn btn-close">
                        <div></div><div></div>
                    </button>
                </div>
                

                <div class="modal-body">

                    <div class="form-control">
                        <label class="form-label">Buscar:</label>
                        <input type="search" placeholder="Buscar por código o nombre" v-model="searchActo" >
                    </div>

                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">

                            <thead>
                                <tr class="text-center">
                                    <th>No. Acto Administrativo</th>
                                    <th>Nombre</th>
                                    <th>Valor</th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr v-for="(item,index) in arrActosFiltrados" :key="index" @dblclick="seleccionarActo(item)" class="cursor-pointer">
                                    <td class="text-center">{{item.id_acuerdo}}</td>
                                    <td>{{item.detalle_acuerdo}}</td>
                                    <td class="text-end">{{$formatNumber(item.valor)}}</td>
                                </tr>
                            </tbody>

                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <div v-show="isModalReintegro" class="modal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">

                <div class="modal-header">
                    <h5 class="modal-title">Seleccionar reintegro</h5>
                    <button type="button" @click= "isModalReintegro=false" class="btn btn-close">
                        <div></div><div></div>
                    </button>
                </div>

                <div class="modal-body">

                    <div class="form-control">
                        <label class="form-label">Buscar:</label>
                        <input type="search" placeholder="Buscar por código u objeto" v-model ="searchReintegro">
                    </div>

                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">

                            <thead>
                                <tr class="text-center">
                                    <th>Código caja menor</th>
                                    <th>Objeto</th>
                                    <th>Valor</th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr v-for="(item,index) in arrReintegrosFiltrados" :key="index" @dblclick="seleccionarReintegro(item)" class="cursor-pointer">
                                    <td class="text-center">{{item.id_cajamenor}}</td>
                                    <td>{{item.objeto}}</td>
                                    <td class="text-end">{{$formatNumber(item.valor)}}</td>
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