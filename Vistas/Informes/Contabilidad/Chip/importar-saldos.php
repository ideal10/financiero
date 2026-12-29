<?php
/**
 * CHIP > Importar saldos del trimestre anterior. Datos y métodos:
 * assets/js/Informes/Contabilidad/chip_importar_saldos.js.
 *
 * @var array{anio: int, trimestres: array<int, string>} $data
 */
headerAdmin(['seccion' => true] + $data);
$aceptados = '.xls,.xlsx,.ods,.csv';
?>
    <p class="nota-ayuda">Los saldos finales que se reportaron en un trimestre. El archivo de Excel reemplaza los de la vigencia y el trimestre seleccionados.</p>
    <div class="formulario-fila">
        <div class="form-control campo-sm">
            <label class="form-label" for="vigencia">Vigencia<span class="text-danger">*</span></label>
            <select id="vigencia" v-model="objFiltros.vigencia" @change="cambiarPeriodo()">
                <option value="">Seleccione</option>
<?php for ($anio = $data['anio']; $anio >= $data['anio'] - 3; $anio--) { ?>
                <option value="<?= $anio ?>"><?= $anio ?></option>
<?php } ?>
            </select>
        </div>
        <div class="form-control campo-md">
            <label class="form-label" for="trimestre">Trimestre<span class="text-danger">*</span></label>
            <select id="trimestre" v-model="objFiltros.trimestre" @change="cambiarPeriodo()">
                <option value="">Seleccione</option>
<?php foreach ($data['trimestres'] as $numero => $nombre) { ?>
                <option value="<?= $numero ?>"><?= $nombre ?></option>
<?php } ?>
            </select>
        </div>
<?php require __DIR__.'/_archivo.php'; ?>
    </div>
<?php require __DIR__.'/_resultado.php'; ?>
    <div class="resumen-busqueda"><span aria-live="polite">{{ isPeriodo ? arrData.length + ' filas' : 'Sin periodo' }}</span></div>
    <div class="table-responsive">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Código</th>
                    <th>Nombre de la cuenta</th>
                    <th style="width: 1%">Saldo final</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(fila, i) in arrData" :key="i">
                    <td class="text-nowrap">{{ fila.code }}</td>
                    <td>{{ fila.name }}</td>
                    <td class="text-right text-nowrap">{{ fila.balance }}</td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="3" class="text-center">{{ strVacio }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
