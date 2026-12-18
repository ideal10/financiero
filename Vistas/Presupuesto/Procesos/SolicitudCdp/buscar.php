<?php headerAdmin($data); ?>
    <div class="d-flex flex-wrap align-items-end">
        <div class="form-control" style="flex: 2.4 1 0; min-width: 10rem;">
            <label class="form-label">Buscar:</label>
            <input type="search" v-model="strTexto" placeholder="Parte del objeto" @input="buscarConPausa()">
        </div>
        <div class="form-control" style="flex: 0.8 1 0; min-width: 5.5rem;">
            <label class="form-label">Número:</label>
            <input type="search" v-model="strNumero" inputmode="numeric" placeholder="Número" @input="buscarConPausa()">
        </div>
        <div class="form-control" style="flex: 1.2 1 0; min-width: 8.5rem;">
            <label class="form-label">Fecha inicial:</label>
            <input type="date" v-model="strFechaInicial" @change="buscar()">
        </div>
        <div class="form-control" style="flex: 1.2 1 0; min-width: 8.5rem;">
            <label class="form-label">Fecha final:</label>
            <input type="date" v-model="strFechaFinal" @change="buscar()">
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
                <option v-for="cantidad in ['25', '50', '100', '250', '500']" :key="cantidad" :value="cantidad">{{ cantidad }}</option>
                <option value="">Todos</option>
            </select>
        </div>
        <div class="form-control justify-end" style="width: auto;">
            <button type="button" class="btn btn-primary" @click="buscar()">Buscar</button>
        </div>
    </div>

    <h2 class="titulos m-0 mt-2">Resultados: {{ intTotal }} <small class="fw-normal">(vigencia <?= htmlspecialchars((string) $data['vigencia'], ENT_QUOTES, 'UTF-8') ?>)</small></h2>
    <div class="table-responsive" style="height: 55vh;">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%;">Número</th>
                    <th style="width: 1%;">Fecha</th>
                    <th style="width: 1%;">Vencimiento</th>
                    <th>Área solicitante</th>
                    <th>Objeto</th>
                    <th class="text-nowrap">Valor</th>
                    <th style="width: 1%;">CDP</th>
                    <th style="width: 1%;">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="solicitud in arrResultados" :key="solicitud.id" title="Doble clic para ver la solicitud" @dblclick="ver(solicitud)">
                    <td class="text-center">{{ solicitud.number }}</td>
                    <td class="text-center">{{ solicitud.requestDate }}</td>
                    <td class="text-center">{{ solicitud.expiryDate }}</td>
                    <td>{{ solicitud.areaName }}</td>
                    <td>{{ solicitud.purpose }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(solicitud.value) }}</td>
                    <td class="text-center">
                        <a v-if="solicitud.cdp" :href="urlCdp(solicitud)" title="Ver el CDP" @dblclick.stop>{{ solicitud.cdp }}</a>
                    </td>
                    <td class="text-center">
                        <span :class="['badge', estados[solicitud.status]?.clase ?? 'badge-warning']">{{ estados[solicitud.status]?.nombre ?? solicitud.status }}</span>
                    </td>
                </tr>
                <tr v-if="!arrResultados.length">
                    <td colspan="8" class="text-center">{{ isLoading ? 'Buscando…' : 'No se encontraron solicitudes con esos filtros.' }}</td>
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
