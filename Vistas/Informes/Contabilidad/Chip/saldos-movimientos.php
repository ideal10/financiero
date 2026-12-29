<?php
/**
 * CHIP > CGN2005_001 Saldos y movimientos. Datos y métodos:
 * assets/js/Informes/Contabilidad/chip_saldos_movimientos.js.
 *
 * @var array{entidad: \Modules\Contabilidad\Chip\EntidadChip} $data
 */
headerAdmin(['seccion' => true] + $data);
ob_start();
?>
            <div class="form-control campo-accion">
                <label class="form-label" for="reglas"><input type="checkbox" id="reglas" v-model="isReglas"> Reglas CHIP (signos) en los archivos</label>
            </div>
<?php
$campos = ob_get_clean();
require __DIR__.'/_periodo.php';
?>
    <div class="resumen-busqueda">
        <span>Código de la entidad: <?= htmlspecialchars($data['entidad']->code, ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars($data['entidad']->name, ENT_QUOTES, 'UTF-8') ?></span>
    </div>
    <div class="d-flex align-items-center mb-2">
        <div class="segmentado" role="tablist" aria-label="Balance del periodo">
            <button type="button" role="tab" class="text-nowrap" :class="{ 'segmentado--activo': intPestana === 1 }" :aria-selected="String(intPestana === 1)" @click="intPestana = 1">Balance calculado</button>
            <button type="button" role="tab" class="text-nowrap" :class="{ 'segmentado--activo': intPestana === 2 }" :aria-selected="String(intPestana === 2)" @click="intPestana = 2">Clasificación guardada <strong>{{ objGenerado ? arrGuardadas.length : '…' }}</strong></button>
        </div>
        <template v-if="objGenerado && !isDesactualizado">
            <button v-if="puedeGuardar" type="button" class="btn btn-md btn-primary ml-2" :disabled="isLoading || !arrFilas.length" @click="guardar()">Clasificar y guardar</button>
            <button v-if="arrGuardadas.length" type="button" class="btn btn-md btn-white ml-2" @click="exportar('txt')">Exportar TXT</button>
        </template>
    </div>
    <div class="nav-tabs-content">
        <div class="nav-content" role="tabpanel" :class="{ active: intPestana === 1 }">
            <div class="table-responsive">
                <table class="table fw-normal">
                    <thead>
                        <tr class="text-center">
                            <th style="width: 1%">Código</th>
                            <th>Cuenta</th>
                            <th style="width: 1%">Saldo anterior</th>
                            <th style="width: 1%">Débito</th>
                            <th style="width: 1%">Crédito</th>
                            <th style="width: 1%">Saldo final</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="fila in arrFilas" :key="fila.account" :class="{ 'fw-bold': fila.account.length !== 6 }">
                            <td class="text-nowrap">{{ fila.account }}</td>
                            <td class="text-uppercase">{{ fila.name }}</td>
                            <td class="text-right text-nowrap">{{ dinero(fila.opening) }}</td>
                            <td class="text-right text-nowrap">{{ dinero(fila.debits) }}</td>
                            <td class="text-right text-nowrap">{{ dinero(fila.credits) }}</td>
                            <td class="text-right text-nowrap">{{ dinero(fila.closing) }}</td>
                        </tr>
                        <tr v-if="!arrFilas.length">
                            <td colspan="6" class="text-center">{{ strVacio }}</td>
                        </tr>
                    </tbody>
                    <tfoot v-if="arrFilas.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                        <tr class="fw-bold bg-gray">
                            <td colspan="2" class="p-1 text-right">Totales:</td>
                            <td class="p-1 text-right text-nowrap">{{ dinero(objTotales.opening) }}</td>
                            <td class="p-1 text-right text-nowrap">{{ dinero(objTotales.debits) }}</td>
                            <td class="p-1 text-right text-nowrap">{{ dinero(objTotales.credits) }}</td>
                            <td class="p-1 text-right text-nowrap">{{ dinero(objTotales.closing) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
        <div class="nav-content" role="tabpanel" :class="{ active: intPestana === 2 }">
            <div class="table-responsive">
                <table class="table fw-normal">
                    <thead>
                        <tr class="text-center">
                            <th style="width: 1%">Código</th>
                            <th>Cuenta</th>
                            <th style="width: 1%">Saldo inicial</th>
                            <th style="width: 1%">Débitos</th>
                            <th style="width: 1%">Créditos</th>
                            <th style="width: 1%">Saldo final</th>
                            <th style="width: 1%">Clasificación</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="fila in arrGuardadas" :key="fila.account" :class="{ 'fw-bold': fila.account.length !== 6 }">
                            <td class="text-nowrap">{{ fila.account }}</td>
                            <td class="text-uppercase">{{ fila.name }}</td>
                            <td class="text-right text-nowrap">{{ dinero(fila.opening) }}</td>
                            <td class="text-right text-nowrap">{{ dinero(fila.debits) }}</td>
                            <td class="text-right text-nowrap">{{ dinero(fila.credits) }}</td>
                            <td class="text-right text-nowrap">{{ dinero(fila.closing) }}</td>
                            <td class="text-nowrap">{{ fila.current === null ? '' : (fila.current ? 'Corriente' : 'No corriente') }}</td>
                        </tr>
                        <tr v-if="!arrGuardadas.length">
                            <td colspan="7" class="text-center">{{ objGenerado ? 'El periodo no se ha clasificado y guardado.' : strVacio }}</td>
                        </tr>
                    </tbody>
                    <tfoot v-if="arrGuardadas.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                        <tr class="fw-bold bg-gray">
                            <td colspan="2" class="p-1 text-right">Totales:</td>
                            <td class="p-1 text-right text-nowrap">{{ dinero(objTotalesGuardados.opening) }}</td>
                            <td class="p-1 text-right text-nowrap">{{ dinero(objTotalesGuardados.debits) }}</td>
                            <td class="p-1 text-right text-nowrap">{{ dinero(objTotalesGuardados.credits) }}</td>
                            <td class="p-1 text-right text-nowrap">{{ dinero(objTotalesGuardados.closing) }}</td>
                            <td class="p-1"></td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
<?php footerAdmin($data); ?>
