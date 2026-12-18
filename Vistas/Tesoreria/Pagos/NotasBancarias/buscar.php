<?php headerAdmin($data); ?>
    <div class="d-flex align-items-end">
        <div class="form-control" style="flex: 0 0 10%;">
            <label class="form-label">N° nota:</label>
            <input type="search" v-model="objBuscar.numero" @keyup.enter="getBusqueda(1)">
        </div>
        <div class="form-control" style="flex: 1 1 0; min-width: 0;">
            <label class="form-label">Concepto:</label>
            <input type="search" v-model="objBuscar.texto" @keyup.enter="getBusqueda(1)">
        </div>
        <div class="form-control" style="flex: 0 0 9.5rem;">
            <label class="form-label text-nowrap">Fecha inicial:</label>
            <input type="date" v-model="objBuscar.fecha_inicial">
        </div>
        <div class="form-control" style="flex: 0 0 9.5rem;">
            <label class="form-label text-nowrap">Fecha final:</label>
            <input type="date" v-model="objBuscar.fecha_final">
        </div>
        <div class="form-control" style="flex: 0 0 14%;">
            <label class="form-label">Estado:</label>
            <select v-model="objBuscar.estado" @change="getBusqueda(1)">
                <option value="">Todos</option>
                <option value="S">Activa</option>
                <option value="N">Anulada</option>
                <option value="R">Reversada</option>
            </select>
        </div>
        <div class="form-control" style="flex: 0 0 13%;">
            <label class="form-label text-nowrap">Por página:</label>
            <select v-model="strPorPagina" @change="getBusqueda(1)">
                <option v-for="tamano in [25, 50, 100]" :key="tamano" :value="String(tamano)">{{ tamano }}</option>
                <option value="0">Todos</option>
            </select>
        </div>
        <div class="form-control justify-end" style="flex: 0 0 auto; width: auto;">
            <button type="button" @click="getBusqueda(1)" class="btn btn-primary">Buscar</button>
        </div>
    </div>
    <h2 class="titulos m-0">Notas bancarias encontradas: {{ intTotal }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th class="text-nowrap">N° nota</th>
                    <th>Fecha</th>
                    <th>Concepto</th>
                    <th>Valor</th>
                    <th>Estado</th>
                    <th v-if="isEscritura">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data, index) in arrData" :key="index" class="cursor-pointer" @dblclick="ver(data.number)" title="Doble clic para ver la nota">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td>{{ data.concept }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                    <td class="text-center"><span class="badge" :class="data.status == 'S' ? 'badge-success' : 'badge-danger'">{{ data.status_label }}</span></td>
                    <td v-if="isEscritura" class="text-center text-nowrap">
                        <template v-if="data.status == 'S'">
                            <button type="button" class="btn btn-sm btn-primary me-1" @click.stop="editar(data.number)">Editar</button>
                            <button type="button" class="btn btn-sm btn-danger" @click.stop="anular(data.number)">Anular</button>
                        </template>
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
