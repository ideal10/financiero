<?php
/**
 * Variables de pago > Buscar. Doble clic o el lápiz abren una
 * (assets/js/Parametrizacion/parametro_comun.js).
 */
headerAdmin(['seccion' => true] + $data);
$aportes = ['salud' => 'Salud', 'pension' => 'Pensión', 'arl' => 'ARL', 'parafiscales' => 'Parafiscales'];
?>
    <p class="nota-ayuda">Cada variable es un pago de la nómina. Ábrala con doble clic o con el lápiz para ver sobre qué cotiza y a qué concepto contable va; allí se inactiva o reactiva.</p>
    <div class="formulario-fila">
        <div class="form-control campo-lg">
            <label class="form-label" for="texto">Buscar</label>
            <input type="search" id="texto" placeholder="Código o nombre" v-model.trim="objFiltros.texto" @keyup.enter="getBusqueda(1)">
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
    <h2 class="titulos m-0 mt-2">Variables de pago <span class="panel-formulario__contador">{{ intTotal }}</span></h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Código</th>
                    <th>Nombre</th>
<?php foreach ($aportes as $nombre) { ?>
                    <th style="width: 1%"><?= $nombre ?></th>
<?php } ?>
                    <th style="width: 1%">Provisiona</th>
                    <th style="width: 1%">Estado</th>
                    <th style="width: 1%">Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrFilas" :key="fila.id" class="cursor-pointer" title="Doble clic para abrir" @dblclick="abrir(fila.id)">
                    <td class="text-center">{{ fila.codigo }}</td>
                    <td>{{ fila.nombre }}</td>
<?php foreach ([...array_keys($aportes), 'provisiona'] as $campo) { ?>
                    <td class="text-center">{{ fila.<?= $campo ?> ? 'Sí' : 'No' }}</td>
<?php } ?>
                    <td class="text-center"><span class="badge" :class="fila.estado === 'S' ? 'badge-success' : 'badge-danger'">{{ fila.estado === 'S' ? 'Activa' : 'Inactiva' }}</span></td>
                    <td @dblclick.stop>
                        <div class="d-flex justify-center gap-2">
                            <app-button btn="editar" title="Abrir la variable" :aria-label="'Abrir la variable ' + fila.codigo" @click="abrir(fila.id)"></app-button>
                        </div>
                    </td>
                </tr>
                <tr v-if="arrFilas.length === 0">
                    <td colspan="9" class="text-center">{{ isLoading || !isCargado ? 'Cargando…' : 'No hay variables de pago con esos filtros.' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
