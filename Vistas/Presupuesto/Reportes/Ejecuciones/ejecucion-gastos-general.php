<?php
/**
 * Presupuesto > Reportes > Ejecución de gastos - general: los filtros, el
 * resumen y la tabla de la ejecución (funcionamiento e inversión con sus
 * mayores y los tres totales). Estilos: "Pantallas en paneles" y "Ejecución
 * presupuestal de gastos - General" de css/style.css; datos y métodos:
 * assets/js/Presupuesto/Reportes/Ejecuciones/ejecucion_gastos_general.js.
 */
headerAdmin($data);
?>
<div class="pantalla-paneles">
    <p class="nota-ayuda">
        Lo apropiado y lo ejecutado de los gastos entre dos fechas, de las bases de la red que entran al CUIPO.
        Doble clic en el rubro abre su auxiliar; en disponibilidad, compromisos, obligaciones o pagos, los comprobantes.
        Las filas en amarillo tienen saldo negativo o más compromisos que disponibilidad, más obligaciones que compromisos o más pagos que obligaciones.
    </p>
    <p v-if="arrSinLeer.length" class="nota-ayuda nota-ayuda--alerta">
        No se pudo leer la sección presupuestal {{ arrSinLeer.join(', ') }}: su ejecución no está incluida.
    </p>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Filtros</h2>
        </header>
        <div class="panel-formulario__rejilla ejecucion-gastos__filtros">
            <!-- Primera fila: el rango, la vigencia del gasto, el tipo y el medio de pago. -->
            <div class="form-control">
                <label class="form-label" for="ejecucion-fecha-inicial">Fecha inicial<span class="text-danger">*</span></label>
                <input id="ejecucion-fecha-inicial" type="date" v-model="objFiltros.fecha_inicial" @change="cambiarVigencia()">
                <span v-if="objErrores.fecha_inicial" class="text-danger celda-secundaria">{{ objErrores.fecha_inicial[0] }}</span>
            </div>
            <div class="form-control">
                <label class="form-label" for="ejecucion-fecha-final">Fecha final<span class="text-danger">*</span></label>
                <input id="ejecucion-fecha-final" type="date" v-model="objFiltros.fecha_final" @change="cambiarVigencia()">
                <span v-if="objErrores.fecha_final" class="text-danger celda-secundaria">{{ objErrores.fecha_final[0] }}</span>
            </div>
            <div class="form-control">
                <label class="form-label" for="ejecucion-vigencia-gasto">Vigencia del gasto</label>
                <select id="ejecucion-vigencia-gasto" v-model="objFiltros.vigencia_gasto">
                    <option value="">Todas</option>
                    <option v-for="vigencia in arrVigenciasGasto" :key="vigencia.codigo" :value="vigencia.codigo">{{ vigencia.codigo }} - {{ vigencia.nombre }}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="ejecucion-tipo">Tipo de gasto</label>
                <select id="ejecucion-tipo" v-model="objFiltros.tipo_gasto">
                    <option value="">Todos</option>
                    <option v-for="tipo in arrTiposGasto" :key="tipo.codigo" :value="tipo.codigo">{{ tipo.codigo }} - {{ tipo.nombre }}</option>
                </select>
            </div>
            <div class="form-control ejecucion-gastos__filtro-doble">
                <span class="form-label">Medio de pago</span>
                <div class="segmentado" role="radiogroup" aria-label="Medio de pago">
                    <button v-for="(nombre, codigo) in medios" :key="codigo" type="button" role="radio" :aria-checked="objFiltros.medio_pago == codigo"
                        :class="{ 'segmentado--activo': objFiltros.medio_pago == codigo }" @click="objFiltros.medio_pago = codigo">{{ nombre }}</button>
                </div>
            </div>
            <!-- Segunda fila: la sección presupuestal (de redglobal), la dependencia, el clasificador y las fuentes. -->
            <div class="form-control">
                <label class="form-label" for="ejecucion-unidad">Sección presupuestal</label>
                <select id="ejecucion-unidad" v-model="objFiltros.unidad" @change="objFiltros.seccion = ''">
                    <option v-if="arrUnidades.length > 1" value="">Todas</option>
                    <option v-for="unidad in arrUnidades" :key="unidad.codigo" :value="unidad.codigo">{{ unidad.codigo }} - {{ unidad.nombre }}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="ejecucion-seccion">Dependencia</label>
                <select id="ejecucion-seccion" v-model="objFiltros.seccion">
                    <option value="">Todas</option>
                    <option v-for="seccion in arrSecciones" :key="seccion.codigo" :value="seccion.codigo">{{ seccion.codigo }} - {{ seccion.nombre }}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="ejecucion-clasificador">Clasificador</label>
                <select id="ejecucion-clasificador" v-model="objFiltros.clasificador">
                    <option value="">Ninguno</option>
                    <option v-for="clasificador in arrClasificadores" :key="clasificador.codigo" :value="clasificador.codigo">{{ clasificador.nombre }}</option>
                </select>
            </div>
            <div class="form-control ejecucion-gastos__filtro-fuentes">
                <span class="form-label">Fuentes <span class="celda-secundaria">(ninguna elegida: todas)</span></span>
                <details class="ejecucion-gastos__fuentes" ref="fuentes">
                    <summary>
                        <span v-if="!objFiltros.fuentes.length">Todas las fuentes de {{ strVigencia }}</span>
                        <span v-else class="ejecucion-gastos__elegidas">
                            <span v-for="fuente in objFiltros.fuentes" :key="fuente" class="ejecucion-gastos__ficha" :title="nombreFuente(fuente)">
                                {{ fuente }}
                                <button type="button" aria-label="Quitar la fuente" @click.prevent.stop="quitarFuente(fuente)">×</button>
                            </span>
                        </span>
                    </summary>
                    <div class="ejecucion-gastos__lista">
                        <input type="search" v-model="strBuscarFuente" placeholder="Buscar por código o nombre">
                        <label v-for="fuente in fuentesVisibles" :key="fuente.codigo">
                            <input type="checkbox" :value="fuente.codigo" v-model="objFiltros.fuentes">
                            <strong>{{ fuente.codigo }}</strong> {{ fuente.nombre }}
                        </label>
                        <span v-if="!fuentesVisibles.length" class="celda-secundaria">Ninguna fuente coincide.</span>
                    </div>
                </details>
            </div>
        </div>
        <div class="d-flex justify-end gap-2">
            <button type="button" class="btn btn-white" :disabled="blnCargando" @click="limpiar()">Limpiar filtros</button>
            <button type="button" class="btn btn-primary" :disabled="blnCargando" @click="generar()">{{ blnCargando ? 'Generando…' : 'Generar' }}</button>
        </div>
    </section>

    <section v-if="blnGenerado" class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Resumen</h2>
            <span class="panel-formulario__etiqueta">{{ strRango }}</span>
        </header>
        <div class="resumen-modificacion" :class="{ 'resumen-modificacion--cargando': blnCargando }">
            <div class="resumen-modificacion__cifra">
                <span>Definitivo</span>
                <strong>${{ formato(objTotal.definitivo) }}</strong>
                <span class="celda-secundaria">Inicial ${{ formato(objTotal.inicial) }}</span>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Disponibilidad</span>
                <strong>${{ formato(objTotal.cdp) }}</strong>
                <span class="celda-secundaria">{{ porcentaje(objTotal.cdp) }} del definitivo</span>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Compromisos</span>
                <strong>${{ formato(objTotal.rp) }}</strong>
                <span class="celda-secundaria">{{ porcentaje(objTotal.rp) }} del definitivo</span>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Obligaciones</span>
                <strong>${{ formato(objTotal.cxp) }}</strong>
                <span class="celda-secundaria">Pagos ${{ formato(objTotal.egreso) }}</span>
            </div>
            <div class="resumen-modificacion__cifra" :class="objTotal.saldo < 0 ? 'resumen-modificacion__cifra--error' : ''">
                <span>Saldo por disponer</span>
                <strong>${{ formato(objTotal.saldo) }}</strong>
                <span class="celda-secundaria">{{ intAlertas }} {{ intAlertas == 1 ? 'rubro' : 'rubros' }} en amarillo</span>
            </div>
        </div>
    </section>

    <section v-if="blnGenerado" class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Ejecución</h2>
            <span class="panel-formulario__etiqueta">{{ filasVisibles.length }} filas</span>
        </header>
        <div class="captura-ingresos__herramientas ejecucion-gastos__herramientas">
            <div class="form-control">
                <label class="form-label" for="ejecucion-buscar">Buscar</label>
                <input id="ejecucion-buscar" type="search" v-model="strBuscar" placeholder="Rubro, nombre, proyecto o fuente">
            </div>
            <div class="form-control">
                <span class="form-label">Mostrar</span>
                <div class="segmentado" role="radiogroup" aria-label="Mostrar">
                    <button v-for="(nombre, codigo) in clases" :key="codigo" type="button" role="radio" :aria-checked="strClase == codigo"
                        :class="{ 'segmentado--activo': strClase == codigo }" @click="strClase = codigo">{{ nombre }}</button>
                </div>
            </div>
            <div class="form-control">
                <span class="form-label">Filas</span>
                <div class="segmentado" role="radiogroup" aria-label="Filas">
                    <button v-for="(nombre, codigo) in vistas" :key="codigo" type="button" role="radio" :aria-checked="strVista == codigo"
                        :class="{ 'segmentado--activo': strVista == codigo }" @click="strVista = codigo">{{ nombre }}</button>
                </div>
            </div>
        </div>
        <div class="ejecucion-gastos__contenedor">
            <table class="table fw-normal ejecucion-gastos__tabla">
                <thead>
                    <tr>
                        <th>Rubro</th>
                        <th>Nombre</th>
                        <th>Fuente</th>
                        <th>Nombre de la fuente</th>
                        <th v-if="blnRed" title="Sección presupuestal">Sección</th>
                        <th title="Dependencia">Dep.</th>
                        <th title="Vigencia del gasto">Vig.</th>
                        <th>Medio</th>
                        <th v-for="columna in columnas" :key="columna.clave" class="text-right">{{ columna.nombre }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(fila, indice) in filasVisibles" :key="indice"
                        :class="[fila.tipo == 'A' ? 'ejecucion-gastos__mayor ejecucion-gastos__mayor--' + fila.nivel : '', { 'ejecucion-gastos__alerta': fila.alerta }]">
                        <td class="text-nowrap" :style="{ paddingLeft: (0.5 + fila.profundidad * 0.6) + 'rem' }"
                            :class="{ 'ejecucion-gastos__doble-clic': fila.tipo == 'C' }" :title="fila.tipo == 'C' ? 'Doble clic: auxiliar del rubro' : ''"
                            @dblclick="auxiliarRubro(fila)">{{ fila.codigo }}</td>
                        <td>{{ fila.nombre }}</td>
                        <td class="text-nowrap">{{ fila.fuente }}</td>
                        <td class="ejecucion-gastos__nombre-fuente">{{ fila.nombre_fuente }}</td>
                        <td v-if="blnRed" class="text-nowrap" :title="fila.nombre_unidad">{{ fila.unidad }}</td>
                        <td>{{ fila.seccion }}</td>
                        <td>{{ fila.vigencia_gasto }}</td>
                        <td>{{ fila.medio_pago }}</td>
                        <td v-for="columna in columnas" :key="columna.clave" class="text-right text-nowrap"
                            :class="{ 'ejecucion-gastos__doble-clic': fila.tipo == 'C' && columna.comprobante, 'text-danger': fila.valores[columna.clave] < 0 }"
                            :title="fila.tipo == 'C' && columna.comprobante ? 'Doble clic: comprobantes' : ''"
                            @dblclick="columna.comprobante && auxiliarComprobantes(fila, columna.comprobante)">{{ formato(fila.valores[columna.clave]) }}</td>
                    </tr>
                </tbody>
                <tfoot v-if="arrFilas.length">
                    <tr v-for="total in arrTotales" :key="total.nombre">
                        <th :colspan="blnRed ? 8 : 7">{{ total.nombre }}</th>
                        <th v-for="columna in columnas" :key="columna.clave" class="text-right text-nowrap">{{ formato(total.valores[columna.clave]) }}</th>
                    </tr>
                </tfoot>
            </table>
            <p v-if="blnCargando" class="text-center">Cargando…</p>
            <div v-else-if="!arrFilas.length" class="panel-formulario__vacio">
                <strong>Sin ejecución</strong>
                <span>No hay presupuesto ni movimientos de gastos con estos filtros.</span>
            </div>
            <div v-else-if="!filasVisibles.length" class="panel-formulario__vacio">
                <strong>Ninguna fila coincide</strong>
                <span>Cambie la búsqueda o lo que se muestra.</span>
            </div>
        </div>
    </section>
</div>
<?php footerAdmin($data); ?>
