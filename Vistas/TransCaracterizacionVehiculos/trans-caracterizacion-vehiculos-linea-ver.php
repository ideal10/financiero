<?php headerAdmin($data); ?>
    <input type="hidden" value = "<?=$data['tipo_opcion']?>" ref="option">
    <p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label" for="">Código:</label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                <input type="text"  style="text-align:center;" v-model="txtConsecutivo" @change="nextItem()">
                <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
            </div>
        </div>
        <div class="form-control">
            <label class="form-label" for="">Tipo <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="selectTipo" @change="changeFiltro('tipo')">
                <option value="">Seleccione</option>
                <option v-for="(data,index) in arrTipos" :key="index" :value="data.id">{{data.nombre}}</option>
            </select>
        </div>
        <div class="form-control">
            <label class="form-label" for="">Clase <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="selectClase" @change="changeFiltro('clase')">
                <option value="">Seleccione</option>
                <option v-for="(data,index) in arrClasesCopy" :key="index" :value="data.id">{{data.nombre}}</option>
            </select>
        </div>
        <div class="form-control">
            <label class="form-label">Marca <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="selectMarca" @change="changeFiltro()">
                <option value="">Seleccione</option>
                <option v-for="(data,index) in arrMarcasCopy" :value="data.id">{{data.nombre}}</option>
            </select>
        </div>
        <div class="form-control">
            <label class="form-label">Línea <span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" v-model="txtNombre">
        </div>
    </div>
<?php footerAdmin($data); ?>
