<?php
/**
 * Parametrización > Tesorería > Cuentas Bancarias > Buscar. Datos y métodos:
 * assets/js/Tesoreria/listado_parametrizacion.js y
 * assets/js/Parametrizacion/Tesoreria/cuentas_bancarias.js.
 */
headerAdmin(['seccion' => 'Parametrización › Tesorería'] + $data);
$strNota = 'Son las cuentas de la entidad en los bancos, de donde salen los pagos y a donde entran los recaudos. Las que tienen error no se ofrecen en los documentos. Abra una con doble clic.';
$strBuscarEn = 'Número, cuenta contable, nombre o banco';
$strFiltrosPropios = __DIR__.'/_filtros.php';
$isEstadoAparte = true;
require dirname(__DIR__, 3).'/Tesoreria/_listado_filtros.php';
?>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Número</th>
                    <th>Banco</th>
                    <th>Cuenta contable</th>
                    <th style="width: 1%">Saldo contable</th>
                    <th style="width: 1%">Fuentes</th>
                    <th style="width: 24%">Parametrización</th>
                    <th style="width: 1%">Estado</th>
                    <th style="width: 1%">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrVisibles" :key="fila.code" :ref="'fila-' + fila.code" class="cursor-pointer" :class="{ 'fila-seleccionada': fila.code === strMarcado }" title="Doble clic para abrir la cuenta" @dblclick="abrirFila(fila.code)">
                    <td class="text-nowrap">{{ fila.number }}<div class="celda-secundaria">{{ fila.type }}</div></td>
                    <td>{{ fila.bank_name || 'No existe' }}<div class="celda-secundaria">{{ fila.bank }}</div></td>
                    <td>{{ fila.code }}<div class="celda-secundaria">{{ fila.name || 'No está en el plan de cuentas' }}</div></td>
                    <td class="text-right text-nowrap" :class="{ 'text-danger': fila.balance < 0 }">{{ pesos(fila.balance) }}</td>
                    <td class="text-center">{{ fila.sources || '—' }}</td>
<?php require dirname(__DIR__, 3).'/Tesoreria/_listado_anomalias.php'; ?>
                    <td class="text-center"><span :class="fila.active ? 'badge badge-success' : 'panel-formulario__etiqueta'">{{ fila.active ? 'Activa' : 'Inactiva' }}</span></td>
                    <td @dblclick.stop>
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-sm btn-primary" :aria-label="'Ver ' + fila.number" @click="abrirFila(fila.code)">Ver</button>
                            <template v-if="isEscritura">
                                <button type="button" class="btn btn-sm btn-white" :aria-label="'Editar ' + fila.number" @click="abrirEditar(fila.code)">Editar</button>
                                <button type="button" class="btn btn-sm" :class="fila.active ? 'btn-white' : 'btn-success'" :aria-label="(fila.active ? 'Desactivar ' : 'Activar ') + fila.number" :disabled="isLoading" @click="cambiarEstado(fila)">{{ fila.active ? 'Desactivar' : 'Activar' }}</button>
                            </template>
                        </div>
                    </td>
                </tr>
                <tr v-if="!arrVisibles.length">
                    <td colspan="8" class="text-center">{{ isBuscado ? 'No se encontraron cuentas.' : 'Buscando…' }}</td>
                </tr>
            </tbody>
            <tfoot v-if="arrVisibles.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="fw-bold bg-gray">
                    <td colspan="3" class="text-right">Total:</td>
                    <td class="text-right text-nowrap">{{ pesos(totalSaldos) }}</td>
                    <td colspan="4"></td>
                </tr>
            </tfoot>
        </table>
    </div>
<?php footerAdmin($data); ?>
