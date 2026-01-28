<?php 
    headerAdmin($data); 
    getModal("modalBancoProyectos");
?>
<p class="ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="mt-2 d-flex">
    <div class="w-50 d-flex">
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
            <span :class="[strEstado == 'S' ? 'badge-success' : strEstado == 'A' ? 'badge-warning' : 'badge-danger']" class="badge">
                {{ strEstado == 'S' ? 'Activo' : strEstado == 'A' ? 'Con certificados' : 'Anulado'}}
            </span>
        </div>
        <div class="form-control">
            <label class="form-label mb-0" for="">Vigencia <span class="text-danger fw-bolder">*</span>:</label>
            <input  type="date" v-model="strFecha">
        </div>
        <div class="form-control">
            <label class="form-label mb-0" for="">Código bpin:</label>
            <input type="text" :value="objProyecto.bpin" disabled>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.bpin" :key="index">{{data}}</li></ul>
        </div>
    </div>
    <div class="w-50 d-flex">
        <div class="form-control">
            <label class="form-label mb-0" for="">Fecha registro:</label>
            <input  type="text" disabled :value="objProyecto.fecha_registro">
        </div>
        <div class="form-control">
            <label class="form-label mb-0" for="">Fecha de actualizacion:</label>
            <input  type="text" disabled :value="objProyecto.fecha_actualizacion">
        </div>
    </div>
</div>
<div class="d-flex">
    <div class="w-50 d-flex">
        <div class="form-control">
            <label class="form-label mb-0" for="">Plan de desarrollo:</label>
            <input  type="text" disabled :value="objProyecto.nombre_plan ? objProyecto.nombre_plan+' - '+objProyecto.periodo : ''">
        </div>
        <div class="form-control">
            <label class="form-label mb-0" for="">Líneas estratégicas:</label>
            <input  type="text" disabled :value="objProyecto.lineas_nombre">
        </div>
    </div>
    <div class="w-50">
        <div class="form-control">
            <label class="form-label mb-0" for="">Responsable:</label>
            <input  type="text" disabled :value="objProyecto.responsable">
        </div>
    </div>
</div>
<div class="d-flex justify-between mb-3 mt-3">
    <div class="form-control" v-for="(data,index) in arrOpcionesEstado" :key="index">
        <div class="d-flex align-items-center ">
            <label :for="'labelCheckEstadoProyecto'+index" class="me-2">{{data.nombre}}: </label>
            <label :for="'labelCheckEstadoProyecto'+index" class="form-switch">
                <input type="checkbox" :id="'labelCheckEstadoProyecto'+index" :checked="data.valor == objProyecto.estado_proyecto" disabled>
                <span></span>
            </label>
        </div>
    </div>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="">Nombre de proyecto:</label>
    <textarea rows="2" disabled :value="objProyecto.objeto"></textarea>
</div>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label mb-0" for="">Sector:</label>
        <div class="d-flex">
            <input type="text" class="w-25" disabled :value="objProyecto.sector">
            <input type="text" disabled :value="objProyecto.nombre_sector">
        </div>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Programa:</label>
        <div class="d-flex">
            <input type="text" class="w-25" disabled :value="objProyecto.programa">
            <input type="text" disabled :value="objProyecto.nombre_programa">
        </div>
    </div>
</div>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Sección:</label>
        <div class="d-flex">
            <input class="w-25"  disabled type="text" :value="objProyecto.seccion">
            <input type="input" disabled :value="objProyecto.nombre_seccion">
        </div>
    </div>
    <div class="form-control">
        <label class="form-label">Dependencia:</label>
        <div class="d-flex">
            <input class="w-25"  disabled type="text" :value="objProyecto.dependencia">
            <input type="input" disabled :value="objProyecto.nombre_dependencia">
        </div>
    </div>
</div>

<!-- Estructura presupuestal -->
<div v-if="objProyecto.bpin" class="mt-2">
    <div class="mt-2">
        <h2 class="titulos m-0">Indicadores</h2>
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código producto</th>
                    <th>Nombre producto</th>
                    <th>Código indicador</th>
                    <th>Nombre indicador</th>
                    <th>Código meta</th>
                    <th>Nombre meta</th>
                    <th>Código fuente</th>
                    <th>Nombre fuente</th>
                    <th>Medio pago</th>
                    <th>Actividad</th>
                    <th>Valor</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in objProyecto.rubros" :key="index">
                    <td>{{formatCodigo(data.codigo_producto,[2,2,3])}}</td>
                    <td>{{data.nombre_producto}}</td>
                    <td>{{formatCodigo(data.codigo_indicador,[2,2,3,2])}}</td>
                    <td>{{data.nombre_indicador}}</td>
                    <td>{{data.codigo_meta}}</td>
                    <td>{{data.nombre_meta}}</td>
                    <td>{{data.codigo}}</td>
                    <td>{{data.nombre}}</td>
                    <td class="text-center">{{data.medio_pago}}</td>
                    <td>{{data.actividades}}</td>
                    <td class="text-right">{{formatMoney(data.valor)}}</td>
                </tr>
                <tr>
                    <td colspan="10" class="fw-bold text-right">Total inscrito</td>
                    <td class="text-right">{{formatMoney(objProyecto.valor_proyecto)}}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<?php footerAdmin($data); ?>