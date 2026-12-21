<?php 
    headerAdmin($data); 
    getModal("modalCuentasBancarias",$data);
    getModal("modalTerceros",$data);
?>
<div>
    <div class="d-flex">
        <div class="d-flex w-50">
            <div class="form-control">
                <label class="form-label" for="">Código:</label>
                <div class="d-flex">
                    <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                    <input type="text"  style="text-align:center;" v-model="objForm.consecutivo" @change="nextItem()">
                    <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
                </div>
            </div>
            <div class="form-control">
                <label class="form-label " for="">Fecha de documento:</label>
                <input type="date" v-model="objForm.fecha" >
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li></ul>
            </div>
        </div>
        <div class="d-flex w-50">
            <div class="form-control">
                <label class="form-label " for="">Desde <span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" :value="objForm.fecha_inicial" disabled >
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha_inicial" :key="index">{{data}}</li></ul>
            </div>
            <div class="form-control">
                <label class="form-label " for="">Hasta <span class="text-danger fw-bolder">*</span>:</label>
                <input type="date" :value="objForm.fecha_final" disabled >
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha_final" :key="index">{{data}}</li></ul>
            </div>
            <div class="form-control w-25">
                <label class="form-label">Estado:</label>
                <span :class="[objForm.estado == 'S' ? 'badge-success' : 'badge-danger']"class="badge">{{ objForm.estado == 'S' ? 'Activo' : 'Anulado'}}</span>
            </div>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control w-50">
            <div class="d-flex flex-column">
                <label for="labelCheckAjustes" class="mb-1">Ajuste a miles: </label>
                <label for="labelCheckAjustes" class="form-switch">
                    <input type="checkbox" id="labelCheckAjustes" v-model="objForm.ajustes" disabled>
                    <span></span>
                </label>
            </div>
        </div>
        <div class="form-control">
            <label class="form-label " for="">Total a pagar:</label>
            <input type="text" class="text-right" :value="$formatNumber($parseDecimal(objForm.total_pago))" disabled>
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
        <label class="form-label " for="">Concepto:</label>
        <input type="text":value="objForm.concepto" disabled>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.concepto" :key="index">{{data}}</li></ul>
    </div>
</div>
<div v-if="objForm.estado == 'S'" class="d-flex" style="justify-content: flex-end; margin: 4px 0;">
    <estado-formulario modo="edicion" :cambios="hayCambios"></estado-formulario>
</div>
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
                    <td>{{data.sigla+"-"+data.codigo}}</td>
                    <td>{{data.destino_nombre}}</td>
                    <td>{{data.nombre}}</td>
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

<?php footerAdmin($data); ?>
