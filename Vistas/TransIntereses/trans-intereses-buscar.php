<?php headerAdmin($data); ?>
    <div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label" for="">Vigencia:</label>
            <select v-model="selectVigencia">
                <option value="" selected>Seleccione</option>
                <option v-for="(data,index) in arrVigencias" :value="data.vigencia" :key="index">{{data.vigencia}}</option>
            </select>
        </div>
        <div class="form-control">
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
        <div class="form-control justify-between w-25">
            <div></div>
            <button type="button" @click="getSearch()" class="btn btn-primary">Buscar</button>
        </div>
    </div>
    </div>
    <div class="table-responsive overflow-auto" style="height:50vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código</th>
                    <th>Vigencia</th>
                    <th>Mes</th>
                    <th>Porcentaje moratorio</th>
                    <th>Porcentaje corriente</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in arrData" :key="index" @dblclick="window.location.href='<?=URL?>/TransIntereses/ver/'+data.id">
                    <td class="text-center">{{data.id}}</td>
                    <td class="text-center">{{data.vigencia}}</td>
                    <td>{{data.mes}}</td>
                    <td class="text-center">{{data.moratorio}}%</td>
                    <td class="text-center">{{data.corriente}}%</td>
                </tr>
            </tbody>
        </table>
    </div>
    <?php getComponent("paginacion",'buscar');?>
<?php footerAdmin($data); ?>
