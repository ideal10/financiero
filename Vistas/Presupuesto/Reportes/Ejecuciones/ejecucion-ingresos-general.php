<?php
/**
 * Presupuesto > Reportes > Ejecución de ingresos: los filtros, el resumen y la
 * tabla de la ejecución (los mayores, los rubros por fuente y el desglose de
 * sus recaudos por CPC). Estilos: "Pantallas en paneles", "Ejecución
 * presupuestal de gastos - General" y "Ejecución presupuestal de ingresos" de
 * css/style.css; datos y métodos:
 * assets/js/Presupuesto/Reportes/Ejecuciones/ejecucion_ingresos_general.js.
 */
headerAdmin($data);
?>
<div class="pantalla-paneles">
    <p class="nota-ayuda">
        Lo presupuestado y lo recaudado de los ingresos entre dos fechas, de las bases de la red que entran al CUIPO.
        Debajo de cada rubro va el desglose de sus recaudos por CPC. Doble clic en un rubro o en un CPC abre su auxiliar.
    </p>
    <p v-if="arrSinLeer.length" class="nota-ayuda nota-ayuda--alerta">
        No se pudo leer la sección presupuestal {{ arrSinLeer.join(', ') }}: su ejecución no está incluida.
    </p>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Filtros</h2>
        </header>
        <div class="panel-formulario__rejilla ejecucion-gastos__filtros">
            <!-- Primera fila: el rango, la vigencia del gasto, el nivel y el medio de pago. -->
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
                <label class="form-label" for="ejecucion-nivel">Nivel</label>
                <select id="ejecucion-nivel" v-model="objFiltros.nivel">
                    <option value="">Todos</option>
                    <option v-for="nivel in arrNiveles" :key="nivel" :value="nivel">Hasta el {{ nivel }}</option>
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
                <label class="form-label" for="ejecucion-clasificador">Clasificador de ingresos</label>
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
                <span>Presupuesto inicial</span>
                <strong>${{ formato(objTotal.inicial) }}</strong>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Definitivo</span>
                <strong>${{ formato(objTotal.definitivo) }}</strong>
                <span class="celda-secundaria">Adiciones ${{ formato(objTotal.adicion) }} · reducciones ${{ formato(objTotal.reduccion) }}</span>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Recaudos</span>
                <strong>${{ formato(objTotal.recaudo) }}</strong>
                <span class="celda-secundaria">{{ porcentaje(objTotal.porcentaje) }} del definitivo</span>
            </div>
            <div class="resumen-modificacion__cifra" :class="objTotal.saldo < 0 ? 'resumen-modificacion__cifra--error' : ''">
                <span>Saldo por recaudar</span>
                <strong>${{ formato(objTotal.saldo) }}</strong>
                <span class="celda-secundaria">{{ objTotal.saldo < 0 ? 'Se recaudó más de lo presupuestado' : 'Por recaudar' }}</span>
            </div>
        </div>
    </section>

    <section v-if="blnGenerado" class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Ejecución</h2>
            <span class="panel-formulario__etiqueta">{{ filasVisibles.length }} filas</span>
        </header>
        <div class="captura-ingresos__herramientas ejecucion-ingresos__herramientas">
            <div class="form-control">
                <label class="form-label" for="ejecucion-buscar">Buscar</label>
                <input id="ejecucion-buscar" type="search" v-model="strBuscar" placeholder="Rubro, nombre, fuente o CPC">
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
                        <th v-if="blnClasificadores">Clasificador</th>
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
                        :class="{ 'ejecucion-gastos__mayor': fila.tipo == 'A', 'ejecucion-ingresos__cpc': fila.tipo == 'P' }">
                        <td class="text-nowrap" :style="{ paddingLeft: (0.5 + fila.profundidad * 0.6) + 'rem' }"
                            :class="{ 'ejecucion-gastos__doble-clic': fila.tipo != 'A' }" :title="fila.tipo != 'A' ? 'Doble clic: auxiliar del rubro' : ''"
                            @dblclick="auxiliar(fila)">{{ fila.tipo == 'P' ? 'CPC ' + fila.cpc : fila.codigo }}</td>
                        <td>{{ fila.tipo == 'P' ? fila.nombre_cpc : fila.nombre }}</td>
                        <td v-if="blnClasificadores" :title="fila.nombre_clasificador">{{ fila.clasificador }}</td>
                        <td class="text-nowrap">{{ fila.fuente }}</td>
                        <td class="ejecucion-gastos__nombre-fuente">{{ fila.nombre_fuente }}</td>
                        <td v-if="blnRed" class="text-nowrap" :title="nombreUnidad(fila.unidad)">{{ fila.unidad }}</td>
                        <td :title="fila.nombre_seccion">{{ fila.seccion }}</td>
                        <td>{{ fila.vigencia_gasto }}</td>
                        <td>{{ fila.medio_pago }}</td>
                        <td v-for="columna in columnas" :key="columna.clave" class="text-right text-nowrap"
                            :class="{ 'text-danger': fila.tipo != 'P' && fila.valores[columna.clave] < 0 }">{{ valor(fila, columna) }}</td>
                    </tr>
                </tbody>
                <tfoot v-if="arrFilas.length">
                    <tr>
                        <th :colspan="intColumnasTexto">Total ingresos</th>
                        <th v-for="columna in columnas" :key="columna.clave" class="text-right text-nowrap">{{ columna.porcentaje ? porcentaje(objTotal[columna.clave]) : formato(objTotal[columna.clave]) }}</th>
                    </tr>
                </tfoot>
            </table>
            <p v-if="blnCargando" class="text-center">Cargando…</p>
            <div v-else-if="!arrFilas.length" class="panel-formulario__vacio">
                <strong>Sin ejecución</strong>
                <span>No hay presupuesto ni recaudos de ingresos con estos filtros.</span>
            </div>
            <div v-else-if="!filasVisibles.length" class="panel-formulario__vacio">
                <strong>Ninguna fila coincide</strong>
                <span>Cambie la búsqueda o las filas que se muestran.</span>
            </div>
        </div>
    </section>
</div>
<?php footerAdmin($data); ?>
