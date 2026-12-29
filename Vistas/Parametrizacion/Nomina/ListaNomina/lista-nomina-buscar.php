<?php
/**
 * Horas mensuales y Periodos > Buscar. Doble clic o el lápiz abren uno
 * (assets/js/Parametrizacion/parametro_comun.js).
 *
 * @var array{lista: Modules\GestionHumana\ListaNomina\ListaNomina, titulo_pagina: string, ayuda_buscar: string} $data
 */
$lista = $data['lista'];
headerAdmin(['seccion' => true] + $data);
?>
    <p class="nota-ayuda"><?= $data['ayuda_buscar'] ?></p>
    <div class="formulario-fila">
        <div class="form-control campo-lg">
            <label class="form-label" for="texto">Buscar</label>
            <input type="search" id="texto" placeholder="<?= $lista->tieneNombre() ? 'Nombre o días' : 'Horas' ?>" v-model.trim="objFiltros.texto" @keyup.enter="getBusqueda(1)">
        </div>
        <div class="form-control campo-sm">
            <label class="form-label" for="filtroEstado">Estado</label>
            <select id="filtroEstado" v-model="objFiltros.estado" @change="getBusqueda(1)">
                <option value="">Todos</option>
                <option value="S">Activos</option>
                <option value="N">Inactivos</option>
            </select>
        </div>
        <div class="form-control campo-accion">
            <button type="button" class="btn btn-primary" :disabled="isLoading" @click="getBusqueda(1)">{{ isLoading ? 'Buscando…' : 'Buscar' }}</button>
        </div>
    </div>
    <h2 class="titulos m-0 mt-2"><?= $data['titulo_pagina'] ?> <span class="panel-formulario__contador">{{ intTotal }}</span></h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Código</th>
<?php if ($lista->tieneNombre()) { ?>
                    <th>Nombre</th>
<?php } ?>
                    <th><?= $lista->etiqueta() ?></th>
                    <th style="width: 1%">Estado</th>
                    <th style="width: 1%">Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrFilas" :key="fila.id" class="cursor-pointer" title="Doble clic para abrir" @dblclick="abrir(fila.id)">
                    <td class="text-center">{{ fila.id }}</td>
<?php if ($lista->tieneNombre()) { ?>
                    <td>{{ fila.nombre }}</td>
<?php } ?>
                    <td class="text-center">{{ fila.numero }}</td>
                    <td class="text-center"><span class="badge" :class="fila.estado === 'S' ? 'badge-success' : 'badge-danger'">{{ fila.estado === 'S' ? 'Activo' : 'Inactivo' }}</span></td>
                    <td @dblclick.stop>
                        <div class="d-flex justify-center gap-2">
                            <app-button btn="editar" title="Abrir" :aria-label="'Abrir el código ' + fila.id" @click="abrir(fila.id)"></app-button>
                        </div>
                    </td>
                </tr>
                <tr v-if="arrFilas.length === 0">
                    <td colspan="<?= $lista->tieneNombre() ? 5 : 4 ?>" class="text-center">{{ isLoading || !isCargado ? 'Cargando…' : 'No hay registros con esos filtros.' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
