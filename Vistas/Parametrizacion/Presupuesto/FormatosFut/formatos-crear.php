<?php 
    headerAdmin($data); 
    getModal("modalFuentes");
?>
<p class="mb-1 ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Código <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="strCodigo">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.codigo" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label">Nombre <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="strNombre">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.nombre" :key="index">{{data}}</li></ul>
    </div>
</div>
<div class="d-flex">
    <div class="form-control">
        <multiselect tag="FuentesFut"  title="Fuentes FUT"  format="-" :values="['id']"  :showup="['codigo','nombre']" 
            :options="arrFuentes"  v-model="selectFuentes" search="true">
            <template v-slot="{options}">
                <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'FuentesFut'+index" :data="data">
                    {{data.codigo+'-'+data.nombre}}
                </multiselect-option>
            </template>
        </multiselect>
    </div>
    <div class="form-control">
        <label class="form-label" for="">Rubro:</label>
        <div class="d-flex">
            <input type="text"  class="w-25 colordobleclik w-25 cursor-pointer" :value="objFuente.codigo" readonly @dblclick="isModalFuente = true;getSearch(1,'fuentes')">
            <input type="text" :value="objFuente.nombre" disabled>
            <app-button color="primary" @click="add()">Agregar</app-button>
        </div>
    </div>
</div>

<h2 class="titulos mb-0">Rubros relacionados</h2>
<ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.detalle" :key="index">{{data}}</li></ul>
<div class="table-responsive overflow-auto" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Código</th>
                <th>Nombre</th>
                <th>Código FUT</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrDetalle" :key="index"> 
                <td>{{data.codigo}}</td>
                <td>{{data.nombre}}</td>
                <td></td>
                <td>
                   <div class="d-flex justify-center gap-2">
                        <app-button btn="eliminar" @click="del(index)"></app-button>
                   </div> 
                </td>
            </tr>
        </tbody>
    </table>
</div>

<?php footerAdmin($data); ?>