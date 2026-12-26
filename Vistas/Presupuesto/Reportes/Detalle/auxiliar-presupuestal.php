<?php
/**
 * Presupuesto > Reportes > Detalle rubro presupuestal > Auxiliar por cuenta
 * de gastos / de ingresos: el rango de fechas, el rubro (con el buscador de
 * rubros de la modificación presupuestal), el resumen y los documentos.
 * Estilos: "Pantallas en paneles", "Modificación presupuestal" y "Auxiliar
 * presupuestal" de css/style.css; datos y métodos:
 * assets/js/Presupuesto/Reportes/Detalle/auxiliar_presupuestal.js.
 */
$urlAuxiliar = $data['url_auxiliar'] === 'presupuesto/reportes/auxiliar/ingresos' ? 'presupuesto/reportes/auxiliar/ingresos' : 'presupuesto/reportes/auxiliar/gastos';
$clases = implode(',', array_map(fn (string $clase): string => htmlspecialchars($clase, ENT_QUOTES, 'UTF-8'), $data['clases']));
headerAdmin($data);
?>
<input type="hidden" ref="urlAuxiliar" value="<?= $urlAuxiliar ?>">
<input type="hidden" ref="clases" value="<?= $clases ?>">
<div class="pantalla-paneles">
    <p class="nota-ayuda">
        Los documentos que mueven un rubro entre dos fechas: el presupuesto inicial, las modificaciones y
        <template v-if="esIngresos">los recaudos</template><template v-else>las disponibilidades, compromisos, obligaciones y egresos</template>, con sus totales.
        Doble clic en un documento lo abre en otra pestaña.
    </p>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Filtros</h2>
            <span class="panel-formulario__etiqueta" title="Formato del código según Parametrización > Presupuesto > Parámetros > Rubro">{{ objFormatos[strClase] }}</span>
        </header>
        <div class="panel-formulario__rejilla auxiliar-presupuestal__filtros">
            <div class="form-control">
                <label class="form-label" for="auxiliar-fecha-inicial">Fecha inicial<span class="text-danger">*</span></label>
                <input id="auxiliar-fecha-inicial" type="date" v-model="objFiltros.fecha_inicial">
                <span v-if="objErrores.fecha_inicial" class="text-danger celda-secundaria">{{ objErrores.fecha_inicial[0] }}</span>
            </div>
            <div class="form-control">
                <label class="form-label" for="auxiliar-fecha-final">Fecha final<span class="text-danger">*</span></label>
                <input id="auxiliar-fecha-final" type="date" v-model="objFiltros.fecha_final">
                <span v-if="objErrores.fecha_final" class="text-danger celda-secundaria">{{ objErrores.fecha_final[0] }}</span>
            </div>
            <div v-if="!esIngresos" class="form-control auxiliar-presupuestal__doble">
                <span class="form-label">Tipo de gasto</span>
                <div class="segmentado" role="radiogroup" aria-label="Tipo de gasto">
                    <button v-for="(nombre, codigo) in tiposGasto" :key="codigo" type="button" role="radio" :aria-checked="strTipoGasto == codigo"
                        :class="{ 'segmentado--activo': strTipoGasto == codigo }" @click="elegirTipoGasto(codigo)">{{ nombre }}</button>
                </div>
            </div>
            <div class="form-control auxiliar-presupuestal__rubro">
                <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objRubro }"
                    role="button" tabindex="0" @click="abrirModal()" @keyup.enter="abrirModal()">
                    <span class="selector-catalogo__etiqueta">Rubro de {{ nombreClase }}<span class="text-danger">*</span></span>
                    <span v-if="objRubro" class="selector-catalogo__valor"><strong>{{ objRubro.rubro }}</strong>{{ objRubro.nombre_rubro }}</span>
                    <span v-else class="selector-catalogo__vacio">Clic para buscar el rubro con filtros</span>
                </div>
                <span v-if="objErrores.rubro" class="text-danger celda-secundaria">{{ objErrores.rubro[0] }}</span>
            </div>
        </div>
        <dl v-if="objRubro" class="datos-rubro">
            <div><dt>Fuente</dt><dd :title="objRubro.nombre_fuente">{{ objRubro.fuente }} - {{ objRubro.nombre_fuente }}</dd></div>
            <div><dt>Dependencia</dt><dd :title="objRubro.nombre_dependencia">{{ objRubro.dependencia }} - {{ objRubro.nombre_dependencia }}</dd></div>
            <div><dt>Vig. del gasto</dt><dd :title="objRubro.nombre_vigencia">{{ objRubro.vigencia_gasto }} - {{ objRubro.nombre_vigencia }}</dd></div>
            <div><dt>Medio</dt><dd>{{ objRubro.medio_pago }}</dd></div>
            <div v-if="objRubro.clase == 'inversion'"><dt>Indicador</dt><dd :title="objRubro.nombre_indicador">{{ objRubro.indicador }}</dd></div>
        </dl>
        <div class="d-flex justify-end gap-2">
            <button type="button" class="btn btn-primary" :disabled="blnCargando" @click="generar()">{{ blnCargando ? 'Generando…' : 'Generar' }}</button>
        </div>
    </section>

    <section v-if="blnGenerado" class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Resumen</h2>
            <span class="panel-formulario__etiqueta">{{ strRango }}</span>
        </header>
        <div class="resumen-modificacion" :class="{ 'resumen-modificacion--cargando': blnCargando }">
            <div v-for="total in arrResumen" :key="total.etiqueta" class="resumen-modificacion__cifra" :class="{ 'resumen-modificacion__cifra--error': total.valor < 0 }">
                <span>{{ total.etiqueta }}</span>
                <strong>${{ formato(total.valor) }}</strong>
            </div>
        </div>
    </section>

    <section v-if="blnGenerado" class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Documentos</h2>
            <span class="panel-formulario__etiqueta">{{ strRubroGenerado }}</span>
        </header>
        <div class="captura-ingresos__herramientas">
            <div class="form-control">
                <label class="form-label" for="auxiliar-buscar">Buscar</label>
                <input id="auxiliar-buscar" type="search" v-model="strBuscar" placeholder="Comprobante, consecutivo, tercero u objeto">
            </div>
        </div>
        <div class="ejecucion-gastos__contenedor">
            <table class="table fw-normal ejecucion-gastos__tabla auxiliar-presupuestal__tabla">
                <thead>
                    <tr>
                        <th>Tipo comprobante</th>
                        <th>Consecutivo</th>
                        <th>Tercero</th>
                        <th>Objeto</th>
                        <th class="text-center">Fecha</th>
                        <th class="text-center">Estado</th>
                        <th class="text-right">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(fila, indice) in filasVisibles" :key="indice"
                        :class="{ 'auxiliar-presupuestal__total': fila.tipo == 'T', 'ejecucion-gastos__doble-clic': fila.enlace }"
                        :title="fila.enlace ? 'Doble clic: abrir el documento' : ''" @dblclick="abrir(fila)">
                        <td class="text-nowrap">{{ fila.comprobante }}</td>
                        <td class="text-nowrap">{{ fila.consecutivo }}</td>
                        <td>{{ fila.tercero }}</td>
                        <td class="auxiliar-presupuestal__objeto">{{ fila.objeto }}</td>
                        <td class="text-center text-nowrap">{{ fila.fecha }}</td>
                        <td class="text-center">{{ fila.estado }}</td>
                        <td class="text-right text-nowrap" :class="{ 'text-danger': fila.valor < 0 }">${{ formato(fila.valor) }}</td>
                    </tr>
                </tbody>
            </table>
            <p v-if="blnCargando" class="text-center">Cargando…</p>
            <div v-else-if="!filasVisibles.length" class="panel-formulario__vacio">
                <strong>Ninguna fila coincide</strong>
                <span>Cambie la búsqueda.</span>
            </div>
        </div>
    </section>

    <div v-show="blnModal" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Rubros de {{ nombreClase }} · vigencia {{ vigenciaBusqueda }}</h5>
                    <button type="button" @click="blnModal = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label">Buscar:</label>
                            <input ref="buscarRubro" type="search" :placeholder="strClase == 'inversion' ? 'Inicio del BPIN, del proyecto o de la fuente' : (strClase == 'ingreso' ? 'Rubro completo o una parte, nombre o fuente' : 'Inicio del código, del nombre o de la fuente')" v-model="strBuscarModal" @input="buscarConPausa()" @keyup.enter="buscarRubros(1)" @search="buscarRubros(1)">
                        </div>
                        <div class="form-control campo-lg">
                            <label class="form-label">Dependencia:</label>
                            <select v-model="objFiltrosModal.dependencia" @change="buscarRubros(1)">
                                <option value="">Todas</option>
                                <option v-for="d in objOpcionesModal.dependencias" :key="d.codigo" :value="d.codigo">{{ d.codigo }} - {{ d.nombre }}</option>
                            </select>
                        </div>
                        <div class="form-control campo-md">
                            <label class="form-label">Vigencia del gasto:</label>
                            <select v-model="objFiltrosModal.vigencia_gasto" @change="buscarRubros(1)">
                                <option value="">Todas</option>
                                <option v-for="v in objOpcionesModal.vigencias" :key="v.codigo" :value="v.codigo">{{ v.codigo }} - {{ v.nombre }}</option>
                            </select>
                        </div>
                        <div class="form-control campo-sm">
                            <label class="form-label">Medio de pago:</label>
                            <select v-model="objFiltrosModal.medio_pago" @change="buscarRubros(1)">
                                <option value="">Todos</option>
                                <option value="CSF">CSF</option>
                                <option value="SSF">SSF</option>
                            </select>
                        </div>
                    </div>
                    <div v-if="strClase == 'inversion'" class="formulario-fila">
                        <div class="form-control campo-lg">
                            <label class="form-label">Sector:</label>
                            <select v-model="objFiltrosModal.sector" @change="objFiltrosModal.programa = ''; objFiltrosModal.producto = ''; buscarRubros(1)">
                                <option value="">Todos</option>
                                <option v-for="s in objOpcionesModal.sectores" :key="s.codigo" :value="s.codigo">{{ s.codigo }} - {{ s.nombre }}</option>
                            </select>
                        </div>
                        <div class="form-control campo-lg">
                            <label class="form-label">Programa:</label>
                            <select v-model="objFiltrosModal.programa" @change="objFiltrosModal.producto = ''; buscarRubros(1)">
                                <option value="">Todos</option>
                                <option v-for="p in programasModal" :key="p.codigo" :value="p.codigo">{{ p.codigo }} - {{ p.nombre }}</option>
                            </select>
                        </div>
                        <div class="form-control campo-lg">
                            <label class="form-label">Producto:</label>
                            <select v-model="objFiltrosModal.producto" @change="buscarRubros(1)">
                                <option value="">Todos</option>
                                <option v-for="p in productosModal" :key="p.codigo" :value="p.codigo">{{ p.codigo }} - {{ p.nombre }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="resumen-busqueda">
                        <span>Resultados: <strong>{{ intTotalModal }}</strong> · clic en una fila para escoger el rubro</span>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Rubro</th>
                                    <th>Fuente</th>
                                    <th style="width: 1%;">Dep.</th>
                                    <th style="width: 1%;">Vig.</th>
                                    <th style="width: 1%;">Medio</th>
                                    <th style="width: 1%;">Saldo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(rubro, i) in arrModal" :key="i" class="cursor-pointer" :class="{ 'fila-seleccionada': esElegido(rubro) }" title="Clic para escoger el rubro" @click="elegirRubro(rubro)">
                                    <td>
                                        <div class="fw-bold">{{ rubro.rubro }}</div>
                                        <div class="celda-secundaria">{{ rubro.nombre }}</div>
                                    </td>
                                    <td>{{ rubro.fuente }}<div class="celda-secundaria">{{ rubro.nombre_fuente }}</div></td>
                                    <td class="text-center" :title="rubro.nombre_dependencia">{{ rubro.dependencia }}</td>
                                    <td class="text-center" :title="rubro.nombre_vigencia">{{ rubro.vigencia_gasto }}</td>
                                    <td class="text-center">{{ rubro.medio_pago }}</td>
                                    <td class="text-right text-nowrap">${{ formato(rubro.saldo) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="blnBuscandoRubro" class="text-center fw-normal">Cargando…</p>
                        <p v-else-if="!arrModal.length" class="text-center fw-normal">No hay rubros con presupuesto en la vigencia {{ vigenciaBusqueda }} que coincidan.</p>
                    </div>
                    <div v-if="intPaginasModal > 1" class="list-pagination-container">
                        <p>Página {{ intPaginaModal }} de {{ intPaginasModal }}</p>
                        <ul class="list-pagination">
                            <li v-show="intPaginaModal > 1" @click="buscarRubros(intPaginaModal - 1)">&lt;</li>
                            <li class="active">{{ intPaginaModal }}</li>
                            <li v-show="intPaginaModal < intPaginasModal" @click="buscarRubros(intPaginaModal + 1)">&gt;</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>
