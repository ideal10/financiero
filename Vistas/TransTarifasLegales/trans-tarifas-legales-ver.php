<?php headerAdmin($data); ?>
<p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="form-control w-50">
        <label class="form-label" for="">Código:</label>
        <div class="d-flex">
            <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
            <input type="text"  style="text-align:center;" v-model="intConsecutivo" @change="nextItem()">
            <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
        </div>
    </div>
    <div class="form-control">
        <label class="form-label" for="">Nombre <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="strNombre">
    </div>
    <div class="form-control">
        <label class="form-label" for="">Vigencia <span class="text-danger fw-bolder">*</span>:</label>
        <input type="number" v-model="intVigencia">
    </div>
    <div class="form-control w-50">
        <label class="form-label" for="">Tipo <span class="text-danger fw-bolder">*</span>:</label>
        <select v-model="intTipo">
            <option value="1">Porcentaje</option>
            <option value="2">Rango y porcentaje</option>
        </select>
    </div>
    <div class="form-control w-50" v-if="intTipo == 1">
        <label class="form-label" for="">Porcentaje <span class="text-danger fw-bolder">*</span>:</label>
        <input type="number" v-model="intPorcentaje">
    </div>
</div>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label" for="">Tipo de vehiculos que aplica:</label>
        <div class="select-wrapper">
            <div class="select-multiple" id="selectMultiple1" onclick="showMultipleSelect(this)"> Seleccione</div>
            <ul class="select-multiple-content d-none">
                <li >
                    <label for="multipleCheckAll1" >
                        <input type="checkbox"  value="all" onchange="getCheckMultipleSelect(this,true)" id="multipleCheckAll1">
                        Todos
                    </label>
                </li>
                <li  v-for="(data,index) in arrTipos" :key="index">
                    <label :for="'multipleCheck'+index" >
                        <input type="checkbox"  onchange="getCheckMultipleSelect(this)" :value="data.id+'-'+data.nombre" :id="'multipleCheck'+index" :checked="data.is_checked">
                        {{data.nombre}}
                    </label>
                </li>
            </ul>
        </div>
    </div>
</div>
<div v-if="intTipo == 2">
    <h2 class="titulos m-0">Rangos</h2>
    <div class="d-flex">
        <div class="form-control" >
            <label class="form-label" for="">Desde:</label>
            <input type="text" class="text-right" :value="valorDesde" @keyup="setValue(event,'desde')">
        </div>
        <div class="form-control" >
            <label class="form-label" for="">Limite:</label>
            <select v-model="intLimite">
                <option value="1">Valor</option>
                <option value="2">En adelante</option>
            </select>
        </div>
        <div class="form-control" v-if="intLimite==1">
            <label class="form-label" for="">Hasta:</label>
            <input type="text" class="text-right" :value="valorHasta" @keyup="setValue(event,'hasta')">
        </div>
        <div class="form-control">
            <label class="form-label" for="">Porcentaje:</label>
            <div class="d-flex">
                <input type="number" v-model="intRangoPorcentaje">
                <button type="button" class="btn btn-primary" @click="addItem()">Agregar</button>
            </div>
        </div>
    </div>
    <div class="overflow-auto" style="height:40vh">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Desde</th>
                    <th>Límite</th>
                    <th>Hasta</th>
                    <th>Porcentaje</th>
                    <th>
                        <div class="d-flex justify-center">
                            <button type="button" @click="delItem()" class="btn btn-danger">x</button>
                        </div>
                    </th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in arrRangos" :key="index">
                    <td class="text-right">{{formatMoney(data.desde)}}</td>
                    <td class="text-center">{{data.limite == 1 ? "Valor" : "En adelante"}}</td>
                    <td class="text-right">{{data.limite == 1 ? formatMoney(data.hasta) : "N/A"}}</td>
                    <td class="text-center">{{data.porcentaje}}%</td>
                    <td>
                        <div class="d-flex justify-center">
                            <button type="button" @click="delItem(index)" class="btn btn-danger">x</button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<?php footerAdmin($data); ?>
