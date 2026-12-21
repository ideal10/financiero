<?php headerAdmin($data); ?>
<input type="hidden" ref="urlBase" value="<?= htmlspecialchars($data['url_base'], ENT_QUOTES, 'UTF-8') ?>">
    <div class="d-flex">
        <div class="form-control w-fill">
            <label class="form-label">Buscar:</label>
            <input type="search" v-model="objBuscar.texto" placeholder="Número de liquidación, documento del tercero o concepto" @keyup.enter="getBusqueda(1)">
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Reversión desde:</label>
            <input type="date" v-model="objBuscar.fecha_inicial">
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Reversión hasta:</label>
            <input type="date" v-model="objBuscar.fecha_final">
        </div>
        <div class="form-control w-10">
            <label class="form-label text-nowrap">Por página:</label>
            <select v-model="strPorPagina" @change="getBusqueda(1)">
                <option v-for="tamano in [25, 50, 100, 250, 500, 1000]" :key="tamano" :value="String(tamano)">{{ tamano }}</option>
                <option value="">Todo</option>
            </select>
        </div>
        <div class="form-control justify-end" style="width: auto;">
            <button type="button" @click="getBusqueda(1)" class="btn btn-primary">Buscar</button>
        </div>
    </div>
    <h2 class="titulos m-0">Liquidaciones reversadas: {{ intTotal }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th class="text-nowrap">Liquidación</th>
                    <th class="text-nowrap">Fecha liquidación</th>
                    <th>Tercero</th>
                    <th>Concepto liquidación</th>
                    <th>Valor</th>
                    <th class="text-nowrap">Fecha reversión</th>
                    <th>Concepto reversión</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data, index) in arrData" :key="index" class="cursor-pointer" @dblclick="verReversion(data.number)" title="Doble clic para ver la reversión">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
                    <td>{{ data.third_party }} - {{ data.third_party_name }}</td>
                    <td>{{ data.concept }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.reversal_date) }}</td>
                    <td>{{ data.reversal_concept }}</td>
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
            <li v-for="pagina in botones(intPagina, intPaginas)" :key="pagina" :class="intPagina == pagina ? 'active' : ''" @click="getBusqueda(pagina)">{{ pagina }}</li>
            <li v-show="intPagina < intPaginas" @click="getBusqueda(intPagina + 1)">&gt;</li>
            <li v-show="intPagina < intPaginas" @click="getBusqueda(intPaginas)">&gt;&gt;</li>
        </ul>
    </div>
<?php footerAdmin($data); ?>
