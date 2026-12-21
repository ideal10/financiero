<?php 
    headerAdmin($data); 
    getModal("modalCuentasBancarias",$data);
    getModal("modalTerceros",$data);
?>
<div>
    <div class="d-flex">
        <div class="d-flex w-50">
            <div class="form-control">
                <label class="form-label " for="">Fecha de documento <span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" v-model="objForm.fecha" >
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li></ul>
            </div>
            <div class="form-control">
                <label class="form-label " for="">Desde <span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" v-model="objForm.fecha_inicial" >
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha_inicial" :key="index">{{data}}</li></ul>
            </div>
            <div class="form-control">
                <label class="form-label " for="">Hasta <span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" v-model="objForm.fecha_final" >
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha_final" :key="index">{{data}}</li></ul>
            </div>
            <div class="form-control">
                <label class="form-label" for="">Forma de pago <span class="text-danger fw-bolder">*</span>:</label>
                <select v-model="objForm.forma">
                    <option value="caja">Caja</option>
                    <option value="transferencia">Transferencia</option>
                    <option value="cheque">Cheque</option>
                </select>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.forma" :key="index">{{data}}</li></ul>
            </div>
        </div>
        <div class="d-flex w-50">
            <div class="form-control w-50">
                <div class="d-flex flex-column">
                    <label for="labelCheckAjustes" class="mb-1">Ajuste a miles: </label>
                    <label for="labelCheckAjustes" class="form-switch">
                        <input type="checkbox" id="labelCheckAjustes" v-model="objForm.ajustes" @change="calcular()">
                        <span></span>
                    </label>
                </div>
            </div>
            <div class="form-control">
                <label class="form-label " for="">Total a pagar:</label>
                <input type="text" class="text-right" :value="$formatNumber($parseDecimal(objForm.total_pago))" disabled>
            </div>
            <div class="form-control">
                <label class="form-label " for="">Diferencia:</label>
                <input type="text" class="text-right" :value="$formatNumber(objForm.total_diferencia)" disabled>
            </div>
        </div>
    </div>
    <div class="form-control" v-if="objForm.forma != 'caja'">
        <label class="form-label">Cuenta <span class="text-danger fw-bolder">*</span>:</label>
        <div class="d-flex">
            <input type="text" class="bg-warning cursor-pointer w-25" v-model="objForm.banco.cuenta_banco"  @dblclick="isModalCuentasBancarias=true;getSearch(1,'bancos')">
            <input type="text" :value="objForm.banco.nombre" disabled>
        </div>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.cuenta_banco" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label">Tercero <span class="text-danger fw-bolder">*</span>:</label>
        <div class="d-flex">
            <input type="text" class="bg-warning cursor-pointer w-25" v-model="objForm.tercero.cedulanit" @dblclick="isModalTercero=true;getSearch(1,'terceros')">
            <input type="text" :value="objForm.tercero.nombre" disabled>
        </div>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.tercero" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label " for="">Concepto <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="objForm.concepto" >
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.concepto" :key="index">{{data}}</li></ul>
    </div>
    <div class="d-flex">
        <div class="d-flex w-50">
            <div class="form-control">
                <label class="form-label m-0" for="">Destino económico:</label>
                <select v-model="selectDestino">
                    <option value="">Otros</option>
                    <option value="N">Nacional</option>
                    <option value="D">Departamental</option>
                    <option value="M">Municipal</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label m-0" for="">Tipo de retención:</label>
                <select v-model="selectTipo">
                    <option value="T">Todos</option>
                    <option value="R">Retenciones</option>
                    <option value="I">Ingresos</option>
                </select>
            </div>
        </div>
        <div class="w-50">
            <div class="form-control">
                <label class="form-label m-0" for="">Ingresos/Retenciones:</label>
                <div class="d-flex">
                    <select v-model="selectRetenciones">
                        <option value="">Todos</option>
                        <option v-for="(data,index) in filterRetenciones" :key="index" :value="data.sigla+'-'+data.codigo">{{data.sigla+"-"+data.codigo+"-"+data.nombre}}</option>
                    </select>
                    <app-button color="primary" @click="addItem()">Agregar</app-button>
                </div>
            </div>
        </div>
    </div>
</div>
<ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.retenciones" :key="index">{{data}}</li></ul>
<div class="d-flex" style="justify-content: flex-end; margin: 4px 0;">
    <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
</div>
<div ref="rTabs" class="nav-tabs p-1">
    <div class="nav-item active" @click="showTab(1)">Retenciones/Ingresos</div>
    <div class="nav-item" @click="showTab(2)">Valores y cuentas contables</div>
</div>

<div ref="rTabsContent" class="nav-tabs-content">
    <div class="nav-content active">
        <div class="table-responsive" style="height:55vh">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Tipo</th>
                        <th>Destino</th>
                        <th>Retención/Ingreso</th>
                        <th>Opciones</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(data,index) in objForm.retenciones" :key="index" v-if="objForm.retenciones.length > 0">
                        <td>{{data.sigla+"-"+data.codigo}}</td>
                        <td>{{data.destino == "" ? "Otros" : data.destino == "N" ? "Nacional" : data.destino == "D" ? "Departamental" : "Municipal"}}</td>
                        <td>{{data.nombre}}</td>
                        <td>
                            <div class="d-flex justify-center">
                                <app-button btn="eliminar" @click="delItem(data.codigo)"></app-button>
                            </div>
                        </td>
                    </tr>
                    <tr v-else><td colspan="10" class="text-center fw-bold">No hay datos</td></tr>
                </tbody>
            </table>
        </div>
    </div>
    <div class="nav-content">
        <div class="table-responsive" style="height:55vh">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Consecutivo</th>
                        <th>Tipo</th>
                        <th>Destino</th>
                        <th>Retención/Ingreso</th>
                        <th>Cuenta contable</th>
                        <th>Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <template v-for="(data,i) in objForm.retenciones" :key="i" v-if="objForm.retenciones.length > 0">
                        <tr v-for="(det,j) in data.detalle" :key="j">
                            <td>{{det.consecutivo}}</td>
                            <td>{{det.sigla+"-"+data.codigo}}</td>
                            <td>{{data.destino == "" ? "Otros" : data.destino == "N" ? "Nacional" : data.destino == "D" ? "Departamental" : "Municipal"}}</td>
                            <td>{{det.nombre}}</td>
                            <td>{{det.cuenta}}</td>
                            <td class="text-right">{{$formatNumber($parseDecimal(det.valor))}}</td>
                        </tr>
                        <tr class="fw-bold bg-blue-light">
                            <td colspan="5">Total {{data.nombre}}:</td>
                            <td class="text-right">{{$formatNumber($parseDecimal(data.total))}}</td>
                        </tr>
                    </template>
                    <tr class="text-right fw-bold">
                        <td colspan="5">Total</td>
                        <td>{{$formatNumber($parseDecimal(objForm.total_pago))}}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php footerAdmin($data); ?>
