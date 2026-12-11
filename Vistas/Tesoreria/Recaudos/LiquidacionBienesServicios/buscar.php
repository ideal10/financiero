<?php headerAdmin($data); ?>
    <input type="hidden" ref="isAnulable" value="<?= checkPermiso('d', 'teso-liquidabienesservicios') ? '1' : '0' ?>">
    <div class="d-flex flex-wrap">
        <div class="form-control w-15">
            <label class="form-label">Código:</label>
            <input type="search" v-model="objBuscar.numero" @keyup.enter="getBuscar()">
        </div>
        <div class="form-control">
            <label class="form-label">Concepto:</label>
            <input type="search" v-model="objBuscar.concepto" @keyup.enter="getBuscar()">
        </div>
        <div class="form-control w-15">
            <label class="form-label">Fecha inicial:</label>
            <input type="date" v-model="objBuscar.fecha_inicial">
        </div>
        <div class="form-control w-15">
            <label class="form-label">Fecha final:</label>
            <input type="date" v-model="objBuscar.fecha_final">
        </div>
        <div class="form-control justify-between w-15">
            <div></div>
            <button type="button" @click="getBuscar()" class="btn btn-primary">Buscar</button>
        </div>
    </div>
    <h2 class="titulos m-0">Resultados búsqueda: {{ arrData.length }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Fecha</th>
                    <th>Concepto</th>
                    <th>N° recaudo</th>
                    <th>Estado</th>
                    <th>Anular</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" @dblclick="verLiquidacion(data.number)" :class="{ 'fw-bold': data.number == intResaltado }" class="cursor-pointer">
                    <td class="text-center">{{ data.number }}</td>
                    <td>{{ data.third_party_name }}</td>
                    <td class="text-center">{{ data.date }}</td>
                    <td>{{ data.concept }}</td>
                    <td class="text-center">{{ data.receipt }}</td>
                    <td class="text-center"><span class="badge" :class="data.status == 'S' ? 'badge-success' : 'badge-danger'">{{ data.status == 'S' ? 'Activa' : 'Anulada' }}</span></td>
                    <td class="text-center">
                        <button v-if="data.annulment == 'allowed' && isAnulable" type="button" class="btn btn-sm btn-danger" title="Anular liquidación" @click.stop="anular(data.number)">Anular</button>
                        <span v-else-if="data.annulment == 'collected'" class="fw-normal">Ya tiene recaudo</span>
                        <span v-else-if="data.annulment == 'annulled'" class="fw-normal">Ya está anulada</span>
                    </td>
                </tr>
            </tbody>
        </table>
        <p v-if="isBuscado && !isLoading && arrData.length == 0" class="text-center fw-normal">No hay resultados de su búsqueda.</p>
    </div>
<?php footerAdmin($data); ?>
