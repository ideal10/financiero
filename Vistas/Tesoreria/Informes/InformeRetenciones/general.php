<?php headerAdmin($data); ?>

<div class="d-flex">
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
        <button type="button" class="btn btn-primary" @click="getDataGeneral()">Buscar</button>
    </div>
</div>

<div class="overflow-auto">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Código</th>
                <th>Nombre</th>
                <th>Valor</th>
            </tr>
        </thead>
        <tbody>
            <tr class="text-center" v-for="(item,index) in listadoGeneral" :key="index" @dblclick="redireccionVer(item.id)">
                <td>{{ item.codigo }}</td>
                <td class="text-left">{{ item.nombre }}</td>
                <td class="text-right">{{formatNumber(item.valor_total)}}</td>    
            </tr>
        </tbody>
        <tfoot>
            <tr class="fw-bold">
                <td class="text-right" colspan="2">Total:</td>
                <td class="text-right">{{formatNumber(totalListadoGeneral)}}</td>
            </tr>
        </tfoot>
    </table>
</div>
<?php footerAdmin($data); ?>
