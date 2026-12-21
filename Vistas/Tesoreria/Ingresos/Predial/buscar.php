<?php headerAdmin($data); ?>
    <input type="hidden" ref="strMarcado" value="<?= htmlspecialchars($data['marcado'], ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" ref="strFiltro" value="<?= htmlspecialchars($data['filtro'], ENT_QUOTES, 'UTF-8') ?>">
    <div class="d-flex flex-wrap">
        <div class="form-control w-50">
            <label class="form-label">Código o nombre del ingreso:</label>
            <input type="search" placeholder="Código o nombre" v-model="strTexto" @input="buscarAlEscribir">
        </div>
    </div>
    <h2 class="titulos m-0">Ingresos encontrados: {{ arrData.length }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Presupuesto</th>
                    <th>Concepto</th>
                    <th class="text-nowrap">Tipo ingreso</th>
                    <th>Estado</th>
                    <th v-if="isEscritura">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.code" :ref="'fila-' + data.code" class="cursor-pointer" style="text-transform:uppercase" :class="{ 'fw-bold': data.code === strMarcado }" @dblclick="isEscritura && editar(data.code)" :title="isEscritura ? 'Doble clic para editar el ingreso' : ''">
                    <td class="text-center">{{ data.code }}</td>
                    <td>{{ data.name }}</td>
                    <td>{{ data.budget_account }}</td>
                    <td class="text-center">{{ data.concept }}</td>
                    <td class="text-center">{{ data.income_type }}</td>
                    <td class="text-center"><span class="badge" :class="data.status == 'S' ? 'badge-success' : 'badge-danger'">{{ data.status == 'S' ? 'Activo' : 'Inactivo' }}</span></td>
                    <td v-if="isEscritura" class="text-center text-nowrap">
                        <button type="button" class="btn btn-sm btn-primary me-1" @click.stop="editar(data.code)">Editar</button>
                        <span v-if="data.locked" title="Lo usan los recaudos de predial: no se puede desactivar">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20" height="20" fill="currentColor"><path d="M240-80q-33 0-56.5-23.5T160-160v-400q0-33 23.5-56.5T240-640h40v-80q0-83 58.5-141.5T480-920q83 0 141.5 58.5T680-720v80h40q33 0 56.5 23.5T800-560v400q0 33-23.5 56.5T720-80H240Zm0-80h480v-400H240v400Zm240-120q33 0 56.5-23.5T560-360q0-33-23.5-56.5T480-440q-33 0-56.5 23.5T400-360q0 33 23.5 56.5T480-280ZM360-640h240v-80q0-50-35-85t-85-35q-50 0-85 35t-35 85v80Z"/></svg>
                        </span>
                        <label v-else class="form-switch" :title="data.status == 'S' ? 'Desactivar' : 'Activar'" @click.stop>
                            <input type="checkbox" :checked="data.status == 'S'" @change="cambiarEstado(data, $event)">
                            <span></span>
                        </label>
                    </td>
                </tr>
            </tbody>
        </table>
        <p v-if="isBuscado && !isLoading && arrData.length == 0" class="text-center fw-normal">No hay resultados de su búsqueda.</p>
    </div>
<?php footerAdmin($data); ?>
