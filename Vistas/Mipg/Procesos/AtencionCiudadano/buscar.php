<?php headerAdmin($data); ?>
    <div class="formulario-fila">
        <div class="form-control campo-md">
            <label class="form-label">N° o documento</label>
            <input type="search" v-model="objBuscar.numero" placeholder="Radicación o documento" @keyup.enter="getBusqueda(1)">
        </div>
        <div class="form-control campo-lg">
            <label class="form-label">Tercero</label>
            <input type="search" v-model="objBuscar.tercero" placeholder="Nombre" @keyup.enter="getBusqueda(1)">
        </div>
        <div class="form-control campo-lg">
            <label class="form-label">Tipo de radicación</label>
            <select v-model="objBuscar.tipo" @change="getBusqueda(1)">
                <option value="">Todos</option>
                <option v-for="tipo in arrTipos" :key="tipo.code" :value="String(tipo.code)">{{ tipo.name }}</option>
            </select>
        </div>
        <div class="form-control campo-lg">
            <label class="form-label">Dependencia</label>
            <select v-model="objBuscar.dependencia" @change="getBusqueda(1)">
                <option value="">Todas</option>
                <option v-for="dependencia in arrDependencias" :key="dependencia.code" :value="String(dependencia.code)">{{ dependencia.name }}</option>
            </select>
        </div>
        <div class="form-control campo-md">
            <label class="form-label">Fecha inicial</label>
            <input type="date" v-model="objBuscar.fecha_inicial">
        </div>
        <div class="form-control campo-md">
            <label class="form-label">Fecha final</label>
            <input type="date" v-model="objBuscar.fecha_final">
        </div>
        <div class="form-control campo-sm">
            <label class="form-label">Por página</label>
            <select v-model="strPorPagina" @change="getBusqueda(1)">
                <option v-for="tamano in [25, 50, 100]" :key="tamano" :value="String(tamano)">{{ tamano }}</option>
                <option value="0">Todos</option>
            </select>
        </div>
        <div class="form-control campo-accion">
            <button type="button" class="btn btn-primary" @click="getBusqueda(1)">Buscar</button>
        </div>
    </div>
    <div class="segmentado radicacion-procesos" role="radiogroup" aria-label="Clase de proceso">
        <button type="button" role="radio" :aria-checked="objBuscar.proceso === ''" :class="{ 'segmentado--activo': objBuscar.proceso === '' }" @click="elegirProceso('')">Todos</button>
        <button v-for="(nombre, codigo) in objProcesos" :key="codigo" type="button" role="radio" :aria-checked="objBuscar.proceso === codigo"
            :class="{ 'segmentado--activo': objBuscar.proceso === codigo }" @click="elegirProceso(codigo)">{{ nombre }}</button>
    </div>

    <h2 class="titulos m-0 mt-2">Resultados: {{ intTotal }}</h2>
    <p class="nota-ayuda">Para modificar, anular o imprimir una radicación, ábrala con doble clic. El PDF y el Excel llevan todos los resultados.</p>
    <div class="table-responsive tabla-resultados">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Radicación</th>
                    <th>Fecha radicado</th>
                    <th>Fecha vencimiento</th>
                    <th>Fecha respuesta</th>
                    <th>Tercero</th>
                    <th>Descripción</th>
                    <th>Estado</th>
                    <th>Concluida</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data, index) in arrData" :key="index" class="cursor-pointer" @dblclick="ver(data.number)" title="Doble clic para ver la radicación">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td class="text-center text-nowrap">{{ data.limit_label }}</td>
                    <td class="text-center text-nowrap">{{ data.answered_label }}</td>
                    <td>{{ data.sender }}<span v-if="!data.sender" class="celda-secundaria">Sin nombre registrado</span></td>
                    <td>{{ data.description }}</td>
                    <td class="text-center"><span class="badge" :class="'badge-' + data.light">{{ data.status_label }}</span></td>
                    <td class="text-center text-nowrap">{{ data.concluded_label }}</td>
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
