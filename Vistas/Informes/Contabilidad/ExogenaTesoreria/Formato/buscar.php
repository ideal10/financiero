<?php
/**
 * Exógena Tesorería > formato 1001, 1009 o 2276 > Buscar. Datos y métodos:
 * assets/js/Informes/Contabilidad/exogena_tesoreria_formatos.js.
 *
 * @var array{formato: string, marcado: string, filtro: string} $data
 */
headerAdmin(['seccion' => true] + $data);
$html = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
?>
    <input type="hidden" id="formato" value="<?= $html($data['formato']) ?>">
    <input type="hidden" ref="strMarcado" value="<?= $html($data['marcado']) ?>">
    <input type="hidden" ref="strFiltro" value="<?= $html($data['filtro']) ?>">
    <p class="nota-ayuda">Los documentos guardados de este formato. Abra uno con doble clic.</p>
    <div class="formulario-fila">
        <div class="form-control campo-xl">
            <label class="form-label" for="texto">Buscar</label>
            <input type="search" id="texto" placeholder="Número o concepto" v-model="strTexto">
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
                    <th style="width: 1%">Número</th>
                    <th>Concepto</th>
                    <th style="width: 1%">Vigencia</th>
                    <th style="width: 1%">Fecha</th>
                    <th style="width: 1%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrVisibles" :key="fila.id" :ref="'fila-' + fila.id" class="cursor-pointer" :class="{ 'fila-seleccionada': String(fila.id) === strMarcado }" title="Doble clic para abrirlo" tabindex="0" @dblclick="abrirFila(fila.id)" @keydown.enter.self="abrirFila(fila.id)">
                    <td class="text-center text-nowrap">{{ fila.id }}</td>
                    <td>{{ fila.descripcion }}</td>
                    <td class="text-center text-nowrap">{{ fila.vigencia }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(fila.fecha) }}</td>
                    <td class="text-center"><span class="badge" :class="estadoClase(fila.estado)">{{ estadoNombre(fila.estado) }}</span></td>
                </tr>
                <tr v-if="!arrVisibles.length">
                    <td colspan="5" class="text-center">{{ isBuscado ? 'No se encontraron documentos.' : 'Buscando…' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
