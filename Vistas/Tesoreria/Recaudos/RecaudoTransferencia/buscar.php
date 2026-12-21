<?php headerAdmin($data); ?>
<input type="hidden" value="<?= htmlspecialchars((string) $data['modo'], ENT_QUOTES, 'UTF-8') ?>" ref="modo">
<div v-show="!isFiltrosOcultos">
    <div class="d-flex">
        <div class="form-control" style="flex: 0 0 9.5rem;">
            <label class="form-label text-nowrap">Fecha inicial:</label>
            <input type="date" v-model="objBuscar.fecha_inicial">
        </div>
        <div class="form-control" style="flex: 0 0 9.5rem;">
            <label class="form-label text-nowrap">Fecha final:</label>
            <input type="date" v-model="objBuscar.fecha_final">
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Código:</label>
            <input type="search" v-model="objBuscar.codigo" @keyup.enter="getBusqueda(1)" placeholder="No. recaudo">
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Liquidación:</label>
            <input type="search" v-model="objBuscar.liquidacion" @keyup.enter="getBusqueda(1)" placeholder="No. liquidación">
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">CC/NIT:</label>
            <input type="search" v-model="objBuscar.documento" @keyup.enter="getBusqueda(1)" placeholder="Documento">
        </div>
        <div class="form-control">
            <label class="form-label text-nowrap">Buscar:</label>
            <input type="search" v-model="objBuscar.buscar" @keyup.enter="getBusqueda(1)" placeholder="Buscar en el concepto">
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Por página:</label>
            <select class="text-center" v-model="strPorPagina" @change="getBusqueda(1)">
                <option v-for="tamano in [25, 50, 100, 250, 500, 1000]" :key="tamano" :value="String(tamano)">{{ tamano }}</option>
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
                <th class="text-nowrap" style="width: 1%;">Liquidación</th>
                <th>Concepto</th>
                <th class="text-nowrap" style="width: 1%;">CC/NIT</th>
                <th>Nombre</th>
                <th class="text-nowrap" style="width: 1%;">Fecha</th>
                <th class="text-nowrap" style="width: 1%;">Total</th>
                <th class="text-nowrap" style="width: 1%;">Estado</th>
                <th v-if="isReflejar" class="text-nowrap" style="width: 1%;">Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data, index) in arrData" :key="index" class="cursor-pointer" @dblclick="ver(data.number)" title="Doble clic para ver el recaudo">
                <td class="text-center">{{ data.number }}</td>
                <td class="text-center">{{ data.settlement }}</td>
                <td>{{ data.concept }}</td>
                <td class="text-center">{{ data.third_party }}</td>
                <td>{{ data.third_party_name }}</td>
                <td class="text-center text-nowrap">{{ data.date }}</td>
                <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                <td class="text-center"><span class="badge" :class="data.status == 'S' ? 'badge-success' : 'badge-danger'">{{ data.status_label }}</span></td>
                <td v-if="isReflejar" class="text-center">
                    <button v-if="data.status != 'N'" type="button" class="btn btn-sm btn-primary" @click="reflejar(data.number)" @dblclick.stop>Reflejar</button>
                </td>
            </tr>
            <tr v-if="isLoading && !arrData.length">
                <td :colspan="isReflejar ? 9 : 8" class="text-center">Cargando…</td>
            </tr>
            <tr v-else-if="isBuscado && !arrData.length">
                <td :colspan="isReflejar ? 9 : 8" class="text-center">No hay resultados de su búsqueda.</td>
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
