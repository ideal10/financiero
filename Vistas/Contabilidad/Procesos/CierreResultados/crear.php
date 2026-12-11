<?php headerAdmin($data); ?>
    <div class="d-flex flex-wrap mb-3">
        <div class="form-control w-15">
            <label class="form-label">Vigencia cierre:</label>
            <select v-model="objFiltros.vigencia" @change="reiniciar()">
                <option value="">Seleccione...</option>
                <option v-for="vigencia in arrVigencias" :key="vigencia" :value="String(vigencia)">{{ vigencia }}</option>
            </select>
        </div>
        <div class="form-control w-30">
            <label class="form-label">Centro de costo:</label>
            <select v-model="objFiltros.cc" @change="reiniciar()">
                <option value="">Seleccione...</option>
                <option v-for="centro in arrCentros" :key="centro.code" :value="centro.code">{{ centro.code }} - {{ centro.name }}</option>
            </select>
        </div>
        <div class="form-control justify-end" style="width: auto;">
            <div class="d-flex gap-2">
                <button type="button" @click="generar()" class="btn" :class="arrPasosHechos.includes('generar') ? 'btn-success' : 'btn-primary'" :disabled="isLoading">Generar</button>
                <button type="button" @click="cerrarCuentas()" class="btn" :class="arrPasosHechos.includes('cerrar') ? 'btn-success' : 'btn-primary'" :disabled="isLoading">Cerrar cuentas</button>
                <button type="button" @click="calcularResultado()" class="btn" :class="arrPasosHechos.includes('calcular') ? 'btn-success' : 'btn-primary'" :disabled="isLoading">Calcular resultado</button>
                <button type="button" @click="trasladarResultado()" class="btn" :class="arrPasosHechos.includes('trasladar') ? 'btn-success' : 'btn-primary'" :disabled="isLoading">Trasladar resultado</button>
            </div>
        </div>
    </div>
    <h2 class="titulos m-0">{{ strTitulo }}<span v-if="objReporte">: {{ objReporte.balances.length }} filas</span></h2>
    <div class="table-responsive overflow-auto" ref="contenedor" @scroll.passive="programarAjuste()">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th class="text-nowrap" style="width: 1%;">Cuenta</th>
                    <th>Nombre cuenta</th>
                    <th class="text-nowrap" style="width: 1%;">Tercero</th>
                    <th>Nombre tercero</th>
                    <th class="text-nowrap" style="width: 1%;">Débito</th>
                    <th class="text-nowrap" style="width: 1%;">Crédito</th>
                    <th class="text-nowrap" style="width: 1%;">Saldo</th>
                </tr>
            </thead>
            <tbody v-if="objReporte">
                <tr v-for="(fila, index) in arrFilasVisibles" :key="index" class="fila-saldo">
                    <td class="text-nowrap">{{ fila.account }}</td>
                    <td>{{ textoOracion(fila.account_name) }}</td>
                    <td class="text-nowrap">{{ fila.third_party }}</td>
                    <td>{{ textoNombrePropio(fila.third_party_name) }}</td>
                    <td class="text-right text-nowrap">${{ fila.debits_formato }}</td>
                    <td class="text-right text-nowrap">${{ fila.credits_formato }}</td>
                    <td class="text-right text-nowrap">${{ fila.balance_formato }}</td>
                </tr>
                <tr v-if="hayMasFilas" ref="pendiente" :style="{ height: altoPendiente + 'px' }">
                    <td colspan="7" class="text-center" style="vertical-align: top; background-color: transparent; cursor: default;">Mostrando {{ arrFilasVisibles.length }} de {{ objReporte.balances.length }} filas…</td>
                </tr>
                <tr v-if="objReporte.totals" class="fw-bold bg-gray">
                    <td colspan="4" class="text-right">Totales:</td>
                    <td class="text-right text-nowrap">${{ objReporte.totals.debits_formato }}</td>
                    <td class="text-right text-nowrap">${{ objReporte.totals.credits_formato }}</td>
                    <td class="text-right text-nowrap">${{ objReporte.totals.balance_formato }}</td>
                </tr>
            </tbody>
        </table>
        <p v-if="objReporte && objReporte.balances.length == 0" class="text-center fw-normal">No hay saldos en la vigencia y centro de costo elegidos.</p>
    </div>
<?php footerAdmin($data); ?>
