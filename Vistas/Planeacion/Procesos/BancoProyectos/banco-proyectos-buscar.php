<?php
/**
 * Banco de proyectos > Buscar. Doble clic abre el registro
 * (assets/js/Planeacion/Procesos/banco_proyectos.js).
 */
headerAdmin($data);
?>
    <p class="nota-ayuda">Abra un proyecto con doble clic en la fila o con el lápiz; allí se anula, si antes se anuló su inscripción. Solo los inscritos se pueden certificar.</p>
    <section class="panel-formulario">
        <header class="panel-formulario__encabezado"><h2>Filtros</h2></header>
        <div class="formulario-fila">
            <div class="form-control campo-xs">
                <label class="form-label" for="filtro0">Código</label>
                <input type="search" id="filtro0" v-model.trim="strCodigo" @keyup.enter="getSearch()">
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="filtro1">BPIN</label>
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
            <div class="form-control campo-md">
                <label class="form-label" for="filtro4">Subprograma</label>
                <input type="search" id="filtro4" v-model.trim="strSubprograma" @keyup.enter="getSearch()">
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
    <h2 class="titulos m-0 mt-2">Banco de proyectos</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Código</th>
                    <th>Proyecto y BPIN</th>
                    <th>Plan de desarrollo</th>
                    <th>Sección y dependencia</th>
                    <th>Sector y programa</th>
                    <th>Subprograma</th>
                    <th>Responsable</th>
                    <th style="width: 1%" title="Registro y, debajo, última actualización">Fechas</th>
                    <th style="width: 1%" title="Inscripción y, debajo, estado del proyecto">Estado</th>
                    <th style="width: 1%">Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.id" class="cursor-pointer" title="Doble clic para abrir" @dblclick="view(data.id)">
                    <td class="text-center">{{ data.id }}</td>
                    <td>{{ data.objeto }}<div class="celda-secundaria">{{ data.bpin }}</div></td>
                    <td>{{ data.nombre_plan }}<div class="celda-secundaria">{{ data.periodo }}</div></td>
                    <td>{{ data.seccion + ' - ' + (data.nombre_seccion || '') }}<div class="celda-secundaria">{{ data.dependencia + ' - ' + (data.nombre_dependencia || 'sin nombre en la vigencia') }}</div></td>
                    <td>{{ data.sector + ' - ' + data.nombre_sector }}<div class="celda-secundaria">{{ formatCodigo(data.programa, [2, 2]) + ' - ' + data.nombre_programa }}</div></td>
                    <td>{{ formatCodigo(data.subprograma, [2, 2, 4]) }}<div class="celda-secundaria">{{ data.nombre_subprograma }}</div></td>
                    <td>{{ data.responsable }}</td>
                    <td class="text-center text-nowrap">{{ data.fecha_registro }}<div class="celda-secundaria">{{ data.fecha_actualizacion }}</div></td>
                    <td class="text-center"><span class="badge" :class="data.estado !== 'S' ? 'badge-danger' : data.inscrito == 1 ? 'badge-success' : 'badge-warning'">{{ data.estado !== 'S' ? 'Anulado' : data.inscrito == 1 ? 'Inscrito' : 'No inscrito' }}</span><div class="celda-secundaria">{{ data.estado_proyecto }}</div></td>
                    <td @dblclick.stop>
                        <div class="d-flex justify-center gap-1">
                            <app-button size="sm" btn="editar" title="Abrir el proyecto" aria-label="Abrir el proyecto" @click="view(data.id)"></app-button>
                        </div>
                    </td>
                </tr>
                <tr v-if="arrData.length === 0">
                    <td colspan="10" class="text-center">{{ isLoading || !isCargado ? 'Cargando…' : 'No hay proyectos con esos filtros.' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php getComponent('paginacion') ?>
<?php footerAdmin($data); ?>
