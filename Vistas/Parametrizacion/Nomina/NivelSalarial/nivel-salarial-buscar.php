<?php headerAdmin($data); ?>
<div class="d-flex">
    <div class="form-control">
        <input type="search" placeholder="buscar" v-model="txtSearch" @keyup="search">
    </div>
</div>
<h2 class="titulos m-0">Resultados: {{ txtResultados }} </h2>
<div class="overflow-auto max-vh-50 overflow-x-hidden">
    <table class="table table-hover fw-normal">
        <thead>
            <tr>
                <th class="text-center">Código</th>
                <th>Nombre</th>
                <th class="text-right">Valor</th>
                <th class="text-center">Estado</th>
                <th class="text-center">Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrSearchCopy" :key="index" @dblclick="window.location.href='<?=URL?>/parametrizacion/nomina/nivel-salarial/ver/'+data.id_nivel">
                <td class="text-center">{{data.id_nivel}}</td>
                <td>{{data.nombre}}</td>
                <td class="text-right">{{formatNum(data.valor)}}</td>
                <td class="text-center">
                    <span :class="[data.estado =='S' || data.estado =='A'? 'badge-success' : 'badge-danger']"class="badge">{{ data.estado == "S" ? "Activo" : "Inactivo"}}</span>
                </td>
                <td class="d-flex justify-center">
                    <div class="d-flex align-items-center ">
                        <label :for="'labelCheckName'+index" class="form-switch">
                            <input type="checkbox" :id="'labelCheckName'+index" :checked="data.is_status" @change="changeStatus(data)">
                            <span></span>
                        </label>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>