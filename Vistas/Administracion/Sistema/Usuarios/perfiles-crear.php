<?php  headerAdmin($data); ?>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Nombre <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="strNombre">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.nombre" :key="index">{{data}}</li></ul>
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
<div class="form-control">
    <label class="form-label">Descripción:</label>
    <textarea name="" id="" rows="5" v-model="strDescripcion"></textarea>
</div>
<?php footerAdmin($data); ?>