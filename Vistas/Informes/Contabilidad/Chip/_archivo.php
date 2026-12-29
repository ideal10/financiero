<?php
/**
 * El archivo que reemplaza la lista, con su botón y el protocolo: va en la fila
 * de filtros de las tres cargas. Datos y métodos:
 * assets/js/Informes/Contabilidad/chip_comun.js.
 *
 * @var array{puede_cargar: bool, protocolo: string} $data
 * @var string $aceptados extensiones del archivo
 */
?>
<?php if ($data['puede_cargar']) { ?>
        <div class="form-control campo-lg">
            <label class="form-label" for="archivo">Archivo<span class="text-danger">*</span></label>
            <input type="file" id="archivo" ref="archivo" accept="<?= $aceptados ?>" @change="elegirArchivo($event)">
        </div>
        <div class="form-control campo-accion">
            <button type="button" class="btn btn-md btn-primary" :disabled="isLoading || !objArchivo" @click="cargar()">Cargar archivo</button>
        </div>
<?php } ?>
        <div class="form-control campo-accion">
            <a class="btn btn-md btn-white" href="<?= htmlspecialchars($data['protocolo'], ENT_QUOTES, 'UTF-8') ?>" download>Descargar protocolo</a>
        </div>
