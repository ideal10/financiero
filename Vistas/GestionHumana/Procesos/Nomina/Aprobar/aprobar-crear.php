<?php 
    headerAdmin($data);
    getModal("modalTerceros");
    getModal("GestionHumana/modalAprobarLiquidaciones");
?>
<p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label">Fecha <span class="text-danger fw-bolder">*</span>:</label>
        <input type="date" v-model="txtFecha">
    </div>
    <div class="form-control w-25">
        <label class="form-label">Liquidacion <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" class="bg-warning cursor-pointer text-center" v-model="objLiquidacion.nomina" @dblclick="isModalAprobarLiquidacion=true;getSearch(1,'aprobar_liquidaciones');" >
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.liquidacion" :key="index">{{data}}</li></ul>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.cdp" :key="index">{{data}}</li></ul>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.rp" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label">Modo <span class="text-danger fw-bolder">*</span>:</label>
        <select v-model="intModo">
            <option value="">Seleccione</option>
            <option value="1">Básico</option>
            <option value="2">Multiple</option>
        </select>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.modo" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control" v-if="intModo == 1">
        <label class="form-label">Tercero <span class="text-danger fw-bolder">*</span>:</label>
        <div class="d-flex">
            <input type="text" class="w-25 bg-warning cursor-pointer" v-model="objTercero.codigo" @dblclick="isModalTercero=true;getSearch(1,'terceros');" >
            <input type="text" v-model="objTercero.nombre" disabled>
        </div>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.tercero" :key="index">{{data}}</li></ul>
    </div>
</div>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Descripción:</label>
        <input type="text" v-model="objLiquidacion.descripcion" disabled>
    </div>
</div>
<?php footerAdmin($data); ?>
