<?php
/**
 * Terceros > Buscar: los filtros y los terceros, del más nuevo al más viejo.
 * El Excel lleva los mismos filtros. Datos y métodos:
 * assets/js/Parametrizacion/Tesoreria/Terceros/terceros_buscar.js.
 */
headerAdmin($data);
?>
    <p class="nota-ayuda">Abra un tercero con doble clic en la fila. El Excel lleva todos los que encuentran los filtros.</p>
    <section class="panel-formulario">
        <header class="panel-formulario__encabezado"><h2>Filtros</h2></header>
        <div class="panel-formulario__rejilla cdp-buscar__filtros">
            <div class="form-control">
                <label class="form-label" for="texto">Buscar</label>
                <input type="search" id="texto" v-model="objFiltros.text" placeholder="Documento, razón social o nombre" @input="buscarConPausa()">
            </div>
            <div class="form-control">
                <label class="form-label" for="filtroTipo">Tipo de tercero</label>
                <select id="filtroTipo" v-model="objFiltros.type" @change="buscar()">
                    <option value="">Todos</option>
                    <option value="contribuyente">Contribuyente</option>
                    <option value="proveedor">Proveedor</option>
                    <option value="empleado">Empleado</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="filtroEstado">Estado</label>
                <select id="filtroEstado" v-model="objFiltros.status" @change="buscar()">
                    <option value="">Todos</option>
                    <option value="S">Activos</option>
                    <option value="N">Desactivados</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="porPagina">Por página</label>
                <select id="porPagina" v-model="strPorPagina" @change="buscar()">
                    <option v-for="cantidad in ['25', '50', '100', '250', '500']" :key="cantidad" :value="cantidad">{{ cantidad }}</option>
                    <option value="">Todos</option>
                </select>
            </div>
            <div class="cdp-buscar__accion">
                <button type="button" class="btn btn-primary" :disabled="isLoading" @click="buscar()">{{ isLoading ? 'Buscando…' : 'Buscar' }}</button>
            </div>
        </div>
    </section>

    <h2 class="titulos m-0 mt-2">Terceros <span class="panel-formulario__contador">{{ intTotal.toLocaleString('en-US') }}</span></h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Item</th>
                    <th style="width: 1%">Documento</th>
                    <th>Razón social</th>
                    <th>Nombre</th>
                    <th style="width: 1%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(tercero, index) in arrResultados" :key="tercero.id" class="cursor-pointer" title="Doble clic para abrir el tercero" @dblclick="abrir(tercero)">
                    <td class="text-center">{{ (intPagina - 1) * (Number(strPorPagina) || 0) + index + 1 }}</td>
                    <td class="text-center">{{ tercero.document }}</td>
                    <td>{{ tercero.companyName }}</td>
                    <td>{{ tercero.name }}</td>
                    <td class="text-center"><span class="badge" :class="tercero.status === 'S' ? 'badge-success' : 'badge-danger'">{{ tercero.status === 'S' ? 'Activo' : 'Desactivado' }}</span></td>
                </tr>
                <tr v-if="!arrResultados.length">
                    <td colspan="5" class="text-center">{{ isLoading ? 'Buscando…' : 'No se encontraron terceros.' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <div v-if="intPaginas > 1" class="list-pagination-container">
        <p>Página {{ intPagina }} de {{ intPaginas }}</p>
        <ul class="list-pagination">
            <li v-show="intPagina > 1" @click="buscar(1)">&lt;&lt;</li>
            <li v-show="intPagina > 1" @click="buscar(intPagina - 1)">&lt;</li>
            <li v-for="pagina in arrBotones" :key="pagina" :class="intPagina == pagina ? 'active' : ''" @click="buscar(pagina)">{{ pagina }}</li>
            <li v-show="intPagina < intPaginas" @click="buscar(intPagina + 1)">&gt;</li>
            <li v-show="intPagina < intPaginas" @click="buscar(intPaginas)">&gt;&gt;</li>
        </ul>
    </div>
<?php footerAdmin($data); ?>
