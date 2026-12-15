<?php headerAdmin($data); ?>
    <div class="d-flex">
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Número ingreso:</label>
            <input type="search" v-model="objBuscar.numero" @keyup.enter="getBuscar()">
        </div>
        <div class="form-control">
            <label class="form-label">Concepto:</label>
            <input type="search" v-model="objBuscar.concepto" @keyup.enter="getBuscar()">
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
    <h2 class="titulos m-0">Ingresos encontrados: {{ arrData.length }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th class="text-nowrap">Número</th>
                    <th class="text-nowrap">Recaudo</th>
                    <th>Concepto</th>
                    <th>Fecha</th>
                    <th>Contribuyente</th>
                    <th>Valor</th>
                    <th>Estado</th>
                    <th>Anular</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" @dblclick="verIngreso(data.number)" :class="{ 'fw-bold': data.number == intResaltado }" class="cursor-pointer">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center">{{ data.collection }}</td>
                    <td>{{ data.concept }}</td>
                    <td class="text-center text-nowrap">{{ data.date }}</td>
                    <td>{{ data.third_party_name }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                    <td class="text-center"><span class="badge" :class="estado(data.status).clase">{{ estado(data.status).texto }}</span></td>
                    <td class="text-center">
                        <button v-if="data.can_annul" type="button" class="btn btn-sm btn-danger" title="Anular" @click.stop="anular(data)">Anular</button>
                    </td>
                </tr>
            </tbody>
        </table>
        <p v-if="isBuscado && !isLoading && arrData.length == 0" class="text-center fw-normal">No hay resultados de su búsqueda.</p>
        <p v-if="!isBuscado && !isLoading" class="text-center fw-normal">Utilice el filtro de busqueda.</p>
    </div>
<?php footerAdmin($data); ?>
