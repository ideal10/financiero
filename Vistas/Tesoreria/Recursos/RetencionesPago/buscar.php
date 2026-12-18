<?php headerAdmin($data); ?>
    <div class="d-flex flex-wrap">
        <div class="form-control w-50">
            <label class="form-label">Buscar:</label>
            <input type="search" placeholder="Código o nombre" v-model="objBuscar.texto">
        </div>
        <div class="form-control w-15">
            <label class="form-label">Estado:</label>
            <select v-model="objBuscar.estado">
                <option value="">Todos</option>
                <option value="S">Activos</option>
                <option value="N">Inactivos</option>
            </select>
        </div>
    </div>
    <h2 class="titulos m-0">Retenciones encontradas: {{ arrFiltrados.length }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código</th>
                    <th>Nombre</th>
                    <th class="text-nowrap">Cuenta presupuestal</th>
                    <th class="text-nowrap">Cuenta clasificadora</th>
                    <th>Tipo</th>
                    <th>Estado</th>
                    <th v-if="isEscritura">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrFiltrados" :key="data.code" class="cursor-pointer" @dblclick="ver(data.code)" title="Doble clic para ver la retención">
                    <td class="text-center">{{ data.code }}</td>
                    <td>{{ data.name }}</td>
                    <td>{{ data.account }}</td>
                    <td>{{ data.classifier_account }}</td>
                    <td class="text-center">{{ data.type_label }}</td>
                    <td class="text-center"><span class="badge" :class="data.status == 'S' ? 'badge-success' : 'badge-danger'">{{ data.status == 'S' ? 'Activo' : 'Inactivo' }}</span></td>
                    <td v-if="isEscritura" class="text-center text-nowrap">
                        <button type="button" class="btn btn-sm btn-primary me-1" @click.stop="editar(data.code)">Editar</button>
                        <label class="form-switch" :title="data.status == 'S' ? 'Desactivar' : 'Activar'" @click.stop>
                            <input type="checkbox" :checked="data.status == 'S'" @change="cambiarEstado(data, $event)">
                            <span></span>
                        </label>
                    </td>
                </tr>
            </tbody>
        </table>
        <p v-if="isBuscado && !isLoading && arrFiltrados.length == 0" class="text-center fw-normal">No hay resultados de su búsqueda.</p>
    </div>
<?php footerAdmin($data); ?>
