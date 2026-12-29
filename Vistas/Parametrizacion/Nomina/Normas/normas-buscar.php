<?php
/**
 * Normas de nómina > Buscar. Doble clic o el lápiz abren una norma
 * (assets/js/Parametrizacion/parametro_comun.js).
 */
headerAdmin(['seccion' => true] + $data);
?>
    <p class="nota-ayuda">Son las normas que muestra el botón Norma. Abra una con doble clic o con el lápiz; allí se corrige, se inactiva o se reactiva.</p>
    <div class="formulario-fila">
        <div class="form-control campo-lg">
            <label class="form-label" for="texto">Buscar</label>
            <input type="search" id="texto" placeholder="Ej. Decreto 1470 o ICBF" v-model.trim="objFiltros.texto" @keyup.enter="getBusqueda(1)">
        </div>
        <div class="form-control campo-md">
            <label class="form-label" for="concepto">Concepto</label>
            <select id="concepto" v-model="objFiltros.concepto" @change="getBusqueda(1)">
                <option value="">Todos</option>
                <option v-for="concepto in objOpciones.conceptos" :key="concepto.clave" :value="concepto.clave">{{ concepto.titulo }}</option>
            </select>
        </div>
        <div class="form-control campo-xs">
            <label class="form-label" for="vigencia">Vigencia</label>
            <input type="search" id="vigencia" inputmode="numeric" maxlength="4" v-model.trim="objFiltros.vigencia" @keyup.enter="getBusqueda(1)">
        </div>
        <div class="form-control campo-sm">
            <label class="form-label" for="estado">Estado</label>
            <select id="estado" v-model="objFiltros.estado" @change="getBusqueda(1)">
                <option value="">Todas</option>
                <option value="S">Activas</option>
                <option value="N">Inactivas</option>
            </select>
        </div>
        <div class="form-control campo-accion">
            <button type="button" class="btn btn-primary" :disabled="isLoading" @click="getBusqueda(1)">{{ isLoading ? 'Buscando…' : 'Buscar' }}</button>
        </div>
    </div>
    <h2 class="titulos m-0 mt-2">Normas <span class="panel-formulario__contador">{{ intTotal }}</span></h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Código</th>
                    <th>Concepto</th>
                    <th style="width: 1%">Vigencia</th>
                    <th>Norma</th>
                    <th>Qué dice</th>
                    <th style="width: 1%">Estado</th>
                    <th style="width: 1%">Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrFilas" :key="fila.id" class="cursor-pointer" title="Doble clic para abrir" @dblclick="abrir(fila.id)">
                    <td class="text-center">{{ fila.id }}</td>
                    <td>{{ fila.titulo }}</td>
                    <td class="text-center text-nowrap">{{ fila.vigencia ?? 'Siempre' }}</td>
                    <td>{{ fila.norma }}<div class="celda-secundaria">{{ fila.articulo }}</div></td>
                    <td>{{ fila.dice }}</td>
                    <td class="text-center"><span class="badge" :class="fila.estado === 'S' ? 'badge-success' : 'badge-danger'">{{ fila.estado === 'S' ? 'Activa' : 'Inactiva' }}</span></td>
                    <td @dblclick.stop>
                        <div class="d-flex justify-center gap-2">
                            <app-button btn="editar" title="Abrir la norma" :aria-label="'Abrir la norma ' + fila.id" @click="abrir(fila.id)"></app-button>
                        </div>
                    </td>
                </tr>
                <tr v-if="arrFilas.length === 0">
                    <td colspan="7" class="text-center">{{ isLoading || !isCargado ? 'Cargando…' : 'No hay normas con esos filtros.' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <div v-if="intPaginas > 1" class="list-pagination-container">
        <p>Página {{ intPagina }} de {{ intPaginas }}</p>
        <ul class="list-pagination">
            <li v-show="intPagina > 1" @click="getBusqueda(1)">&lt;&lt;</li>
            <li v-show="intPagina > 1" @click="getBusqueda(intPagina - 1)">&lt;</li>
            <li v-show="intPagina < intPaginas" @click="getBusqueda(intPagina + 1)">&gt;</li>
            <li v-show="intPagina < intPaginas" @click="getBusqueda(intPaginas)">&gt;&gt;</li>
        </ul>
    </div>
<?php footerAdmin($data); ?>
