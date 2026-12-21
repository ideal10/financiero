<?php headerAdmin($data); ?>
<div v-show="!isFiltrosOcultos">
    <div class="d-flex">
        <div class="form-control w-15">
            <label class="form-label text-nowrap">No. recaudo:</label>
            <input type="search" v-model="objBuscar.numero" @keyup.enter="getBusqueda(1)" placeholder="Número">
        </div>
        <div class="form-control">
            <label class="form-label text-nowrap">Concepto recaudo:</label>
            <input type="search" v-model="objBuscar.concepto" @keyup.enter="getBusqueda(1)" placeholder="Buscar en el concepto">
        </div>
        <div class="form-control" style="flex: 0 0 9.5rem;">
            <label class="form-label text-nowrap">Fecha inicial:</label>
            <input type="date" v-model="objBuscar.fecha_inicial">
        </div>
        <div class="form-control" style="flex: 0 0 9.5rem;">
            <label class="form-label text-nowrap">Fecha final:</label>
            <input type="date" v-model="objBuscar.fecha_final">
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Por página:</label>
            <select class="text-center" v-model="strPorPagina" @change="getBusqueda(1)">
                <option v-for="tamano in [25, 50, 100, 250]" :key="tamano" :value="String(tamano)">{{ tamano }}</option>
                <option value="0">Todos</option>
            </select>
        </div>
        <div class="form-control justify-end w-15">
            <button type="button" class="btn btn-primary w-100" @click="getBusqueda(1)">Buscar</button>
        </div>
    </div>
</div>
<div class="filters-edge" :class="{ 'filters-edge-folded': isFiltrosOcultos }">
    <button type="button" class="filters-handle" @click="isFiltrosOcultos = !isFiltrosOcultos" :title="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-label="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-expanded="String(!isFiltrosOcultos)">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
    </button>
</div>
<h2 class="titulos m-0">Recaudos encontrados: {{ intTotal }}</h2>
<div class="table-responsive">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th class="text-nowrap" style="width: 1%;">Código</th>
                <th>Detalle</th>
                <th class="text-nowrap" style="width: 1%;">Fecha</th>
                <th>Contribuyente</th>
                <th class="text-nowrap" style="width: 1%;">Valor</th>
                <th class="text-nowrap" style="width: 1%;">Estado</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" @dblclick="ver(data.number)" title="Doble clic para ver el recaudo">
                <td class="text-center">{{ data.number }}</td>
                <td>{{ data.concept }}</td>
                <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                <td>{{ data.third_party_name }}</td>
                <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                <td class="text-center"><span class="badge" :class="data.status == 'S' ? 'badge-success' : 'badge-danger'">{{ data.status_label }}</span></td>
            </tr>
            <tr v-if="isLoading && !arrData.length">
                <td colspan="6" class="text-center">Cargando…</td>
            </tr>
            <tr v-else-if="isBuscado && !arrData.length">
                <td colspan="6" class="text-center">No hay resultados de su búsqueda.</td>
            </tr>
        </tbody>
    </table>
</div>
<div v-if="arrData.length > 0 && intPaginas > 1" class="list-pagination-container">
    <p>Página {{ intPagina }} de {{ intPaginas }}</p>
    <ul class="list-pagination">
        <li v-show="intPagina > 1" @click="getBusqueda(1)">&lt;&lt;</li>
        <li v-show="intPagina > 1" @click="getBusqueda(intPagina - 1)">&lt;</li>
        <li v-for="pagina in botonesPagina" :key="pagina" :class="intPagina == pagina ? 'active' : ''" @click="getBusqueda(pagina)">{{ pagina }}</li>
        <li v-show="intPagina < intPaginas" @click="getBusqueda(intPagina + 1)">&gt;</li>
        <li v-show="intPagina < intPaginas" @click="getBusqueda(intPaginas)">&gt;&gt;</li>
    </ul>
</div>
<?php footerAdmin($data); ?>
