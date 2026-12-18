<?php headerAdmin($data); ?>
    <input type="hidden" ref="puedeAnular" value="<?= $data['puede_anular'] ? '1' : '0' ?>">

    <div class="d-flex flex-wrap align-items-end">
        <div class="form-control" style="flex: 3 1 0; min-width: 14rem;">
            <label class="form-label">Buscar:</label>
            <input type="search" v-model="strTexto" placeholder="Número, solicitante o parte del objeto" @input="buscarConPausa()">
        </div>
        <div class="form-control" style="flex: 1 1 0; min-width: 7rem;">
            <label class="form-label">Número:</label>
            <input type="search" v-model="strNumero" inputmode="numeric" placeholder="Parte del número" @input="buscarConPausa()">
        </div>
        <div class="form-control" style="flex: 1.3 1 0; min-width: 9rem;">
            <label class="form-label">Fecha inicial:</label>
            <input type="date" v-model="strFechaInicial">
        </div>
        <div class="form-control" style="flex: 1.3 1 0; min-width: 9rem;">
            <label class="form-label">Fecha final:</label>
            <input type="date" v-model="strFechaFinal">
        </div>
        <div class="form-control" style="flex: 1.3 1 0; min-width: 8rem;">
            <label class="form-label">Estado:</label>
            <select v-model="strEstado" @change="buscar()">
                <option value="">Todos</option>
                <option v-for="(estado, codigo) in estados" :key="codigo" :value="codigo">{{ estado.nombre }}</option>
            </select>
        </div>
        <div class="form-control" style="flex: 0.8 1 0; min-width: 6rem;">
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
    <div class="table-responsive" style="height: 55vh;">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%;">Vigencia</th>
                    <th style="width: 1%;">Número</th>
                    <th class="text-nowrap">Valor</th>
                    <th class="text-nowrap">Saldo</th>
                    <th>Solicita</th>
                    <th>Objeto</th>
                    <th style="width: 1%;">Fecha</th>
                    <th style="width: 1%;">Estado</th>
                    <th v-if="puedeAnular" style="width: 1%;"></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="cdp in arrResultados" :key="cdp.fiscalYear + '-' + cdp.number" title="Doble clic para ver el CDP" @dblclick="ver(cdp)">
                    <td class="text-center">{{ cdp.fiscalYear }}</td>
                    <td class="text-center">{{ cdp.number }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(cdp.value) }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(cdp.balance) }}</td>
                    <td>{{ cdp.requestedBy }}</td>
                    <td>{{ cdp.purpose }}</td>
                    <td class="text-center">{{ cdp.date }}</td>
                    <td class="text-center">
                        <span :class="['badge', estados[cdp.status]?.clase ?? 'badge-warning']">{{ estados[cdp.status]?.nombre ?? cdp.status }}</span>
                    </td>
                    <td v-if="puedeAnular" class="text-center">
                        <button v-if="cdp.canBeAnnulled" type="button" class="btn btn-sm btn-danger" title="Anular el CDP" @click.stop="anular(cdp)">Anular</button>
                    </td>
                </tr>
                <tr v-if="!arrResultados.length">
                    <td :colspan="puedeAnular ? 9 : 8" class="text-center">{{ isLoading ? 'Buscando…' : 'No se encontraron CDP con esos filtros.' }}</td>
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
