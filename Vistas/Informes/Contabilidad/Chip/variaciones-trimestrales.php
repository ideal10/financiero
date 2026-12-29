<?php
/**
 * CHIP > CGN2016_01 Variaciones trimestrales significativas. Datos y métodos:
 * assets/js/Informes/Contabilidad/chip_variaciones_trimestrales.js.
 */
headerAdmin(['seccion' => true] + $data);
require __DIR__.'/_periodo.php';
?>
    <div v-show="isModalNota" class="modal">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nota de la cuenta {{ objNota.cuenta }}</h5>
                    <button type="button" @click="isModalNota = false" class="btn btn-close" aria-label="Cerrar"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <label class="form-label" for="nota">{{ objNota.nombre }} · Variación {{ miles(objNota.saldo) }}</label>
                        <textarea id="nota" rows="8" maxlength="900" v-model="objNota.texto" :readonly="!puedeGuardar"></textarea>
                        <p class="celda-secundaria">{{ objNota.texto.length }} de 900 caracteres.</p>
                    </div>
                    <div v-if="puedeGuardar" class="d-flex">
                        <button type="button" class="btn btn-md btn-primary" :disabled="isLoading" @click="guardarNota()">Guardar nota</button>
                        <button v-if="tieneNota(objNota.cuenta)" type="button" class="btn btn-md btn-danger ml-2" :disabled="isLoading" @click="borrarNota()">Borrar nota</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div v-if="objGenerado" class="resumen-busqueda">
        <span aria-live="polite">{{ arrFilas.length }} cuentas · {{ intSignificativas }} con variación de más del 15 % · {{ arrNotas.length }} con nota</span>
        <button type="button" class="btn btn-md btn-white ml-2" @click="exportar('txt')">Exportar TXT</button>
    </div>
    <div class="table-responsive">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Código</th>
                    <th>Cuenta</th>
                    <th style="width: 1%">Saldo final vigencia anterior</th>
                    <th style="width: 1%">Saldo final vigencia actual</th>
                    <th style="width: 1%">Variación relativa</th>
                    <th style="width: 1%">Variación porcentual</th>
                    <th style="width: 1%">Nota</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrFilas" :key="fila.account" :class="{ 'fw-bold': !fila.isDetail, 'bg-yellow': fila.isSignificant }">
                    <td class="text-nowrap">{{ fila.account }}</td>
                    <td class="text-uppercase">{{ fila.name }}</td>
                    <td class="text-right text-nowrap">{{ dinero(fila.previous) }}</td>
                    <td class="text-right text-nowrap">{{ dinero(fila.current) }}</td>
                    <td class="text-right text-nowrap">{{ miles(fila.variation) }}</td>
                    <td class="text-right text-nowrap">{{ porcentaje(fila.percentage) }}</td>
                    <td class="text-center">
                        <button v-if="fila.isDetail" type="button" class="btn btn-sm" :class="tieneNota(fila.account) ? 'btn-primary' : 'btn-white'" :aria-label="'Nota de la cuenta ' + fila.account" @click="abrirNota(fila)">{{ tieneNota(fila.account) ? 'Ver nota' : 'Anotar' }}</button>
                    </td>
                </tr>
                <tr v-if="!arrFilas.length">
                    <td colspan="7" class="text-center">{{ strVacio }}</td>
                </tr>
            </tbody>
            <tfoot v-if="arrFilas.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="fw-bold bg-gray">
                    <td colspan="2" class="p-1 text-right">Totales:</td>
                    <td class="p-1 text-right text-nowrap">{{ dinero(objTotales.previous) }}</td>
                    <td class="p-1 text-right text-nowrap">{{ dinero(objTotales.current) }}</td>
                    <td colspan="3" class="p-1"></td>
                </tr>
            </tfoot>
        </table>
    </div>
<?php footerAdmin($data); ?>
