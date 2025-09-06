<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Buscar servicio</label>
            <input type="search" v-model="txtSearch" placeholder="Buscar por código o nombre del servicio" @keyup="searchModal('search')">
        </div>
    </div>

    <div class="table-responsive" style="height:55vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Unidad de medida</th>
                    <th>Centro de costo</th>
                    <th>Estado</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(item,index) in arrDataSearch" :key="index" @dblclick="redireccionVer(item.id)">
                    <td class="text-center">{{ item.id }}</td>
                    <td>{{ item.nombre }}</td>
                    <td class="text-center">{{ item.unidad_medida }}</td>
                    <td>{{ item.cc }} - {{ item.nombre_centro_costo}}</td>
                    <td class="text-center">
                        <span :class="item.estado == 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                            {{ item.estado == 'S' ? 'Activo' : 'Inactivo' }}
                        </span>
                    </td>
                    <td>
                        <div v-if="item.estado == 'S'" class="d-flex justify-center">
                            <boton btn="anular" @click="anular(item.id)"></boton>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php footerAdmin($data);?>