<?php headerAdmin(['seccion' => 'Presupuesto › Procesos'] + $data); ?>
    <div class="formulario-fila">
        <div class="form-control campo-xl">
            <label class="form-label">Buscar:</label>
            <input type="search" v-model="strTexto" placeholder="Número o inicio de la descripción" @input="buscarConPausa()">
        </div>
        <div class="form-control campo-md">
            <label class="form-label">Fecha inicial:</label>
            <input type="date" v-model="strFechaInicial" @change="buscar()">
        </div>
        <div class="form-control campo-md">
            <label class="form-label">Fecha final:</label>
            <input type="date" v-model="strFechaFinal" @change="buscar()">
        </div>
        <div class="form-control campo-sm">
            <label class="form-label">Estado:</label>
            <select v-model="strEstado" @change="buscar()">
                <option value="">Todos</option>
                <option v-for="(estado, codigo) in estados" :key="codigo" :value="codigo">{{ estado.nombre }}</option>
            </select>
        </div>
        <div class="form-control campo-sm">
            <label class="form-label">Por página:</label>
            <select v-model="strPorPagina" @change="buscar()">
                <option v-for="cantidad in ['25', '50', '100', '250', '500', '1000']" :key="cantidad" :value="cantidad">{{ cantidad }}</option>
                <option value="">Todos</option>
            </select>
        </div>
        <div class="form-control campo-accion">
            <button type="button" class="btn btn-primary" @click="buscar()">Buscar</button>
        </div>
    </div>

    <h2 class="titulos m-0 mt-2">Resultados: {{ intTotal }}</h2>
    <p class="nota-ayuda">Para editar, anular o imprimir un acto administrativo, ábralo con doble clic y hágalo desde su vista.</p>
    <div class="table-responsive" style="height: 55vh;">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%;">Id</th>
                    <th style="width: 1%;">Número</th>
                    <th style="width: 1%;">Vigencia</th>
                    <th style="width: 1%;">Fecha</th>
                    <th>Tipo de acto</th>
                    <th>Tipo de acuerdo</th>
                    <th>Descripción</th>
                    <th class="text-nowrap">Inicial</th>
                    <th class="text-nowrap">Adición</th>
                    <th class="text-nowrap">Reducción</th>
                    <th class="text-nowrap">Traslado</th>
                    <th style="width: 1%;">Estado</th>
                    <th style="width: 1%;">Documento</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="acto in arrResultados" :key="acto.id" title="Doble clic para ver el acto" @dblclick="ver(acto)">
                    <td class="text-center">{{ acto.id }}</td>
                    <td class="text-center">{{ acto.number }}</td>
                    <td class="text-center">{{ acto.fiscalYear }}</td>
                    <td class="text-center text-nowrap">{{ acto.date.split('-').reverse().join('/') }}</td>
                    <td class="text-center">{{ acto.actTypeName }}</td>
                    <td class="text-center">{{ acto.agreementTypeName }}</td>
                    <td>{{ acto.description }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(acto.initial) }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(acto.addition) }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(acto.reduction) }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(acto.transfer) }}</td>
                    <td class="text-center">
                        <span :class="['badge', estados[acto.status]?.clase ?? 'badge-warning']">{{ estados[acto.status]?.nombre ?? acto.status }}</span>
                    </td>
                    <td class="text-center">
                        <a v-if="acto.fileUrl" :href="acto.fileUrl" target="_blank" rel="noopener" title="Abrir el documento" @dblclick.stop>Ver</a>
                    </td>
                </tr>
                <tr v-if="!arrResultados.length">
                    <td colspan="13" class="text-center">{{ isLoading ? 'Buscando…' : 'No se encontraron actos con esos filtros.' }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div v-if="intPaginas > 1" class="list-pagination-container">
        <p>Página {{ intPagina }} de {{ intPaginas }}</p>
        <ul class="list-pagination">
            <li v-show="intPagina > 1" @click="buscar(1)">&lt;&lt;</li>
            <li v-show="intPagina > 1" @click="buscar(intPagina - 1)">&lt;</li>
            <li v-for="pagina in arrBotones" :key="pagina" :class="intPagina == pagina ? 'active' : ''" @click="buscar(pagina)">{{ pagina }}</li>
            <li v-show="intPagina < intPaginas" @click="buscar(intPagina + 1)">&gt;</li>
            <li v-show="intPagina < intPaginas" @click="buscar(intPaginas)">&gt;&gt;</li>
        </ul>
    </div>
<?php footerAdmin($data); ?>
