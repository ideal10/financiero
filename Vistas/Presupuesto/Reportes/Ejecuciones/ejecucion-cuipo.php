<?php
/**
 * Presupuesto > Reportes > Ejecución Presupuestal Cuipo: los filtros, el
 * resumen y la tabla de la inversión, con el presupuesto por proyecto y la
 * ejecución por cuenta CCPET y CPC. Estilos: "Pantallas en paneles",
 * "Ejecución presupuestal de gastos - General", "Ejecución presupuestal de
 * ingresos" y "Ejecución CUIPO" de css/style.css; datos y métodos:
 * assets/js/Presupuesto/Reportes/Ejecuciones/ejecucion_cuipo.js.
 */
headerAdmin($data);
?>
<div class="pantalla-paneles">
    <p class="nota-ayuda">
        La inversión entre dos fechas. El presupuesto se registra por proyecto, sin cuenta: por eso lo llevan los proyectos y, debajo, va lo ejecutado en cada cuenta CCPET.
        Si una cuenta tiene varios CPC, se abre una fila por cada uno; si tiene uno solo, va en su columna.
        Doble clic en disponibilidad, compromisos, obligaciones o pagos abre los comprobantes; en un proyecto, su auxiliar.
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
            <!-- Primera fila: el rango, la sección presupuestal (de redglobal), la dependencia y el medio de pago. -->
            <div class="form-control">
                <label class="form-label" for="cuipo-fecha-inicial">Fecha inicial<span class="text-danger">*</span></label>
                <input id="cuipo-fecha-inicial" type="date" v-model="objFiltros.fecha_inicial" @change="cambiarVigencia()">
                <span v-if="objErrores.fecha_inicial" class="text-danger celda-secundaria">{{ objErrores.fecha_inicial[0] }}</span>
            </div>
            <div class="form-control">
                <label class="form-label" for="cuipo-fecha-final">Fecha final<span class="text-danger">*</span></label>
                <input id="cuipo-fecha-final" type="date" v-model="objFiltros.fecha_final" @change="cambiarVigencia()">
                <span v-if="objErrores.fecha_final" class="text-danger celda-secundaria">{{ objErrores.fecha_final[0] }}</span>
            </div>
            <div class="form-control">
                <label class="form-label" for="cuipo-unidad">Sección presupuestal</label>
                <select id="cuipo-unidad" v-model="objFiltros.unidad" @change="objFiltros.seccion = ''">
                    <option v-if="arrUnidades.length > 1" value="">Todas</option>
                    <option v-for="unidad in arrUnidades" :key="unidad.codigo" :value="unidad.codigo">{{ unidad.codigo }} - {{ unidad.nombre }}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="cuipo-seccion">Dependencia</label>
                <select id="cuipo-seccion" v-model="objFiltros.seccion">
                    <option value="">Todas</option>
                    <option v-for="seccion in arrSecciones" :key="seccion.codigo" :value="seccion.codigo">{{ seccion.codigo }} - {{ seccion.nombre }}</option>
                </select>
            </div>
            <div class="form-control ejecucion-gastos__filtro-doble">
                <span class="form-label">Situación de fondos</span>
                <div class="segmentado" role="radiogroup" aria-label="Situación de fondos">
                    <button v-for="(nombre, codigo) in medios" :key="codigo" type="button" role="radio" :aria-checked="objFiltros.medio_pago == codigo"
                        :class="{ 'segmentado--activo': objFiltros.medio_pago == codigo }" @click="objFiltros.medio_pago = codigo">{{ nombre }}</button>
                </div>
            </div>
            <!-- Segunda fila: la vigencia del gasto, el clasificador de gastos, las fuentes y los botones. -->
            <div class="form-control">
                <label class="form-label" for="cuipo-vigencia-gasto">Vigencia del gasto</label>
                <select id="cuipo-vigencia-gasto" v-model="objFiltros.vigencia_gasto">
                    <option value="">Todas</option>
                    <option v-for="vigencia in arrVigenciasGasto" :key="vigencia.codigo" :value="vigencia.codigo">{{ vigencia.codigo }} - {{ vigencia.nombre }}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="cuipo-clasificador">Clasificador</label>
                <select id="cuipo-clasificador" v-model="objFiltros.clasificador">
                    <option value="">Ninguno</option>
                    <option v-for="clasificador in arrClasificadores" :key="clasificador.codigo" :value="clasificador.codigo">{{ clasificador.nombre }}</option>
                </select>
                <span v-if="objErrores.clasificador" class="text-danger celda-secundaria">{{ objErrores.clasificador[0] }}</span>
            </div>
            <div class="form-control ejecucion-gastos__filtro-doble">
                <span class="form-label">Fuentes <span class="celda-secundaria">(ninguna elegida: todas las de {{ strVigencia }})</span></span>
                <selector-multiple v-model="objFiltros.fuentes" :opciones="arrFuentes" vacio="Todas las fuentes"></selector-multiple>
            </div>
            <div class="ejecucion-dependencia__acciones">
                <button type="button" class="btn btn-white" :disabled="blnCargando" @click="limpiar()">Limpiar filtros</button>
                <button type="button" class="btn btn-primary" :disabled="blnCargando" @click="generar()">{{ blnCargando ? 'Generando…' : 'Generar' }}</button>
            </div>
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
                <span class="celda-secundaria">{{ porcentajeDelDefinitivo(objTotal.cdp) }} del definitivo</span>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Compromisos</span>
                <strong>${{ formato(objTotal.rp) }}</strong>
                <span class="celda-secundaria">{{ porcentajeDelDefinitivo(objTotal.rp) }} del definitivo</span>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Obligaciones</span>
                <strong>${{ formato(objTotal.cxp) }}</strong>
                <span class="celda-secundaria">Pagos ${{ formato(objTotal.egreso) }}</span>
            </div>
            <div class="resumen-modificacion__cifra" :class="objTotal.saldo < 0 ? 'resumen-modificacion__cifra--error' : ''">
                <span>Saldo por disponer</span>
                <strong>${{ formato(objTotal.saldo) }}</strong>
                <span class="celda-secundaria">{{ intAlertas }} {{ intAlertas == 1 ? 'fila' : 'filas' }} en amarillo</span>
            </div>
        </div>
    </section>

    <section v-if="blnGenerado" class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Ejecución</h2>
            <span class="panel-formulario__etiqueta">{{ filasVisibles.length }} filas</span>
        </header>
        <div class="captura-ingresos__herramientas ejecucion-ingresos__herramientas ejecucion-cuipo__herramientas">
            <div class="form-control">
                <span class="form-label">Agrupar</span>
                <div class="segmentado" role="radiogroup" aria-label="Agrupar">
                    <button v-for="(nombre, codigo) in objAgrupaciones" :key="codigo" type="button" role="radio" :disabled="blnCargando" :aria-checked="objGenerado.agrupar == codigo"
                        :class="{ 'segmentado--activo': objGenerado.agrupar == codigo }" @click="agrupar(codigo)">{{ nombre }}</button>
                </div>
            </div>
            <div class="form-control">
                <label class="form-label" for="cuipo-buscar">Buscar</label>
                <input id="cuipo-buscar" type="search" v-model="strBuscar" placeholder="Proyecto, BPIN, cuenta, CPC o fuente">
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
            <table class="table fw-normal ejecucion-gastos__tabla ejecucion-cuipo__tabla">
                <thead>
                    <tr>
                        <th>{{ objGenerado.agrupar == 'cuenta' ? 'Cuenta CCPET / Proyecto' : 'Proyecto / Cuenta CCPET' }}</th>
                        <th>Nombre</th>
                        <th>CPC</th>
                        <th>Fuente</th>
                        <th v-if="blnRed" title="Sección presupuestal">Sección</th>
                        <th title="Dependencia">Dep.</th>
                        <th title="Vigencia del gasto">Vig.</th>
                        <th title="Situación de fondos">Medio</th>
                        <th v-for="columna in columnas" :key="columna.clave" class="text-right">{{ columna.nombre }}</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(fila, indice) in filasVisibles" :key="indice"
                        :class="{ 'ejecucion-gastos__mayor': fila.tipo == 'A' || !fila.profundidad, 'ejecucion-ingresos__cpc': fila.tipo == 'P', 'ejecucion-gastos__alerta': fila.alerta }">
                        <td class="text-nowrap" :style="{ paddingLeft: (0.5 + fila.profundidad * 0.8) + 'rem' }"
                            :class="{ 'ejecucion-gastos__doble-clic': fila.tipo == 'R' }" :title="fila.tipo == 'R' ? 'Doble clic: auxiliar del proyecto' : ''"
                            @dblclick="auxiliarProyecto(fila)">{{ fila.codigo }}</td>
                        <td>{{ fila.nombre }}</td>
                        <td :title="fila.nombre_cpc">{{ fila.tipo == 'P' ? '' : fila.cpc }}</td>
                        <td class="text-nowrap" :title="fila.nombre_fuente">{{ fila.fuente }}</td>
                        <td v-if="blnRed" class="text-nowrap" :title="nombreUnidad(fila.unidad)">{{ fila.unidad }}</td>
                        <td>{{ fila.seccion }}</td>
                        <td>{{ fila.vigencia_gasto }}</td>
                        <td>{{ fila.medio_pago }}</td>
                        <td v-for="columna in columnas" :key="columna.clave" class="text-right text-nowrap"
                            :class="{ 'text-danger': fila.valores[columna.clave] < 0, 'ejecucion-gastos__doble-clic': abreComprobantes(fila, columna) }"
                            :title="abreComprobantes(fila, columna) ? 'Doble clic: comprobantes' : ''"
                            @dblclick="auxiliarComprobantes(fila, columna)">{{ fila.valores[columna.clave] === null ? '' : formato(fila.valores[columna.clave]) }}</td>
                    </tr>
                </tbody>
                <tfoot v-if="arrFilas.length">
                    <tr>
                        <th :colspan="intColumnasTexto">Total inversión</th>
                        <th v-for="columna in columnas" :key="columna.clave" class="text-right text-nowrap">{{ formato(objTotal[columna.clave]) }}</th>
                    </tr>
                </tfoot>
            </table>
            <p v-if="blnCargando" class="text-center">Cargando…</p>
            <div v-else-if="!arrFilas.length" class="panel-formulario__vacio">
                <strong>Sin ejecución</strong>
                <span>No hay presupuesto ni ejecución de inversión con estos filtros.</span>
            </div>
            <div v-else-if="!filasVisibles.length" class="panel-formulario__vacio">
                <strong>Ninguna fila coincide</strong>
                <span>Cambie la búsqueda o las filas que se muestran.</span>
            </div>
        </div>
    </section>
</div>
<?php footerAdmin($data); ?>
