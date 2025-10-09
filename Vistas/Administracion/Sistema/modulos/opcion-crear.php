<?php  headerAdmin($data); ?>
<div class="d-flex">
    <div class="w-50">
        <div class="form-control">
            <label class="form-label">Nombre <span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" v-model="strNombre">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.nombre" :key="index">{{data}}</li></ul>
        </div>
    </div>
    <div class="w-50 d-flex">
        <div class="form-control">
            <label class="form-label">Ruta <span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" v-model="strRuta">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.ruta" :key="index">{{data}}</li></ul>
        </div>
        <div class="form-control w-25">
            <label class="form-label">Comando:</label>
            <input type="text" v-model="strComando">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.comando" :key="index">{{data}}</li></ul>
        </div>
    </div>
</div>
<div class="d-flex">
    <div class="w-50 d-flex">
        <div class="form-control">
            <label class="form-label">Módulo <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="intModulo">
                <option value="">Seleccione</option>
                <option :value="data.id" v-for="(data,index) in arrModulos" :key="data.id">{{data.nombre}}</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.modulo" :key="index">{{data}}</li></ul>
        </div>
        <div class="form-control">
            <label class="form-label">Menú:</label>
            <select v-model="intMenu">
                <option value="">Seleccione</option>
                <option :value="data.id" v-for="(data,index) in filterMenu" :key="data.id">{{data.nombre}}</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.menu" :key="index">{{data}}</li></ul>
        </div>
    </div>
    <div class="w-50 d-flex">
        <div class="form-control">
            <label class="form-label">Sección:</label>
            <select v-model="intSeccion">
                <option value="">Seleccione</option>
                <option :value="data.id" v-for="(data,index) in filterSecciones" :key="data.id">{{data.nombre}}</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.seccion" :key="index">{{data}}</li></ul>
        </div>
        <div class="form-control">
            <label class="form-label">Orden <span class="text-danger fw-bolder">*</span>:</label>
            <input type="number" v-model="intOrden">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.orden" :key="index">{{data}}</li></ul>
        </div>
        <div class="form-control">
            <label class="form-label">Estado <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="intEstado">
                <option value="1">Activo</option>
                <option value="2">Inactivo</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.estado" :key="index">{{data}}</li></ul>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>