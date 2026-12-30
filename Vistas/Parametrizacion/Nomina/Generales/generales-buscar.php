<?php
/**
 * Variables generales > Buscar: una fila por vigencia. Doble clic o el lápiz la
 * abren (assets/js/Parametrizacion/parametro_comun.js).
 */
headerAdmin(['seccion' => true] + $data);
?>
    <p class="nota-ayuda">Hay una fila por año. Ábrala con doble clic o con el lápiz para ver sus valores, su norma y los terceros de los aportes.</p>
    <div class="formulario-fila">
        <div class="form-control campo-sm">
            <label class="form-label" for="texto">Vigencia</label>
            <input type="search" id="texto" inputmode="numeric" maxlength="4" placeholder="Ej. 2026" v-model.trim="objFiltros.texto" @keyup.enter="getBusqueda(1)">
        </div>
        <div class="form-control campo-sm">
            <label class="form-label" for="porPagina">Por página</label>
            <select id="porPagina" v-model="objFiltros.por_pagina" @change="getBusqueda(1)">
                <option v-for="tamano in [25, 50, 100]" :key="tamano" :value="String(tamano)">{{ tamano }}</option>
                <option value="0">Todas</option>
            </select>
        </div>
        <div class="form-control campo-accion">
            <button type="button" class="btn btn-primary" :disabled="isLoading" @click="getBusqueda(1)">{{ isLoading ? 'Buscando…' : 'Buscar' }}</button>
        </div>
    </div>
    <h2 class="titulos m-0 mt-2">Vigencias <span class="panel-formulario__contador">{{ intTotal }}</span></h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Vigencia</th>
                    <th>UVT</th>
                    <th>Salario mínimo</th>
                    <th>Auxilio de transporte</th>
                    <th>Subsidio de alimentación</th>
                    <th>Bonificación por servicios</th>
                    <th>Días de recreación</th>
                    <th>Horas mensuales</th>
                    <th style="width: 1%">Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrFilas" :key="fila.id" class="cursor-pointer" title="Doble clic para abrir" @dblclick="abrir(fila.id)">
                    <td class="text-center">{{ fila.vigencia }}</td>
                    <td class="text-right text-nowrap">${{ pesos(fila.uvt) }}</td>
                    <td class="text-right text-nowrap">${{ pesos(fila.salario) }}</td>
                    <td class="text-right text-nowrap">${{ pesos(fila.transporte) }}</td>
                    <td class="text-right text-nowrap">${{ pesos(fila.alimentacion) }}</td>
                    <td class="text-center text-nowrap">{{ fila.tope_bonificacion > 0 ? fila.bonificacion_menor + ' % y ' + fila.bonificacion_mayor + ' %' : 'Falta' }}</td>
                    <td class="text-center">{{ fila.dias_recreacion > 0 ? fila.dias_recreacion : 'Faltan' }}</td>
                    <td class="text-center">{{ fila.horas_mensuales || 'Faltan' }}</td>
                    <td @dblclick.stop>
                        <div class="d-flex justify-center gap-2">
                            <app-button btn="editar" title="Abrir la vigencia" :aria-label="'Abrir la vigencia ' + fila.vigencia" @click="abrir(fila.id)"></app-button>
                        </div>
                    </td>
                </tr>
                <tr v-if="arrFilas.length === 0">
                    <td colspan="9" class="text-center">{{ isLoading || !isCargado ? 'Cargando…' : 'No hay vigencias con ese filtro.' }}</td>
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
