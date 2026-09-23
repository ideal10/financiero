<?php  
    headerAdmin($data); 
    getModal("modalUsuarios");
?>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label" for="">Código:</label>
        <div class="d-flex">
            <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
            <input type="text"  style="text-align:center;" v-model="intConsecutivo" @change="nextItem()">
            <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
        </div>
    </div>
    <div class="form-control">
        <label class="form-label">Estado:</label>
        <span :class="[intEstado == 1 ? 'badge-success' : 'badge-danger']"class="badge">{{ intEstado == 1 ? 'Activo' : 'Inactivo'}}</span>
    </div>
    <div class="form-control">
        <label class="form-label" for="">Fecha <span class="text-danger fw-bolder">*</span>:</label>
        <input  type="date" v-model="strFecha">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold" v-if="errores.fecha">
            <li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li>
        </ul>
    </div>
    <div class="form-control">
        <label class="form-label">Nombre documento <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="strNombre">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold" v-if="errores.nombre"><li class="text-danger" v-for="(data,index) in errores.nombre" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label">Módulo <span class="text-danger fw-bolder">*</span>:</label>
        <select v-model="intModulo">
            <option value="">Seleccione</option>
            <option :value="data.id" v-for="(data,index) in arrModulos" :key="data.id">{{data.nombre}}</option>
        </select>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold" v-if="errores.modulo"><li class="text-danger" v-for="(data,index) in errores.modulo" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label">Estado <span class="text-danger fw-bolder">*</span>:</label>
        <select v-model="intEstado">
            <option value="1">Activo</option>
            <option value="2">Inactivo</option>
        </select>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold" v-if="errores.estado"><li class="text-danger" v-for="(data,index) in errores.estado" :key="index">{{data}}</li></ul>
    </div>
</div>
<div class="d-flex">
    <div class="form-control justify-between w-25">
        <label class="form-label mb-0" for="">Firmante<span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" class="bg-warning cursor-pointer" :value="objUsuario.documento" readonly @dblclick="isModalUsuarios=true;getSearch(1,'usuarios');">
    </div>
    <div class="form-control justify-between">
        <div></div>
            <input type="text" :value="objUsuario.nombre" disabled>
    </div>
    <div class="form-control justify-between w-25">
        <div></div>
        <div class="d-flex">
            <app-button color="primary" @click="addItem()">Agregar</app-button>
        </div>
    </div>
</div>
<h2 class="titulos m-0 mt-2">Firmantes</h2>
<ul class="m-0 p-0 fs-22 list-style-none fw-bold" v-if="errores.detalle"><li class="text-danger" v-for="(data,index) in errores.detalle" :key="index">{{data}}</li></ul>
<div class="table-responsive overflow-auto" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Nombre</th>
                <th>CC/NIT</th>
                <th>Firma desde</th>
                <th>Firma hasta</th>
                <th>Cargo</th>
                <th>Orden</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrDetalle" :key="index"> 
                <td>{{data.nombre}}</td>
                <td>{{data.documento}}</td>
                <td>
                    <div class="form-control">
                        <input type="date" v-model="data.fecha_inicial">
                    </div>
                </td>
                <td>
                    <div class="form-control">
                        <input type="date" v-model="data.fecha_final">
                    </div>
                </td>
                <td>
                    <div class="form-control">
                        <input type="text" v-model="data.cargo">
                    </div>
                </td>
                <td>
                    <div class="form-control">
                        <input type="text" v-model="data.orden">
                    </div>
                </td>
                <td>
                    <div class="d-flex justify-center">
                        <app-button btn="eliminar" @click="delItem(data)"></app-button>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>