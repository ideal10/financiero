<?php
/**
 * Información Exógena > Formatos, Conceptos o Columnas calculadas > Buscar.
 * Datos y métodos: assets/js/Tesoreria/listado_parametrizacion.js y
 * assets/js/Informes/Contabilidad/exogena_catalogos.js.
 *
 * @var array{catalogo: string, marcado: string, filtro: string} $data
 */
headerAdmin(['seccion' => true] + $data);
$esColumna = $data['catalogo'] === 'columnas';
$columnas = $data['catalogo'] === 'conceptos' ? 5 : 4;
$nota = [
    'formatos' => 'Los formatos de la DIAN que reporta la entidad. Uno inactivo no se ofrece al configurar.',
    'conceptos' => 'Los conceptos de cada formato. Después de crearlos, escoja sus cuentas en Configurar conceptos.',
    'columnas' => 'Las columnas que suman cuentas contables. Las 13 fijas, con los datos del tercero, solo se cambian con la carga de información base.',
][$data['catalogo']];
?>
    <input type="hidden" id="catalogo" value="<?= $data['catalogo'] ?>">
    <input type="hidden" ref="strMarcado" value="<?= htmlspecialchars($data['marcado'], ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" ref="strFiltro" value="<?= htmlspecialchars($data['filtro'], ENT_QUOTES, 'UTF-8') ?>">
    <p class="nota-ayuda"><?= $nota ?> Abra uno con doble clic.</p>
    <div class="formulario-fila">
        <div class="form-control campo-lg">
            <label class="form-label" for="texto">Buscar</label>
            <input type="search" id="texto" placeholder="<?= $esColumna ? 'Nombre' : 'Código o nombre' ?>" v-model="strTexto">
        </div>
        <div class="form-control campo-lg">
            <span class="form-label">Estado</span>
            <div class="segmentado" role="group" aria-label="Filtrar por estado">
                <button v-for="estado in arrEstados" :key="estado.codigo" type="button" :class="{ 'segmentado--activo': strSituacion === estado.codigo }" :aria-pressed="String(strSituacion === estado.codigo)" @click="elegirSituacion(estado.codigo)">{{ estado.nombre }} <strong>{{ isBuscado ? estado.cantidad : '…' }}</strong></button>
            </div>
        </div>
    </div>
    <div class="resumen-busqueda">
        <span aria-live="polite">{{ isBuscado ? arrVisibles.length + ' de ' + arrData.length : 'Buscando…' }}</span>
        <button v-if="hayFiltros" type="button" class="btn btn-sm btn-secondary" @click="limpiarFiltros()">Quitar filtros</button>
    </div>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%"><?= $esColumna ? 'Id' : 'Formato' ?></th>
<?php if ($data['catalogo'] === 'conceptos') { ?>
                    <th style="width: 1%">Concepto</th>
<?php } ?>
                    <th>Nombre</th>
                    <th style="width: 1%">Uso</th>
                    <th style="width: 1%">Estado</th>
                    <th v-if="isEscritura" style="width: 1%">Activar</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrVisibles" :key="fila.id" :ref="'fila-' + fila.id" class="cursor-pointer" :class="{ 'fila-seleccionada': String(fila.id) === strMarcado }" title="Doble clic para abrirlo" tabindex="0" @dblclick="abrirFila(fila.id)" @keydown.enter.self="abrirFila(fila.id)">
                    <td class="text-center text-nowrap">{{ <?= $esColumna ? 'fila.id' : 'fila.format' ?> }}</td>
<?php if ($data['catalogo'] === 'conceptos') { ?>
                    <td class="text-center text-nowrap">{{ fila.concept }}</td>
<?php } ?>
                    <td>{{ fila.name }}</td>
                    <td class="text-center text-nowrap celda-secundaria">{{ fila.used ? 'En uso' : 'Sin usar' }}</td>
<?php require dirname(__DIR__).'/_fila_estado.php'; ?>
                </tr>
                <tr v-if="!arrVisibles.length">
                    <td :colspan="isEscritura ? <?= $columnas + 1 ?> : <?= $columnas ?>" class="text-center">{{ isBuscado ? 'No se encontraron registros.' : 'Buscando…' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
