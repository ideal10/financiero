<?php
/**
 * Variables de descuentos > Buscar. Doble clic o el lápiz abren uno
 * (assets/js/Parametrizacion/parametro_comun.js).
 */
headerAdmin(['seccion' => true] + $data);
?>
    <p class="nota-ayuda">Son los descuentos para pagarle a un tercero: libranzas, embargos, cuotas sindicales. Abra uno con doble clic o con el lápiz; allí se inactiva o reactiva.</p>
    <div class="formulario-fila">
        <div class="form-control campo-lg">
            <label class="form-label" for="texto">Buscar</label>
            <input type="search" id="texto" placeholder="Código, nombre o documento del tercero" v-model.trim="objFiltros.texto" @keyup.enter="getBusqueda(1)">
        </div>
        <div class="form-control campo-sm">
            <label class="form-label" for="filtroEstado">Estado</label>
            <select id="filtroEstado" v-model="objFiltros.estado" @change="getBusqueda(1)">
                <option value="">Todas</option>
                <option value="S">Activas</option>
                <option value="N">Inactivas</option>
            </select>
        </div>
        <div class="form-control campo-accion">
            <button type="button" class="btn btn-primary" :disabled="isLoading" @click="getBusqueda(1)">{{ isLoading ? 'Buscando…' : 'Buscar' }}</button>
        </div>
    </div>
    <h2 class="titulos m-0 mt-2">Variables de descuentos <span class="panel-formulario__contador">{{ intTotal }}</span></h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Código</th>
                    <th>Nombre</th>
                    <th style="width: 1%">Clase</th>
                    <th>Tercero</th>
                    <th>Cuenta crédito</th>
                    <th style="width: 1%">Estado</th>
                    <th style="width: 1%">Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrFilas" :key="fila.id" class="cursor-pointer" title="Doble clic para abrir" @dblclick="abrir(fila.id)">
                    <td class="text-center">{{ fila.codigo }}</td>
                    <td>{{ fila.nombre }}</td>
                    <td class="text-center text-nowrap"><span v-if="fila.clase === 'Sin definir'" class="badge badge-warning">Sin definir</span><template v-else>{{ fila.clase }}</template></td>
                    <td>{{ fila.tercero.code }}<div class="celda-secundaria">{{ fila.tercero.name || 'No está en Terceros' }}</div></td>
                    <td>{{ fila.cuenta.code || 'Sin cuenta' }}<div v-if="fila.cuenta.code" class="celda-secundaria">{{ fila.cuenta.name || 'No está en el plan de cuentas' }}</div></td>
                    <td class="text-center"><span class="badge" :class="fila.estado === 'S' ? 'badge-success' : 'badge-danger'">{{ fila.estado === 'S' ? 'Activa' : 'Inactiva' }}</span></td>
                    <td @dblclick.stop>
                        <div class="d-flex justify-center gap-2">
                            <app-button btn="editar" title="Abrir la variable" :aria-label="'Abrir la variable ' + fila.codigo" @click="abrir(fila.id)"></app-button>
                        </div>
                    </td>
                </tr>
                <tr v-if="arrFilas.length === 0">
                    <td colspan="7" class="text-center">{{ isLoading || !isCargado ? 'Cargando…' : 'No hay variables de descuentos con esos filtros.' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
