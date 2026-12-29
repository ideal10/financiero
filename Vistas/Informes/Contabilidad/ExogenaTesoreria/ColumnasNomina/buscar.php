<?php
/**
 * Exógena Tesorería > Columnas 2276 > Buscar. Datos y métodos:
 * assets/js/Informes/Contabilidad/exogena_tesoreria_columnas.js.
 *
 * @var array{marcado: string, filtro: string} $data
 */
headerAdmin(['seccion' => true] + $data);
?>
    <input type="hidden" ref="strMarcado" value="<?= htmlspecialchars($data['marcado'], ENT_QUOTES, 'UTF-8') ?>">
    <input type="hidden" ref="strFiltro" value="<?= htmlspecialchars($data['filtro'], ENT_QUOTES, 'UTF-8') ?>">
    <p class="nota-ayuda">Cada columna es un código interno que reúne variables de pago de nómina para el formato 2276. Abra una con doble clic.</p>
    <div class="formulario-fila">
        <div class="form-control campo-lg">
            <label class="form-label" for="texto">Buscar</label>
            <input type="search" id="texto" placeholder="Código o nombre" v-model="strTexto">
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
                    <th style="width: 1%">Id</th>
                    <th style="width: 1%">Código</th>
                    <th>Nombre</th>
                    <th style="width: 1%">Estado</th>
                    <th v-if="isEscritura" style="width: 1%">Activar</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrVisibles" :key="fila.id" :ref="'fila-' + fila.id" class="cursor-pointer" :class="{ 'fila-seleccionada': String(fila.id) === strMarcado }" title="Doble clic para abrirla" tabindex="0" @dblclick="abrirFila(fila.id)" @keydown.enter.self="abrirFila(fila.id)">
                    <td class="text-center text-nowrap">{{ fila.id }}</td>
                    <td class="text-center text-nowrap">{{ fila.code }}</td>
                    <td>{{ fila.name }}</td>
<?php require dirname(__DIR__, 2).'/Exogena/_fila_estado.php'; ?>
                </tr>
                <tr v-if="!arrVisibles.length">
                    <td :colspan="isEscritura ? 5 : 4" class="text-center">{{ isBuscado ? 'No se encontraron columnas.' : 'Buscando…' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
