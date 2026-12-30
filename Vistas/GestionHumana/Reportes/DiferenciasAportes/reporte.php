<?php
/**
 * Gestión Humana > Informes > Diferencias en aportes. Datos y métodos:
 * assets/js/GestionHumana/Reportes/diferencias_aportes.js.
 */
headerAdmin(['seccion' => true] + $data);
?>
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea m-0" :class="{ 'nota-ayuda--alerta': isDesactualizado }" role="status">{{ strAviso }}</p>
    </div>
    <div v-show="!isFiltrosOcultos">
        <div class="formulario-fila">
            <div class="form-control campo-sm">
                <label class="form-label" for="vigencia">Año</label>
                <select id="vigencia" v-model="objFiltros.vigencia" @change="objFiltros.mes = '0'">
                    <option v-for="periodo in arrPeriodos" :key="periodo.vigencia" :value="String(periodo.vigencia)">{{ periodo.vigencia }}</option>
                </select>
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="mes">Mes</label>
                <select id="mes" v-model="objFiltros.mes">
                    <option value="0">Todos</option>
                    <option v-for="mes in arrMesesVigencia" :key="mes" :value="String(mes)">{{ objMeses[mes] }}</option>
                </select>
            </div>
            <div class="form-control campo-xl">
                <span class="form-label">Lo paga</span>
                <div class="segmentado" role="group" aria-label="Quién paga el aporte">
                    <button v-for="(nombre, paga) in { '': 'Todos', empleado: 'Empleado', entidad: 'Entidad' }" :key="paga" type="button" :class="{ 'segmentado--activo': objFiltros.paga === paga }" :aria-pressed="String(objFiltros.paga === paga)" @click="objFiltros.paga = paga">{{ nombre }}</button>
                </div>
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="redondeo" title="Incluye las diferencias de 100 pesos o menos">Incluir redondeos</label>
                <div class="campo-lectura">
                    <label for="redondeo" class="form-switch">
                        <input type="checkbox" id="redondeo" v-model="objFiltros.redondeo">
                        <span></span>
                    </label>
                </div>
            </div>
            <div class="form-control campo-accion">
                <button type="button" class="btn btn-md btn-primary" :disabled="isLoading || !objFiltros.vigencia" @click="generar()">Generar</button>
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 p-1">
            <norma-consulta v-for="(norma, clave) in objNormas" :key="clave" :etiqueta="'Norma: ' + norma.titulo" :norma="norma"></norma-consulta>
        </div>
    </div>
    <div class="filters-edge" :class="{ 'filters-edge-folded': isFiltrosOcultos }">
        <button type="button" class="filters-handle" @click="isFiltrosOcultos = !isFiltrosOcultos" :title="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-label="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-expanded="String(!isFiltrosOcultos)">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
        </button>
    </div>
    <div v-if="objGenerado" class="resumen-busqueda">
        <span aria-live="polite">{{ arrDiferencias.length }} {{ arrDiferencias.length === 1 ? 'diferencia' : 'diferencias' }} · {{ intEmpleados }} {{ intEmpleados === 1 ? 'empleado' : 'empleados' }}</span>
    </div>
    <div class="table-responsive">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Mes</th>
                    <th>Empleado</th>
                    <th>Aporte</th>
                    <th style="width: 1%">Lo paga</th>
                    <th style="width: 13%">Liquidado</th>
                    <th style="width: 13%">Recalculado</th>
                    <th style="width: 13%">Diferencia</th>
                </tr>
            </thead>
            <tbody>
                <tr v-if="isLoading">
                    <td colspan="7" class="text-center">Recalculando...</td>
                </tr>
                <tr v-else-if="!arrDiferencias.length">
                    <td colspan="7" class="text-center">{{ objGenerado ? 'No hay diferencias con estos filtros.' : 'Genere el informe para ver las diferencias.' }}</td>
                </tr>
                <tr v-else v-for="(fila, i) in arrDiferencias" :key="i">
                    <td class="text-nowrap">{{ objMeses[fila.mes] }}</td>
                    <td>{{ textoNombrePropio(fila.nombre) }}<div class="celda-secundaria">{{ fila.documento }}</div></td>
                    <td>{{ fila.aporte }}</td>
                    <td>{{ fila.paga }}</td>
                    <td class="text-right text-nowrap">{{ pesos(fila.liquidado) }}</td>
                    <td class="text-right text-nowrap">{{ pesos(fila.recalculado) }}</td>
                    <td class="text-right text-nowrap" :title="fila.diferencia > 0 ? 'Faltó liquidar' : 'Se liquidó de más'">{{ pesos(fila.diferencia) }}</td>
                </tr>
            </tbody>
            <tfoot v-if="!isLoading && arrDiferencias.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                <tr class="fw-bold bg-gray">
                    <td colspan="4" class="p-1 text-right">Totales:</td>
                    <td class="p-1 text-right text-nowrap">{{ pesos(suma('liquidado')) }}</td>
                    <td class="p-1 text-right text-nowrap">{{ pesos(suma('recalculado')) }}</td>
                    <td class="p-1 text-right text-nowrap">{{ pesos(suma('diferencia')) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
<?php footerAdmin($data); ?>
