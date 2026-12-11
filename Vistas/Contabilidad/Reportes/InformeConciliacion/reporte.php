<?php headerAdmin($data); ?>
    <div class="d-flex">
        <div class="form-control w-15">
            <label class="form-label">Fecha inicial:</label>
            <input type="date" v-model="objFiltros.fechai" @change="ultimoDiaMes()">
        </div>
        <div class="form-control w-15">
            <label class="form-label">Fecha final:</label>
            <?php /* As on the legacy screen, the end date follows the start date: the last day of its month. */ ?>
            <input type="date" v-model="objFiltros.fechaf" readonly>
        </div>
        <div class="form-control justify-end" style="width: auto;">
            <button type="button" @click="generar()" class="btn btn-primary" :disabled="isLoading">Buscar</button>
        </div>
    </div>
    <h2 class="titulos m-0">Informe conciliación<span v-if="arrLineas">: {{ arrLineas.length }}</span></h2>
    <div class="table-responsive overflow-auto">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th></th>
                    <th>Cuenta contable</th>
                    <th>Banco</th>
                    <th>Saldo extracto</th>
                    <th>Saldo extracto calc</th>
                    <th>Diferencia</th>
                    <th>Saldo libros</th>
                    <th>Estado</th>
                    <th>Extractos</th>
                </tr>
            </thead>
            <tbody v-if="arrLineas">
                <tr v-for="(linea, index) in arrLineas" :key="index" class="cursor-pointer"
                    :style="{ backgroundColor: colores[linea.status] }" :title="linea.status_label"
                    @dblclick="abrirConciliacion(linea)">
                    <td class="text-center">{{ index + 1 }}</td>
                    <td class="text-center">{{ linea.account }}</td>
                    <td>{{ linea.bank_name }}</td>
                    <td class="text-right text-nowrap">{{ linea.statement_balance_formato }}</td>
                    <td class="text-right text-nowrap">{{ linea.calculated_balance_formato }}</td>
                    <td class="text-right text-nowrap">{{ linea.difference_formato }}</td>
                    <td class="text-right text-nowrap">{{ linea.book_balance_formato }}</td>
                    <td class="text-center"><span class="badge" :class="insignias[linea.status]">{{ linea.status_label }}</span></td>
                    <td class="text-center">
                        <a v-if="linea.statement_url !== ''" :href="linea.statement_url" target="_blank">
                            <img src="<?= URL ?>/imagenes/descargar_pdf.png" style="height:25px; width:25px;" title="Descargar Extracto">
                        </a>
                        <img v-else src="<?= URL ?>/imagenes/descargar_pdf2.png" style="height:25px; width:25px;" title="Sin Extracto">
                    </td>
                </tr>
            </tbody>
        </table>
        <p v-if="arrLineas && arrLineas.length == 0" class="text-center fw-normal">No hay cuentas bancarias con saldo o movimiento en el periodo.</p>
    </div>
<?php footerAdmin($data); ?>
