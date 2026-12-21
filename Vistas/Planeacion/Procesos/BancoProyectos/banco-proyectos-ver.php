<?php 
    headerAdmin($data); 
    getModal("modalFuentes");
    getModal("modalSectores");
    getModal("modalProgramas");
?>
<p class="ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="mt-2 d-flex">
    <div class="form-control w-25">
        <label class="form-label" for="">Consecutivo:</label>
        <div class="d-flex">
            <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
            <input type="text"  style="text-align:center;" v-model="intConsecutivo" @change="nextItem()">
            <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
        </div>
    </div>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="">Nombre del proyecto <span class="text-danger fw-bolder">*</span>:</label>
    <textarea rows="2" v-model="strObjeto"></textarea>
    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.objeto" :key="index">{{data}}</li></ul>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="selectPlanDesarrollo">Plan de desarrollo territorial <span class="text-danger fw-bolder">*</span>:</label>
    <select id="selectPlanDesarrollo" v-model="intPlan" @change="changePlan()">
        <option value="">Seleccione</option>
        <option v-for="(data,index) in arrPlanes" :key="index" :value="data.id">{{data.nombre + " - " + data.periodo}}</option>
    </select>
    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.plan" :key="index">{{data}}</li></ul>
</div>

<div class="form-control">
    <label class="form-label mb-0" for="">Sector <span class="text-danger fw-bolder">*</span>:</label>
    <div class="d-flex">
        <input type="text" class="bg-warning cursor-pointer w-25" readonly :value="objSector.codigo" @dblclick="isModalSectores=true;getSearch(1,'sectores');">
        <input type="text" :value="objSector.nombre" disabled>
    </div>
    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.sector" :key="index">{{data}}</li></ul>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="">Programa <span class="text-danger fw-bolder">*</span>:</label>
    <div class="d-flex">
        <input type="text" class="bg-warning cursor-pointer w-25" readonly :value="objPrograma.codigo" @dblclick="isModalProgramas=true;getSearch(1,'programas');">
        <input type="text" :value="objPrograma.nombre" disabled>
    </div>
    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.programa" :key="index">{{data}}</li></ul>
</div>

<!-- Detalle de proyecto -->
<div v-if="arrIndicadores.length > 0" class="mt-2 mb-2" >

    <!-- Asignación de valor y fuentes a indicadores -->
    <div class="dropdown-container" v-for="(data,i) in arrIndicadores" :key="i">
        <button type="button" onclick="showDropdown(this)" class=" bg-blue-light dropdown-item d-flex align-items-center justify-between w-100">
            <span class="fw-bold">{{data.tipo+": "+formatCodigo(data.codigo,[2,2,3,2])+" - "+data.nombre}}</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368">
                <path d="M480-360 280-560h400L480-360Z"/>
            </svg>
        </button>
        <div class="dropdown-content-submenu w-100 no-hide">
            <ul class="border-none p-0 no-column">
                <div class="dropdown-container ms-2" v-for="(meta,j) in data.metas" :key="j">
                    <button type="button" onclick="showDropdown(this)" class=" bg-gray dropdown-item d-flex align-items-center justify-between w-100 exclude">
                        <span class="fw-bold">{{"Meta: "+meta.codigo+" - "+meta.nombre}}</span>
                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368">
                            <path d="M480-360 280-560h400L480-360Z"/>
                        </svg>
                    </button>
                    <div class="dropdown-content-submenu d-none w-100 no-hover no-hide">
                        <ul class="border-none p-0 no-column">
                            <div class="dropdown-item exclude">
                                <div class="exclude d-flex">
                                    <div class="form-control">
                                        <label class="form-label">Periodo:</label>
                                        <select v-model="meta.vigencia">
                                            <option v-for="(periodo,indice) in arrCuatrenio" :key="indice" :value="periodo">{{periodo}}</option>
                                        </select>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label">Fuente:</label>
                                        <div class="d-flex">
                                            <input class="w-25 bg-warning cursor-pointer" 
                                            @dblclick="isModalFuente=true;getSearch(1,'fuentes');intIndex=i;intIndexMeta=j;" 
                                            readonly type="text"  
                                            v-model="meta.fuente.codigo">
                                            <input type="input" disabled :value="meta.fuente.nombre">
                                        </div>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label">Medio de pago:</label>
                                        <select v-model="meta.fuente.medio_pago">
                                            <option value="CSF" selected>CSF</option>
                                            <option value="SSF">SSF</option>
                                        </select>
                                    </div>
                                    <div class="form-control">
                                        <label class="form-label">Valor:</label>
                                        <div class="d-flex">
                                            <input type="text" v-model="meta.fuente.valor_formato" @input="formatInputNumber(meta.fuente,'valor_formato','valor')" class="text-right">
                                            <app-button color="primary" @click="addItem('fuente',meta)">Agregar</app-button>
                                        </div>
                                    </div>
                                </div>
                                <table class="table fw-normal exclude">
                                    <thead>
                                        <tr class="text-center">
                                            <th class="bg-blue-water" colspan="5">Fuentes</th>
                                        </tr>
                                        <tr class="text-center">
                                            <th class="bg-blue-water">Periodo</th>
                                            <th class="bg-blue-water">Código</th>
                                            <th class="bg-blue-water">Nombre</th>
                                            <th class="bg-blue-water">Medio pago</th>
                                            <th class="bg-blue-water">Valor</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr v-for="(fuente,k) in meta.fuentes" :key="k">
                                            <td class="text-center">
                                                <div class="form-control">
                                                    <select v-model="fuente.vigencia" @change="setRubros();">
                                                        <option v-for="(periodo,indice) in arrCuatrenio" :key="indice" :value="periodo">{{periodo}}</option>
                                                    </select>
                                                </div>
                                            </td>
                                            <td class="text-center w-15">
                                                <div class="form-control">
                                                    <input class="bg-warning cursor-pointer" 
                                                    @dblclick="isModalFuente=true;getSearch(1,'fuentes');intIndex=i;intIndexMeta=j;intIndexFuente=k" 
                                                    readonly type="text"  
                                                    v-model="fuente.codigo" @change="setRubros();">
                                                </div>
                                            </td>
                                            <td>{{fuente.nombre}}</td>
                                            <td class="text-center">
                                                <div class="form-control">
                                                    <select v-model="fuente.medio_pago" @change="setRubros();">
                                                        <option value="CSF">CSF</option>
                                                        <option value="SSF">SSF</option>
                                                    </select>
                                                </div>
                                            </td>
                                            <td class="text-center w-25">
                                                <div class="form-control">
                                                    <div class="d-flex align-items-center">
                                                        <input type="text" v-model="fuente.valor_formato" @input="formatInputNumber(fuente,'valor_formato','valor');" placeholder="Digite valor" class="text-right">
                                                        <app-button btn="eliminar" @click="delItem('fuente',fuente)"></app-button>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="4" class="text-right fw-bold">Total:</td>
                                            <td class="text-right fw-bold">{{formatMoney(meta.valor_total)}}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </ul>
                    </div>
                </div>
                <li class="dropdown-item exclude">
                    <div class="exclude d-flex">
                        <div class="form-control">
                            <label class="form-label">Actividad:</label>
                            <div class="d-flex">
                                <input type="text" v-model="data.actividad">
                                <app-button color="primary" @click="addItem('actividad',data)">Agregar</app-button>
                            </div>
                        </div>
                    </div>
                    <table class="table fw-normal exclude">
                        <thead>
                            <tr class="text-center">
                                <th class="bg-blue-water">Actividades</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="dropdown-item exclude" v-for="(actividad,k) in data.actividades" :key="k">
                                <td class="text-center">
                                    <div class="form-control">
                                        <div class="d-flex align-items-center">
                                            <input type="text" v-model="actividad.descripcion">
                                            <app-button btn="eliminar" @click="delItem('actividad',actividad)"></app-button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </li>
            </ul>
        </div>
    </div>
    <div class="mt-2 d-flex">
        <div class="form-control">
            <label class="form-label mb-0" for="">Código bpin <span class="text-danger fw-bolder">*</span>:</label>
            <input  type="text" v-model="strBpin">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.bpin" :key="index">{{data}}</li></ul>
        </div>
        <div class="form-control">
            <label class="form-label mb-0" for="">Fecha de registro <span class="text-danger fw-bolder">*</span>:</label>
            <input  type="date" v-model="strFechaRegistro" @change="changeSeccion()">
        </div>
        <div class="form-control">
            <label class="form-label mb-0">Responsable <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="intResponsable">
                <option value="" selected>Seleccione</option>
                <option v-for="(data,index) in arrAreas" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.responsable" :key="index">{{data}}</li></ul>
        </div>
        <div class="form-control">
            <label class="form-label mb-0">Sección presupuestal <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="intSeccion" @change="changeSeccion()">
                <option value="" selected>Seleccione</option>
                <option v-for="(data,index) in arrSecciones" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.seccion" :key="index">{{data}}</li></ul>
        </div>
        <div class="form-control">
            <label class="form-label mb-0">Dependencia <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="intDependencia">
                <option value="" selected>Seleccione</option>
                <option v-for="(data,index) in arrDependencias" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.dependencia" :key="index">{{data}}</li></ul>
        </div>
    </div>
    <div class="mb-3 mt-3">
        <div class="d-flex justify-between">
            <div class="form-control" v-for="(data,index) in arrOpcionesEstado" :key="index">
                <div class="d-flex align-items-center ">
                    <label :for="'labelCheckEstadoProyecto'+index" class="me-2">{{data.nombre}}: </label>
                    <label :for="'labelCheckEstadoProyecto'+index" class="form-switch">
                        <input type="checkbox" :id="'labelCheckEstadoProyecto'+index" :checked="data.valor == strEstadoProyecto" @change="changeEstadoProyecto(data.valor)">
                        <span></span>
                    </label>
                </div>
            </div>
        </div>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.estado_proyecto" :key="index">{{data}}</li></ul>
    </div>

    <!-- Estructura presupuestal -->
    <div class="mt-2">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.rubros" :key="index">{{data}}</li></ul>
        <h2 class="titulos m-0">Estructura presupuestal</h2>
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Periodo</th>
                    <th>Sector</th>
                    <th>Programa</th>
                    <th>Subprograma</th>
                    <th>Producto</th>
                    <th>Indicador</th>
                    <th>Meta</th>
                    <th>BPIN</th>
                    <th>Fuente</th>
                    <th>Medio pago</th>
                    <th>Rubro</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in arrRubros" :key="index">
                    <td>{{data.vigencia}}</td>
                    <td>{{objSector.codigo+" - "+objSector.nombre}}</td>
                    <td>{{formatCodigo(objPrograma.codigo,[2,2])+" - "+objPrograma.nombre}}</td>
                    <td>{{formatCodigo(objPrograma.codigo_subprograma,[2,2,4])+" - "+objPrograma.nombre_subprograma}}</td>
                    <td>{{formatCodigo(data.codigo_producto,[2,2,3])+" - "+data.nombre_producto}}</td>
                    <td>{{formatCodigo(data.codigo_indicador,[2,2,3,2])+" - "+data.nombre_indicador}}</td>
                    <td>{{data.codigo_meta+" - "+data.nombre_meta}}</td>
                    <td>{{strBpin}}</td>
                    <td>{{data.codigo+" - "+data.nombre}}</td>
                    <td class="text-center">{{data.medio_pago}}</td>
                    <td>{{formatCodigo(data.codigo_indicador,[2,2,3,2])+"-"+strBpin+"-"+data.codigo_meta+"-"+data.codigo+"-"+intDependencia}}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php footerAdmin($data); ?>