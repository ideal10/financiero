<?php headerAdmin(['seccion' => true] + $data);?>
<input type="hidden" ref="puedeEditar" value="<?= ! empty($data['puede_editar']) ? '1' : '0' ?>">
<input type="hidden" ref="puedeAnular" value="<?= ! empty($data['puede_anular']) ? '1' : '0' ?>">
<div v-show="isModalCuentas" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Cuentas contables auxiliares</h5>
                <button type="button" @click="isModalCuentas=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar número o nombre de cuenta" v-model="txtSearchCuenta" @keyup.enter="getCuentasContables()">
                    </div>
                    <div class="form-control w-15">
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

                    <div class="form-control justify-between w-25">
                        <div></div>
                        <button type="button" @click="getCuentasContables()" class="btn btn-primary">Buscar</button>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden" >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Número de cuenta</th>
                                <th>Nombre de cuenta</th>
                                <th>Naturaleza</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item,index) in arrCuentas" :key="index" @dblclick="selectItem('Cuenta', item)">
                                <td class="text-center">{{ item.cuenta }}</td>
                                <td class="w-75">{{ item.nombre }}</td>
                                <td class="text-center">{{ item.naturaleza }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <div v-if="arrCuentas.length > 0" class="list-pagination-container">
                    <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
                    <ul class="list-pagination">
                        <li v-show="paginaActual > 1" @click="getCuentasContables(paginaActual = 1)"><< </li>
                        <li v-show="paginaActual > 1" @click="getCuentasContables(--paginaActual)"><</li>
                        <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getCuentasContables(pagina)" :key="index">{{pagina}}</li>
                        <li v-show="paginaActual < intTotalPaginas" @click="getCuentasContables(++paginaActual)">></li>
                        <li v-show="paginaActual < intTotalPaginas" @click="getCuentasContables(paginaActual = intTotalPaginas)" >>></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<div v-show="isModalTercero" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar terceros</h5>
                <button type="button" @click="isModalTercero=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar por documento o nombre" v-model="txtSearchTercero" @keyup.enter="getTerceros()">
                    </div>
                    <div class="form-control w-15">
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

                    <div class="form-control justify-between w-25">
                        <div></div>
                        <button type="button" @click="getTerceros()" class="btn btn-primary">Buscar</button>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th>CC/NIT</th>
                                <th>Nombre</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item,index) in arrTerceros" :key="index" @dblclick="selectItem('Tercero', item)">
                                <td class="text-center">{{item.cedulanit}}</td>
                                <td>{{item.nombre}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="arrTerceros.length > 0" class="list-pagination-container">
                    <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
                    <ul class="list-pagination">
                        <li v-show="paginaActual > 1" @click="getTerceros(paginaActual = 1)"><< </li>
                        <li v-show="paginaActual > 1" @click="getTerceros(--paginaActual)"><</li>
                        <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getTerceros(pagina)" :key="index">{{pagina}}</li>
                        <li v-show="paginaActual < intTotalPaginas" @click="getTerceros(++paginaActual)">></li>
                        <li v-show="paginaActual < intTotalPaginas" @click="getTerceros(paginaActual = intTotalPaginas)" >>></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="d-flex align-items-center barra-estado">
    <p class="nota-ayuda nota-ayuda--en-linea">{{ strAyuda }}</p>
    <estado-formulario v-if="conciliacionCerrada" modo="cerrado"
        :title="'En una conciliación bancaria cerrada: cuenta ' + conciliacionCerrada.account + ', del ' + conciliacionCerrada.date_from.split('-').reverse().join('/') + ' al ' + conciliacionCerrada.date_to.split('-').reverse().join('/') + '. Cerrada por ' + conciliacionCerrada.closed_by + ' el ' + conciliacionCerrada.closed_at">Comprobante cerrado</estado-formulario>
    <estado-formulario v-else-if="intConsecutivo" modo="abierto">Comprobante abierto</estado-formulario>
    <estado-formulario v-if="isEditable" modo="edicion" :cambios="hayCambios"></estado-formulario>
</div>
<section v-show="!isCabeceraOculta" class="panel-formulario">
    <div class="paneles-formulario">
        <div class="formulario-fila m-0">
            <multiselect class="campo-md" tag="categoria" title="Categoría" all="false" search="true" format="-" :values="['id']" :showup="['nombre']" @change="elegirCategoria()"
                :options="arrCategorias" v-model="selectCategoria">
                <template v-slot="{options}">
                    <multiselect-option v-for="(data,index) in options" :key="data.id || index" :checked="data.is_checked" :tag="'categoria'+(data.id !== undefined ? data.id : index)" :data="data">
                        {{data.nombre}}
                    </multiselect-option>
                </template>
            </multiselect>
            <multiselect ref="tipos" class="campo-xl" tag="tipos" title="Tipo de comprobante" all="false" search="true" format=" - " :values="['codigo']" :showup="['codigo', 'nombre']" @change="getDataComprobante()"
                :options="arrTipoComprobantes" v-model="selectTipoComprobante">
                <template v-slot="{options}">
                    <multiselect-option v-for="(data,index) in options" :key="data.codigo || index" :checked="data.is_checked" :tag="'tipos'+(data.codigo !== undefined ? data.codigo : index)" :data="data">
                        {{data.codigo}} - {{data.nombre}}
                    </multiselect-option>
                </template>
            </multiselect>
        </div>
        <div class="formulario-fila m-0">
            <div class="form-control campo-md">
                <label class="form-label" for="consecutivo">Consecutivo</label>
                <div class="campo-navegacion">
                    <button type="button" class="btn btn-primary" title="Anterior" @click="nextItem('prev')">&lt;</button>
                    <input type="text" id="consecutivo" v-model="intConsecutivo" @change="nextItem()">
                    <button type="button" class="btn btn-primary" title="Siguiente" @click="nextItem('next')">&gt;</button>
                </div>
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="fecha">Fecha</label>
                <input type="date" id="fecha" v-model="txtFecha" class="text-center" :disabled="!isEditable" :class="{ 'border-danger': arrFaltan.includes('fecha') }" :aria-invalid="arrFaltan.includes('fecha')" @input="quitarFalta('fecha')">
            </div>
        </div>
    </div>
    <div class="paneles-formulario">
        <div class="formulario-fila m-0">
            <div class="form-control campo-completo">
                <label class="form-label" for="concepto">Concepto</label>
                <input type="text" id="concepto" v-model="txtConcepto" :title="txtConcepto" placeholder="Descripción del comprobante contable" :disabled="!isEditable" :class="{ 'border-danger': arrFaltan.includes('concepto') }" :aria-invalid="arrFaltan.includes('concepto')" @input="quitarFalta('concepto')">
            </div>
        </div>
        <div class="formulario-fila m-0">
            <div class="form-control campo-md">
                <span class="form-label">Estado</span>
                <div class="campo-lectura"><span v-if="objCargado" :class="txtEstado == '1' ? 'badge-success' : 'badge-danger'" class="badge">{{ txtEstado == '1' ? 'Activo' : 'Anulado' }}</span></div>
            </div>
            <div v-if="arrReversion != ''" class="form-control campo-md">
                <span class="form-label">Reversión</span>
                <div class="campo-lectura"><button type="button" class="badge badge-danger border-none cursor-pointer" title="Abrir la reversión en otra pestaña" @click="viewReversion()">{{ arrReversion.tipo_comp }} - {{ arrReversion.numerotipo }}</button></div>
            </div>
            <div class="form-control campo-md">
                <span class="form-label">Diferencia</span>
                <div class="campo-lectura fw-bold" :class="Math.abs(floatDiferencia) < 0.005 ? 'text-success' : 'text-danger'">{{ $formatNumber(floatDiferencia) }}</div>
            </div>
        </div>
    </div>
</section>
<div class="filters-edge" :class="{ 'filters-edge-folded': isCabeceraOculta }">
    <button type="button" class="filters-handle" @click="isCabeceraOculta = !isCabeceraOculta" :title="isCabeceraOculta ? 'Mostrar los datos del comprobante' : 'Recoger los datos del comprobante'" :aria-label="isCabeceraOculta ? 'Mostrar los datos del comprobante' : 'Recoger los datos del comprobante'" :aria-expanded="String(!isCabeceraOculta)">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
    </button>
</div>
<?php require __DIR__.'/_lineas.php'; ?>
<?php footerAdmin($data);?>
