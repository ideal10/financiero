<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Buscar</label>
            <input type="search" v-model="txtSearch" placeholder="Buscar por código o nombre del estrato" @keyup="searchModal('search')">
        </div>
    </div>

    <div class="table-responsive" style="height:55vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Tipo</th>
                    <th>Estado</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(item,index) in arrDataEstratos" :key="index">
                    <td class="text-center">{{ item.id }}</td>
                    <td>{{ item.nombre }}</td>
                    <td class="text-center">{{ item.tipo == 1 ? "Residencial" : "No residencial" }}</td>
                    <td class="text-center">
                        <span :class="item.estado == '1' ? 'badge-success' : 'badge-danger'" class="badge">
                            {{ item.estado == '1' ? 'Activo' : 'Inactivo' }}
                        </span>
                    </td>
                    <td>
                        <div class="d-flex align-items-center" style="justify-content: center;">
                            <label :for="'labelCheckName'+index" class="form-switch">
                                <input type="checkbox" :id="'labelCheckName'+index" v-model="item.estado" @change="cambioEstado(item.id, item.estado)">
                                <span></span>
                            </label>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php footerAdmin($data);?>