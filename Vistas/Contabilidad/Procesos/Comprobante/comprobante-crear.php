<?php headerAdmin(['seccion' => true] + $data);?>
<div v-show="isModalCuentas" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Catalogo de cuentas contables</h5>
                <button type="button" @click="isModalCuentas=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar número o nombre de cuenta" v-model="txtSearchCuenta" @input="onSearchCuenta">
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
                                <th>Tipo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item,index) in arrCuentas" :key="index" @dblclick="selectItem('Cuenta', item)">
                                <td>{{ item.cuenta }}</td>
                                <td>{{ item.nombre }}</td>
                                <td class="text-center">{{ item.naturaleza }}</td>
                                <td class="text-center">{{ item.tipo }}</td>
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
                        <input type="search" placeholder="Buscar por documento o nombre" v-model="txtSearchTercero" @input="onSearchTercero">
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
    <p class="nota-ayuda nota-ayuda--en-linea">Escriba cada línea en la última fila de la tabla y oprima Enter, o cárguelas con la plantilla. El número se confirma al guardar.</p>
    <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
</div>
<div v-show="!isCabeceraOculta" class="paneles-formulario">
    <section class="panel-formulario">
        <div class="formulario-fila m-0">
            <multiselect class="campo-xl" tag="tipo" title="Tipo de comprobante" required="true" :errors="arrFaltan.includes('tipo') ? ['Escoja el tipo'] : []" all="false" search="true" format=" - " :values="['codigo']" :showup="['codigo', 'nombre']" @change="getConsecutivo()"
                :options="arrTipoComprobantes" v-model="selectTipoComprobante">
                <template v-slot="{options}">
                    <multiselect-option v-for="(data,index) in options" :key="data.codigo || index" :checked="data.is_checked" :tag="'tipo'+(data.codigo !== undefined ? data.codigo : index)" :data="data">
                        {{data.codigo}} - {{data.nombre}}
                    </multiselect-option>
                </template>
            </multiselect>
            <div class="form-control campo-sm">
                <label class="form-label" for="numero">Número</label>
                <input type="text" id="numero" class="text-center" :value="intConsecutivo" title="El número se confirma al guardar" readonly>
            </div>
            <div class="form-control campo-md">
                <label class="form-label" for="fecha">Fecha<span class="text-danger">*</span></label>
                <input type="date" id="fecha" class="text-center" v-model="txtFecha" :class="{ 'border-danger': arrFaltan.includes('fecha') }" :aria-invalid="arrFaltan.includes('fecha')" @input="quitarFalta('fecha')">
            </div>
        </div>
        <div class="formulario-fila m-0">
            <div class="form-control campo-completo">
                <label class="form-label" for="concepto">Concepto<span class="text-danger">*</span></label>
                <input type="text" id="concepto" v-model="txtConcepto" placeholder="Descripción del comprobante contable" :class="{ 'border-danger': arrFaltan.includes('concepto') }" :aria-invalid="arrFaltan.includes('concepto')" @input="quitarFalta('concepto')">
            </div>
        </div>
    </section>
    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Cargar con plantilla</h2>
            <button type="button" class="btn btn-md btn-white" title="Descargar la plantilla en blanco" @click="descargarFormato()">Descargar plantilla</button>
        </header>
        <label class="archivo-adjunto position-relative" :class="{ 'archivo-adjunto--elegido': objArchivo }">
            <input type="file" ref="archivo" accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" @change="capturarFormato($event)">
            <strong class="archivo-adjunto__nombre">{{ objArchivo ? objArchivo.name : 'Elegir la plantilla diligenciada' }}</strong>
            <span>{{ objArchivo ? 'Clic para cambiarla' : 'Archivo XLSX' }}</span>
        </label>
        <button v-if="objArchivo" type="button" class="btn btn-md btn-primary" @click="cargueFormato()">Cargar las líneas</button>
    </section>
</div>
<div class="filters-edge" :class="{ 'filters-edge-folded': isCabeceraOculta }">
    <button type="button" class="filters-handle" @click="isCabeceraOculta = !isCabeceraOculta" :title="isCabeceraOculta ? 'Mostrar los datos del comprobante' : 'Recoger los datos del comprobante'" :aria-label="isCabeceraOculta ? 'Mostrar los datos del comprobante' : 'Recoger los datos del comprobante'" :aria-expanded="String(!isCabeceraOculta)">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
    </button>
</div>
<?php require __DIR__.'/_lineas.php'; ?>
<?php footerAdmin($data);?>
