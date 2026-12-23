<?php headerAdmin(['seccion' => 'Presupuesto › Herramientas'] + $data); ?>
    <div class="formulario-fila">
        <div class="form-control campo-sm">
            <label class="form-label" for="buscar-numero">Documento:</label>
            <input id="buscar-numero" type="search" v-model="objBuscar.numero" inputmode="numeric" @keyup.enter="getBusqueda(1)">
        </div>
        <div class="form-control campo-xl">
            <label class="form-label" for="buscar-texto">Detalle:</label>
            <input id="buscar-texto" type="search" v-model="objBuscar.texto" placeholder="Parte del detalle" @keyup.enter="getBusqueda(1)">
        </div>
        <div class="form-control campo-md">
            <label class="form-label" for="buscar-desde">Fecha inicial:</label>
            <input id="buscar-desde" type="date" v-model="objBuscar.fecha_inicial" @change="getBusqueda(1)">
        </div>
        <div class="form-control campo-md">
            <label class="form-label" for="buscar-hasta">Fecha final:</label>
            <input id="buscar-hasta" type="date" v-model="objBuscar.fecha_final" @change="getBusqueda(1)">
        </div>
        <div class="form-control campo-sm">
            <label class="form-label" for="buscar-estado">Estado:</label>
            <select id="buscar-estado" v-model="objBuscar.estado" @change="getBusqueda(1)">
                <option value="">Todos</option>
                <option value="S">Activo</option>
                <option value="N">Anulado</option>
            </select>
        </div>
        <div class="form-control campo-sm">
            <label class="form-label" for="buscar-pagina">Por página:</label>
            <select id="buscar-pagina" v-model="strPorPagina" @change="getBusqueda(1)">
                <option v-for="tamano in [25, 50, 100]" :key="tamano" :value="String(tamano)">{{ tamano }}</option>
                <option value="0">Todos</option>
            </select>
        </div>
        <div class="form-control campo-accion">
            <button type="button" @click="getBusqueda(1)" class="btn btn-primary">Buscar</button>
        </div>
    </div>

    <h2 class="titulos m-0 mt-2">Resultados: {{ intTotal }}</h2>
    <p class="nota-ayuda">Para editar, anular o imprimir un documento CONPES, ábralo con doble clic y hágalo desde su vista.</p>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%;">Documento</th>
                    <th style="width: 1%;">Fecha</th>
                    <th>Detalle</th>
                    <th class="text-nowrap">Valor</th>
                    <th style="width: 1%;">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data, index) in arrData" :key="index" class="cursor-pointer" @dblclick="ver(data.number)" title="Doble clic para ver el documento">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td>{{ data.concept }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                    <td class="text-center"><span class="badge" :class="data.status == 'S' ? 'badge-success' : 'badge-danger'">{{ data.status_label }}</span></td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="5" class="text-center">{{ isLoading ? 'Buscando…' : 'No se encontraron documentos con esos filtros.' }}</td>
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
