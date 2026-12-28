<?php
/**
 * Contabilidad > Procesos > Radicar destino de compra > Crear: se escoge el RP
 * y se completan las pestañas (_detalle.php). Datos y métodos:
 * assets/js/Contabilidad/Procesos/radicar_destino.js.
 */
headerAdmin(['seccion' => true] + $data);
?>
<input type="hidden" value="1" ref="pageType">
<div class="d-flex align-items-center barra-estado">
    <p class="nota-ayuda nota-ayuda--en-linea">Escoja el RP y complete las tres pestañas: el destino de compra de cada rubro, sus cuentas y las retenciones.</p>
    <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
</div>
<section v-show="!isCabeceraOculta" class="panel-formulario">
    <div class="formulario-fila m-0">
        <div class="form-control campo-xs">
            <label class="form-label" for="vigencia">Vigencia<span class="text-danger">*</span></label>
            <select id="vigencia" v-model="informacionRp.vigencia" @change="cambiarVigencia()">
                <option v-for="vig in arrVigencias" :key="vig" :value="vig">{{ vig }}</option>
            </select>
        </div>
        <div class="form-control campo-md">
            <label class="form-label" for="rp">RP<span class="text-danger">*</span></label>
            <input type="text" id="rp" class="colordobleclik" inputmode="numeric" v-model="informacionRp.rp" placeholder="Doble clic o digite el RP" title="Escriba el número y pulse Enter, o haga doble clic para buscarlo" @change="consultarRpManual()" @keyup.enter="$event.target.blur()" @dblclick="getDataRps()">
        </div>
        <div class="form-control campo-xl">
            <span class="form-label">Tercero</span>
            <div class="campo-lectura">{{ rpCargado ? strTercero : '—' }}</div>
        </div>
        <div v-if="rpCargado" class="form-control campo-accion">
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-md btn-white text-nowrap" title="Abrir el registro del contrato en otra pestaña" @click="viewContrato(1)">Ver contrato</button>
                <button type="button" class="btn btn-md btn-white text-nowrap" title="Abrir el proceso del SECOP en otra pestaña" @click="viewContrato(2)">Ver SECOP</button>
            </div>
        </div>
    </div>
    <dl v-if="rpCargado" class="datos-rubro datos-rubro--fondo">
        <div><dt>Fecha RP</dt><dd>{{ formatFecha(informacionRp.fecha) }}</dd></div>
        <div><dt>Número de contrato</dt><dd :title="informacionRp.numeroContrato">{{ informacionRp.numeroContrato || '—' }}</dd></div>
        <div><dt>Número de CDP</dt><dd>{{ informacionRp.numeroCdp || '—' }}</dd></div>
        <div><dt>Valor RP</dt><dd class="fw-bold">{{ informacionRp.valor }}</dd></div>
        <div class="datos-rubro__completo"><dt>Objeto</dt><dd>{{ informacionRp.objeto || '—' }}</dd></div>
    </dl>
</section>
<div class="filters-edge" :class="{ 'filters-edge-folded': isCabeceraOculta }">
    <button type="button" class="filters-handle" @click="isCabeceraOculta = !isCabeceraOculta" :title="isCabeceraOculta ? 'Mostrar los datos del RP' : 'Recoger los datos del RP'" :aria-label="isCabeceraOculta ? 'Mostrar los datos del RP' : 'Recoger los datos del RP'" :aria-expanded="String(!isCabeceraOculta)">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
    </button>
</div>
<?php require __DIR__.'/_detalle.php'; ?>

<div v-show="modalRps" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Listado de registros presupuestales</h5>
                <button type="button" @click="modalRps = false;" class="btn btn-close">
                    <div></div>
                    <div></div>
                </button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" aria-label="Buscar RP" v-model="txtSearchRp" placeholder="Buscar por número de RP, detalle o tercero" @keyup.enter="getDataRps()">
                    </div>

                    <div class="form-control w-25">
                        <label class="form-label m-0" for="">Por página:</label>
                        <select class="text-center" v-model="selectPorPagina" @change="getDataRps()">
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="250">250</option>
                            <option value="500">500</option>
                            <option value="1000">1000</option>
                            <option value="">Todo</option>
                        </select>
                    </div>

                    <div class="form-control justify-between text-center w-25">
                        <label class="form-label m-0" for=""></label>
                        <button type="button" @click="getDataRps()" class="btn btn-primary">Buscar</button>
                    </div>
                </div>

                <div class="overflow-auto max-vh-50 overflow-x-hidden">
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Vigencia</th>
                                <th>RP</th>
                                <th>Fecha</th>
                                <th>Tercero</th>
                                <th>Detalle</th>
                                <th>Valor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-show="arrRps.length == 0">
                                <td colspan="6">
                                    <div style="text-align: center; font-size:large" class="h4 text-center">
                                        Registros presupuestales no encontrados
                                    </div>
                                </td>
                            </tr>

                            <tr v-for="(data, index) in arrRps" :key="index" @click="selectRp(data.consvigencia)" style="cursor: pointer;">
                                <td class="text-center w-10">{{ data.vigencia }}</td>
                                <td class="text-center w-10">{{ data.consvigencia }}</td>
                                <td class="text-center w-10">{{ formatFecha(data.fecha) }}</td>
                                <td class="w-20">{{ data.tercero ? data.tercero + (data.nombre_tercero ? ' - ' + data.nombre_tercero : '') : '' }}</td>
                                <td>{{ data.detalle }}</td>
                                <td class="text-right w-15">{{ formatNumber(data.valor) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="arrRps.length > 0" class="list-pagination-container">
                    <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
                    <ul class="list-pagination">
                        <li v-show="paginaActual > 1" @click="getDataRps(paginaActual = 1)"><< </li>
                        <li v-show="paginaActual > 1" @click="getDataRps(--paginaActual)"><</li>
                        <li v-for="(pagina, index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getDataRps(pagina)" :key="index">{{ pagina }}</li>
                        <li v-show="paginaActual < intTotalPaginas" @click="getDataRps(++paginaActual)">></li>
                        <li v-show="paginaActual < intTotalPaginas" @click="getDataRps(paginaActual = intTotalPaginas)">>></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>
