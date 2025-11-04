<?php headerAdmin($data);?>
<div ref="rTabs" class="nav-tabs p-1">
    <div class="nav-item" :class="selectTab == 1 ? 'active' : ''" @click="selectTab=1">Manual</div>
    <div class="nav-item" :class="selectTab == 2 ? 'active' : ''" @click="selectTab=2">Por formato</div>
</div>

<div ref="rTabsContent" class="nav-tabs-content">
    <div class="nav-content" :class="selectTab == 1 ? 'active' : ''">
        <div>
            <div class="d-flex w-25">
                <div class="form-control">
                    <label class="form-label m-0" for="">Ruta <span class="text-danger fw-bolder">*</span></label>
                    <input type="text" class="colordobleclik" v-model="txtRutaNombre" @dblclick="isModalRutas = true" readonly>
                </div> 
    
                <div class="form-control justify-between text-center w-15">
                    <label class="form-label m-0" for=""></label>
                    <button type="button" class="btn btn-primary" @click="getListadoRutas()">Buscar</button>
                </div>
            </div>        

            <div class="table-responsive" style="height:55vh">
                <table class="table table-hover fw-normal">
                    <thead>
                        <tr class="text-center">
                            <th>Id</th>
                            <th>Código usuario</th>
                            <th>Código catastral</th>
                            <th>Nombre</th>
                            <th>Dirección</th>
                            <th>Secuencia ruta</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(item,index) in arrListadoUsuarios" :key="index">
                            <td class="text-center">{{ item.id }}</td>
                            <td class="text-center">{{ item.cod_usuario }}</td>
                            <td>{{ item.cod_catastral }}</td>
                            <td>{{ item.nombre_tercero }}</td>
                            <td>{{ item.direccion }}</td>
                            <td>
                                <div class="form-control">
                                    <input type="text" class="text-center" v-model="item.secuencia_ruta">
                                </div>
                            </td>
                        </tr>
                </table>
            </div>
        </div>
    </div>

    <div class="nav-content" :class="selectTab == 2 ? 'active' : ''">
        <div>
            <div class="form-control">
                <label class="form-label fw-bold" for="">Paso 1: Seleccione la ruta y descargue la plantilla</label>
            </div>

            <div class="d-flex w-50">
                <div class="form-control">
                    <label class="form-label m-0" for="">Ruta <span class="text-danger fw-bolder">*</span></label>
                    <input type="text" class="colordobleclik" v-model="txtRutaNombre" @dblclick="isModalRutas = true" readonly>
                </div> 
                
                <div class="form-control justify-between text-center w-50">
                    <label class="form-label m-0" for=""></label>
                    <button type="button" class="btn btn-primary" @click="descargarPlantilla()">Descargar plantilla</button>
                </div>
            </div>

            <div class="form-control">
                <label class="form-label fw-bold" for="">Paso 2: Llene el código de usuario y la secuencia de la ruta en el Excel</label>
                <label class="form-label fw-bold" for="">Paso 3: Seleccione el archivo y click a cargar plantilla</label>
            </div>

            <div class="d-flex w-50">
                <div class="form-control justify-between">
                    <label class="form-label" for=""></label>
                    <input type="file" id="inputFileElementId" accept="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel" @change="capturarPlantilla">
                </div>

                <div class="form-control justify-between w-50">
                    <label class="form-label" for=""></label>
                    <button type="button" class="btn btn-primary btn-sm m-0" @click="carguePlantilla()">Cargar plantilla</button>    
                </div>
            </div>
        </div>
    </div>
</div>

<div v-show="isModalRutas" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar rutas</h5>
                <button type="button" @click="isModalRutas=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar por nombre de la ruta" v-model="txtSearchRuta" @keyup="searchModal('ruta')">
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th class="w-25">Código</th>
                                <th>Nombre</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item,index) in arrRutas" :key="index" @dblclick="selectItem('ruta', item)" class="text-center">
                                <td class="text-center">{{item.id}}</td>
                                <td>{{item.nombre}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data);?>