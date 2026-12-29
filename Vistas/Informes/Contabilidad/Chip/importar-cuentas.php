<?php
/**
 * CHIP > Importar cuentas CGN. Datos y métodos:
 * assets/js/Informes/Contabilidad/chip_importar_cuentas.js.
 */
headerAdmin(['seccion' => true] + $data);
$aceptados = '.csv,.txt';
?>
    <p class="nota-ayuda">El catálogo de cuentas de la CGN. El archivo CSV lleva el código (hasta seis dígitos) y el nombre, y reemplaza todo el catálogo.</p>
    <div class="formulario-fila">
        <div class="form-control campo-lg">
            <label class="form-label" for="texto">Buscar</label>
            <input type="search" id="texto" placeholder="Código o nombre" v-model="strTexto">
        </div>
<?php require __DIR__.'/_archivo.php'; ?>
    </div>
<?php require __DIR__.'/_resultado.php'; ?>
    <div class="resumen-busqueda"><span aria-live="polite">{{ arrVisibles.length }} de {{ arrData.length }} cuentas</span></div>
    <div class="table-responsive">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Código</th>
                    <th>Nombre de la cuenta</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrVisibles" :key="fila.code">
                    <td class="text-nowrap">{{ fila.code }}</td>
                    <td>{{ fila.name }}</td>
                </tr>
                <tr v-if="!arrVisibles.length">
                    <td colspan="2" class="text-center">{{ isCargado ? 'No se encontraron cuentas.' : 'Buscando…' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
