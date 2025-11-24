<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Buscar</label>
            <input type="search" v-model="filtroBusqueda" placeholder="Buscar por rubro o nombre">
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Dependencia <span class="text-danger fw-bolder">*</span></label>
            <select v-model="codigoDependencia">
                <option value="">Seleccione</option>
                <option v-for="item in arrDependencias" :value="item.codigo">{{ item.nombre }}</option>
            </select>
        </div>

        <div class="form-control justify-between text-center w-15">
            <label class="form-label m-0" for=""></label>
                <button type="button" class="btn btn-primary" @click="getCuentasIngresos()">Buscar cuentas</button>
            </div>
        </div>  
    </div>

    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Rubro</th>
                <th>Nombre</th>
                <th>Acciones</th>
                <th>Selecciona</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(item,index) in arrCuentas" :key="index">
                <td class="text-left">{{ item.rubro }}</td>
                <td class="text-left">{{ item.nombre }}</td>
                <td>
                    <div class="d-flex align-items-center" style="justify-content: center;" v-if="item.tipo == 'C'">
                        <boton btn="nuevo">Agregar cuenta auxiliar</boton>
                    </div>
                </td>

                <td>
                    <div class="d-flex align-items-center" style="justify-content: center;" v-if="item.tipo == 'C'">
                        <input type="checkbox" class="text-center" v-model="item.checkCuenta">
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>

<?php footerAdmin($data);?>