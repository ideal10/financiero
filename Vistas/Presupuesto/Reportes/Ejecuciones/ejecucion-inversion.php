<?php
/**
 * Presupuesto > Reportes > Ejecución de inversión: los filtros (con sector,
 * programa, subprograma, producto y nivel), el resumen y la tabla de la
 * ejecución de inversión con sus niveles y el total. Estilos: "Pantallas en
 * paneles", "Ejecución presupuestal de gastos - General" y "Ejecución
 * presupuestal de inversión" de css/style.css; datos y métodos:
 * assets/js/Presupuesto/Reportes/Ejecuciones/ejecucion_inversion.js.
 */
headerAdmin($data);
?>
<div class="pantalla-paneles">
    <p class="nota-ayuda">
        Lo apropiado y lo ejecutado en inversión entre dos fechas, por sector, programa, subprograma, producto, programático y proyecto.
        Con un nivel, el árbol llega hasta ahí y esas filas son las de detalle.
        Doble clic en un proyecto abre su auxiliar; en disponibilidad, compromisos, obligaciones o pagos, los comprobantes.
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
            <!-- Primera fila: el rango, la vigencia del gasto, el nivel y el medio de pago. -->
            <div class="form-control">
                <label class="form-label" for="inversion-fecha-inicial">Fecha inicial<span class="text-danger">*</span></label>
                <input id="inversion-fecha-inicial" type="date" v-model="objFiltros.fecha_inicial" @change="cambiarVigencia()">
                <span v-if="objErrores.fecha_inicial" class="text-danger celda-secundaria">{{ objErrores.fecha_inicial[0] }}</span>
            </div>
            <div class="form-control">
                <label class="form-label" for="inversion-fecha-final">Fecha final<span class="text-danger">*</span></label>
                <input id="inversion-fecha-final" type="date" v-model="objFiltros.fecha_final" @change="cambiarVigencia()">
                <span v-if="objErrores.fecha_final" class="text-danger celda-secundaria">{{ objErrores.fecha_final[0] }}</span>
            </div>
            <div class="form-control">
                <label class="form-label" for="inversion-vigencia-gasto">Vigencia del gasto</label>
                <select id="inversion-vigencia-gasto" v-model="objFiltros.vigencia_gasto">
                    <option value="">Todas</option>
                    <option v-for="vigencia in arrVigenciasGasto" :key="vigencia.codigo" :value="vigencia.codigo">{{ vigencia.codigo }} - {{ vigencia.nombre }}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="inversion-nivel">Nivel</label>
                <select id="inversion-nivel" v-model="objFiltros.nivel">
                    <option value="0">Todos (hasta el proyecto)</option>
                    <option v-for="(nombre, nivel) in objNiveles" :key="nivel" :value="nivel">{{ nombre }}</option>
                </select>
            </div>
            <div class="form-control ejecucion-gastos__filtro-doble">
                <span class="form-label">Medio de pago</span>
                <div class="segmentado" role="radiogroup" aria-label="Medio de pago">
                    <button v-for="(nombre, codigo) in medios" :key="codigo" type="button" role="radio" :aria-checked="objFiltros.medio_pago == codigo"
                        :class="{ 'segmentado--activo': objFiltros.medio_pago == codigo }" @click="objFiltros.medio_pago = codigo">{{ nombre }}</button>
                </div>
            </div>
            <!-- Segunda fila: la sección presupuestal (de redglobal), la dependencia, el clasificador de gastos y las fuentes. -->
            <div class="form-control">
                <label class="form-label" for="inversion-unidad">Sección presupuestal</label>
                <select id="inversion-unidad" v-model="objFiltros.unidad" @change="objFiltros.seccion = ''">
                    <option v-if="arrUnidades.length > 1" value="">Todas</option>
                    <option v-for="unidad in arrUnidades" :key="unidad.codigo" :value="unidad.codigo">{{ unidad.codigo }} - {{ unidad.nombre }}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="inversion-seccion">Dependencia</label>
                <select id="inversion-seccion" v-model="objFiltros.seccion">
                    <option value="">Todas</option>
                    <option v-for="seccion in arrSecciones" :key="seccion.codigo" :value="seccion.codigo">{{ seccion.codigo }} - {{ seccion.nombre }}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label" for="inversion-clasificador">Clasificador</label>
                <select id="inversion-clasificador" v-model="objFiltros.clasificador">
                    <option value="">Ninguno</option>
                    <option v-for="clasificador in arrClasificadores" :key="clasificador.codigo" :value="clasificador.codigo">{{ clasificador.nombre }}</option>
                </select>
                <span v-if="objErrores.clasificador" class="text-danger celda-secundaria">{{ objErrores.clasificador[0] }}</span>
            </div>
            <div class="form-control ejecucion-gastos__filtro-fuentes">
                <span class="form-label">Fuentes <span class="celda-secundaria">(ninguna elegida: todas)</span></span>
                <selector-codigos v-model="objFiltros.fuentes" :opciones="arrFuentes" :vacio="'Todas las fuentes de ' + strVigencia"></selector-codigos>
            </div>
            <!-- Tercera fila: los niveles del programático, en cascada. -->
            <div class="form-control">
                <span class="form-label">Sectores</span>
                <selector-codigos v-model="objFiltros.sectores" :opciones="arrSectores" vacio="Todos"></selector-codigos>
            </div>
            <div class="form-control">
                <span class="form-label">Programas</span>
                <selector-codigos v-model="objFiltros.programas" :opciones="programasVisibles" vacio="Todos"></selector-codigos>
            </div>
            <div class="form-control ejecucion-gastos__filtro-doble">
                <span class="form-label">Subprogramas</span>
                <selector-codigos v-model="objFiltros.subprogramas" :opciones="subprogramasVisibles" vacio="Todos"></selector-codigos>
            </div>
            <div class="form-control ejecucion-gastos__filtro-doble">
                <span class="form-label">Productos</span>
                <selector-codigos v-model="objFiltros.productos" :opciones="productosVisibles" vacio="Todos"></selector-codigos>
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
                <span class="celda-secundaria">{{ intAlertas }} {{ intAlertas == 1 ? 'fila' : 'filas' }} en amarillo</span>
            </div>
        </div>
    </section>

    <section v-if="blnGenerado" class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Ejecución</h2>
            <span class="panel-formulario__etiqueta">{{ filasVisibles.length }} filas</span>
        </header>
        <div class="captura-ingresos__herramientas ejecucion-inversion__herramientas">
            <div class="form-control">
                <label class="form-label" for="inversion-buscar">Buscar</label>
                <input id="inversion-buscar" type="search" v-model="strBuscar" placeholder="Código, nombre, proyecto o fuente">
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
                        <th>Código</th>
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
                            :class="{ 'ejecucion-gastos__doble-clic': esProyecto(fila) }" :title="esProyecto(fila) ? 'Doble clic: auxiliar del proyecto' : ''"
                            @dblclick="auxiliarRubro(fila)">{{ fila.codigo }}</td>
                        <td>{{ fila.nombre }}</td>
                        <td class="text-nowrap">{{ fila.fuente }}</td>
                        <td class="ejecucion-gastos__nombre-fuente">{{ fila.nombre_fuente }}</td>
                        <td v-if="blnRed" class="text-nowrap" :title="fila.nombre_unidad">{{ fila.unidad }}</td>
                        <td>{{ fila.seccion }}</td>
                        <td>{{ fila.vigencia_gasto }}</td>
                        <td>{{ fila.medio_pago }}</td>
                        <td v-for="columna in columnas" :key="columna.clave" class="text-right text-nowrap"
                            :class="{ 'ejecucion-gastos__doble-clic': esProyecto(fila) && columna.comprobante, 'text-danger': fila.valores[columna.clave] < 0 }"
                            :title="esProyecto(fila) && columna.comprobante ? 'Doble clic: comprobantes' : ''"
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
                <span>No hay presupuesto ni movimientos de inversión con estos filtros.</span>
            </div>
            <div v-else-if="!filasVisibles.length" class="panel-formulario__vacio">
                <strong>Ninguna fila coincide</strong>
                <span>Cambie la búsqueda o lo que se muestra.</span>
            </div>
        </div>
    </section>
</div>
<?php footerAdmin($data); ?>
