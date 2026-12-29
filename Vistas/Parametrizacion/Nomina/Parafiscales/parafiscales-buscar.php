<?php
/**
 * Parafiscales > Buscar. Doble clic o el lápiz abren uno
 * (assets/js/Parametrizacion/parametro_comun.js).
 */
headerAdmin(['seccion' => true] + $data);
?>
    <p class="nota-ayuda">Son los aportes que paga la entidad y los descuentos de ley del empleado. Abra uno con doble clic o con el lápiz para ver su porcentaje y sus conceptos contables; allí se inactiva o reactiva.</p>
    <div class="formulario-fila">
        <div class="form-control campo-lg">
            <label class="form-label" for="texto">Buscar</label>
            <input type="search" id="texto" placeholder="Código o nombre" v-model.trim="objFiltros.texto" @keyup.enter="getBusqueda(1)">
        </div>
        <div class="form-control campo-sm">
            <label class="form-label" for="filtroEstado">Estado</label>
            <select id="filtroEstado" v-model="objFiltros.estado" @change="getBusqueda(1)">
                <option value="">Todos</option>
                <option value="S">Activos</option>
                <option value="N">Inactivos</option>
            </select>
        </div>
        <div class="form-control campo-accion">
            <button type="button" class="btn btn-primary" :disabled="isLoading" @click="getBusqueda(1)">{{ isLoading ? 'Buscando…' : 'Buscar' }}</button>
        </div>
    </div>
    <h2 class="titulos m-0 mt-2">Parafiscales <span class="panel-formulario__contador">{{ intTotal }}</span></h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Código</th>
                    <th>Nombre</th>
                    <th style="width: 1%">Tipo</th>
                    <th style="width: 1%">Porcentaje</th>
                    <th style="width: 1%">Estado</th>
                    <th style="width: 1%">Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrFilas" :key="fila.id" class="cursor-pointer" title="Doble clic para abrir" @dblclick="abrir(fila.id)">
                    <td class="text-center">{{ fila.codigo }}</td>
                    <td>{{ fila.nombre }}</td>
                    <td class="text-center">{{ fila.tipo }}</td>
                    <td class="text-right text-nowrap">{{ fila.porcentaje }} %</td>
                    <td class="text-center"><span class="badge" :class="fila.estado === 'S' ? 'badge-success' : 'badge-danger'">{{ fila.estado === 'S' ? 'Activo' : 'Inactivo' }}</span></td>
                    <td @dblclick.stop>
                        <div class="d-flex justify-center gap-2">
                            <app-button btn="editar" title="Abrir el parafiscal" :aria-label="'Abrir el parafiscal ' + fila.codigo" @click="abrir(fila.id)"></app-button>
                        </div>
                    </td>
                </tr>
                <tr v-if="arrFilas.length === 0">
                    <td colspan="6" class="text-center">{{ isLoading || !isCargado ? 'Cargando…' : 'No hay parafiscales con esos filtros.' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
