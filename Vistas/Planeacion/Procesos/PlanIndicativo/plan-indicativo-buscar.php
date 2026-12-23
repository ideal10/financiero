<?php
/**
 * Planes indicativos > Buscar. Doble clic abre el registro
 * (assets/js/Planeacion/Procesos/plan_indicativo.js).
 */
headerAdmin($data);
?>
    <p class="nota-ayuda">Abra un plan indicativo con doble clic en la fila o con el lápiz; allí se inactiva. Sus metas son las que se eligen en el banco de proyectos.</p>
    <section class="panel-formulario">
        <header class="panel-formulario__encabezado"><h2>Filtros</h2></header>
        <div class="formulario-fila">
            <div class="form-control campo-xs">
                <label class="form-label" for="filtro0">Código</label>
                <input type="search" id="filtro0" v-model.trim="strCodigo" @keyup.enter="getSearch()">
            </div>
            <div class="form-control campo-lg">
                <label class="form-label" for="filtro1">Plan de desarrollo</label>
                <input type="search" id="filtro1" v-model.trim="strBuscar" @keyup.enter="getSearch()">
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="filtro2">Sector</label>
                <input type="search" id="filtro2" v-model.trim="strSector" @keyup.enter="getSearch()">
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="filtro3">Programa</label>
                <input type="search" id="filtro3" v-model.trim="strPrograma" @keyup.enter="getSearch()">
            </div>
            <div class="form-control campo-sm">
                <label class="form-label" for="porPagina">Por página</label>
                <select id="porPagina" v-model="selectPorPagina" @change="getSearch()">
                    <option v-for="tamano in [25, 50, 100]" :key="tamano" :value="tamano">{{ tamano }}</option>
                    <option value="">Todos</option>
                </select>
            </div>
            <div class="form-control campo-accion">
                <button type="button" class="btn btn-primary" :disabled="isLoading" @click="getSearch()">{{ isLoading ? 'Buscando…' : 'Buscar' }}</button>
            </div>
        </div>
    </section>
    <h2 class="titulos m-0 mt-2">Planes indicativos</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Código</th>
                    <th>Plan de desarrollo</th>
                    <th>Líneas estratégicas</th>
                    <th>Sector</th>
                    <th>Programa</th>
                    <th>Indicadores</th>
                    <th style="width: 1%">Estado</th>
                    <th style="width: 1%">Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.id" class="cursor-pointer" title="Doble clic para abrir" @dblclick="view(data.id)">
                    <td class="text-center">{{ data.id }}</td>
                    <td>{{ data.nombre_plan }}</td>
                    <td>{{ data.lineas }}</td>
                    <td>{{ data.sector }}<div class="celda-secundaria">{{ data.nombre_sector }}</div></td>
                    <td>{{ formatCodigo(data.programa, [2, 2]) }}<div class="celda-secundaria">{{ data.nombre_programa }}</div></td>
                    <td>{{ data.indicadores }}<span v-if="!data.indicadores" class="text-danger">Sin indicadores</span></td>
                    <td class="text-center"><span class="badge" :class="data.estado === 'S' ? 'badge-success' : 'badge-danger'">{{ data.estado === 'S' ? 'Activo' : 'Inactivo' }}</span></td>
                    <td @dblclick.stop>
                        <div class="d-flex justify-center gap-2">
                            <app-button btn="editar" title="Abrir el plan indicativo" aria-label="Abrir el plan indicativo" @click="view(data.id)"></app-button>
                        </div>
                    </td>
                </tr>
                <tr v-if="arrData.length === 0">
                    <td colspan="8" class="text-center">{{ isLoading || !isCargado ? 'Cargando…' : 'No hay planes indicativos con esos filtros.' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php getComponent('paginacion') ?>
<?php footerAdmin($data); ?>
