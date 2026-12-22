<?php
/**
 * Plan anual de adquisiciones > Buscar: los PAA activos o anulados de una
 * vigencia, con sus totales. Datos y métodos:
 * assets/js/Almacen/Movimientos/plan_adquisiciones.js.
 */
headerAdmin($data);
?>
    <div class="formulario-fila">
        <div class="form-control campo-sm">
            <label class="form-label" for="paa-vigencia">Vigencia</label>
            <select id="paa-vigencia" v-model="objBuscar.vigencia" @change="getBusqueda(1)">
                <option v-for="vigencia in arrVigencias" :key="vigencia" :value="vigencia">{{ vigencia }}</option>
            </select>
        </div>
        <div class="form-control campo-lg">
            <label class="form-label" for="paa-texto">Código o descripción</label>
            <input id="paa-texto" type="search" v-model="objBuscar.texto" @keyup.enter="getBusqueda(1)">
        </div>
        <div class="form-control campo-lg">
            <label class="form-label" for="paa-modalidad">Modalidad</label>
            <select id="paa-modalidad" v-model="objBuscar.modalidad" @change="getBusqueda(1)">
                <option value="">Todas</option>
                <option v-for="modalidad in arrModalidades" :key="modalidad.code" :value="modalidad.code">{{ modalidad.label }}</option>
            </select>
        </div>
        <div class="form-control campo-lg">
            <label class="form-label" for="paa-fuente">Fuente</label>
            <select id="paa-fuente" v-model="objBuscar.fuente" @change="getBusqueda(1)">
                <option value="">Todas</option>
                <option v-for="fuente in arrFuentes" :key="fuente.code" :value="fuente.code">{{ fuente.label }}</option>
            </select>
        </div>
        <div class="form-control campo-lg">
            <label class="form-label" for="paa-responsable">Responsable</label>
            <input id="paa-responsable" type="search" v-model="objBuscar.responsable" placeholder="Nombre o cargo" @keyup.enter="getBusqueda(1)">
        </div>
        <div class="form-control campo-md">
            <label class="form-label" for="paa-estado">Estado</label>
            <select id="paa-estado" v-model="objBuscar.estado" @change="getBusqueda(1)">
                <option value="S">Activos</option>
                <option value="N">Anulados</option>
            </select>
        </div>
        <div class="form-control campo-sm">
            <label class="form-label" for="paa-por-pagina">Por página</label>
            <select id="paa-por-pagina" v-model="strPorPagina" @change="getBusqueda(1)">
                <option v-for="tamano in [25, 50, 100]" :key="tamano" :value="String(tamano)">{{ tamano }}</option>
                <option value="0">Todos</option>
            </select>
        </div>
        <div class="form-control campo-accion">
            <button type="button" class="btn btn-primary" @click="getBusqueda(1)">Buscar</button>
        </div>
    </div>

    <h2 class="titulos m-0 mt-2">Resultados: {{ intTotal }}</h2>
    <p class="nota-ayuda">Abra un PAA con doble clic o con el botón de editar. El PDF y el Excel llevan todos los resultados, no solo esta página.</p>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código</th>
                    <th>Descripción</th>
                    <th>Fecha inicio</th>
                    <th>Duración estimada</th>
                    <th>Modalidad</th>
                    <th>Fuente</th>
                    <th>Valor estimado</th>
                    <th>Valor estimado vigencia</th>
                    <th>Responsable</th>
                    <th>Estado</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="paa in arrData" :key="paa.id" class="cursor-pointer" title="Doble clic para ver el PAA" @dblclick="ver(paa.id)">
                    <td class="text-center">{{ paa.number }}</td>
                    <td>{{ paa.description }}</td>
                    <td class="text-center text-nowrap">{{ dmy(paa.start_date) }}</td>
                    <td class="text-center">{{ paa.duration }}</td>
                    <td>{{ paa.method_name }}</td>
                    <td>{{ paa.source_name }}</td>
                    <td class="text-right text-nowrap">{{ $formatNumber(paa.total) }}</td>
                    <td class="text-right text-nowrap">{{ $formatNumber(paa.current_year) }}</td>
                    <td>{{ paa.responsible }}</td>
                    <td class="text-center">
                        <span class="badge" :class="paa.annulled ? 'badge-danger' : 'badge-success'">{{ paa.annulled ? 'Anulado' : 'Activo' }}</span>
                        <div v-if="paa.in_use" class="celda-secundaria">En uso</div>
                    </td>
                    <td @dblclick.stop>
                        <div class="d-flex justify-center gap-1">
                            <app-button btn="editar" title="Editar" aria-label="Editar" @click="ver(paa.id)"></app-button>
<?php if ($data['puede_anular']) { ?>
                            <app-button v-if="!paa.annulled && !paa.in_use" btn="anular" title="Anular" aria-label="Anular" @click="anular(paa)"></app-button>
<?php } ?>
                        </div>
                    </td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="11" class="text-center">{{ isBuscado && !isLoading ? 'No hay resultados de su búsqueda.' : 'Buscando…' }}</td>
                </tr>
            </tbody>
            <tfoot v-if="arrData.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="fw-bold">
                    <td colspan="6" class="text-right">Total de los {{ intTotal }} resultados</td>
                    <td class="text-right text-nowrap">{{ $formatNumber(fltEstimado) }}</td>
                    <td class="text-right text-nowrap">{{ $formatNumber(fltVigente) }}</td>
                    <td colspan="3"></td>
                </tr>
            </tfoot>
        </table>
    </div>
    <div v-if="arrData.length > 0 && intPaginas > 1" class="list-pagination-container">
        <p>Página {{ intPagina }} de {{ intPaginas }}</p>
        <ul class="list-pagination">
            <li v-show="intPagina > 1" @click="getBusqueda(1)">&lt;&lt;</li>
            <li v-show="intPagina > 1" @click="getBusqueda(intPagina - 1)">&lt;</li>
            <li v-for="pagina in botonesPagina" :key="pagina" :class="intPagina == pagina ? 'active' : ''" @click="getBusqueda(pagina)">{{ pagina }}</li>
            <li v-show="intPagina < intPaginas" @click="getBusqueda(intPagina + 1)">&gt;</li>
            <li v-show="intPagina < intPaginas" @click="getBusqueda(intPaginas)">&gt;&gt;</li>
        </ul>
    </div>
<?php footerAdmin($data); ?>
