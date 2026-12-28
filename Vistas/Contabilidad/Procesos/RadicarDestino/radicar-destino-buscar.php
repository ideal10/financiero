<?php
/**
 * Contabilidad > Procesos > Radicar destino de compra > Buscar. Datos y
 * métodos: assets/js/Contabilidad/Procesos/radicar_destino_buscar.js.
 */
headerAdmin(['seccion' => true] + $data);
?>
<p class="nota-ayuda">Abra un radicado con doble clic.</p>
<div class="formulario-fila">
    <div class="form-control campo-sm">
        <label class="form-label" for="codigo">Código</label>
        <input type="search" id="codigo" placeholder="Búsqueda exacta" v-model="objBuscar.codigo" @keyup.enter="getSearch(1)">
    </div>
    <div class="form-control campo-sm">
        <label class="form-label" for="rp">RP</label>
        <input type="search" id="rp" placeholder="Búsqueda exacta" v-model="objBuscar.rp" @keyup.enter="getSearch(1)">
    </div>
    <div class="form-control campo-lg">
        <label class="form-label" for="objeto">Objeto</label>
        <input type="search" id="objeto" placeholder="Cualquier parte del objeto" v-model="objBuscar.objeto" @keyup.enter="getSearch(1)">
    </div>
    <div class="form-control campo-lg">
        <label class="form-label" for="tercero">Tercero</label>
        <input type="search" id="tercero" placeholder="Documento o nombre" v-model="objBuscar.tercero" @keyup.enter="getSearch(1)">
    </div>
    <div class="form-control campo-md">
        <label class="form-label" for="fechaInicial">Fecha inicial</label>
        <input type="date" id="fechaInicial" v-model="objBuscar.fecha_inicial" @change="getSearch(1)">
    </div>
    <div class="form-control campo-md">
        <label class="form-label" for="fechaFinal">Fecha final</label>
        <input type="date" id="fechaFinal" v-model="objBuscar.fecha_final" @change="getSearch(1)">
    </div>
    <div class="form-control campo-accion">
        <button type="button" class="btn btn-md btn-primary d-flex align-items-center" @click="getSearch(1)"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path fill="currentColor" d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"/></svg>Buscar</button>
    </div>
    <div class="form-control campo-accion">
        <button type="button" class="btn btn-md btn-white" title="Volver a los filtros iniciales" @click="limpiarBusqueda()">Limpiar</button>
    </div>
</div>
<div class="formulario-fila">
    <div class="form-control campo-xl">
        <span class="form-label">Estado</span>
        <div class="segmentado" role="group" aria-label="Estado">
            <button v-for="(nombre, estado) in { '': 'Todos', S: 'Activos', N: 'Anulados' }" :key="estado" type="button" :class="{ 'segmentado--activo': objBuscar.estado === estado }" :aria-pressed="String(objBuscar.estado === estado)" @click="elegirEstado(estado)">{{ nombre }}</button>
        </div>
    </div>
    <div class="form-control campo-xs">
        <label class="form-label" for="porPagina">Por página</label>
        <select id="porPagina" v-model="objBuscar.limite_pagina" @change="getSearch(1)">
            <option v-for="tamano in [25, 50, 100, 250, 500, 1000]" :key="tamano" :value="String(tamano)">{{ tamano }}</option>
            <option value="">Todo</option>
        </select>
    </div>
</div>
<div class="table-responsive">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th style="width: 1%">Código</th>
                <th style="width: 1%">Fecha</th>
                <th style="width: 1%">RP</th>
                <th style="width: 1%">Vigencia RP</th>
                <th>Contrato</th>
                <th>Tercero</th>
                <th>Objeto</th>
                <th style="width: 1%">Valor</th>
                <th style="width: 1%">Estado</th>
            </tr>
        </thead>
        <tbody>
            <tr v-if="!arrData.length">
                <td colspan="9" class="text-center">{{ isBuscado ? 'No se encontraron radicados.' : 'Buscando…' }}</td>
            </tr>
            <tr v-for="item in arrData" :key="item.id" class="cursor-pointer" title="Doble clic para abrir el radicado" @dblclick="ver(item.id)">
                <td class="text-center fw-bold">{{ item.id }}</td>
                <td class="text-center text-nowrap">{{ formatFecha(item.date) }}</td>
                <td class="text-center">{{ item.budget_commitment }}</td>
                <td class="text-center">{{ item.fiscal_year }}</td>
                <td>{{ item.contract }}</td>
                <td>{{ item.third_party }}<div class="celda-secundaria">{{ item.third_party_name }}</div></td>
                <td>{{ item.purpose }}</td>
                <td class="text-right text-nowrap">{{ formatNumber(item.value) }}</td>
                <td class="text-center"><span class="badge" :class="item.status === 'S' ? 'badge-success' : 'badge-danger'">{{ item.status === 'S' ? 'Activo' : 'Anulado' }}</span></td>
            </tr>
        </tbody>
    </table>
</div>
<?php getComponent('paginacion', 'buscar'); ?>
<?php footerAdmin($data); ?>
