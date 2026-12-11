<?php headerAdmin($data); ?>
    <div class="d-flex">
        <div class="form-control w-15">
            <label class="form-label text-nowrap">No recibo:</label>
            <input type="search" v-model="objBuscar.numero" @keyup.enter="getBuscar()">
        </div>
        <div class="form-control">
            <label class="form-label">Concepto:</label>
            <input type="search" v-model="objBuscar.concepto" @keyup.enter="getBuscar()">
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Documento:</label>
            <input type="search" v-model="objBuscar.documento" @keyup.enter="getBuscar()">
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Fecha inicial:</label>
            <input type="date" v-model="objBuscar.fecha_inicial">
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Fecha final:</label>
            <input type="date" v-model="objBuscar.fecha_final">
        </div>
        <div class="form-control justify-end" style="width: auto;">
            <button type="button" @click="getBuscar()" class="btn btn-primary">Buscar</button>
        </div>
    </div>
    <h2 class="titulos m-0">Recibos encontrados: {{ arrData.length }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th class="text-nowrap">No recibo</th>
                    <th class="text-nowrap">No liquidación</th>
                    <th>Fecha</th>
                    <th>Concepto</th>
                    <th>Contribuyente</th>
                    <th>Valor</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" @dblclick="verRecibo(data.number)" :class="{ 'fw-bold': data.number == intResaltado }" class="cursor-pointer">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center">{{ data.settlement }}</td>
                    <td class="text-center text-nowrap">{{ data.date }}</td>
                    <td>{{ data.concept }}</td>
                    <td>{{ data.third_party_name }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                    <td class="text-center"><span v-if="data.status == 'S' || data.status == 'N'" class="badge" :class="data.status == 'S' ? 'badge-success' : 'badge-danger'">{{ data.status == 'S' ? 'Activo' : 'Anulado' }}</span></td>
                </tr>
            </tbody>
        </table>
        <p v-if="isBuscado && !isLoading && arrData.length == 0" class="text-center fw-normal">No hay resultados de su búsqueda.</p>
    </div>
<?php footerAdmin($data); ?>
