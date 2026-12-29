<?php
/**
 * CHIP > Validar cuentas CGN. Datos y métodos:
 * assets/js/Informes/Contabilidad/chip_validar_cuentas.js.
 *
 * @var array{entidad: array{nit: string, name: string, code: string}, vigencias: list<int>, periodos: list<array{id: int, code: string, name: string}>} $data
 */
headerAdmin(['seccion' => true] + $data);
$escapar = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
?>
    <p class="nota-ayuda">El balance de prueba del periodo a seis dígitos, y las cuentas que no están en el catálogo de la CGN.</p>
    <div class="formulario-fila">
        <div class="form-control campo-sm">
            <label class="form-label" for="vigencia">Vigencia<span class="text-danger">*</span></label>
            <select id="vigencia" v-model="objFiltros.vigencia">
                <option value="">Seleccione</option>
<?php foreach ($data['vigencias'] as $anio) { ?>
                <option value="<?= $anio ?>"><?= $anio ?></option>
<?php } ?>
            </select>
        </div>
        <div class="form-control campo-md">
            <label class="form-label" for="periodo">Periodo<span class="text-danger">*</span></label>
            <select id="periodo" v-model="objFiltros.periodo">
                <option value="">Seleccione</option>
<?php foreach ($data['periodos'] as $periodo) { ?>
                <option value="<?= $periodo['id'] ?>"><?= $escapar($periodo['name']) ?></option>
<?php } ?>
            </select>
        </div>
        <div class="form-control campo-accion">
            <button type="button" class="btn btn-md btn-primary" :disabled="isLoading" @click="validar()">Validar CGN</button>
        </div>
    </div>
    <div class="resumen-busqueda">
        <span>Código de la entidad: <?= $escapar($data['entidad']['code']) ?> · NIT: <?= $escapar($data['entidad']['nit']) ?> · <?= $escapar($data['entidad']['name']) ?></span>
    </div>
    <div class="segmentado mb-2" role="tablist" aria-label="Resultado de la validación">
        <button type="button" role="tab" class="text-nowrap" :class="{ 'segmentado--activo': intPestana === 1 }" :aria-selected="String(intPestana === 1)" @click="intPestana = 1">Balance de prueba</button>
        <button type="button" role="tab" class="text-nowrap" :class="{ 'segmentado--activo': intPestana === 2 }" :aria-selected="String(intPestana === 2)" @click="intPestana = 2">Cuentas inexistentes en la CGN <strong>{{ isGenerado ? arrFaltantes.length : '…' }}</strong></button>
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
                        <tr v-for="fila in arrFilas" :key="fila.account" :class="{ 'fw-bold': !fila.detail }">
                            <td class="text-nowrap">{{ fila.account }}</td>
                            <td class="text-uppercase">{{ fila.name }}</td>
                            <td class="text-right text-nowrap">{{ dinero(fila.opening) }}</td>
                            <td class="text-right text-nowrap">{{ dinero(fila.debit) }}</td>
                            <td class="text-right text-nowrap">{{ dinero(fila.credit) }}</td>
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
                            <td class="p-1 text-right text-nowrap">{{ dinero(objTotales.debit) }}</td>
                            <td class="p-1 text-right text-nowrap">{{ dinero(objTotales.credit) }}</td>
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
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="fila in arrFaltantes" :key="fila.account">
                            <td class="text-nowrap">{{ fila.account }}</td>
                            <td class="text-uppercase">{{ fila.name }}</td>
                        </tr>
                        <tr v-if="!arrFaltantes.length">
                            <td colspan="2" class="text-center">{{ isGenerado ? 'Todas las cuentas están en el catálogo de la CGN.' : strVacio }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php footerAdmin($data); ?>
