<?php
/**
 * Lo que va sobre la tabla de Buscar en Recaudo Impuestos, Venta de bienes y
 * servicios y Retenciones Pagos: el texto, cuántos hay en cada situación y
 * qué anomalías tienen; las dos últimas filtran con un clic. Datos y métodos:
 * assets/js/Tesoreria/listado_parametrizacion.js.
 *
 * @var array{marcado: string, filtro: string} $data
 * @var string $strNota
 * @var string|null $strBuscarEn  en qué busca el texto; si no, código o nombre
 * @var string|null $strFiltrosPropios  el archivo con los filtros propios de la pantalla (objPropios)
 */
?>
    <input type="hidden" ref="strMarcado" value="<?= htmlspecialchars($data['marcado'], ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" ref="strFiltro" value="<?= htmlspecialchars($data['filtro'], ENT_QUOTES, 'UTF-8') ?>">
    <p class="nota-ayuda"><?= htmlspecialchars($strNota, ENT_QUOTES, 'UTF-8') ?></p>
    <div class="formulario-fila">
        <div class="form-control campo-md">
            <label class="form-label" for="texto">Buscar</label>
            <input type="search" id="texto" placeholder="<?= htmlspecialchars($strBuscarEn ?? 'Código o nombre', ENT_QUOTES, 'UTF-8') ?>" v-model="strTexto">
        </div>
<?php if (isset($strFiltrosPropios)) {
    require $strFiltrosPropios;
} ?>
        <div class="form-control campo-xl">
            <span class="form-label">Parametrización</span>
            <div class="segmentado" role="group" aria-label="Filtrar por situación de la parametrización">
                <button v-for="situacion in arrSituaciones" :key="situacion.codigo" type="button" :class="{ 'segmentado--activo': strSituacion === situacion.codigo, 'text-danger': situacion.codigo === 'error' && situacion.cantidad > 0 && strSituacion !== 'error' }" :aria-pressed="String(strSituacion === situacion.codigo)" @click="elegirSituacion(situacion.codigo)">{{ situacion.nombre }} <strong>{{ isBuscado ? situacion.cantidad : '…' }}</strong></button>
            </div>
        </div>
    </div>
    <div v-if="arrAnomalias.length" class="opciones-tarjeta opciones-tarjeta--compacta mt-2" role="group" aria-label="Filtrar por anomalía">
        <button v-for="anomalia in arrAnomalias" :key="anomalia.tipo" type="button" class="opciones-tarjeta__opcion" :class="{ 'opciones-tarjeta__opcion--activa': strAnomalia === anomalia.tipo }" :aria-pressed="String(strAnomalia === anomalia.tipo)" :title="strAnomalia === anomalia.tipo ? 'Quitar este filtro' : 'Ver solo estos'" @click="elegirAnomalia(anomalia.tipo)">
            <span><span class="badge" :class="anomalia.isError ? 'badge-danger' : 'badge-warning'">{{ anomalia.cantidad }}</span> {{ anomalia.tipo }}</span>
        </button>
    </div>
    <div class="resumen-busqueda">
        <span aria-live="polite">{{ isBuscado ? arrVisibles.length + ' de ' + arrData.length : 'Buscando…' }}</span>
        <button v-if="hayFiltros" type="button" class="btn btn-sm btn-secondary" @click="limpiarFiltros()">Quitar filtros</button>
    </div>
