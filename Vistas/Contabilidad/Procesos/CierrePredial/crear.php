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
                <button type="button" @click="contabilizar()" class="btn" :class="arrPasosHechos.includes('contabilizar') ? 'btn-success' : 'btn-primary'" :disabled="isLoading">Contabilizar</button>
            </div>
        </div>
    </div>
    <h2 class="titulos m-0">Resultados cierre<span v-if="objReporte">: {{ intSaldos }} filas</span></h2>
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
                <template v-for="(fila, index) in arrFilasVisibles" :key="index">
                    <tr v-if="fila.tipo === 'cuenta'" class="fila-saldo fw-bold bg-gray">
                        <td class="text-nowrap">{{ fila.account }}</td>
                        <td colspan="6">{{ textoOracion(fila.account_name) }}</td>
                    </tr>
                    <tr v-else-if="fila.tipo === 'total'" class="fila-saldo fw-bold bg-gray">
                        <td colspan="4" class="text-right">{{ fila.titulo }}</td>
                        <td class="text-right text-nowrap">${{ fila.debits_formato }}</td>
                        <td class="text-right text-nowrap">${{ fila.credits_formato }}</td>
                        <td class="text-right text-nowrap">${{ fila.balance_formato }}</td>
                    </tr>
                    <tr v-else class="fila-saldo">
                        <td class="text-nowrap">{{ fila.account }}</td>
                        <td>{{ textoOracion(fila.account_name) }}</td>
                        <td class="text-nowrap">{{ fila.third_party }}</td>
                        <td>{{ textoNombrePropio(fila.third_party_name) }}</td>
                        <td class="text-right text-nowrap">${{ fila.debits_formato }}</td>
                        <td class="text-right text-nowrap">${{ fila.credits_formato }}</td>
                        <td class="text-right text-nowrap">${{ fila.balance_formato }}</td>
                    </tr>
                </template>
                <tr v-if="hayMasFilas" ref="pendiente" :style="{ height: altoPendiente + 'px' }">
                    <td colspan="7" class="text-center" style="vertical-align: top; background-color: transparent; cursor: default;">Mostrando {{ arrFilasVisibles.length }} de {{ arrFilas.length }} filas…</td>
                </tr>
            </tbody>
        </table>
        <p v-if="objReporte && intSaldos == 0" class="text-center fw-normal">No hay saldos en la vigencia y centro de costo elegidos.</p>
    </div>
<?php footerAdmin($data); ?>
