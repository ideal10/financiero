<?php
/**
 * Los rubros de la modificación, que comparten Crear y Ver: el aviso de las
 * secciones que no se pudieron leer; los paneles «Agregar rubro» (en tres
 * pasos, con su buscador) y «Resumen» (avance hacia el valor del acto,
 * Finalizar y control de fuentes); la tabla de rubros y el buscador.
 * Estilos: "Pantallas en paneles" y "Modificación presupuestal" de
 * css/style.css. Los datos y métodos vienen de modificacionMixin
 * (assets/js/Presupuesto/Procesos/ModificacionPresupuestal/modificacion_presupuestal_comun.js).
 */
?>
    <p v-if="arrSinLeer.length" class="nota-ayuda nota-ayuda--alerta">
        No se pudo leer la base de {{ arrSinLeer.join(', ') }}: los rubros que estén allí no aparecen y la modificación no se puede guardar.
    </p>

    <div v-if="objActo" class="paneles-formulario" :class="{ 'paneles-formulario--uno': soloLectura }">
        <section v-if="!soloLectura" class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <h2>Agregar rubro</h2>
                <span class="panel-formulario__etiqueta" title="Formato del código según Parametrización > Presupuesto > Parámetros > Rubro">{{ objFormatosRubro[claseRubro] }}</span>
            </header>

            <p class="panel-formulario__paso"><span>1</span>Qué rubro busca</p>
            <div class="panel-formulario__rejilla">
                <div class="form-control">
                    <span class="form-label">{{ strTipo == 3 ? 'Lado del traslado' : 'Tipo de cuenta' }}</span>
                    <div class="segmentado" role="radiogroup" :aria-label="strTipo == 3 ? 'Lado del traslado' : 'Tipo de cuenta'">
                        <button v-for="(nombre, codigo) in tiposLinea" :key="codigo" type="button" role="radio" :aria-checked="objNueva.tipo == codigo"
                            :class="{ 'segmentado--activo': objNueva.tipo == codigo }" @click="elegirTipoLinea(codigo)">{{ nombre }}</button>
                    </div>
                </div>
                <div class="form-control" v-if="objNueva.tipo != 'I'">
                    <label class="form-label">Tipo de gasto</label>
                    <select v-model="objNueva.tipo_gasto" @change="quitarRubroElegido()">
                        <option v-for="(nombre, codigo) in tiposGasto" :key="codigo" :value="codigo">{{ nombre }}</option>
                    </select>
                </div>
                <div class="form-control" :class="{ 'campo-doble': objNueva.tipo == 'I' }">
                    <label class="form-label">Sección</label>
                    <select v-model="objNueva.seccion" @change="quitarRubroElegido()">
                        <option v-for="seccion in arrSecciones" :key="seccion.codigo" :value="seccion.codigo">{{ seccion.codigo }} - {{ seccion.nombre }}</option>
                    </select>
                </div>
            </div>

            <p class="panel-formulario__paso"><span>2</span>Rubro</p>
            <div class="panel-formulario__rejilla">
                <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objNueva.rubro }"
                    role="button" tabindex="0" @click="abrirModal()" @keyup.enter="abrirModal()">
                    <span class="selector-catalogo__etiqueta">Rubro de {{ claseRubro == 'ingreso' ? 'ingresos' : (claseRubro == 'inversion' ? 'inversión' : 'gastos') }}<span class="text-danger">*</span></span>
                    <span v-if="objNueva.rubro" class="selector-catalogo__valor"><strong>{{ objNueva.rubro.rubro }}</strong>{{ objNueva.rubro.nombre }}</span>
                    <span v-else class="selector-catalogo__vacio">Clic para buscar el rubro con filtros</span>
                </div>
                <div class="form-control campo-ancho">
                    <label class="form-label">O escriba el código completo</label>
                    <div class="campo-con-boton">
                        <input type="text" v-model="strRubroCodigo" :placeholder="objFormatosRubro[claseRubro]" :title="'Como se muestra (' + objFormatosRubro[claseRubro] + ') o sin formato; p. ej. 2.1.1.01.01.001.01-1.2.1.0.00-16-1-CSF o 170201000-202500000039031-1.2.4.3.03-16-1-CSF'" @keyup.enter="buscarPorCodigo()" @change="buscarPorCodigo()">
                        <button type="button" class="btn btn-success boton-icono" title="El rubro no existe: crearlo en otra pestaña sin perder lo que lleva aquí; luego búsquelo de nuevo" @click="crearRubro()"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 7v10M7 12h10"/></svg><span>Crear rubro</span></button>
                    </div>
                </div>
            </div>

            <template v-if="objNueva.rubro">
                <p class="panel-formulario__paso"><span>3</span>Valor</p>
                <div class="rubro-elegido" :key="objNueva.rubro.rubro">
                    <dl class="datos-rubro">
                        <div><dt>Fuente</dt><dd :title="objNueva.rubro.nombre_fuente">{{ objNueva.rubro.fuente }} - {{ objNueva.rubro.nombre_fuente }}</dd></div>
                        <div><dt>Dependencia</dt><dd :title="objNueva.rubro.nombre_dependencia">{{ objNueva.rubro.dependencia }} - {{ objNueva.rubro.nombre_dependencia }}</dd></div>
                        <div><dt>Vig. del gasto</dt><dd :title="objNueva.rubro.nombre_vigencia">{{ objNueva.rubro.vigencia_gasto }} - {{ objNueva.rubro.nombre_vigencia }}</dd></div>
                        <div><dt>Medio</dt><dd>{{ objNueva.rubro.medio_pago }}</dd></div>
                        <div><dt>Saldo</dt><dd class="text-right">${{ $formatNumber(objNueva.rubro.saldo) }}</dd></div>
                    </dl>
                    <div class="rubro-elegido__valor">
                        <label class="campo-moneda">
                            <span>$</span>
                            <input ref="valorRubro" type="text" v-model="objNueva.valor" inputmode="decimal" placeholder="0.00" aria-label="Valor" @input="escribirValor(objNueva, 'valor')" @keyup.enter="agregar()">
                        </label>
                        <button type="button" class="btn btn-primary" @click="agregar()">Agregar a la lista</button>
                        <button type="button" class="btn btn-white" title="Descartar el rubro elegido" @click="quitarRubroElegido()">Quitar</button>
                    </div>
                    <p v-if="exigeSaldo" class="celda-secundaria">No puede pasar del saldo del rubro.</p>
                </div>
            </template>
        </section>

        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <h2>Resumen</h2>
                <span class="panel-formulario__contador">{{ arrLineas.length }} {{ arrLineas.length == 1 ? 'rubro' : 'rubros' }}</span>
            </header>
            <div class="resumen-modificacion">
                <div class="resumen-modificacion__cifra">
                    <span>Valor del acto</span>
                    <strong>${{ $formatNumber(floValorActo) }}</strong>
                </div>
                <div v-for="lado in ladosResumen" :key="lado.clave" class="resumen-modificacion__cifra" :class="{ 'resumen-modificacion__cifra--completa': lado.avance == 100 && lado.valor == floValorActo }">
                    <span>{{ lado.nombre }}</span>
                    <strong>${{ $formatNumber(lado.valor) }}</strong>
                    <span class="barra-avance" :title="lado.avance + ' % del valor del acto'"><span :style="{ width: lado.avance + '%' }"></span></span>
                </div>
                <div class="resumen-modificacion__cifra" :class="{ 'resumen-modificacion__cifra--error': totales.diferencia != 0 }">
                    <span>Diferencia</span>
                    <strong>${{ $formatNumber(totales.diferencia) }}</strong>
                </div>
            </div>

            <div v-if="!soloLectura" class="finalizar-acto" :class="{ 'finalizar-acto--lista': puedeFinalizar }">
                <label class="form-switch" :class="{ 'form-switch--bloqueado': !puedeFinalizar }" :title="motivoNoFinaliza">
                    <input type="checkbox" v-model="blnFinalizar" :disabled="!puedeFinalizar" aria-label="Finalizar el acto"><span></span>
                </label>
                <div>
                    <strong>Finalizar el acto al guardar</strong>
                    <span v-if="puedeFinalizar">Los rubros suman el valor del acto: al finalizar no se le podrán registrar más modificaciones<template v-if="finalizaPlaneacion"> y se finaliza también el acto de Planeación enlazado</template>.</span>
                    <span v-else-if="arrLineas.length">{{ motivoNoFinaliza }} Hasta entonces se puede guardar, pero no finalizar.</span>
                    <span v-else>Se habilita cuando los rubros sumen el valor del acto.</span>
                </div>
            </div>

            <template v-if="fuentes.length">
                <p class="panel-formulario__paso panel-formulario__paso--simple">Control de fuentes</p>
                <div v-if="strJustificacionFuentes && fuentes.some((f) => f.diferencia != 0)" class="motivo-fuentes">
                    <strong>Guardada con fuentes descuadradas. Motivo:</strong>
                    <p>{{ strJustificacionFuentes }}</p>
                </div>
                <p v-else-if="!soloLectura && fuentes.some((f) => f.diferencia != 0)" class="nota-ayuda">Hay fuentes descuadradas: puede guardar así si escribe el motivo al guardar.</p>
                <ul class="fuentes-control">
                    <li v-for="fuente in fuentes" :key="fuente.codigo" :class="{ 'fuentes-control__item--descuadrada': fuente.diferencia != 0 }">
                        <span class="fuentes-control__nombre" :title="fuente.nombre"><strong>{{ fuente.codigo }}</strong> {{ fuente.nombre }}</span>
                        <span class="fuentes-control__valores">
                            <span>{{ etiquetaCredito }} ${{ $formatNumber(fuente.credito) }}</span>
                            <span>{{ etiquetaContracredito }} ${{ $formatNumber(fuente.contracredito) }}</span>
                            <strong>{{ fuente.diferencia == 0 ? 'Cuadra' : 'Diferencia $' + $formatNumber(fuente.diferencia) }}</strong>
                        </span>
                    </li>
                </ul>
            </template>
        </section>
    </div>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Rubros de la {{ (tiposModificacion[strTipo] || 'modificación').toLowerCase() }}</h2>
            <span v-if="arrLineas.length" class="panel-formulario__contador">{{ etiquetaCredito }} ${{ $formatNumber(totales.credito) }} · {{ etiquetaContracredito }} ${{ $formatNumber(totales.contracredito) }}</span>
        </header>
        <ul v-if="erroresGenerales.length" class="lista-errores">
            <li v-for="(error, i) in erroresGenerales" :key="i">{{ error }}</li>
        </ul>
        <div class="overflow-auto max-vh-50">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th style="width: 1%;">Sección</th>
                        <th>Rubro</th>
                        <th>Fuente</th>
                        <th>Dependencia</th>
                        <th style="width: 1%;">Vig. gasto</th>
                        <th style="width: 1%;">Medio</th>
                        <th style="width: 14%;">{{ etiquetaCredito }}</th>
                        <th style="width: 14%;">{{ etiquetaContracredito }}</th>
                        <th v-if="!soloLectura" style="width: 1%;"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(linea, i) in arrLineas" :key="llave(linea)" :class="{ 'fila-error': objErrores['detalle.' + i] }">
                        <td class="text-center" :title="linea.nombre_seccion">{{ linea.seccion }}</td>
                        <td>
                            <div class="fw-bold text-nowrap">{{ linea.rubro }}
                                <span v-if="linea.origen == 'planeacion'" class="badge badge-warning">De Planeación</span>
                                <span v-else-if="linea.origen == 'actualizada'" class="badge badge-warning">Valor de Planeación</span>
                                <span v-else-if="linea.origen == 'nueva'" class="badge badge-success">Nuevo</span>
                                <span v-else-if="linea.origen == 'restaurada'" class="badge badge-danger" title="Lo quitó, pero su saldo ya se usó: no se puede quitar">No se puede quitar</span>
                            </div>
                            <div class="celda-secundaria">{{ linea.nombre_rubro }}</div>
                            <div v-if="linea.indicador" class="celda-secundaria">Indicador {{ linea.indicador }} - {{ linea.nombre_indicador }}<template v-if="linea.meta"> · Meta {{ linea.meta }} - {{ linea.nombre_meta }}</template></div>
                            <ul v-if="objErrores['detalle.' + i]" class="lista-errores">
                                <li v-for="(error, e) in objErrores['detalle.' + i]" :key="e">{{ error }}</li>
                            </ul>
                        </td>
                        <td>{{ linea.fuente }}<div class="celda-secundaria">{{ linea.nombre_fuente }}</div></td>
                        <td>{{ linea.dependencia }}<div class="celda-secundaria">{{ linea.nombre_dependencia }}</div></td>
                        <td class="text-center" :title="linea.nombre_vigencia">{{ linea.vigencia_gasto }}</td>
                        <td class="text-center">{{ linea.medio_pago }}</td>
                        <td class="text-right">
                            <div v-if="linea.tipo == 'I' || linea.tipo == 'C'" class="form-control">
                                <input type="text" class="text-right" v-model="linea.valor_formato" inputmode="decimal" :disabled="soloLectura" @input="escribirValor(linea, 'valor_formato')">
                            </div>
                        </td>
                        <td class="text-right">
                            <div v-if="linea.tipo == 'G' || linea.tipo == 'R'" class="form-control">
                                <input type="text" class="text-right" v-model="linea.valor_formato" inputmode="decimal" :disabled="soloLectura" @input="escribirValor(linea, 'valor_formato')">
                            </div>
                        </td>
                        <td v-if="!soloLectura" class="text-center">
                            <button type="button" class="btn btn-danger btn-sm" title="Quitar el rubro" @click="quitar(i)">✕</button>
                        </td>
                    </tr>
                    <tr v-if="!arrLineas.length">
                        <td :colspan="soloLectura ? 8 : 9" class="text-center">{{ isLoading ? 'Cargando…' : (objActo ? (intLineasGuardadas && !soloLectura ? 'Quitó todos los rubros: al guardar se borran y el acto queda sin esta modificación, para anularlo o registrarla de nuevo.' : 'La modificación no tiene rubros: agréguelos en «Agregar rubro».') : 'Seleccione el tipo de modificación y el acto administrativo.') }}</td>
                    </tr>
                    <tr v-else class="fw-bold">
                        <td colspan="6" class="text-right" :class="{ 'text-danger': totales.diferencia != 0 }">Diferencia: ${{ $formatNumber(totales.diferencia) }} · Totales:</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(totales.credito) }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(totales.contracredito) }}</td>
                        <td v-if="!soloLectura"></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <div v-show="blnModal" class="modal">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Rubros de {{ claseRubro == 'ingreso' ? 'ingresos' : (claseRubro == 'inversion' ? 'inversión' : 'gastos') }} · sección {{ objNueva.seccion }}</h5>
                    <button type="button" @click="blnModal = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label">Buscar:</label>
                            <input ref="buscarRubro" type="search" :placeholder="claseRubro == 'inversion' ? 'Inicio del BPIN, del proyecto o de la fuente' : (claseRubro == 'ingreso' ? 'Rubro completo o una parte, nombre o fuente' : 'Inicio del código, del nombre o de la fuente')" v-model="strBuscarModal" @input="buscarConPausa()" @keyup.enter="buscarRubros(1)" @search="buscarRubros(1)">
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
                    <div v-if="claseRubro == 'inversion'" class="formulario-fila">
                        <div class="form-control campo-lg">
                            <label class="form-label">Sector:</label>
                            <select v-model="objFiltrosModal.sector" @change="cambiarSectorModal()">
                                <option value="">Todos</option>
                                <option v-for="s in objOpcionesModal.sectores" :key="s.codigo" :value="s.codigo">{{ s.codigo }} - {{ s.nombre }}</option>
                            </select>
                        </div>
                        <div class="form-control campo-lg">
                            <label class="form-label">Programa:</label>
                            <select v-model="objFiltrosModal.programa" @change="cambiarProgramaModal()">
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
                        <button v-if="hayFiltrosModal" type="button" class="btn btn-primary btn-sm" @click="limpiarFiltrosModal()">Limpiar filtros</button>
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
                                <tr v-for="(rubro, i) in arrModal" :key="i" class="cursor-pointer" :class="{ 'fila-seleccionada': esRubroElegido(rubro), 'fila-agregada': yaAgregado(rubro) }"
                                    :title="yaAgregado(rubro) ? 'Ya está en el detalle: cambie su valor en la tabla' : 'Clic para escoger el rubro'" @click="elegirRubro(rubro)">
                                    <td>
                                        <div class="fw-bold">{{ rubro.rubro }}
                                            <span v-if="esRubroElegido(rubro)" class="badge badge-success">Elegido</span>
                                            <span v-else-if="yaAgregado(rubro)" class="badge badge-warning">Ya agregado</span>
                                        </div>
                                        <div class="celda-secundaria">{{ rubro.nombre }}</div>
                                    </td>
                                    <td>{{ rubro.fuente }}<div class="celda-secundaria">{{ rubro.nombre_fuente }}</div></td>
                                    <td class="text-center" :title="rubro.nombre_dependencia">{{ rubro.dependencia }}</td>
                                    <td class="text-center" :title="rubro.nombre_vigencia">{{ rubro.vigencia_gasto }}</td>
                                    <td class="text-center">{{ rubro.medio_pago }}</td>
                                    <td class="text-right text-nowrap">${{ $formatNumber(rubro.saldo) }}</td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="isBuscandoRubro" class="text-center fw-normal">Cargando…</p>
                        <p v-else-if="!arrModal.length" class="text-center fw-normal">
                            No hay coincidencias en la búsqueda. Si el rubro no existe, hay que agregarlo:
                            <button type="button" class="btn btn-success btn-sm boton-icono" @click="crearRubro()"><svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 7v10M7 12h10"/></svg><span>Crear rubro</span></button>
                        </p>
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
