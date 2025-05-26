<?php headerAdmin($data); ?>
<p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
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
        <label class="form-label" for="">Vigencia <span class="text-danger fw-bolder">*</span>:</label>
        <input type="number" v-model="intVigencia">
    </div>
    <div class="form-control">
        <label class="form-label" for="">Mes <span class="text-danger fw-bolder">*</span>:</label>
        <select v-model="intMes">
            <option value="">Seleccione</option>
            <option value="1">Enero</option>
            <option value="2">Febrero</option>
            <option value="3">Marzo</option>
            <option value="4">Abril</option>
            <option value="5">Mayo</option>
            <option value="6">Junio</option>
            <option value="7">Julio</option>
            <option value="8">Agosto</option>
            <option value="9">Septiembre</option>
            <option value="10">Octubre</option>
            <option value="11">Noviembre</option>
            <option value="12">Diciembre</option>
        </select>
    </div>
    <div class="form-control">
        <label class="form-label" for="">Porcentaje moratorio <span class="text-danger fw-bolder">*</span>:</label>
        <input type="number" v-model="intPorcentajeM">
    </div>
    <div class="form-control">
        <label class="form-label" for="">Porcentaje corriente <span class="text-danger fw-bolder">*</span>:</label>
        <input type="number" v-model="intPorcentajeC">
    </div>
</div>
<?php footerAdmin($data); ?>
