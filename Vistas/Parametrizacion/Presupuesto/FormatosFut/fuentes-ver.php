<?php 
    headerAdmin($data); 
    getModal("modalFuentes");
?>
<p class="mb-1 ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="form-control w-50">
        <label class="form-label" for="">Consecutivo:</label>
        <div class="d-flex">
            <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
            <input type="text"  style="text-align:center;" v-model="intConsecutivo" @change="nextItem()">
            <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
        </div>
    </div>
    <div class="form-control">
        <label class="form-label">Código <span class="text-danger fw-bolder">*</span>:</label>
        <input type="number" v-model="strCodigo">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.codigo" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label">Nombre <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="strNombre">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.nombre" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control w-25">
        <div class="d-flex flex-column ">
            <label for="labelCheckFuente" class="mb-1">Aplica fuentes: </label>
            <label for="labelCheckFuente" class="form-switch">
                <input type="checkbox" id="labelCheckFuente" v-model="isFuente">
                <span></span>
            </label>
        </div>
    </div>
    <div class="form-control" v-if="isFuente">
        <label class="form-label" for="">Fuente CUIPO:</label>
        <div class="d-flex">
            <input type="text"  class="w-25 colordobleclik w-25 cursor-pointer" :value="objFuente.codigo" readonly @dblclick="isModalFuente = true;getSearch(1,'fuentes')">
            <input type="text" :value="objFuente.nombre" disabled>
            <app-button color="primary" @click="add()">Agregar</app-button>
        </div>
    </div>
</div>
<div v-if="isFuente">
    <h2 class="titulos mb-0">Fuentes CUIPO relacionadas</h2>
    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.detalle" :key="index">{{data}}</li></ul>
    <div class="table-responsive overflow-auto" style="height:55vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in arrDetalle" :key="index"> 
                    <td>{{data.codigo}}</td>
                    <td>{{data.nombre}}</td>
                    <td>
                       <div class="d-flex justify-center gap-2">
                            <app-button btn="eliminar" @click="del(index)"></app-button>
                       </div> 
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<?php footerAdmin($data); ?>