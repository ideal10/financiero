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
</div>
<div class="form-control">
    <label class="form-label mb-0" for="">Objeto <span class="text-danger fw-bolder">*</span>:</label>
    <textarea rows="2" v-model="strObjeto"></textarea>
    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.objeto" :key="index">{{data}}</li></ul>
</div>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label mb-0" for="">Sector <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" class="bg-warning cursor-pointer" readonly :value="objSector.codigo" @dblclick="isModalSectores=true;getSearch(1,'sectores');">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.sector" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Programa <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" class="bg-warning cursor-pointer" readonly :value="objPrograma.codigo" @dblclick="isModalProgramas=true;getSearch(1,'programas');">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.programa" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Producto <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" class="bg-warning cursor-pointer" readonly :value="objProducto.codigo" @dblclick="isModalProductos=true;getSearch(1,'productos');">
    </div>
    <div class="form-control" v-if="strEstado == 'S'">
        <label class="form-label mb-0" for="">Valor <span class="text-danger fw-bolder">*</span>:</label>
        <div class="d-flex">
            <input type="number" v-model="intValor" class="text-right">
            <app-button color="primary" @click="addItem()">Agregar</app-button>
        </div>
    </div>
</div>
<div>
    <h2 class="titulos m-0">Detalle</h2>
    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.detalle" :key="index">{{data}}</li></ul>
    <div class="overflow-auto">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Sector</th>
                    <th>Programa</th>
                    <th>Producto</th>
                    <th>Valor</th>
                </tr>
            </thead>
            <tbody>
                <tr class="dropdown-item exclude" v-for="(data,k) in arrDetalle" :key="k">
                    <td>{{data.codigo_sector+"-"+data.nombre_sector}}</td>
                    <td>{{data.codigo_programa+"-"+data.nombre_programa}}</td>
                    <td>{{data.codigo_producto+"-"+data.nombre_producto}}</td>
                    <td>
                        <div class="form-control" v-if="strEstado == 'S'">
                            <div class="d-flex">
                                <input type="number" v-model="data.valor" class="text-right">
                                <app-button btn="eliminar" @click="delItem(data)"></app-button>
                            </div>
                        </div>
                    </td>
                </tr>
                <tr class="text-right fw-bold bg-blue-light">
                    <td colspan="3">Total:</td>
                    <td>{{formatMoney(totalValor)}}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<?php footerAdmin($data); ?>