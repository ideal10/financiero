<?php 
    headerAdmin($data);
    getModal("modalTerceros");
?>
<div class="d-flex">
    <div class="d-flex w-50">
        <div class="form-control">
            <label class="form-label" for="">Código:</label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                <input type="text"  style="text-align:center;" v-model="intConsecutivo" @change="nextItem()">
                <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
            </div>
        </div>
        <div class="form-control">
            <label class="form-label" for="">Vigencia:</label>
            <input type="number" class="" v-model="intVigencia">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.vigencia" :key="index">{{data}}</li></ul>
        </div>
        <div class="form-control">
            <label class="form-label" for="">UVT:</label>
            <input type="number" class="" v-model="intUvt">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.uvt" :key="index">{{data}}</li></ul>
        </div>
    </div>
    <div class="d-flex w-50">
        <div class="form-control">
            <label class="form-label" for="">Salario mínimo:</label>
            <input type="text" class="text-right" v-model="formatSalario">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.salario" :key="index">{{data}}</li></ul>
        </div>
        <div class="form-control">
            <label class="form-label" for="">Subsidio de transporte:</label>
            <input type="text" class="text-right" v-model="formatTransporte">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.transporte" :key="index">{{data}}</li></ul>
        </div>
    </div>
</div>
<div class="d-flex">
    <div class="d-flex w-50">
        
        <div class="form-control">
            <label class="form-label" for="">Subsidio de alimentación:</label>
            <input type="text" class="text-right" v-model="formatAlimentacion">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.alimentacion" :key="index">{{data}}</li></ul>
        </div>
        <div class="form-control">
            <label class="form-label" for="">Base fondo de solidaridad:</label>
            <input type="text" class="text-right" v-model="formatBaseFondo">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.base_fondo" :key="index">{{data}}</li></ul>
        </div>
    </div>
    <div class="d-flex w-50">
        <div class="form-control">
            <label class="form-label" for="">Base subsidio de transporte:</label>
            <input type="text" class="text-right" v-model="formatBaseTransporte">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.base_transporte" :key="index">{{data}}</li></ul>
        </div>
        <div class="form-control">
            <label class="form-label" for="">Base subsidio de alimentación:</label>
            <input type="text" class="text-right" v-model="formatBaseAlimentacion">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.base_alimentacion" :key="index">{{data}}</li></ul>
        </div>
    </div>
</div>
<h2 class="titulos m-0">Empresas prestadoras de servicios</h2>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label" for="">ARL:</label>
        <div class="d-flex">
            <input type="text" class="w-50 bg-warning cursor-pointer" v-model="objArl.cedulanit" 
            @change="intTipoTercero=1;getSearch(1,'terceros',objArl.cedulanit);"
            @dblclick="isModalTercero=true;intTipoTercero=1;getSearch(1,'terceros');">
            <input type="text" disabled :value="objArl.nombre">
        </div>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.arl" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label" for="">ICBF:</label>
        <div class="d-flex">
            <input type="text" class="w-50 bg-warning cursor-pointer" v-model="objIcbf.cedulanit" 
            @change="intTipoTercero=2;getSearch(1,'terceros',objIcbf.cedulanit);"
            @dblclick="isModalTercero=true;intTipoTercero=2;getSearch(1,'terceros');">
            <input type="text" disabled :value="objIcbf.nombre">
        </div>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.icbf" :key="index">{{data}}</li></ul>
    </div>
</div>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label" for="">SENA:</label>
        <div class="d-flex">
            <input type="text" class="w-50 bg-warning cursor-pointer" v-model="objSena.cedulanit" 
            @change="intTipoTercero=3;getSearch(1,'terceros',objSena.cedulanit);"
            @dblclick="isModalTercero=true;intTipoTercero=3;getSearch(1,'terceros');">
            <input type="text" :value="objSena.nombre" disabled>
        </div>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.sena" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label" for="">Institutos Tecnicos:</label>
        <div class="d-flex">
            <input type="text" class="w-50 bg-warning cursor-pointer" v-model="objInst.cedulanit" 
            @change="intTipoTercero=4;getSearch(1,'terceros',objInst.cedulanit);"
            @dblclick="isModalTercero=true;intTipoTercero=4;getSearch(1,'terceros');">
            <input type="text" :value="objInst.nombre" disabled>
        </div>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.inst" :key="index">{{data}}</li></ul>
    </div>
</div>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label" for="">Caja de Compensacion:</label>
        <div class="d-flex">
            <input type="text" class="w-50 bg-warning cursor-pointer" v-model="objCcf.cedulanit" 
            @change="intTipoTercero=5;getSearch(1,'terceros',objCcf.cedulanit);"
            @dblclick="isModalTercero=true;intTipoTercero=5;getSearch(1,'terceros');">
            <input type="text" :value="objCcf.nombre" disabled>
        </div>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.ccf" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label" for="">ESAP:</label>
        <div class="d-flex">
            <input type="text" class="w-50 bg-warning cursor-pointer" v-model="objEsap.cedulanit" 
            @change="intTipoTercero=6;getSearch(1,'terceros',objEsap.cedulanit);"
            @dblclick="isModalTercero=true;intTipoTercero=6;getSearch(1,'terceros');">
            <input type="text" :value="objEsap.nombre" disabled>
        </div>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.esap" :key="index">{{data}}</li></ul>
    </div>
</div>
<?php footerAdmin($data); ?>