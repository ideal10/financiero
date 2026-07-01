<?php headerAdmin($data); ?>

<div class="d-flex">
    <div class="w-100 me-1">
        <label class="form-label m-0" for="">Retención<span class="text-danger fw-bolder">*</span></label>
        <multiselect
            v-model="retencion" 
            track-by="id" 
            label="nombre" 
            placeholder="Seleccion retención" 
            :options="arrRetenciones" 
            :searchable="true">
        </multiselect>

        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.unidad_medida" :key="index">{{data}}</li>
        </ul>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Fecha inicial<span class="text-danger fw-bolder">*</span></label>
        <input type="date" class="text-center" v-model="fechaInicial">
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Fecha final<span class="text-danger fw-bolder">*</span></label>
        <input type="date" class="text-center" v-model="fechaFinal">
    </div>

    <div class="form-control justify-between text-center w-15">
        <label class="form-label m-0" for=""></label>
        <button type="button" class="btn btn-primary" @click="getDataDetallada()">Buscar</button>
    </div>
</div>

<div class="overflow-auto">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th># Obligación</th>
                <th>Vigencia</th>
                <th>Fecha</th>
                <th>RP</th>
                <th>Detalle</th>
                <th>Valor</th>
            </tr>
        </thead>
        <tbody>
            <tr class="text-center" v-for="(item,index) in listadoDetallada" :key="index">
                <td>{{ item.consecutivo }}</td>
                <td>{{ item.vigencia }}</td>
                <td>{{ formatFecha(item.fecha) }}</td>
                <td>{{ item.rp }}</td>
                <td class="text-left">{{ item.detalle }}</td>
                <td class="text-right">{{formatNumber(item.valor)}}</td>    
            </tr>
        </tbody>
        <tfoot>
            <tr class="fw-bold">
                <td class="text-right" colspan="5">Total:</td>
                <td class="text-right">{{formatNumber(totalListadoDetallado)}}</td>
            </tr>
        </tfoot>
    </table>
</div>
<?php footerAdmin($data); ?>
