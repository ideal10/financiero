<?php
/**
 * Buscar de los parámetros de MIPG (ParametroMipgController): el filtro, la
 * lista completa y el interruptor del estado. Las columnas las da cada
 * controlador ($data['columnas'], título => campo). Datos y métodos:
 * assets/js/Parametrizacion/Mipg/parametro.js.
 */
headerAdmin($data);
?>
    <div class="formulario-fila">
        <div class="form-control campo-xl">
            <label class="form-label" for="parametro-buscar">Buscar</label>
            <input id="parametro-buscar" type="search" v-model="strBuscar" placeholder="Código o nombre">
        </div>
    </div>

    <h2 class="titulos m-0 mt-2">Resultados: {{ arrFiltrados.length }}</h2>
    <p class="nota-ayuda">Abra un registro con doble clic.</p>
    <div class="table-responsive tabla-resultados">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%;">Código</th>
<?php foreach (array_keys($data['columnas']) as $titulo) { ?>
                    <th><?= $titulo ?></th>
<?php } ?>
                    <th style="width: 1%;">Estado</th>
<?php if ($data['editable']) { ?>
                    <th style="width: 1%;">Activar</th>
<?php } ?>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrFiltrados" :key="fila.code" :ref="fila.code === strMarcado ? 'filaMarcada' : undefined" class="cursor-pointer" :class="{ 'fila-seleccionada': fila.code === strMarcado }"
                    title="Doble clic para abrirlo" @dblclick="abrir(fila.code)">
                    <td class="text-center">{{ fila.code }}</td>
<?php foreach ($data['columnas'] as $campo) { ?>
                    <td>{{ fila.<?= $campo ?> }}</td>
<?php } ?>
                    <td class="text-center"><span class="badge" :class="fila.active ? 'badge-success' : 'badge-danger'">{{ fila.active ? 'Activo' : 'Inactivo' }}</span></td>
<?php if ($data['editable']) { ?>
                    <td @dblclick.stop>
                        <div class="d-flex justify-center">
                            <label class="form-switch" :title="fila.active ? 'Desactivar' : 'Activar'">
                                <input type="checkbox" :checked="fila.active" :aria-label="'Estado de ' + fila.code" @click.prevent="cambiarEstado(fila)">
                                <span></span>
                            </label>
                        </div>
                    </td>
<?php } ?>
                </tr>
                <tr v-if="!arrFiltrados.length">
                    <td colspan="<?= count($data['columnas']) + ($data['editable'] ? 3 : 2) ?>" class="text-center">{{ isLoading ? 'Cargando…' : 'No hay resultados de su búsqueda.' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
