<?php 
    headerAdmin($data); 
    getModal("modalSectores");
    getModal("modalProgramas");
    getModal("modalProductos");
?>
<p class="ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label" for="">Consecutivo:</label>
        <div class="d-flex">
            <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
            <input type="text"  style="text-align:center;" v-model="intConsecutivo" @change="nextItem()">
            <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
        </div>
    </div>
    <div class="form-control w-25">
        <label class="form-label">Estado:</label>
        <span :class="[strEstado == 'S' ? 'badge-warning' : strEstado == 'A' ? 'badge-success' : 'badge-danger']"class="badge">
            {{ strEstado == 'S' ? 'Pendiente' : strEstado == 'A' ? 'Aprobado' : 'Anulado'}}
        </span>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Fecha de solicitud <span class="text-danger fw-bolder">*</span>:</label>
        <input  type="date" v-model="strFecha">
         <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha_solicitud" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Fecha de vencimiento:</label>
        <input  type="date" :value="fechaVencimiento" disabled>
    </div>
    <div class="form-control">
        <label class="form-label">Solicitante <span class="text-danger fw-bolder">*</span>:</label>
        <select v-model="intSolicita">
            <option value="" selected>Seleccione</option>
            <option v-for="(data,index) in arrAreas" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
        </select>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.solicitante" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Total:</label>
        <input  type="text" class="text-right" :value="formatMoney(totalValor)" disabled>
    </div>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="">Objeto <span class="text-danger fw-bolder">*</span>:</label>
    <textarea rows="2" v-model="strObjeto"></textarea>
    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.objeto" :key="index">{{data}}</li></ul>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="">Sector <span class="text-danger fw-bolder">*</span>:</label>
    <div class="d-flex">
        <input type="text" class="bg-warning cursor-pointer w-25" v-if="strEstado== 'S'" readonly :value="objSector.codigo" @dblclick="isModalSectores=true;getSearch(1,'sectores');">
        <input type="text" class="w-25" v-else disabled :value="objSector.codigo">
        <input type="text" :value="objSector.nombre" disabled>
    </div>
    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.sector" :key="index">{{data}}</li></ul>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="">Programa <span class="text-danger fw-bolder">*</span>:</label>
    <div class="d-flex">
        <input type="text" class="bg-warning cursor-pointer w-25" v-if="strEstado== 'S'" readonly :value="formatCodigo(objPrograma.codigo,[2,2])" @dblclick="isModalProgramas=true;getSearch(1,'programas');">
        <input type="text" class="w-25" v-else disabled :value="formatCodigo(objPrograma.codigo,[2,2])">
        <input type="text" :value="objPrograma.nombre" disabled>
    </div>
    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.programa" :key="index">{{data}}</li></ul>
</div>
<div class="d-flex" v-if="strEstado == 'S'">
    <div class="form-control">
        <label class="form-label mb-0" for="">Producto <span class="text-danger fw-bolder">*</span>:</label>
        <div class="d-flex">
            <input type="text" class="bg-warning cursor-pointer w-25" readonly  :value="formatCodigo(objProducto.codigo,[2,2,3])" @dblclick="isModalProductos=true;getSearch(1,'productos');">
            <input type="text" :value="objProducto.nombre" disabled>
        </div>
    </div>
    <div class="form-control w-25">
        <label class="form-label mb-0" for="">Valor <span class="text-danger fw-bolder">*</span>:</label>
        <div class="d-flex">
            <input type="number" v-model="intValor" class="text-right">
            <app-button color="primary" @click="addItem('producto')" >Agregar</app-button>
        </div>
    </div>
</div>
<ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.detalle" :key="index">{{data}}</li></ul>
<div class="mt-3">
    <div class="dropdown-container" v-for="(data,i) in arrDetalle" :key="i">
        <button type="button" onclick="showDropdown(this)" class=" bg-blue-light dropdown-item d-flex align-items-center justify-between w-100">
            <span class="fw-bold text-left">{{formatCodigo(data.codigo_producto,[2,2,3])+"-"+data.nombre_producto}}</span>
            <div class="d-flex gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368">
                    <path d="M480-360 280-560h400L480-360Z"/>
                </svg>
                <app-button btn="eliminar" @click="delItem('producto',data)" v-if="strEstado == 'S'"></app-button>
            </div>
        </button>
        <div class="dropdown-content-submenu w-100 no-hide">
            <ul class="border-none p-0 no-column">
                <li class="dropdown-item exclude">
                    <div class="d-flex exclude">
                        <div class="form-control">
                            <label class="form-label mb-0" for="">Valor <span class="text-danger fw-bolder">*</span>:</label>
                            <input type="number" v-model="data.valor" :disabled ="strEstado == 'S' ? false : 'disabled'" class="text-right">
                        </div>
                        <div class="form-control">
                            <label class="form-label">Actividad:</label>
                            <div class="d-flex">
                                <input type="text" v-model="data.actividad" class="text-right">
                                <app-button color="primary" @click="addItem('actividad',data)" >Agregar</app-button>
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
                            <tr class="exclude" v-for="(actividad,k) in data.actividades" :key="k">
                                <td class="text-center">
                                    <div class="form-control">
                                        <div class="d-flex align-items-center">
                                            <input type="text" class="text-right" v-model="actividad.descripcion">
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
</div>
<?php footerAdmin($data); ?>