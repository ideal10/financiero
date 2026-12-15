<?php headerAdmin($data); ?>
    <div class="d-flex">
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Fecha inicial:</label>
            <input type="date" v-model="objFiltros.fecha_inicial" @keyup.enter="getReporte()">
        </div>
        <div class="form-control w-15">
            <label class="form-label text-nowrap">Fecha final:</label>
            <input type="date" v-model="objFiltros.fecha_final" @keyup.enter="getReporte()">
        </div>
        <div class="form-control w-25">
            <label class="form-label">Estado:</label>
            <select v-model="objFiltros.estado">
                <option value="">Todos</option>
                <option value="I">Identificado</option>
                <option value="S">Por identificar</option>
            </select>
        </div>
        <div class="form-control justify-end" style="width: auto;">
            <button type="button" @click="getReporte()" class="btn btn-primary">Buscar</button>
        </div>
    </div>
    <h2 class="titulos m-0">Recaudos encontrados: {{ arrData.length }}<span v-if="isBuscado"> &nbsp;·&nbsp; Total: ${{ $formatNumber(floatTotal) }}</span></h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th class="text-nowrap">No Comprobante</th>
                    <th>Concepto</th>
                    <th>Tercero</th>
                    <th class="text-nowrap">Cuenta bancaria</th>
                    <th>Fecha</th>
                    <th>Valor</th>
                    <th>Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number">
                    <td class="text-center"><a :href="urlRecaudo + data.number" title="Abrir el recaudo">{{ data.number }}</a></td>
                    <td>{{ data.concept }}</td>
                    <td>{{ data.third_party }}</td>
                    <td class="text-center text-nowrap">{{ data.bank_account }}</td>
                    <td class="text-center text-nowrap">{{ data.date }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                    <td class="text-center text-nowrap">
                        <span v-if="data.is_pending" class="badge badge-danger">{{ data.status_text }}</span>
                        <template v-else>
                            <span class="badge badge-success">IDENTIFICADO:</span>
                            <a v-if="data.identification" :href="urlIdentificacion + data.identification" title="Abrir el ingreso identificado">{{ data.identification }}</a>
                        </template>
                    </td>
                </tr>
            </tbody>
        </table>
        <p v-if="isBuscado && !isLoading && arrData.length == 0" class="text-center fw-normal">No hay resultados de su búsqueda.</p>
        <p v-if="!isBuscado && !isLoading" class="text-center fw-normal">Elija las fechas y el estado y presione Buscar. Sin fechas se listan todos los recaudos.</p>
    </div>
<?php footerAdmin($data); ?>
