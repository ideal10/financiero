<?php
/**
 * Informes Contraloría > F03 AGR, cuentas bancarias. Datos y métodos:
 * assets/js/Informes/Contabilidad/contraloria_f03.js.
 */
headerAdmin(['seccion' => true] + $data);
?>
    <p class="nota-ayuda" :class="{ 'nota-ayuda--alerta': isDesactualizado }" role="status">{{ strAviso }}</p>
    <div v-show="!isFiltrosOcultos">
        <div class="formulario-fila">
            <div class="form-control campo-md">
                <label class="form-label" for="fecha">Fecha inicial<span class="text-danger">*</span></label>
                <input type="date" id="fecha" v-model="objFiltros.fecha">
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="fecha2">Fecha final<span class="text-danger">*</span></label>
                <input type="date" id="fecha2" v-model="objFiltros.fecha2">
            </div>
            <div class="form-control campo-accion">
                <button type="button" class="btn btn-md btn-primary" :disabled="isLoading" @click="generar()">Generar</button>
            </div>
        </div>
    </div>
<?php require __DIR__.'/_plegar.php'; ?>
    <div class="table-responsive">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Banco o entidad financiera</th>
                    <th style="width: 1%">Código contable</th>
                    <th style="width: 1%">Cuenta No.</th>
                    <th>Destinación de la cuenta</th>
                    <th style="width: 12%">Ingresos</th>
                    <th style="width: 12%">Saldo libro contabilidad</th>
                    <th style="width: 12%">Saldo extracto bancario</th>
                    <th style="width: 12%">Saldo libro Tesorería</th>
                </tr>
            </thead>
            <tbody>
                <tr v-if="!arrFilas.length">
                    <td colspan="8" class="text-center">{{ objGenerado ? 'No hay cuentas bancarias activas.' : 'Genere el informe para ver las cuentas.' }}</td>
                </tr>
                <tr v-for="(fila, i) in arrFilas" :key="i">
                    <td>{{ fila[0] }}</td>
                    <td class="text-nowrap">{{ fila[1] }}</td>
                    <td class="text-nowrap">{{ fila[2] }}</td>
                    <td>{{ fila[3] }}</td>
                    <td v-for="j in 4" :key="j" class="text-right text-nowrap">{{ dinero(fila[j + 3]) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
