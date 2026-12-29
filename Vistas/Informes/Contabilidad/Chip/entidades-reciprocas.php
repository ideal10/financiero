<?php
/**
 * CHIP > Código único de entidades recíprocas. Datos y métodos:
 * assets/js/Informes/Contabilidad/chip_entidades_reciprocas.js.
 */
headerAdmin(['seccion' => true] + $data);
$aceptados = '.csv,.txt';
?>
    <p class="nota-ayuda">Los códigos que la CGN da a las entidades. El archivo CSV, separado por punto y coma, reemplaza toda la lista.</p>
    <div class="formulario-fila">
        <div class="form-control campo-lg">
            <label class="form-label" for="texto">Buscar</label>
            <input type="search" id="texto" placeholder="Código, NIT o nombre" v-model="strTexto">
        </div>
<?php require __DIR__.'/_archivo.php'; ?>
    </div>
<?php require __DIR__.'/_resultado.php'; ?>
    <div class="resumen-busqueda"><span aria-live="polite">{{ arrVisibles.length }} de {{ arrData.length }} entidades</span></div>
    <div class="table-responsive">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Entidad</th>
                    <th style="width: 1%">NIT</th>
                    <th style="width: 1%">CV</th>
                    <th>Nombre</th>
                    <th style="width: 1%">Depto.</th>
                    <th style="width: 1%">Municipio</th>
                    <th style="width: 1%">Consecutivo</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrVisibles" :key="fila.code + '-' + fila.nit">
                    <td class="text-nowrap">{{ fila.code }}</td>
                    <td class="text-nowrap">{{ fila.nit }}</td>
                    <td class="text-center">{{ fila.check }}</td>
                    <td>{{ fila.name }}</td>
                    <td class="text-center">{{ fila.department }}</td>
                    <td class="text-center">{{ fila.town }}</td>
                    <td class="text-center">{{ fila.number }}</td>
                </tr>
                <tr v-if="!arrVisibles.length">
                    <td colspan="7" class="text-center">{{ isCargado ? 'No se encontraron entidades.' : 'Buscando…' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
