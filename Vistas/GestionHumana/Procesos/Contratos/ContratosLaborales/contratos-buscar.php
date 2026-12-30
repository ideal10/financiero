<?php headerAdmin($data);?>
<div class="d-flex flex-wrap align-items-center gap-2 p-1">
    <p v-if="intPorDefinir > 0" class="nota-ayuda nota-ayuda--alerta" role="status">Contratos activos sin tipo de vinculación: {{ intPorDefinir }}. Escójalo en la columna Tipo de vinculación; se guarda al escogerlo.</p>
    <button v-if="intPorDefinir > 0" type="button" class="btn btn-primary" @click="verPorDefinir()">Ver los que faltan</button>
    <norma-consulta v-for="(norma, clave) in objNormas" :key="clave" :norma="norma"></norma-consulta>
</div>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label" for="">Código:</label>
        <input type="text" v-model="strCodigo">
    </div>
    <div class="form-control">
        <label class="form-label" for="">Tercero:</label>
        <input type="text" v-model="strTercero">
    </div>
    <div class="form-control">
        <label class="form-label" for="filtro_vinculacion">Tipo de vinculación:</label>
        <select id="filtro_vinculacion" v-model="selectFiltroVinculacion">
            <option value="">Todo</option>
            <option v-for="tipo in arrVinculaciones" :key="tipo.codigo" :value="tipo.codigo || 'sin'">{{ tipo.codigo ? tipo.nombre : 'Por definir (activos)' }}</option>
        </select>
    </div>
    <div class="form-control">
        <label class="form-label" for="filtro_contrato">Tipo de contrato:</label>
        <select id="filtro_contrato" v-model="selectTipoContrato" :disabled="arrFiltroContrato.length < 2">
            <option value="">Todo</option>
            <option v-for="tipo in arrFiltroContrato" :key="tipo.codigo" :value="tipo.codigo">{{ tipo.nombre }}</option>
        </select>
    </div>
    <div class="form-control">
        <label class="form-label" for="">Buscar:</label>
        <input type="text" v-model="strBuscar">
    </div>
    <div class="form-control">
        <label class="form-label" for="">Por página:</label>
        <select v-model="selectPorPagina">
            <option value="25">25</option>
            <option value="50">50</option>
            <option value="100">100</option>
            <option value="250">250</option>
            <option value="500">500</option>
            <option value="1000">1000</option>
            <option value="">Todo</option>
        </select>
    </div>
    <div class="form-control justify-between">
        <div></div>
        <button type="button" @click="getSearch(1,'buscar')" class="btn btn-primary">Buscar</button>
    </div>
</div>
<div class="table-responsive overflow-auto" style="height:50vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Código</th>
                <th>Tercero</th>
                <th>Nombre tercero</th>
                <th>Certificado laboral</th>
                <th>Fecha inicio</th>
                <th>Fecha fin</th>
                <th style="min-width: 11rem">Tipo de vinculación</th>
                <th>Tipo de contrato</th>
                <th>Renovación automática</th>
                <th>Cargo</th>
                <th>Salario</th>
                <th>Periodo de pago</th>
                <th>Vinculación</th>
                <th>Salarios</th>
                <th>Otros pagos</th>
                <th>Parafiscales</th>
                <th>Estado</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrData" :key="index" @dblclick="verContrato(data.id)">
                <td class="text-center">{{data.id}}</td>
                <td>{{data.tercero}}</td>
                <td>{{data.nombre_tercero}}</td>
                <td class="text-center" @dblclick.stop><button type="button" class="btn btn-sm btn-primary" :aria-label="'Certificado laboral de '+data.nombre_tercero" @click="verContrato(data.id+'#certificado')">Certificado</button></td>
                <td class="text-center">{{data.fecha_inicial}}</td>
                <td class="text-center">{{data.fecha_final}}</td>
                <td @dblclick.stop>
<?php if (checkPermiso("u", "gestion-humana/procesos/contratos/menu")) { ?>
                    <select :value="data.tipo_vinculacion" :aria-label="'Tipo de vinculación del contrato '+data.id" @change="cambiarVinculacion(data, $event)">
                        <option v-for="tipo in arrVinculaciones" :key="tipo.codigo" :value="tipo.codigo">{{ tipo.nombre }}</option>
                    </select>
<?php } else { ?>
                    {{ nombreVinculacion(data.tipo_vinculacion) }}
<?php } ?>
                </td>
                <td>{{data.tipo}}</td>
                <td class="text-center">{{data.automatico}}</td>
                <td>{{data.nombre_cargo}}</td>
                <td class="text-right">{{formatNum(data.salario)}}</td>
                <td>{{data.nombre_periodo}}</td>
                <td class="text-center">{{data.ptto.vinculacion}}</td>
                <td class="text-center">{{data.ptto.ptto_salario}}</td>
                <td class="text-center">{{data.ptto.ptto_pago}}</td>
                <td class="text-center">{{data.ptto.ptto_para}}</td>
                <td class="text-center"><span :class="[data.estado == 'activo'  ? 'badge-success' : data.estado == 'renovado' ? 'badge-warning' : 'badge-danger']"class="badge">{{ data.estado}}</span></td>
            </tr>
            <tr v-if="arrData.length === 0">
                <td colspan="17" class="text-center">{{ isLoading ? 'Cargando…' : 'No hay contratos con esos filtros.' }}</td>
            </tr>
        </tbody>
    </table>
</div>
<div v-if="arrData.length > 0" class="list-pagination-container">
    <p>Página {{ intPagina }} de {{ intTotalPaginas }}</p>
    <ul class="list-pagination">
        <li v-show="intPagina > 1" @click="getSearch(intPagina = 1)"><< </li>
        <li v-show="intPagina > 1" @click="getSearch(--intPagina)"><</li>
        <li v-for="(pagina,index) in arrBotones" :class="intPagina == pagina ? 'active' : ''" @click="getSearch(pagina)" :key="index">{{pagina}}</li>
        <li v-show="intPagina < intTotalPaginas" @click="getSearch(++intPagina)">></li>
        <li v-show="intPagina < intTotalPaginas" @click="getSearch(intPagina = intTotalPaginas)" >>></li>
    </ul>
</div>
<?php footerAdmin($data); ?>