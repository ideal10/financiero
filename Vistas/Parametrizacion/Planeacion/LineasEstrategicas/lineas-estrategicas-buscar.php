<?php
/**
 * Líneas estratégicas > Buscar. Doble clic o el lápiz abren una línea
 * (assets/js/Parametrizacion/Planeacion/parametro_comun.js).
 */
headerAdmin($data);
?>
    <p class="nota-ayuda">Abra una línea con doble clic en la fila o con el lápiz; allí se inactiva o reactiva. Solo se inactiva la que no está en planes indicativos activos.</p>
    <section class="panel-formulario">
        <header class="panel-formulario__encabezado"><h2>Filtros</h2></header>
        <div class="formulario-fila">
            <div class="form-control campo-xs">
                <label class="form-label" for="codigo">Código</label>
                <input type="text" id="codigo" v-model.trim="objFiltros.codigo" @keyup.enter="getBusqueda(1)">
            </div>
            <div class="form-control campo-lg">
                <label class="form-label" for="texto">Buscar</label>
                <input type="search" id="texto" v-model="objFiltros.texto" placeholder="Nombre, descripción o plan de desarrollo" @keyup.enter="getBusqueda(1)">
            </div>
            <div class="form-control campo-lg">
                <label class="form-label" for="filtroPlan">Plan de desarrollo</label>
                <select id="filtroPlan" v-model="objFiltros.plan" @change="getBusqueda(1)">
                    <option value="">Todos</option>
                    <option v-for="plan in objOpciones.planes" :key="plan.id" :value="plan.id">{{ plan.nombre }}</option>
                </select>
            </div>
            <div class="form-control campo-sm">
                <label class="form-label" for="filtroEstado">Estado</label>
                <select id="filtroEstado" v-model="objFiltros.estado" @change="getBusqueda(1)">
                    <option value="">Todas</option>
                    <option value="S">Activas</option>
                    <option value="N">Inactivas</option>
                </select>
            </div>
            <div class="form-control campo-sm">
                <label class="form-label" for="porPagina">Por página</label>
                <select id="porPagina" v-model="objFiltros.por_pagina" @change="getBusqueda(1)">
                    <option v-for="tamano in [25, 50, 100]" :key="tamano" :value="String(tamano)">{{ tamano }}</option>
                    <option value="0">Todas</option>
                </select>
            </div>
            <div class="form-control campo-accion">
                <button type="button" class="btn btn-primary" :disabled="isLoading" @click="getBusqueda(1)">{{ isLoading ? 'Buscando…' : 'Buscar' }}</button>
            </div>
        </div>
    </section>
    <h2 class="titulos m-0 mt-2">Líneas estratégicas <span class="panel-formulario__contador">{{ intTotal }}</span></h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Código</th>
                    <th>Línea estratégica</th>
                    <th>Descripción</th>
                    <th>Plan de desarrollo</th>
                    <th class="text-nowrap" style="width: 1%">Prioridad</th>
                    <th style="width: 1%">Estado</th>
                    <th style="width: 1%">Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrFilas" :key="fila.id" class="cursor-pointer" title="Doble clic para abrir" @dblclick="abrir(fila.id)">
                    <td class="text-center text-nowrap">LE-{{ fila.id }}</td>
                    <td><span class="badge" :style="{ backgroundColor: fila.color }" :title="fila.color">&nbsp;&nbsp;</span> {{ fila.nombre }}</td>
                    <td>{{ fila.descripcion }}</td>
                    <td>{{ fila.nombre_plan }}<div class="celda-secundaria">{{ fila.periodo }}</div></td>
                    <td class="text-center text-nowrap">{{ nombrePrioridad(fila.prioridad) }}</td>
                    <td class="text-center"><span class="badge" :class="fila.estado === 'S' ? 'badge-success' : 'badge-danger'">{{ fila.estado === 'S' ? 'Activa' : 'Inactiva' }}</span></td>
                    <td @dblclick.stop>
                        <div class="d-flex justify-center gap-2">
                            <app-button btn="editar" title="Abrir la línea" aria-label="Abrir la línea" @click="abrir(fila.id)"></app-button>
                        </div>
                    </td>
                </tr>
                <tr v-if="arrFilas.length === 0">
                    <td colspan="7" class="text-center">{{ isLoading || !isCargado ? 'Cargando…' : 'No hay líneas estratégicas con esos filtros.' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <div v-if="intPaginas > 1" class="list-pagination-container">
        <p>Página {{ intPagina }} de {{ intPaginas }}</p>
        <ul class="list-pagination">
            <li v-show="intPagina > 1" @click="getBusqueda(1)">&lt;&lt;</li>
            <li v-show="intPagina > 1" @click="getBusqueda(intPagina - 1)">&lt;</li>
            <li v-show="intPagina < intPaginas" @click="getBusqueda(intPagina + 1)">&gt;</li>
            <li v-show="intPagina < intPaginas" @click="getBusqueda(intPaginas)">&gt;&gt;</li>
        </ul>
    </div>
<?php footerAdmin($data); ?>
