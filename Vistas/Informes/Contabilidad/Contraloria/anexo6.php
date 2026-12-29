<?php
/**
 * Informes Contraloría > Anexo 6, balance de prueba. Datos y métodos:
 * assets/js/Informes/Contabilidad/contraloria_anexo6.js.
 */
headerAdmin(['seccion' => true] + $data);
?>
    <div v-show="isModalCuentas" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cuentas contables</h5>
                    <button type="button" @click="isModalCuentas = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="form-control">
                        <input type="search" aria-label="Buscar cuenta" placeholder="Código o nombre" v-model="strBuscarCuenta" @input="buscarCuentasAlEscribir()" @keyup.enter="buscarCuentas()">
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Código</th>
                                    <th>Nombre</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="cuenta in arrCuentas" :key="cuenta.code" class="cursor-pointer" :class="{ 'fw-bold bg-gray': cuenta.type !== 'Auxiliar' }" @dblclick="elegirCuenta(cuenta)">
                                    <td>{{ cuenta.code }}</td>
                                    <td>{{ cuenta.name }}</td>
                                </tr>
                                <tr v-if="!arrCuentas.length">
                                    <td colspan="2" class="text-center">No hay cuentas que coincidan.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <p class="nota-ayuda" :class="{ 'nota-ayuda--alerta': isDesactualizado }" role="status">{{ strAviso }}</p>
    <div v-show="!isFiltrosOcultos">
        <div class="formulario-fila">
            <div class="form-control campo-sm">
                <label class="form-label" for="vigencia">Vigencia<span class="text-danger">*</span></label>
                <select id="vigencia" v-model="objFiltros.vigencia">
                    <option value="">Seleccione</option>
                    <option v-for="vigencia in arrVigencias" :key="vigencia" :value="String(vigencia)">{{ vigencia }}</option>
                </select>
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="periodo">Periodo<span class="text-danger">*</span></label>
                <select id="periodo" v-model="objFiltros.periodo">
                    <option value="">Seleccione</option>
                    <option v-for="periodo in arrPeriodos" :key="periodo.id" :value="String(periodo.id)">{{ periodo.name }}</option>
                </select>
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="cuenta1">Cuenta inicial</label>
                <input type="text" id="cuenta1" class="colordobleclik" inputmode="numeric" placeholder="Doble clic o digite" title="Doble clic para buscar la cuenta" v-model="objFiltros.cuenta1" @input="objFiltros.cuenta1 = soloNumeros(objFiltros.cuenta1)" @dblclick="abrirCuentas('cuenta1')">
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="cuenta2">Cuenta final</label>
                <input type="text" id="cuenta2" class="colordobleclik" inputmode="numeric" placeholder="Doble clic o digite" title="Doble clic para buscar la cuenta" v-model="objFiltros.cuenta2" @input="objFiltros.cuenta2 = soloNumeros(objFiltros.cuenta2)" @dblclick="abrirCuentas('cuenta2')">
            </div>
            <div class="form-control campo-accion">
                <button type="button" class="btn btn-md btn-primary" :disabled="isLoading" @click="generar()">Generar</button>
            </div>
        </div>
    </div>
<?php require __DIR__.'/_plegar.php'; ?>
<?php
$filas = 'arrFilas';
$totales = 'objTotales';
$conAuxiliar = true;
$conCorriente = false;
$vacio = "objGenerado ? 'No hay cuentas con saldo o movimientos en el periodo.' : 'Genere el balance para ver las cuentas.'";
require __DIR__.'/_tabla_balance.php';
?>
<?php footerAdmin($data); ?>
