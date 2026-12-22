<?php
/**
 * Secciones presupuestales > Buscar. Doble clic abre una.
 */
headerAdmin($data);
?>
    <p class="nota-ayuda">Abra una sección con doble clic en la fila.</p>
    <section class="panel-formulario">
        <header class="panel-formulario__encabezado"><h2>Filtros</h2></header>
        <div class="panel-formulario__rejilla cdp-buscar__filtros">
            <div class="form-control cdp-buscar__texto">
                <label class="form-label" for="texto">Buscar</label>
                <input type="search" id="texto" v-model="objFiltros.texto" placeholder="Id, código o parte del nombre" @keyup.enter="getBusqueda(1)">
            </div>
            <div class="form-control">
                <label class="form-label" for="filtroTipo">Tipo de entidad</label>
                <select id="filtroTipo" v-model="objFiltros.tipo" @change="getBusqueda(1)">
                    <option value="">Todos</option>
                    <option v-for="(nombre, codigo) in objTipos" :key="codigo" :value="codigo">{{ nombre }}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="filtroEstado">Estado</label>
                <select id="filtroEstado" v-model="objFiltros.estado" @change="getBusqueda(1)">
                    <option value="">Todos</option>
                    <option value="S">Activas</option>
                    <option value="N">Inactivas</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="porPagina">Por página</label>
                <select id="porPagina" v-model="objFiltros.por_pagina" @change="getBusqueda(1)">
                    <option v-for="tamano in [25, 50, 100]" :key="tamano" :value="String(tamano)">{{ tamano }}</option>
                    <option value="0">Todas</option>
                </select>
            </div>
            <div class="cdp-buscar__accion">
                <button type="button" class="btn btn-primary" :disabled="isLoading" @click="getBusqueda(1)">{{ isLoading ? 'Buscando…' : 'Buscar' }}</button>
            </div>
        </div>
    </section>
    <h2 class="titulos m-0 mt-2">Secciones presupuestales <span class="panel-formulario__contador">{{ intTotal }}</span></h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Id</th>
                    <th class="text-nowrap" style="width: 1%">Código CUIPO</th>
                    <th>Nombre</th>
                    <th class="text-nowrap" style="width: 1%">Tipo de entidad</th>
                    <th style="width: 1%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrFilas" :key="fila.id" class="cursor-pointer" title="Doble clic para abrir la sección" @dblclick="irA(fila.id)">
                    <td class="text-center">{{ fila.id }}</td>
                    <td class="text-center">{{ fila.codigo }}</td>
                    <td>{{ fila.nombre }}</td>
                    <td class="text-center">{{ objTipos[fila.tipo] || '—' }}</td>
                    <td class="text-center"><span class="badge" :class="fila.estado === 'S' ? 'badge-success' : 'badge-danger'">{{ fila.estado === 'S' ? 'Activa' : 'Inactiva' }}</span></td>
                </tr>
                <tr v-if="arrFilas.length === 0">
                    <td colspan="5" class="text-center">{{ isLoading || !isCargado ? 'Cargando…' : 'No hay secciones con esos filtros.' }}</td>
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
