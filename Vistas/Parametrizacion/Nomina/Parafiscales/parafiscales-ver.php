<?php headerAdmin($data);?>
<div>
    <p class="m-2 mb-0">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios</p>
    <div class="d-flex w-100">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">Código:</label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                <input type="text"  style="text-align:center;" v-model="txtConsecutivo" @change="nextItem()">
                <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
            </div>
        </div>
        <div class="form-control">
            <label class="form-label mb-0" for="">Nombre<span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" v-model="txtNombre">
        </div>
        <div class="form-control w-25">
            <label class="form-label mb-0" for="">Porcentaje<span class="text-danger fw-bolder">*</span>:</label>
            <input type="number" v-model="txtPorcentaje">
        </div>
        <div class="form-control">
            <label class="form-label mb-0" for="labelSelectName2">Tipo<span class="text-danger fw-bolder">*</span>:</label>
            <select id="labelSelectName2" v-model="selectTipo">
                <option value="0" selected>Seleccione</option>
                <option value="D" >Descuento</option>
                <option value="A" >Aporte</option>
            </select>
        </div>
    </div>
</div>
<div>
    <h2 class="titulos m-0">Detalle variable de pago</h2>
    <div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label mb-0" for="labelSelectName2">Funcionamiento:</label>
                <select id="labelSelectName2" v-model="selectFuncionamiento">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrFuncionamiento" :key="index" :value="data.codigo">
                        {{ data.nombre}}
                    </option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label mb-0" for="labelSelectName2">Temporal funcionamiento:</label>
                <select id="labelSelectName2" v-model="selectTempFuncionamiento">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrTempFuncionamiento" :key="index" :value="data.codigo">
                        {{ data.nombre}}
                    </option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label mb-0" for="labelSelectName2">Inversión:</label>
                <select id="labelSelectName2" v-model="selectInversion">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrInversion" :key="index" :value="data.codigo">
                        {{ data.nombre}}
                    </option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label mb-0" for="labelSelectName2">Inversión temporal:</label>
                <select id="labelSelectName2" v-model="selectTempInversion">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrTempInversion" :key="index" :value="data.codigo">
                        {{ data.nombre}}
                    </option>
                </select>
            </div>
        </div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label mb-0" for="labelSelectName2">Gastos comercialización:</label>
                <select id="labelSelectName2" v-model="selectComercio">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrComercio" :key="index" :value="data.codigo">
                        {{ data.nombre}}
                    </option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label mb-0" for="labelSelectName2">Temporal gastos comercialización:</label>
                <select id="labelSelectName2" v-model="selectTempComercio">
                    <option value="0" selected>Seleccione</option>
                    <option v-for="(data,index) in arrTempComercio" :key="index" :value="data.codigo">
                        {{ data.nombre}}
                    </option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label m-0" for="labelSelectName2">Seleccionar sector:</label>
                <div class="d-flex">
                    <select v-model="selectVariable" id="labelSelectName2">
                        <option value="N/A" selected>N/A</option>
                        <option value="publico">Público</option>
                        <option value="privado">Privado</option>
                    </select>
                    <button type="button" class="btn btn-primary" @click="addVariable">Agregar</button>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="overflow-auto max-vh-50 overflow-x-hidden" >
    <h2 class="titulos m-0">Detalle variable - Parametrización</h2>
    <table class="table fw-normal">
        <thead>
            <tr>
                <th>Funcionamiento</th>
                <th>Funcionamiento Temporal</th>
                <th>Inversión</th>
                <th>Inversión Temporal</th>
                <th>Gastos Comercialización</th>
                <th>Gastos Comercialización Temporal</th>
                <th>Sector</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrSelVariables" :key="index">
                <td>{{data.funcionamiento.codigo+"-"+data.funcionamiento.nombre}}</td>
                <td>{{data.temp_funcionamiento.codigo+"-"+data.temp_funcionamiento.nombre}}</td>
                <td>{{data.inversion.codigo+"-"+data.inversion.nombre}}</td>
                <td>{{data.temp_inversion.codigo+"-"+data.temp_inversion.nombre}}</td>
                <td>{{data.comercio ? data.comercio.codigo+"-"+data.comercio.nombre : ""}}</td>
                <td>{{data.temp_comercio ? data.temp_comercio.codigo+"-"+data.temp_comercio.nombre : ""}}</td>
                <td>{{data.sector}}</td>
                <td>
                    <button type="button" class="btn btn-danger m-1" @click="delVariable(index)">Eliminar</button>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>