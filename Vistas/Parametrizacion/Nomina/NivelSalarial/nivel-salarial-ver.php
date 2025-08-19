<?php headerAdmin($data); ?>
<p class="m-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios</p>
<div class="d-flex w-100">
    <div class="form-control w-25">
        <label class="form-label" for="">Código:</label>
        <div class="d-flex">
            <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
            <input type="text"  style="text-align:center;" v-model="txtConsecutivo" @change="nextItem()">
            <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
        </div>
    </div>
    <div class="form-control">
        <label class="form-label" for="">Nombre<span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="txtNombre">
    </div>
    <div class="form-control w-25">
        <label class="form-label" for="">Valor<span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="txtValor">
    </div>
</div>
<?php footerAdmin($data); ?>

