<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control w-15">
            <label class="form-label m-0" for="">Código:</label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                <input type="text" class="text-center" v-model="intConsecutivo" disabled>
                <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
            </div>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Nombre bodega<span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="txtNombre">
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Centro costo<span class="text-danger fw-bolder">*</span></label>
            <select v-model="txtSelectCc">
                <option value="">Selecione</option>
                <option v-for="cc in arrCentroCostos" :value="cc.id_cc">{{ cc.nombre }}</option>
            </select>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>