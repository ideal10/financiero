<?php headerAdmin($data); ?>
<?php require __DIR__.'/_modales.php'; ?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea" :class="{ 'nota-ayuda--alerta': objAviso.isAlerta }" role="status">{{ objAviso.texto }}</p>
        <estado-formulario v-if="objCierre" modo="cerrado">Conciliación cerrada</estado-formulario>
        <estado-formulario v-else-if="objCuentaConciliada.code" modo="edicion" :cambios="hayCambios"></estado-formulario>
    </div>
    <div v-show="!isFiltrosOcultos">
        <div class="d-flex">
            <div class="form-control w-15">
                <label class="form-label">Fecha inicial:</label>
                <input type="date" v-model="txtFechaInicial">
            </div>
            <div class="form-control w-15">
                <label class="form-label">Fecha final:</label>
                <input type="date" v-model="txtFechaFinal">
            </div>
            <div class="form-control">
                <label class="form-label">Cuenta:</label>
                <div class="d-flex">
                    <input type="text" class="bg-warning w-30 cursor-pointer" title="Doble clic para buscar" @dblclick="abrirCuentas()" v-model="objCuenta.code" @change="buscarCuenta()">
                    <input type="text" disabled v-model="objCuenta.name">
                </div>
            </div>
        </div>
        <?php /* The balance and the actions wrap onto another line when the side menu leaves too little room; no button breaks its label. */ ?>
        <div class="d-flex flex-wrap align-items-end gap-2" style="margin-top: 4px;">
            <div class="form-control" style="width: 200px; flex: none;">
                <label class="form-label text-nowrap">Saldo extracto bancario:</label>
                <div class="form-number number-primary">
                    <span></span>
                    <input type="number" v-model="txtSaldoExtracto" @change="changeDiferencia()" class="text-right">
                </div>
            </div>
            <button type="button" class="btn btn-primary text-nowrap" @click="generate()">Conciliar</button>
            <button type="button" class="btn btn-white btn-primary-hover d-flex align-items-center gap-1 text-nowrap" @click="isModal3 = true">
                <img src="<?= URL ?>/imagenes/subir_archivo.png" style="height: 22px; width: 22px;" alt=""><span>Subir extracto</span>
            </button>
            <button v-if="txtSaldoExtractoArchivo !== ''" type="button" class="btn btn-white btn-primary-hover d-flex align-items-center gap-1 text-nowrap" title="Descargar Extracto" @click="descargarExtracto()">
                <img src="<?= URL ?>/imagenes/descargar_pdf.png" style="height: 22px; width: 22px;" alt=""><span>Descargar extracto</span>
            </button>
            <button type="button" class="btn btn-white btn-primary-hover d-flex align-items-center gap-1 text-nowrap" @click="abrirRegistro('G', '', txtFechaInicial)">
                <img src="<?= URL ?>/imagenes/notaf.png" style="height: 22px; width: 22px;" alt=""><span>Observaciones generales</span>
            </button>
            <div class="d-flex align-items-center gap-2" style="min-height: 40px;">
                <label for="labelCheckExport" class="m-0 text-nowrap">Exportar conciliados</label>
                <label for="labelCheckExport" class="form-switch">
                    <input type="checkbox" id="labelCheckExport" v-model="isExport">
                    <span></span>
                </label>
            </div>
            <button v-if="puedeCerrar" type="button" class="btn btn-primary text-nowrap" @click="cerrarConciliacion()">Cerrar conciliación</button>
        </div>
        <div v-if="objCierre" class="d-flex flex-wrap align-items-center justify-between gap-2" style="margin-top: 8px; padding: 6px 12px; border: 1px solid var(--color-secondary); border-radius: 8px; background: var(--color-green-cyan);">
            <span style="color: var(--color-success);">
                <strong>Conciliación cerrada</strong> por {{ objCierre.closed_by }} el {{ fechaFormato(objCierre.closed_at.substring(0, 10)) }}. No se puede modificar.
                <?php /* Only when the closure is of other dates that overlap the ones on screen, which is the one Reabrir opens. */ ?>
                <template v-if="objCierre.date_from !== txtFechaInicial || objCierre.date_to !== txtFechaFinal">
                    Periodo cerrado: {{ fechaFormato(objCierre.date_from) }} - {{ fechaFormato(objCierre.date_to) }}.
                </template>
            </span>
            <button type="button" class="btn btn-white btn-primary-hover text-nowrap" @click="reabrirConciliacion()">Reabrir conciliación</button>
        </div>
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 12px; margin: 8px 0 16px;">
            <div style="border: 1px solid var(--color-secondary); border-radius: 8px; overflow: hidden; background: var(--color-white);">
                <h3 style="margin: 0; padding: 6px 12px; font-size: 14px; font-weight: bold; color: var(--color-success); background: var(--color-green-cyan);">Libros</h3>
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; padding: 6px 12px; font-size: 14px;"><span style="color: var(--color-black-light);">Saldo inicial</span><span style="font-weight: bold; white-space: nowrap;">{{ formatNum(txtSaldoInicial) }}</span></div>
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; padding: 6px 12px; font-size: 14px; border-top: 1px solid var(--color-gray-light);"><span style="color: var(--color-black-light);">Saldo final</span><span style="font-weight: bold; white-space: nowrap;">{{ formatNum(txtSaldoFinal) }}</span></div>
            </div>
            <div style="border: 1px solid var(--color-secondary); border-radius: 8px; overflow: hidden; background: var(--color-white);">
                <h3 style="margin: 0; padding: 6px 12px; font-size: 14px; font-weight: bold; color: var(--color-success); background: var(--color-green-cyan);">No conciliados</h3>
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; padding: 6px 12px; font-size: 14px;"><span style="color: var(--color-black-light);">Débito</span><span style="font-weight: bold; white-space: nowrap;">{{ formatNum(txtDebitoNoConciliado) }}</span></div>
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; padding: 6px 12px; font-size: 14px; border-top: 1px solid var(--color-gray-light);"><span style="color: var(--color-black-light);">Crédito</span><span style="font-weight: bold; white-space: nowrap;">{{ formatNum(txtCreditoNoConciliado) }}</span></div>
            </div>
            <div style="border: 1px solid var(--color-secondary); border-radius: 8px; overflow: hidden; background: var(--color-white);">
                <h3 style="margin: 0; padding: 6px 12px; font-size: 14px; font-weight: bold; color: var(--color-success); background: var(--color-green-cyan);">Conciliados</h3>
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; padding: 6px 12px; font-size: 14px;"><span style="color: var(--color-black-light);">Débito</span><span style="font-weight: bold; white-space: nowrap;">{{ formatNum(txtDebitoConciliado) }}</span></div>
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; padding: 6px 12px; font-size: 14px; border-top: 1px solid var(--color-gray-light);"><span style="color: var(--color-black-light);">Crédito</span><span style="font-weight: bold; white-space: nowrap;">{{ formatNum(txtCreditoConciliado) }}</span></div>
            </div>
            <div style="border: 1px solid var(--color-secondary); border-radius: 8px; overflow: hidden; background: var(--color-white);">
                <h3 style="margin: 0; padding: 6px 12px; font-size: 14px; font-weight: bold; color: var(--color-success); background: var(--color-green-cyan);">Extracto</h3>
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; padding: 6px 12px; font-size: 14px;"><span style="color: var(--color-black-light);">Saldo calculado</span><span style="font-weight: bold; white-space: nowrap;">{{ formatNum(txtSaldoExtractoCalculo) }}</span></div>
                <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; padding: 6px 12px; font-size: 14px; border-top: 1px solid var(--color-gray-light);">
                    <span style="color: var(--color-black-light);">Diferencia</span>
                    <span style="font-weight: bold; white-space: nowrap;">
                        {{ formatNum(txtDiferencia) }}
                        <span class="badge ms-1" :class="isSinDiferencia ? 'badge-success' : 'badge-danger'">{{ isSinDiferencia ? 'Conciliado' : 'No conciliado' }}</span>
                    </span>
                </div>
            </div>
        </div>
    </div>
    <div class="filters-edge" :class="{ 'filters-edge-folded': isFiltrosOcultos }">
        <button type="button" class="filters-handle" @click="isFiltrosOcultos = !isFiltrosOcultos" :title="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-label="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-expanded="String(!isFiltrosOcultos)">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
        </button>
    </div>
    <h2 class="titulos m-0">Conciliar cuentas</h2>
    <div class="nav-tabs p-1">
        <div class="nav-item" :class="{ active: tab === 1 }" @click="tab = 1">Sin Conciliar</div>
        <div class="nav-item" :class="{ active: tab === 2 }" @click="tab = 2">Conciliados</div>
    </div>
    <?php /* One table, the last block of the page, so the layout stretches it to the space left (as on the other screens); the tab picks its rows. */ ?>
    <div class="table-responsive overflow-auto" style="height:45vh">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Id</th>
                    <th>Fecha</th>
                    <th>Nombre comprobante</th>
                    <th>Nro</th>
                    <th>C.C</th>
                    <th>Tercero</th>
                    <th>Detalle</th>
                    <th>Débito</th>
                    <th>Crédito</th>
                    <th>Fecha conciliación</th>
                    <th>Registro</th>
                    <th>
                        <div v-if="!objCierre" class="d-flex justify-center">
                            <label :for="'labelCheckAll' + tab" class="form-switch">
                                <input type="checkbox" :id="'labelCheckAll' + tab" v-model="isCheckAll[tab]" @change="changeAll(tab)">
                                <span></span>
                            </label>
                        </div>
                    </th>
                </tr>
            </thead>
            <tbody>
                <template v-for="(fila, index) in arrData" :key="index">
                    <tr v-if="fila.in_reconciled_tab === (tab === 2)">
                        <td>{{ fila.line_id }}</td>
                        <td class="text-nowrap">{{ fila.date_display }}</td>
                        <td>{{ fila.voucher_type_name }}</td>
                        <td v-if="fila.voucher_category !== ''" class="text-center cursor-pointer text-primary" title="Doble clic para ver el comprobante" @dblclick="abrirComprobante(fila)">{{ fila.voucher_number }}</td>
                        <td v-else class="text-center">{{ fila.voucher_number }}</td>
                        <td class="text-center">{{ fila.cost_center }}</td>
                        <td>{{ fila.third_party_name }}</td>
                        <td>{{ fila.concept }}</td>
                        <td class="text-right">{{ formatNum(fila.debit) }}</td>
                        <td class="text-right">{{ formatNum(fila.credit) }}</td>
                        <td class="text-center">{{ fila.reconciliation_date }}</td>
                        <td class="text-center">
                            <img src="<?= URL ?>/imagenes/notaf.png" class="cursor-pointer" style="height: 22px; width: 22px;" @click="abrirRegistro('D', fila.voucher_type, fila.date_display, fila.voucher_type_name, fila.voucher_number)" title="Notas">
                        </td>
                        <td>
                            <div class="d-flex justify-center" v-if="fila.can_toggle && !objCierre">
                                <label :for="'labelCheckName' + index" class="form-switch">
                                    <input type="checkbox" :id="'labelCheckName' + index" :checked="fila.is_checked" @change="changeStatus(index)">
                                    <span></span>
                                </label>
                            </div>
                        </td>
                    </tr>
                </template>
            </tbody>
            <tfoot>
                <tr>
                    <td class="fw-bold text-right bg-secondary" colspan="7">Total:</td>
                    <td class="text-right bg-secondary">{{ formatNum(tab === 1 ? txtDebitoNoConciliado : txtDebitoConciliado) }}</td>
                    <td class="text-right bg-secondary">{{ formatNum(tab === 1 ? txtCreditoNoConciliado : txtCreditoConciliado) }}</td>
                    <td class="bg-secondary"></td>
                    <td class="bg-secondary"></td>
                    <td class="bg-secondary"></td>
                </tr>
            </tfoot>
        </table>
    </div>
<?php footerAdmin($data); ?>
