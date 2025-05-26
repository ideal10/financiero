<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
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
        <div class="form-control justify-between">
            <div></div>
            <div class="d-flex">
                <input type="search" v-model="strBuscar" placeholder="buscar" >
                <button type="button" @click="getSearch()" class="btn btn-primary">Buscar</button>
            </div>
        </div>
        <div class="form-control w-25">
            <label class="form-label">Convenciones:</label>
            <div class="d-flex">
                <span class="badge badge-warning me-2"> Cuenta sin asignar</span>
                <span class="badge badge-danger"> Cuenta no habilitada</span>
            </div>
        </div>
    </div>
</div>
    <div class="table-responsive overflow-auto" style="height:50vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Código</th>
                <th>Nombre</th>
                <th>Tipo</th>
                <th>Presupuesto</th>
                <th>Destino/Tercero</th>
                <th>Afecta presupuesto</th>
                <th>Concepto</th>
                <th>Tipo ingreso</th>
            </tr>
        </thead>
        <tbody>
            <tr @dblclick="window.location.href='<?=URL?>/TransIngresos/verSancion/'+data.codigo"  v-for="(data,index) in arrData"  :key="index"
            :class="[(data.cuentapres == '' && data.is_tercero==2 && data.is_cuenta==2 ? 'bg-warning text-black' : ''),
            (data.estado_cuenta == 2  && data.is_tercero== 2 && data.is_cuenta== 2 ? 'bg-danger text-white' : '')]">
                <td class="text-center">{{ data.codigo}}</td>
                <td >{{ data.nombre}}</td>
                <td class="text-center">{{ data.tipo == "S" ? "Simple" : "Compuesto"}}</td>
                <td >{{ data.tipo == "S" ? data.cuentapres : ""}}</td>
                <td >{{data.terceros}}</td>
                <td class="text-center">{{data.is_cuenta == "1" && data.tipo == "S" ? "No" : data.is_cuenta !=null && data.is_cuenta == 2 && data.tipo == "S"? "Si" : "No"}}</td>
                <td class="text-center">{{ data.concepto}}</td>
                <td class="text-center">{{ data.tipoingreso}}</td>
            </tr>
        </tbody>
    </table>
</div>
<?php getComponent("paginacion",'buscar');?>
<?php footerAdmin($data); ?>
