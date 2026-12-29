<?php
/**
 * Solicitudes del PAA > Buscar, para quien solicita (las suyas) y para el
 * almacenista (las de todos). Datos y métodos:
 * assets/js/Almacen/Movimientos/solicitud_paa.js.
 */
headerAdmin($data);
?>
    <div class="formulario-fila">
        <div class="form-control campo-sm">
            <label class="form-label" for="solicitud-vigencia">Vigencia</label>
            <select id="solicitud-vigencia" v-model="objBuscar.vigencia" @change="getBusqueda(1)">
                <option v-for="vigencia in arrVigencias" :key="vigencia" :value="vigencia">{{ vigencia }}</option>
            </select>
        </div>
        <div class="form-control campo-md">
            <label class="form-label" for="solicitud-tipo">Tipo</label>
            <select id="solicitud-tipo" v-model="objBuscar.tipo" @change="getBusqueda(1)">
                <option value="">Todos</option>
                <option v-for="tipo in arrTipos" :key="tipo.code" :value="tipo.code">{{ tipo.label }}</option>
            </select>
        </div>
        <div class="form-control campo-md">
            <label class="form-label" for="solicitud-estado">Estado</label>
            <select id="solicitud-estado" v-model="objBuscar.estado" @change="getBusqueda(1)">
                <option value="">Todos</option>
                <option v-for="estado in arrEstadosSolicitud" :key="estado.code" :value="estado.code">{{ estado.label }}</option>
            </select>
        </div>
        <div class="form-control campo-xl">
            <label class="form-label" for="solicitud-texto">Buscar</label>
            <input id="solicitud-texto" type="search" v-model="objBuscar.texto" placeholder="Número, PAA, descripción<?= $data['revisor'] ? ' o solicitante' : '' ?>" @keyup.enter="getBusqueda(1)">
        </div>
        <div class="form-control campo-sm">
            <label class="form-label" for="solicitud-por-pagina">Por página</label>
            <select id="solicitud-por-pagina" v-model="strPorPagina" @change="getBusqueda(1)">
                <option v-for="tamano in [25, 50, 100]" :key="tamano" :value="String(tamano)">{{ tamano }}</option>
                <option value="0">Todos</option>
            </select>
        </div>
        <div class="form-control campo-accion">
            <button type="button" class="btn btn-primary" @click="getBusqueda(1)">Buscar</button>
        </div>
    </div>

    <h2 class="titulos m-0 mt-2">Resultados: {{ intTotal }}</h2>
    <p class="nota-ayuda"><?= $data['revisor'] ? 'Abra una solicitud con doble clic para aprobarla o devolverla.' : 'Abra una solicitud con doble clic. Puede cambiarla o anularla mientras no esté aprobada.' ?></p>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%;">Número</th>
                    <th style="width: 1%;">Fecha<?= $data['revisor'] ? ' y solicitante' : '' ?></th>
                    <th style="width: 1%;">Tipo</th>
                    <th>PAA</th>
                    <th style="width: 1%;">Valor a certificar</th>
                    <th style="width: 1%;">Estado</th>
                    <th style="width: 1%;">Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="solicitud in arrData" :key="solicitud.id" class="cursor-pointer" title="Doble clic para ver la solicitud" @dblclick="ver(solicitud.id)">
                    <td class="text-center">{{ solicitud.number }}</td>
                    <td class="text-center">{{ dmy(solicitud.created_at.slice(0, 10)) }}<?= $data['revisor'] ? '<div class="celda-secundaria">{{ solicitud.employee?.name || solicitud.requester }}</div>' : '' ?></td>
                    <td class="text-center">{{ solicitud.type_name }}</td>
                    <td>{{ solicitud.plan_number }}<div class="celda-secundaria">{{ solicitud.plan_description }}</div></td>
                    <td class="text-right text-nowrap">{{ solicitud.type === 'C' ? $formatNumber(solicitud.value) : '—' }}</td>
                    <td class="text-center"><span class="badge" :class="claseEstado(solicitud.status)">{{ solicitud.status_name }}</span><div v-if="solicitud.certificate_number" class="celda-secundaria">Certificado {{ solicitud.certificate_number }}</div></td>
                    <td @dblclick.stop>
                        <div class="d-flex justify-center">
                            <app-button btn="editar" title="Abrir" aria-label="Abrir" @click="ver(solicitud.id)"></app-button>
                        </div>
                    </td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="7" class="text-center">{{ isBuscado && !isLoading ? 'No hay solicitudes con esos filtros.' : 'Buscando…' }}</td>
                </tr>
            </tbody>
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
