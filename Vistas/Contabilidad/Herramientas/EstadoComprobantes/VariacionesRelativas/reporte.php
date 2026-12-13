<?php headerAdmin($data); ?>
    <div class="d-flex flex-wrap mb-3">
        <div class="form-control w-15">
            <label class="form-label">Vigencia:</label>
            <select v-model="objFiltros.vigencias">
                <option v-for="vigencia in arrVigencias" :key="vigencia" :value="String(vigencia)">{{ vigencia }}</option>
            </select>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Periodo:</label>
            <select v-model="objFiltros.periodos">
                <option value="">Seleccione</option>
                <option v-for="periodo in arrPeriodos" :key="periodo.id" :value="String(periodo.id)">{{ periodo.name }}</option>
            </select>
        </div>
        <div class="form-control justify-end" style="width: auto;">
            <button type="button" @click="generar()" class="btn btn-primary" :disabled="isLoading">Generar</button>
        </div>
    </div>
    <h2 class="titulos m-0">Variaciones relativas<span v-if="objReporte">: {{ objReporte.lines.length }} cuentas</span></h2>
    <div class="table-responsive overflow-auto" ref="contenedor" @scroll.passive="programarAjuste()">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código</th>
                    <th>Cuenta</th>
                    <th>Saldo final vigencia anterior</th>
                    <th>Saldo final vigencia actual</th>
                    <th>Variación relativa</th>
                    <th>Variación porcentual</th>
                    <th>Notas</th>
                </tr>
            </thead>
            <tbody v-if="objReporte">
                <?php /* The legacy screen shaded the accounts whose percentage was zero. */ ?>
                <tr v-for="linea in arrFilasVisibles" :key="linea.account" class="fila-comprobante"
                    :class="{ 'fw-bold': !linea.detail, 'cursor-pointer': linea.detail }"
                    :style="linea.unchanged ? 'background-color: #61ca97;' : null"
                    :title="linea.detail ? 'Doble clic para ver el auxiliar de la cuenta' : null"
                    @dblclick="abrirAuxiliar(linea)">
                    <td>{{ linea.account }}</td>
                    <td>{{ textoOracion(linea.name) }}</td>
                    <td class="text-right">{{ linea.previous_balance_formato }}</td>
                    <td class="text-right">{{ linea.current_balance_formato }}</td>
                    <td class="text-right">{{ linea.relative_variation_formato }}</td>
                    <td class="text-right">{{ linea.percent_variation_formato }}</td>
                    <td class="text-center">
                        <img v-if="linea.detail" src="<?= URL ?>/imagenes/notavariaciones.png" class="cursor-pointer" style="width: 20px;"
                            :style="{ opacity: linea.has_note ? 1 : 0.35 }" :title="linea.has_note ? 'Ver la nota' : 'Escribir una nota'" @click.stop="abrirNota(linea)">
                    </td>
                </tr>
                <tr v-if="hayMasFilas" ref="pendiente" :style="{ height: altoPendiente + 'px' }">
                    <td colspan="7" class="text-center" style="vertical-align: top; background-color: transparent; cursor: default;">Mostrando {{ arrFilasVisibles.length }} de {{ objReporte.lines.length }} cuentas…</td>
                </tr>
                <tr class="fw-bold bg-gray">
                    <td colspan="2" class="text-right">Total cuentas auxiliares:</td>
                    <td class="text-right">{{ objReporte.previous_total_formato }}</td>
                    <td class="text-right">{{ objReporte.current_total_formato }}</td>
                    <td colspan="3"></td>
                </tr>
            </tbody>
        </table>
        <p v-if="objReporte && objReporte.lines.length == 0" class="text-center fw-normal">No hay cuentas con saldo en el periodo.</p>
    </div>
    <div v-if="objNota" class="modal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nota de la cuenta {{ objNota.linea.account }} - {{ textoOracion(objNota.linea.name) }}</h5>
                    <button type="button" @click="objNota = null" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control m-0">
                        <label class="form-label">Nota:</label>
                        <textarea v-model="objNota.texto" rows="14" maxlength="900"></textarea>
                        <small :style="{ color: objNota.texto.length < minimoNota ? '#c00' : null }">{{ objNota.texto.length }} caracteres (mínimo {{ minimoNota }}).</small>
                    </div>
                    <div class="d-flex justify-end gap-2 mt-3">
                        <button type="button" class="btn btn-white btn-primary-hover" @click="limpiarNota()">Limpiar</button>
                        <button type="button" class="btn btn-primary" :disabled="objNota.isGuardando" @click="guardarNota()">Guardar</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php footerAdmin($data); ?>
