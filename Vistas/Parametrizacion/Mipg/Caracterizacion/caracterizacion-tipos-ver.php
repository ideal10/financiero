<?php headerAdmin($data);?>
<p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label" for="">Código:</label>
        <div class="d-flex">
            <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
            <input type="text"  style="text-align:center;" v-model="txtConsecutivo" @change="nextItem()">
            <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
        </div>
    </div>
    <div class="form-control">
        <label class="form-label">Nombre <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="txtNombre">
    </div>
    <div class="form-control w-25">
        <label class="form-label">Área de funciones <span class="text-danger fw-bolder">*</span>:</label>
        <select v-model="selectFunciones">
            <option v-for="(data,index) in arrFunciones" :key="index" :value="data.id">{{data.nombre}}</option>
        </select>
    </div>
    <div class="form-control w-25">
        <label class="form-label">Orden <span class="text-danger fw-bolder">*</span>:</label>
        <select v-model="selectOrden">
            <option value="1">1</option>
            <option value="2">2</option>
            <option value="3">3</option>
            <option value="4">4</option>
            <option value="5">5</option>
            <option value="6">6</option>
            <option value="7">7</option>
            <option value="8">8</option>
            <option value="9">9</option>
            <option value="10">10</option>
        </select>
    </div>
    <div class="form-control w-25">
        <label class="form-label">Estado:</label>
        <span class="badge" :class="[txtEstado == 'S' ? 'badge-success' : 'badge-danger']">{{txtEstado == "S" ? "Activo" : "Inactivo"}}</span>
    </div>
</div>
<?php footerAdmin($data); ?>