<?php
/**
 * Presupuesto > Creación de rubros: el tipo de cuenta arriba, el panel para
 * armar el rubro junto a la lista de los que se van a crear, y debajo los
 * que ya existen en la vigencia. Los estilos son los de "Pantallas en
 * paneles" de css/style.css; los datos y métodos vienen de
 * assets/js/Presupuesto/Procesos/CreacionRubros/creacion_rubros_crear.js.
 */
headerAdmin($data);
?>
<div class="pantalla-paneles">
    <input type="hidden" ref="tipo" value="<?= htmlspecialchars((string) $data['tipo'], ENT_QUOTES, 'UTF-8') ?>">
    <div class="d-flex align-items-center barra-estado">
        <p class="nota-ayuda nota-ayuda--en-linea">Cree los rubros que todavía no existen en la vigencia {{ strVigencia }}: quedan con valor cero para usarlos en las modificaciones presupuestales.</p>
        <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
    </div>

    <div class="opciones-tarjeta" role="radiogroup" aria-label="Tipo de cuenta">
        <button v-for="(tipo, codigo) in tipos" :key="codigo" type="button" role="radio" class="opciones-tarjeta__opcion"
            :class="{ 'opciones-tarjeta__opcion--activa': strTipo == codigo }" :aria-checked="strTipo == codigo" @click="elegirTipo(codigo)">
            <strong>{{ tipo.nombre }}</strong>
            <span>{{ tipo.descripcion }}</span>
        </button>
    </div>

    <aside v-if="strTipo && !esInversion" class="paso-previo">
        <span class="paso-previo__marca" aria-hidden="true">0</span>
        <div class="paso-previo__texto">
            <strong>Antes de crear: la cuenta debe estar en el catálogo de la entidad</strong>
            <span v-if="strTipo == 'I'">Aquí solo aparecen las cuentas de ingresos marcadas en el catálogo de la entidad. Márquelas y cree allí sus cuentas auxiliares, por dependencia.</span>
            <span v-else>En el catálogo presupuestal de gastos se crean las cuentas auxiliares (por consecutivo o por CPC) y se marcan las cuentas con las que trabaja cada dependencia; aquí solo aparecen las marcadas para la dependencia elegida.</span>
        </div>
        <a class="btn btn-white paso-previo__acceso" :href="urlCatalogo" target="_blank" rel="noopener">Ir al catálogo de {{ strTipo == 'I' ? 'ingresos' : 'gastos' }} ↗</a>
    </aside>

    <div class="paneles-formulario">
        <section class="panel-formulario">
            <header class="panel-formulario__encabezado">
                <h2>Armar el rubro</h2>
                <span v-if="formato" class="panel-formulario__etiqueta" title="Formato del código según Parametrización > Presupuesto > Parámetros > Rubro">{{ formato }}</span>
            </header>

            <p class="panel-formulario__paso"><span>1</span>{{ esInversion ? 'Proyecto e indicador' : (cuentaPorDependencia ? 'Dependencia y cuenta CCPET' : 'Cuenta CCPET') }}</p>
            <div class="panel-formulario__rejilla">
                <div v-if="cuentaPorDependencia" class="form-control">
                    <label class="form-label">Dependencia<span class="text-danger">*</span></label>
                    <select v-model="objNuevo.dependencia">
                        <option value="">Seleccione</option>
                        <option v-for="d in arrDependencias" :key="d.codigo" :value="d.codigo">{{ d.codigo }} - {{ d.nombre }}</option>
                    </select>
                </div>
                <div v-if="!esInversion" class="selector-catalogo" :class="{ 'selector-catalogo--elegido': objNuevo.cuenta.codigo, 'selector-catalogo--ancho': !cuentaPorDependencia, 'selector-catalogo--doble': cuentaPorDependencia, 'selector-catalogo--bloqueado': cuentaPorDependencia && !objNuevo.dependencia }"
                    role="button" :tabindex="cuentaPorDependencia && !objNuevo.dependencia ? -1 : 0" @click="abrirLista(strTipo == 'I' ? 'cuentas_ingresos' : 'cuentas_gastos')" @keyup.enter="abrirLista(strTipo == 'I' ? 'cuentas_ingresos' : 'cuentas_gastos')">
                    <span class="selector-catalogo__etiqueta">Cuenta<span class="text-danger">*</span></span>
                    <span v-if="objNuevo.cuenta.codigo" class="selector-catalogo__valor"><strong>{{ objNuevo.cuenta.codigo }}</strong>{{ objNuevo.cuenta.nombre }}</span>
                    <span v-else class="selector-catalogo__vacio">{{ cuentaPorDependencia && !objNuevo.dependencia ? 'Primero elija la dependencia' : (cuentaPorDependencia ? 'Clic para buscar entre las cuentas marcadas para la dependencia' : 'Clic para buscar la cuenta') }}</span>
                </div>
                <template v-else>
                    <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objNuevo.proyecto.codigo }"
                        role="button" tabindex="0" @click="abrirLista('proyectos')" @keyup.enter="abrirLista('proyectos')">
                        <span class="selector-catalogo__etiqueta">Proyecto (BPIN)<span class="text-danger">*</span></span>
                        <span v-if="objNuevo.proyecto.codigo" class="selector-catalogo__valor"><strong>{{ objNuevo.proyecto.codigo }}</strong>{{ objNuevo.proyecto.nombre }}</span>
                        <span v-else class="selector-catalogo__vacio">Clic para buscar el proyecto</span>
                    </div>
                    <div class="selector-catalogo" :class="{ 'selector-catalogo--elegido': objNuevo.indicador.codigo, 'selector-catalogo--bloqueado': !objNuevo.proyecto.codigo, 'selector-catalogo--ancho': !blnUsaMeta, 'selector-catalogo--doble': blnUsaMeta }"
                        role="button" :tabindex="objNuevo.proyecto.codigo ? 0 : -1" @click="abrirLista('indicadores')" @keyup.enter="abrirLista('indicadores')">
                        <span class="selector-catalogo__etiqueta">Indicador de producto<span class="text-danger">*</span></span>
                        <span v-if="objNuevo.indicador.codigo" class="selector-catalogo__valor"><strong>{{ objNuevo.indicador.codigo }}</strong>{{ objNuevo.indicador.nombre }}</span>
                        <span v-else class="selector-catalogo__vacio">{{ objNuevo.proyecto.codigo ? 'Clic para buscar el indicador' : 'Primero elija el proyecto' }}</span>
                    </div>
                    <div v-if="blnUsaMeta" class="selector-catalogo" :class="{ 'selector-catalogo--elegido': objNuevo.meta.codigo, 'selector-catalogo--bloqueado': !objNuevo.indicador.codigo }"
                        role="button" :tabindex="objNuevo.indicador.codigo ? 0 : -1" @click="abrirLista('metas')" @keyup.enter="abrirLista('metas')">
                        <span class="selector-catalogo__etiqueta">Meta</span>
                        <span v-if="objNuevo.meta.codigo" class="selector-catalogo__valor"><strong>{{ objNuevo.meta.codigo }}</strong>{{ objNuevo.meta.nombre }}</span>
                        <span v-else class="selector-catalogo__vacio">{{ objNuevo.indicador.codigo ? 'Sin meta (opcional)' : 'Primero elija el indicador' }}</span>
                    </div>
                </template>
            </div>

            <p class="panel-formulario__paso"><span>2</span>Fuente y clasificación</p>
            <div class="panel-formulario__rejilla">
                <div class="selector-catalogo selector-catalogo--ancho" :class="{ 'selector-catalogo--elegido': objNuevo.fuente.codigo }"
                    role="button" tabindex="0" @click="abrirLista('fuentes')" @keyup.enter="abrirLista('fuentes')">
                    <span class="selector-catalogo__etiqueta">Fuente de financiación<span class="text-danger">*</span></span>
                    <span v-if="objNuevo.fuente.codigo" class="selector-catalogo__valor"><strong>{{ objNuevo.fuente.codigo }}</strong>{{ objNuevo.fuente.nombre }}</span>
                    <span v-else class="selector-catalogo__vacio">Clic para buscar la fuente</span>
                </div>
                <div v-if="!cuentaPorDependencia" class="form-control">
                    <label class="form-label">Dependencia<span class="text-danger">*</span></label>
                    <select v-model="objNuevo.dependencia">
                        <option value="">Seleccione</option>
                        <option v-for="d in arrDependencias" :key="d.codigo" :value="d.codigo">{{ d.codigo }} - {{ d.nombre }}</option>
                    </select>
                </div>
                <div class="form-control">
                    <label class="form-label">Vigencia del gasto<span class="text-danger">*</span></label>
                    <select v-model="objNuevo.vigencia_gasto">
                        <option value="">Seleccione</option>
                        <option v-for="v in arrVigencias" :key="v.codigo" :value="v.codigo">{{ v.codigo }} - {{ v.nombre }}</option>
                    </select>
                </div>
                <div class="form-control">
                    <span class="form-label">Medio de pago<span class="text-danger">*</span></span>
                    <div class="segmentado" role="radiogroup" aria-label="Medio de pago">
                        <button v-for="(nombre, medio) in mediosPago" :key="medio" type="button" role="radio" :title="nombre"
                            :class="{ 'segmentado--activo': objNuevo.medio_pago == medio }" :aria-checked="objNuevo.medio_pago == medio" @click="objNuevo.medio_pago = medio">{{ medio }}</button>
                    </div>
                </div>
            </div>

            <footer class="panel-formulario__pie">
                <div class="codigo-rubro" title="Código sin formato del rubro">
                    <span v-for="parte in partesCodigo" :key="parte.etiqueta" :class="{ 'codigo-rubro__parte--pendiente': !parte.valor }" :title="parte.etiqueta">{{ parte.valor || parte.etiqueta }}</span>
                </div>
                <button type="button" class="btn btn-primary" :disabled="faltantes.length > 0" :title="faltantes.length ? 'Falta ' + faltantes.join(', ') : ''" @click="agregarRubro()">Agregar a la lista</button>
            </footer>
        </section>

        <section class="panel-formulario panel-formulario--lista">
            <header class="panel-formulario__encabezado">
                <h2>Por crear <span class="panel-formulario__contador">{{ arrNuevos.length }}</span></h2>
                <button type="button" class="btn btn-success" :disabled="!arrNuevos.length || isLoading" @click="save()">Guardar {{ arrNuevos.length > 1 ? 'los ' + arrNuevos.length : '' }}</button>
            </header>
            <ul v-if="objErrores.tipo || objErrores.rubros" class="lista-errores">
                <li v-for="(error, i) in [...(objErrores.tipo || []), ...(objErrores.rubros || [])]" :key="i">{{ error }}</li>
            </ul>
            <ul v-if="arrNuevos.length" class="lista-rubros">
                <li v-for="(rubro, i) in arrNuevos" :key="llave(rubro)" :class="{ 'lista-rubros__item--error': objErrores['rubros.' + i] }">
                    <div class="lista-rubros__cuerpo">
                        <strong>{{ esInversion ? rubro.bpin : rubro.cuenta }}</strong>
                        <span class="celda-secundaria">{{ rubro.nombre }}</span>
                        <span v-if="rubro.indicador" class="celda-secundaria">Indicador {{ rubro.indicador }} - {{ rubro.nombre_indicador }}<template v-if="rubro.meta"> · Meta {{ rubro.meta }}</template></span>
                        <span class="lista-rubros__datos">
                            <span :title="rubro.nombre_fuente">Fuente {{ rubro.fuente }}</span>
                            <span :title="rubro.nombre_dependencia">Dep. {{ rubro.dependencia }}</span>
                            <span :title="rubro.nombre_vigencia">Vig. {{ rubro.vigencia_gasto }}</span>
                            <span>{{ rubro.medio_pago }}</span>
                        </span>
                        <ul v-if="objErrores['rubros.' + i]" class="lista-errores">
                            <li v-for="(error, e) in objErrores['rubros.' + i]" :key="e">{{ error }}</li>
                        </ul>
                    </div>
                    <button type="button" class="lista-rubros__quitar" title="Quitar de la lista" @click="quitarRubro(i)">✕</button>
                </li>
            </ul>
            <div v-else class="panel-formulario__vacio">
                <strong>Todavía no hay rubros por crear</strong>
                <span>Ármelos a la izquierda y use «Agregar a la lista». Se guardan todos juntos.</span>
            </div>
        </section>
    </div>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Ya existen en {{ strVigencia }} <span class="panel-formulario__contador">{{ arrExistentes.length }}</span></h2>
            <input type="search" class="panel-formulario__filtro" v-model="strFiltroExistentes" placeholder="Filtrar por código, nombre, fuente, dependencia o indicador">
        </header>
        <div class="overflow-auto max-vh-50">
            <table class="table fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Rubro</th>
                        <th>Fuente</th>
                        <th>Dependencia</th>
                        <th style="width: 1%;">Vig. gasto</th>
                        <th style="width: 1%;">Medio</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="rubro in existentesFiltrados.slice(0, 300)" :key="rubro.llave">
                        <td>
                            <div class="fw-bold">{{ rubro.rubro }}</div>
                            <div class="celda-secundaria">{{ rubro.nombre }}</div>
                            <div v-if="rubro.indicador" class="celda-secundaria">Indicador {{ rubro.indicador }} - {{ rubro.nombre_indicador }}<template v-if="rubro.meta"> · Meta {{ rubro.meta }} - {{ rubro.nombre_meta }}</template></div>
                        </td>
                        <td>{{ rubro.fuente }}<div class="celda-secundaria">{{ rubro.nombre_fuente }}</div></td>
                        <td>{{ rubro.dependencia }}<div class="celda-secundaria">{{ rubro.nombre_dependencia }}</div></td>
                        <td class="text-center" :title="rubro.nombre_vigencia">{{ rubro.vigencia_gasto }}</td>
                        <td class="text-center">{{ rubro.medio_pago }}</td>
                    </tr>
                    <tr v-if="!existentesFiltrados.length">
                        <td colspan="5" class="text-center">{{ blnCargandoExistentes ? 'Cargando…' : (strFiltroExistentes ? 'Ningún rubro coincide con el filtro.' : 'No hay rubros de este tipo en la vigencia.') }}</td>
                    </tr>
                    <tr v-else-if="existentesFiltrados.length > 300">
                        <td colspan="5" class="text-center celda-secundaria">Se muestran 300 de {{ existentesFiltrados.length }}: use el filtro para encontrar el que busca.</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>

    <div v-show="blnModal" class="modal" @click.self="blnModal = false">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">{{ listaModal.titulo }}</h5>
                    <button type="button" @click="blnModal = false" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label">Buscar</label>
                            <input ref="buscarModal" type="search" :placeholder="listaModal.ayuda" v-model="strBuscarModal" @input="buscarConPausa()" @keyup.enter="buscarModal(1)" @search="buscarModal(1)" @keydown.esc="blnModal = false">
                        </div>
                        <template v-if="strLista == 'proyectos'">
                            <div class="form-control campo-lg">
                                <label class="form-label">Sector</label>
                                <select v-model="strSectorModal" @change="cambiarSectorModal()">
                                    <option value="">Todos</option>
                                    <option v-for="s in arrSectores" :key="s.codigo" :value="s.codigo">{{ s.codigo }} - {{ s.nombre }}</option>
                                </select>
                            </div>
                            <div class="form-control campo-lg">
                                <label class="form-label">Programa</label>
                                <select v-model="strProgramaModal" @change="buscarModal(1)">
                                    <option value="">Todos</option>
                                    <option v-for="p in programasModal" :key="p.codigo" :value="p.codigo">{{ p.codigo }} - {{ p.nombre }}</option>
                                </select>
                            </div>
                        </template>
                    </div>
                    <div class="resumen-busqueda">
                        <span>Resultados: <strong>{{ intTotalModal }}</strong> · clic en una fila para escogerla</span>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <tbody>
                                <tr v-for="(fila, i) in arrModal" :key="i" class="cursor-pointer" :class="{ 'fila-seleccionada': esElegido(fila) }" @click="elegir(fila)">
                                    <td class="fw-bold text-nowrap" style="width: 1%;">{{ fila.codigo }}</td>
                                    <td>
                                        {{ fila.nombre }}
                                        <div v-if="strLista == 'proyectos'" class="celda-secundaria">{{ fila.sector }} - {{ fila.nombre_sector }} · {{ fila.programa }} - {{ fila.nombre_programa }}</div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                        <p v-if="blnBuscandoModal" class="text-center fw-normal">Cargando…</p>
                        <p v-else-if="!arrModal.length" class="text-center fw-normal">
                            No hay coincidencias.
                            <template v-if="strLista == 'cuentas_gastos' || strLista == 'cuentas_ingresos'">
                                ¿Falta la cuenta o un auxiliar? Créelo o márquelo en el <a :href="urlCatalogo" target="_blank" rel="noopener">catálogo de {{ strLista == 'cuentas_ingresos' ? 'ingresos' : 'gastos' }} de la entidad</a> y busque de nuevo.
                            </template>
                        </p>
                    </div>
                    <div v-if="intPaginasModal > 1" class="list-pagination-container">
                        <p>Página {{ intPaginaModal }} de {{ intPaginasModal }}</p>
                        <ul class="list-pagination">
                            <li v-show="intPaginaModal > 1" @click="buscarModal(intPaginaModal - 1)">&lt;</li>
                            <li class="active">{{ intPaginaModal }}</li>
                            <li v-show="intPaginaModal < intPaginasModal" @click="buscarModal(intPaginaModal + 1)">&gt;</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>
