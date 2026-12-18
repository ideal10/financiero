<?php headerAdmin($data); ?>
    <div class="d-flex flex-wrap">
        <div class="form-control w-25">
            <label class="form-label">Egreso o concepto:</label>
            <input type="search" v-model="objBuscar.texto" @keyup.enter="getBusqueda(1)">
        </div>
        <div class="form-control w-25">
            <label class="form-label">Beneficiario:</label>
            <input type="search" v-model="objBuscar.tercero" placeholder="Documento o nombre" @keyup.enter="getBusqueda(1)">
        </div>
        <div class="form-control w-10">
            <label class="form-label">Orden:</label>
            <input type="search" v-model="objBuscar.orden" @keyup.enter="getBusqueda(1)">
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Fecha inicial:</label>
            <input type="date" v-model="objBuscar.fecha_inicial">
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Fecha final:</label>
            <input type="date" v-model="objBuscar.fecha_final">
        </div>
        <div class="form-control w-10">
            <label class="form-label">Estado:</label>
            <select v-model="objBuscar.estado" @change="getBusqueda(1)">
                <option value="">Todos</option>
                <option value="S">Activo</option>
                <option value="N">Anulado</option>
                <option value="R">Reversado</option>
            </select>
        </div>
        <div class="form-control w-10">
            <label class="form-label text-nowrap">Por página:</label>
            <select v-model="strPorPagina" @change="getBusqueda(1)">
                <option v-for="tamano in [25, 50, 100, 250, 500]" :key="tamano" :value="String(tamano)">{{ tamano }}</option>
                <option value="0">Todo</option>
            </select>
        </div>
        <div class="form-control justify-end" style="width: auto;">
            <button type="button" @click="getBusqueda(1)" class="btn btn-primary">Buscar</button>
        </div>
    </div>
    <h2 class="titulos m-0">Egresos encontrados: {{ intTotal }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Egreso</th>
                    <th class="text-nowrap">Orden de pago</th>
                    <th>Beneficiario</th>
                    <th>Fecha</th>
                    <th>Valor</th>
                    <th>Concepto</th>
                    <th>Pago</th>
                    <th>Estado</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data, index) in arrData" :key="index" class="cursor-pointer" @dblclick="verEgreso(data.number)" title="Doble clic para ver el egreso">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center">{{ data.order }}</td>
                    <td>{{ data.name }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                    <td>{{ data.concept }}</td>
                    <td class="text-center">{{ data.payment }}</td>
                    <td class="text-center"><span class="badge" :class="estado(data.status).clase">{{ data.status_label }}</span></td>
                    <td class="text-center">
                        <button v-if="data.can_annul" type="button" class="btn btn-sm btn-danger" title="Anular" @click.stop="anular(data)">Anular</button>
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
