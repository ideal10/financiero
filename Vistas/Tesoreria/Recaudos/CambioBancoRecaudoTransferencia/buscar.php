<?php headerAdmin($data); ?>
    <div class="nav-tabs p-1">
        <div class="nav-item" :class="{ active: strTipo == 'recaudos' }" @click="changeTab('recaudos')">Recaudos general</div>
        <div class="nav-item" :class="{ active: strTipo == 'cambios' }" @click="changeTab('cambios')">Recaudos modificados</div>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">{{ strTipo == 'cambios' ? 'No. recaudo, liquidación o concepto' : 'No. recaudo o concepto' }}:</label>
            <input type="search" v-model="strBuscar" @keyup.enter="getSearch(1)">
        </div>
        <div class="form-control">
            <label class="form-label">Tercero:</label>
            <input type="search" v-model="strTercero" placeholder="Nombre o documento" @keyup.enter="getSearch(1)">
        </div>
        <div class="form-control w-15">
            <label class="form-label">Por página:</label>
            <select v-model="selectPorPagina" @change="getSearch(1)">
                <option value="10">10</option>
                <option value="20">20</option>
                <option value="30">30</option>
                <option value="50">50</option>
                <option value="100">100</option>
                <option value="">Todos</option>
            </select>
        </div>
        <div class="form-control justify-between w-15">
            <div></div>
            <button type="button" @click="getSearch(1)" class="btn btn-primary">Buscar</button>
        </div>
    </div>
    <h2 class="titulos m-0">Resultados: {{ intTotalResultados }}</h2>
    <div class="table-responsive">
        <table v-if="strTipo == 'recaudos'" class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Recaudo</th>
                    <th>Liquidación</th>
                    <th>Medio de pago</th>
                    <th>Tercero</th>
                    <th>Fecha</th>
                    <th>Valor</th>
                    <th>Concepto</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" @dblclick="viewItem(data.number)" :class="{ 'fw-bold': data.number == intResaltado }" class="cursor-pointer">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center">{{ data.settlement }}</td>
                    <td class="text-center">{{ data.payment_medium }}</td>
                    <td>{{ data.third_party_name || data.third_party }}</td>
                    <td class="text-center">{{ formatDate(data.date) }}</td>
                    <td class="text-right">{{ $formatNumber(data.value) }}</td>
                    <td>{{ data.concept }}</td>
                    <td class="text-center"><span class="badge" :class="data.status == 'S' ? 'badge-success' : 'badge-danger'">{{ data.status_label }}</span></td>
                </tr>
            </tbody>
        </table>
        <table v-else class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Recaudo</th>
                    <th>Tercero</th>
                    <th>Fecha recaudo</th>
                    <th>Fecha cambio</th>
                    <th>Usuario</th>
                    <th>Cuenta anterior</th>
                    <th>Cuenta nueva</th>
                    <th>Causa</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data, index) in arrData" :key="index" @dblclick="viewItem(data.collection)" :class="{ 'fw-bold': data.collection == intResaltado }" class="cursor-pointer">
                    <td class="text-center">{{ data.collection }}</td>
                    <td>{{ data.third_party_name }}</td>
                    <td class="text-center">{{ formatDate(data.collection_date) }}</td>
                    <td class="text-center">{{ formatDateTime(data.changed_at) }}</td>
                    <td>{{ data.user }}</td>
                    <td>{{ data.previous_bank_account_number }}</td>
                    <td>{{ data.new_bank_account_number }}</td>
                    <td>{{ data.reason }}</td>
                </tr>
            </tbody>
        </table>
        <p v-if="!isLoading && arrData.length == 0" class="text-center fw-normal">No hay coincidencias en la búsqueda.</p>
    </div>
    <?php getComponent('paginacion', 'buscar'); ?>
<?php footerAdmin($data); ?>
