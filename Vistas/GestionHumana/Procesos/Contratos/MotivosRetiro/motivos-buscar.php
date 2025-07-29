<?php headerAdmin($data);?>
<div class="form-control w-50">
    <div class="d-flex">
        <input type="search" placeholder="buscar" v-model="txtSearch" @keyup="search('search')" >
    </div>
</div>
<h2 class="titulos m-0">Resultados:  {{txtResultados}}</h2>
<div class="table-responsive overflow-auto" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Código</th>
                <th>Motivo</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrSearchCopy" :key="index" @dblclick="window.location.href='<?=URL?>/gestion-humana/procesos/contratos/motivos-retiro/ver/'+data.id">
                <td class="text-center">{{data.id}}</td>
                <td>{{data.motivo}}</td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>