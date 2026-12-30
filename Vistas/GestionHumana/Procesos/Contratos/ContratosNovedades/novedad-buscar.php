<?php headerAdmin($data);?>
<div>
    <div class="form-control w-50">
        <div class="d-flex">
            <input type="search" placeholder="buscar" v-model="txtSearch" @keyup="search('search')" >
        </div>
    </div>
    <h2 class="titulos m-0">Resultados:  {{txtResultados}}</h2>
</div>
<div class="table-responsive overflow-auto" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Código</th>
                <th>Novedad</th>
                <th>Contrato</th>
                <th>Fecha</th>
                <th>Fecha de retiro</th>
            </tr>
        </thead>
        <tbody>
            <tr class="text-center" v-for="(data,index) in arrSearchCopy" :key="index" @dblclick="window.location.href='<?=URL?>/gestion-humana/procesos/contratos/contratos-novedades/ver/'+data.id">
                <td >{{data.id}}</td>
                <td>{{data.novedad}}</td>
                <td >{{data.contrato_id}}</td>
                <td>{{data.fecha}}</td>
                <td>{{data.fecha_retiro}}</td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>

