<?php
/**
 * La vigencia y el periodo de los informes CHIP, con su aviso y los campos
 * propios de cada uno. Datos y métodos:
 * assets/js/Informes/Contabilidad/chip_reporte.js.
 *
 * @var array{vigencia: int, vigencias: list<int>, periodos: list<array{id: int, code: string, name: string}>} $data
 * @var string $botonGenerar texto del botón
 * @var string $campos HTML de los demás campos de la fila
 */
$escapar = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
?>
    <input type="hidden" ref="vigenciaActual" value="<?= (int) $data['vigencia'] ?>">
    <p class="nota-ayuda" :class="{ 'nota-ayuda--alerta': isDesactualizado }" role="status">{{ strAviso }}</p>
    <div v-show="!isFiltrosOcultos">
        <div class="formulario-fila">
            <div class="form-control campo-sm">
                <label class="form-label" for="vigencia">Vigencia<span class="text-danger">*</span></label>
                <select id="vigencia" v-model="objFiltros.vigencia">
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
<?= $campos ?? '' ?>
            <div class="form-control campo-accion">
                <button type="button" class="btn btn-md btn-primary" :disabled="isLoading" @click="generar()"><?= $botonGenerar ?? 'Generar' ?></button>
            </div>
        </div>
    </div>
    <div class="filters-edge" :class="{ 'filters-edge-folded': isFiltrosOcultos }">
        <button type="button" class="filters-handle" @click="isFiltrosOcultos = !isFiltrosOcultos" :title="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-label="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-expanded="String(!isFiltrosOcultos)">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
        </button>
    </div>
