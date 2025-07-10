<?php
    headerAdmin($data);
?>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Fecha Inicial:</label>
            <input type="date" v-model="strFechaInicial">
        </div>
        <div class="form-control">
            <label class="form-label">Fecha Final:</label>
            <input type="date" v-model="strFechaFinal">
        </div>
        <div class="form-control">
            <label class="form-label">Código:</label>
            <input type="text" v-model="strCodigo">
        </div>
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
        <div class="form-control justify-between w-25">
            <label class="form-label"></label>
            <button type="button" class="btn btn-primary" @click="getSearch()">Buscar</button>
        </div>
    </div>
    <div class="table-responsive overflow-auto" style="height:55vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código</th>
                    <th>Fecha</th>
                    <th>Mes</th>
                    <th>Descripción</th>
                    <th>Vigencia</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in arrData" :key="index">
                    <td class="text-center">{{data.id}}</td>
                    <td class="text-center">{{data.fecha}}</td>
                    <td class="text-center">{{data.mes}}</td>
                    <td>{{data.descripcion}}</td>
                    <td class="text-center">{{data.vigencia}}</td>
                    <td>
                        <div class="d-flex justify-center">
                            <button type="button" @click="mypop=window.open(base_url+'/gestion-humana/reportes/nomina-entidad-pdf/'+data.id,'','');mypop.focus();" class="btn btn-sm btn-white btn-white-hover d-flex justify-between align-items-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><!-- !Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc. --><path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path></svg>
                            </button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <?php getComponent("paginacion")?>
<?php footerAdmin($data); ?>
