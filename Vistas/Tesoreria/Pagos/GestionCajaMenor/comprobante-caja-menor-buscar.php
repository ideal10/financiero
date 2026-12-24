<?php 
    headerAdmin($data); 
?>
<div class="w-100">
    
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Fecha inicial:</label>
            <input type="date" v-model="strFechaInicial">
        </div>

        <div class="form-control">
            <label class="form-label">Fecha final:</label>
            <input type="date" v-model="strFechaFinal">
        </div>

        <div class="form-control">
            <label class="form-label">Número:</label>
           <input type="text" v-model="filtroComprobante">
        </div>

        <div class="d-flex w-100">    
            <div class="form-control">
                <label class="form-label">Objeto:</label>
                <input type="text" v-model="filtroObjeto">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.detalle" :key="index">{{data}}</li></ul>
            </div>
        </div>

        <div class="form-control">
            <label class="form-label">Estados:</label>
            <select v-model="strEstado">
                <option value="">Todo</option>
                <option value="1" class="text-success fw-bold">Activo</option>
                <option value="0" class="text-danger fw-bold">Anulado</option>
            </select>
        </div>

        <div class="form-control">
            <label class="form-label">Por página:</label>
            <select v-model="selectPorPagina" @change="getSearch(1)">
                <option value="25">25</option>
                <option value="50">50</option>
                <option value="100">100</option>
                <option value="250">250</option>
                <option value="500">500</option>
                <option value="1000">1000</option>
                <option value="">Todo</option>
            </select>
        </div>

        <div class="form-control justify-between">
            <div></div>
            <button type="button" @click="getSearch(1)" class="btn btn-primary">
                Buscar
            </button>
        </div>
    </div>

        
    <div class="table-responsive" style="height:55vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 10%;">Comprobante</th>
                    <th style="width: 10%;">Fecha</th>
                    <th style="width: 10%;">Objeto</th>
                    <th style="width: 20%;">Valor</th>
                    <th style="width: 10%;">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in arrData" :key="index"@dblclick="viewEdit(data.id)">

                    <td class="text-center">{{data.id}}</td>
                    <td class="text-center">{{data.fecha}}</td>
                    <td class="text-center">{{data.objeto}}</td>
                    <td class="text-end">{{$formatNumber(data.valor)}}</td>
                    <td class="text-center">
                        <span class="badge" :class="data.estado == 1 ? 'badge-success' : 'badge-danger'">
                            {{data.estado == 1 ? "Activo" : "Anulado"}}
                        </span>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

</div>    
<?php getComponent("paginacion",'buscar');?>
<?php footerAdmin($data); ?>