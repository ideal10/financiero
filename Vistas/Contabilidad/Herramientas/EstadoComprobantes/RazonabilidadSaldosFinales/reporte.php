<?php headerAdmin($data); ?>
    <div class="d-flex flex-wrap mb-3">
        <div class="form-control w-15">
            <label class="form-label">Fecha inicial:</label>
            <input type="date" v-model="objFiltros.fecha">
        </div>
        <div class="form-control w-15">
            <label class="form-label">Fecha final:</label>
            <input type="date" v-model="objFiltros.fecha2">
        </div>
        <div class="form-control w-30">
            <label class="form-label">Centro de costo:</label>
            <select v-model="objFiltros.cc">
                <option value="">Todos</option>
                <option v-for="centro in arrCentros" :key="centro.code" :value="centro.code">{{ centro.code }} - {{ textoOracion(centro.name) }}</option>
            </select>
        </div>
        <div class="form-control justify-end" style="width: auto;">
            <button type="button" @click="generar()" class="btn btn-primary" :disabled="isLoading">Generar</button>
        </div>
    </div>
    <h2 class="titulos m-0">Validar saldos<span v-if="objReporte">: {{ objReporte.lines.length }} cuentas</span></h2>
    <div class="table-responsive overflow-auto" ref="contenedor" @scroll.passive="programarAjuste()">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Cuenta</th>
                    <th>Nombre</th>
                    <th>Saldo final</th>
                    <th>Estado saldo</th>
                </tr>
            </thead>
            <tbody v-if="objReporte">
                <tr v-for="linea in arrFilasVisibles" :key="linea.account" class="fila-cuenta"
                    :class="{ 'fw-bold': !linea.detail, 'cursor-pointer': linea.detail }"
                    :title="linea.detail ? 'Doble clic para ver el auxiliar de la cuenta' : null"
                    @dblclick="abrirAuxiliar(linea)">
                    <td :class="{ 'bg-yellow': linea.needs_review }">{{ linea.account }}</td>
                    <td :class="{ 'bg-yellow': linea.needs_review }">{{ textoOracion(linea.name) }}</td>
                    <td :class="{ 'bg-yellow': linea.needs_review }" class="text-right">{{ linea.closing_balance_formato }}</td>
                    <td :class="{ 'bg-yellow': linea.needs_review }" class="text-center">
                        <template v-if="linea.needs_review">
                            Revisar saldo o naturaleza de la cuenta
                            <img src="<?= URL ?>/imagenes/burro_contador.jpg" height="60" width="60" alt="" style="vertical-align: middle;">
                        </template>
                    </td>
                </tr>
                <tr v-if="hayMasFilas" ref="pendiente" :style="{ height: altoPendiente + 'px' }">
                    <td colspan="4" class="text-center" style="vertical-align: top; background-color: transparent; cursor: default;">Mostrando {{ arrFilasVisibles.length }} de {{ objReporte.lines.length }} cuentas…</td>
                </tr>
            </tbody>
        </table>
        <p v-if="objReporte && objReporte.lines.length == 0" class="text-center fw-normal">No hay cuentas con saldo o movimientos.</p>
    </div>
<?php footerAdmin($data); ?>
