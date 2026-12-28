<?php
/**
 * Contabilidad > Recursos > Catálogo de cuentas NICSP > Buscar. Datos y
 * métodos: assets/js/Contabilidad/Recursos/catalogo_cuentas_buscar.js.
 */
headerAdmin(['seccion' => 'Contabilidad › Recursos'] + $data);
?>
    <p class="nota-ayuda">Abra una cuenta con doble clic. «Con auxiliares» muestra las cuentas auxiliares y las mayores que tienen alguna debajo; «Todas» muestra el catálogo completo.</p>
    <div class="formulario-fila">
        <div class="form-control campo-md">
            <label class="form-label" for="cuenta">Número de cuenta</label>
            <input type="search" id="cuenta" inputmode="numeric" placeholder="Cualquier parte del número" v-model="objBuscar.search_cuenta" @keyup.enter="getSearch()">
        </div>
        <div class="form-control campo-xl">
            <label class="form-label" for="descripcion">Nombre de la cuenta</label>
            <input type="search" id="descripcion" placeholder="Cualquier parte del nombre" v-model="objBuscar.search_descripcion" @keyup.enter="getSearch()">
        </div>
        <div class="form-control campo-md">
            <label class="form-label" for="naturaleza">Naturaleza</label>
            <select id="naturaleza" v-model="objBuscar.select_naturaleza" @change="getSearch()">
                <option value="">Todas</option>
                <option v-for="naturaleza in arrNaturalezas" :key="naturaleza" :value="naturaleza">{{ naturaleza }}</option>
            </select>
        </div>
        <div class="form-control campo-accion">
            <button type="button" class="btn btn-md btn-primary d-flex align-items-center" @click="getSearch()"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path fill="currentColor" d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"/></svg>Buscar</button>
        </div>
        <div class="form-control campo-accion">
            <button type="button" class="btn btn-md btn-white" title="Volver a los filtros iniciales" @click="limpiarBusqueda()">Limpiar</button>
        </div>
    </div>
    <div class="formulario-fila">
        <div class="form-control campo-xl">
            <span class="form-label">Estado</span>
            <div class="segmentado" role="group" aria-label="Estado">
                <button v-for="estado in arrBotonesEstado" :key="estado.value" type="button" :class="{ 'segmentado--activo': strEstado === estado.value }" :aria-pressed="String(strEstado === estado.value)" @click="elegirEstado(estado.value)">{{ estado.label }} ({{ estado.cantidad }})</button>
            </div>
        </div>
        <div class="form-control campo-xl">
            <span class="form-label">Tipo de catálogo</span>
            <div class="segmentado" role="group" aria-label="Tipo de catálogo">
                <button v-for="catalogo in arrCatalogos" :key="catalogo.value" type="button" :class="{ 'segmentado--activo': objBuscar.select_tipo_catalogo === catalogo.value }" :aria-pressed="String(objBuscar.select_tipo_catalogo === catalogo.value)" @click="elegirCatalogo(catalogo.value)">{{ catalogo.label }}</button>
            </div>
        </div>
    </div>
    <div class="resumen-busqueda">
        <span aria-live="polite">{{ isBuscado ? arrFiltradas.length + (arrFiltradas.length === 1 ? ' cuenta' : ' cuentas') : 'Buscando…' }}</span>
    </div>
    <div class="table-responsive" ref="tabla" @scroll.passive="showMore">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Número</th>
                    <th>Descripción</th>
                    <th style="width: 1%">Tipo</th>
                    <th style="width: 1%">Naturaleza</th>
                    <th style="width: 1%">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(item, index) in arrVisibles" :key="index" class="cursor-pointer" title="Doble clic para abrir la cuenta" @dblclick="view(item.code)">
                    <td class="text-nowrap">{{ item.code }}</td>
                    <td>{{ item.name }}</td>
                    <td class="text-center">{{ item.type }}</td>
                    <td class="text-center">{{ item.nature }}</td>
                    <td class="text-center"><span class="badge" :class="item.status == 'S' ? 'badge-success' : 'badge-danger'">{{ item.status == 'S' ? 'Activo' : 'Inactivo' }}</span></td>
                </tr>
                <tr v-if="!arrFiltradas.length">
                    <td colspan="5" class="text-center">{{ isBuscado ? 'No se encontraron cuentas.' : 'Buscando…' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php footerAdmin($data); ?>
