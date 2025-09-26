<?php headerAdmin($data);?>
<p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Nombre <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="txtNombre">
    </div>
    <div class="form-control w-25">
        <label class="form-label">Tipo de requisito <span class="text-danger fw-bolder">*</span>:</label>
        <select v-model="selectFunciones">
            <option v-for="(data,index) in arrFunciones" :key="index" :value="data.id">{{data.nombre}}</option>
        </select>
    </div>
</div>
<?php footerAdmin($data); ?>
