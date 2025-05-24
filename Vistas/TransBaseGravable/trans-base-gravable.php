<?php headerAdmin($data); ?>
<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label" for="">Por página:</label>
        <select v-model="selectPorPagina">
            <option value="25">25</option>
            <option value="50">50</option>
            <option value="100">100</option>
            <option value="250">250</option>
            <option value="500">500</option>
            <option value="1000">1000</option>
            <option value="">Todo</option>
        </select>
    </div>
    <div class="form-control w-25">
        <label class="form-label" for="">Vigencia:</label>
        <select v-model="selectVigencia">
            <option value="">Seleccione</option>
            <option v-for="(data,index) in arrVigencias" :key="index" :value="data.nombre">{{data.nombre}}</option>
        </select>
    </div>
    <div class="form-control w-25">
        <label class="form-label" for="">Tipo:</label>
        <select v-model="selectTipo" @change="changeFiltro('tipo')">
            <option value="">Seleccione</option>
            <option v-for="(data,index) in arrTipos" :key="index" :value="data.id">{{data.nombre}}</option>
        </select>
    </div>
    <div class="form-control w-25">
        <label class="form-label" for="">Clase:</label>
        <select v-model="selectClase" @change="changeFiltro('clase')">
            <option value="">Seleccione</option>
            <option v-for="(data,index) in arrClasesCopy" :key="index" :value="data.id">{{data.nombre}}</option>
        </select>
    </div>
    <div class="form-control w-25">
        <label class="form-label" for="">Marca:</label>
        <select v-model="selectMarca" @change="changeFiltro()">
            <option value="">Seleccione</option>
            <option v-for="(data,index) in arrMarcasCopy" :key="index" :value="data.id">{{data.nombre}}</option>
        </select>
    </div>
    <div class="form-control w-25">
        <label class="form-label" for="">Línea:</label>
        <select v-model="selectLinea">
            <option value="">Seleccione</option>
            <option v-for="(data,index) in arrLineasCopy" :key="index" :value="data.id">{{data.nombre}}</option>
        </select>
    </div>
    <div class="form-control w-25">
        <label class="form-label" for="">Modelo:</label>
        <select v-model="selectModelo">
            <option value="">Seleccione</option>
            <option v-for="(data,index) in arrModelos" :key="index" :value="data.nombre">{{data.nombre}}</option>
        </select>
    </div>
    <div class="form-control justify-between">
        <div></div>
        <div class="d-flex">
            <input type="search" v-model="strBuscar" placeholder="buscar" >
            <button type="button" @click="getSearch()" class="btn btn-primary">Buscar</button>
        </div>
    </div>
</div>
<div class="table-responsive overflow-auto" style="height:50vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Vigencia</th>
                <th>Tipo</th>
                <th>Clase</th>
                <th>Marca</th>
                <th>Línea</th>
                <th>Cilindraje</th>
                <th>Tonelaje</th>
                <th>Pasajeros</th>
                <th>Modelo</th>
                <th>Avaluo (En miles de pesos)</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrData" :key="index">
                <td class="text-center">{{data.vigencia}}</td>
                <td class="text-center">{{data.tipo}}</td>
                <td class="text-center">{{data.clase}}</td>
                <td>{{data.marca}}</td>
                <td>{{data.linea}}</td>
                <td class="text-center">{{data.cilindraje}}</td>
                <td class="text-center">{{data.capacidad}}</td>
                <td class="text-center">{{data.ocupantes}}</td>
                <td class="text-center">{{data.modelo}}</td>
                <td class="text-right">{{formatMoney(data.valor)}}</td>
            </tr>
        </tbody>
    </table>
</div>
<?php getComponent("paginacion",'buscar');?>
<!-- MODALES-->
<div v-show="isModal" class="modal">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Cargar base gravable</h5>
                <button type="button" @click="isModal=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label">Vigencia</label>
                        <input type="number" v-model="intVigencia">
                    </div>
                </div>
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label">Descargue la plantilla y llene los datos correspondientes</label>
                        <button type="button" class="btn btn-primary" @click="getPlantilla()">Descargar plantilla</button>
                    </div>
                </div>
                <div class="d-flex">
                    <div class="form-control">
                        <label class="form-label">Seleccione el archivo y cargue</label>
                        <div class="d-flex align-items-center">
                            <input type="file" @change="getFile(this)" accept="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel">
                            <button type="button" class="btn btn-primary w-25" @click="upload()">Cargar</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>
