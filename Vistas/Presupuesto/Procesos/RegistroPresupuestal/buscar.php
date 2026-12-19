<?php headerAdmin($data); ?>
    <div class="d-flex flex-wrap align-items-end">
        <div class="form-control" style="flex: 2.4 1 0; min-width: 10rem;">
            <label class="form-label">Buscar:</label>
            <input type="search" v-model="strTexto" placeholder="Parte del número del CDP o del objeto" @input="buscarConPausa()">
        </div>
        <div class="form-control" style="flex: 0.8 1 0; min-width: 5.5rem;">
            <label class="form-label">Número RP:</label>
            <input type="search" v-model="strNumero" inputmode="numeric" placeholder="Número" @input="buscarConPausa()">
        </div>
        <div class="form-control" style="flex: 1.6 1 0; min-width: 8rem;">
            <label class="form-label">Tercero:</label>
            <input type="search" v-model="strTercero" placeholder="Documento o nombre" @input="buscarConPausa()">
        </div>
        <div class="form-control" style="flex: 1.2 1 0; min-width: 8.5rem;">
            <label class="form-label">Fecha inicial:</label>
            <input type="date" v-model="strFechaInicial">
        </div>
        <div class="form-control" style="flex: 1.2 1 0; min-width: 8.5rem;">
            <label class="form-label">Fecha final:</label>
            <input type="date" v-model="strFechaFinal">
        </div>
        <div class="form-control" style="flex: 1 1 0; min-width: 6.5rem;">
            <label class="form-label">Estado:</label>
            <select v-model="strEstado" @change="buscar()">
                <option value="">Todos</option>
                <option v-for="(estado, codigo) in estados" :key="codigo" :value="codigo">{{ estado.nombre }}</option>
            </select>
        </div>
        <div class="form-control" style="flex: 0.7 1 0; min-width: 5rem;">
            <label class="form-label">Por página:</label>
            <select v-model="strPorPagina" @change="buscar()">
                <option v-for="cantidad in ['25', '50', '100', '250', '500', '1000']" :key="cantidad" :value="cantidad">{{ cantidad }}</option>
                <option value="">Todos</option>
            </select>
        </div>
        <div class="form-control justify-end" style="width: auto;">
            <button type="button" class="btn btn-primary" @click="buscar()">Buscar</button>
        </div>
    </div>

    <h2 class="titulos m-0 mt-2">Resultados: {{ intTotal }}</h2>
    <p class="nota-ayuda">Para anular un RP, ábralo con doble clic y anúlelo desde su vista (botón Anular).</p>
    <div class="table-responsive" style="height: 55vh;">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%;">Vigencia</th>
                    <th style="width: 1%;">Número</th>
                    <th style="width: 1%;">CDP</th>
                    <th>Objeto</th>
                    <th>Tercero</th>
                    <th class="text-nowrap">Valor</th>
                    <th style="width: 1%;">Fecha</th>
                    <th style="width: 1%;">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="rp in arrResultados" :key="rp.fiscalYear + '-' + rp.number" title="Doble clic para ver el RP" @dblclick="ver(rp)">
                    <td class="text-center">{{ rp.fiscalYear }}</td>
                    <td class="text-center">{{ rp.number }}</td>
                    <td class="text-center">{{ rp.cdp }}</td>
                    <td>{{ rp.purpose }}</td>
                    <td>{{ rp.thirdParty }} - {{ rp.thirdPartyName }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(rp.value) }}</td>
                    <td class="text-center">{{ rp.date }}</td>
                    <td class="text-center">
                        <span :class="['badge', estados[rp.status]?.clase ?? 'badge-warning']">{{ estados[rp.status]?.nombre ?? rp.status }}</span>
                    </td>
                </tr>
                <tr v-if="!arrResultados.length">
                    <td colspan="8" class="text-center">{{ isLoading ? 'Buscando…' : 'No se encontraron RP con esos filtros.' }}</td>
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
