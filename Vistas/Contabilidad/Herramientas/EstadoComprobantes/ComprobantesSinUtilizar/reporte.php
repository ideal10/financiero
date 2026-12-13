<?php headerAdmin($data); ?>
    <div class="d-flex flex-wrap mb-3">
        <div class="form-control w-30">
            <label class="form-label">Tipo de comprobante:</label>
            <select v-model="objFiltros.tipocomprobante">
                <option value="">Todos</option>
                <option v-for="(tipo, index) in arrTipos" :key="index" :value="tipo.code">{{ tipo.code }} - {{ textoOracion(tipo.name) }}</option>
            </select>
        </div>
        <div class="form-control justify-end" style="width: auto;">
            <button type="button" @click="generar()" class="btn btn-primary" :disabled="isLoading">Buscar</button>
        </div>
    </div>
    <h2 class="titulos m-0">Comprobantes sin utilizar<span v-if="objReporte">: {{ objReporte.entries.length }}</span></h2>
    <div class="table-responsive overflow-auto" ref="contenedor" @scroll.passive="programarAjuste()">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Tipo comprobante</th>
                    <th>Comprobante</th>
                </tr>
            </thead>
            <tbody v-if="objReporte">
                <tr v-for="(fila, index) in arrFilasVisibles" :key="index" class="fila-comprobante">
                    <td>{{ textoOracion(fila.voucher_type_name) }}</td>
                    <td class="text-center">{{ fila.voucher_number }}</td>
                </tr>
                <tr v-if="hayMasFilas" ref="pendiente" :style="{ height: altoPendiente + 'px' }">
                    <td colspan="2" class="text-center" style="vertical-align: top; background-color: transparent; cursor: default;">Mostrando {{ arrFilasVisibles.length }} de {{ objReporte.entries.length }} números…</td>
                </tr>
            </tbody>
        </table>
        <p v-if="objReporte && objReporte.entries.length == 0" class="text-center fw-normal">No hay números de comprobante sin utilizar.</p>
    </div>
<?php footerAdmin($data); ?>
