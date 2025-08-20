<?php headerAdmin($data);?>
<div class="d-flex">
    <div class="form-control">
        <input type="search" placeholder="buscar" v-model="txtSearch" @keyup="search('search')" >
    </div>
</div>
<h2 class="titulos m-0">Resultados:  {{txtResultados}}</h2>
<div class="table-responsive overflow-auto" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Código</th>
                <th>Nombre</th>
                <th>Tipo de requisito</th>
                <th>Área de funcion/Competencia</th>
                <th class="text-center">Estado</th>
                <th class="text-center">Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrSearchCopy" :key="index" @dblclick="window.location.href='<?=URL?>/parametrizacion/mipg/caracterizacion/requisitos/ver/'+data.id">
                <td class="text-center">{{data.id}}</td>
                <td>{{data.nombre}}</td>
                <td class="text-center">{{data.nombre_tipo}}</td>
                <td class="text-center">{{data.nombre_funcion}}</td>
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