<?php headerAdmin($data); ?>
    <div class="d-flex flex-wrap">
        <div class="form-control w-15">
            <label class="form-label">Consecutivo:</label>
            <input type="search" v-model="objBuscar.numero" @keyup.enter="getBusqueda(1)">
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">ID acuerdo:</label>
            <input type="search" v-model="objBuscar.acuerdo" @keyup.enter="getBusqueda(1)">
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Fecha inicial:</label>
            <input type="date" v-model="objBuscar.fecha_inicial">
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Fecha final:</label>
            <input type="date" v-model="objBuscar.fecha_final">
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Por página:</label>
            <select v-model="strPorPagina" @change="getBusqueda(1)">
                <option v-for="tamano in [10, 20, 30, 50, 100]" :key="tamano" :value="String(tamano)">{{ tamano }}</option>
                <option value="">Todos</option>
            </select>
        </div>
        <div class="form-control justify-end" style="width: auto;">
            <button type="button" @click="getBusqueda(1)" class="btn btn-primary">Buscar</button>
        </div>
    </div>
    <h2 class="titulos m-0">Superávit encontrados: {{ intTotal }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th class="text-nowrap">Consecutivo</th>
                    <th>Acuerdo</th>
                    <th>Concepto</th>
                    <th>Fecha</th>
                    <th>Valor</th>
                    <th v-if="isEscritura">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" @dblclick="ver(data.number)" title="Doble clic para ver el superávit">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center">{{ data.agreement }}</td>
                    <td>{{ data.concept }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                    <td v-if="isEscritura" class="text-center text-nowrap">
                        <button type="button" class="btn btn-sm btn-primary me-1" @click.stop="editar(data.number)">Editar</button>
                        <button type="button" class="btn btn-sm btn-danger" @click.stop="anular(data)">Anular</button>
                    </td>
                </tr>
            </tbody>
        </table>
        <p v-if="isBuscado && !isLoading && arrData.length == 0" class="text-center fw-normal">No hay resultados de su búsqueda.</p>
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
