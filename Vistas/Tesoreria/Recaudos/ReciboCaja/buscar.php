<?php headerAdmin($data); ?>
    <div class="d-flex">
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Número recibo:</label>
            <input type="search" v-model="objBuscar.numero" @keyup.enter="getSearch(1)">
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Fecha inicial:</label>
            <input type="date" v-model="objBuscar.fecha_inicial">
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Fecha final:</label>
            <input type="date" v-model="objBuscar.fecha_final">
        </div>
        <div class="form-control w-20">
            <label class="form-label text-nowrap">Tipo recaudo:</label>
            <select v-model="objBuscar.tipo">
                <option value="">Seleccione...</option>
                <option value="1">Predial</option>
                <option value="2">Industria y Comercio</option>
                <option value="3">Otros Recaudos</option>
            </select>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Por página:</label>
            <select v-model="objBuscar.por_pagina" @change="getSearch(1)">
                <option value="10">10</option>
                <option value="20">20</option>
                <option value="30">30</option>
                <option value="50">50</option>
                <option value="100">100</option>
                <option value="-1">Todos</option>
            </select>
        </div>
        <div class="form-control justify-end" style="width: auto;">
            <button type="button" @click="getSearch(1)" class="btn btn-primary">Buscar</button>
        </div>
    </div>
    <h2 class="titulos m-0">Recibos de caja encontrados: {{ intTotalResultados }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th class="text-nowrap">No recibo</th>
                    <th>Concepto</th>
                    <th>Fecha</th>
                    <th class="text-nowrap">Doc. contribuyente</th>
                    <th>Contribuyente</th>
                    <th>Valor</th>
                    <th class="text-nowrap">No liquid.</th>
                    <th>Tipo</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" @dblclick="verRecibo(data.number)" :class="{ 'fw-bold': data.number == intResaltado }" class="cursor-pointer" style="text-transform: uppercase;">
                    <td class="text-center">{{ data.number }}</td>
                    <td>{{ data.concept }}</td>
                    <td class="text-center text-nowrap">{{ data.date }}</td>
                    <td>{{ data.third_party }}</td>
                    <td>{{ data.third_party_name }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                    <td class="text-center">{{ data.settlement }}</td>
                    <td>{{ data.type_label }}</td>
                    <td class="text-center"><span v-if="estados[data.status]" class="badge" :class="estados[data.status].clase">{{ estados[data.status].texto }}</span></td>
                </tr>
            </tbody>
        </table>
        <p v-if="!isLoading && strMensaje" class="text-center fw-normal">{{ strMensaje }}</p>
    </div>
    <?php getComponent('paginacion', 'buscar'); ?>
<?php footerAdmin($data); ?>
