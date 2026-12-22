<?php
/**
 * Presupuesto > Reportes > Ejecución de ingresos: los filtros, el resumen y
 * las pestañas de la tabla (por sección y dependencia), las gráficas y el
 * pronóstico del SGP. Estilos: "Ejecución presupuestal de gastos - General",
 * "Ejecución de gastos por dependencia" y "Ejecución de ingresos por
 * dependencia" de css/style.css; datos y métodos:
 * assets/js/Presupuesto/Reportes/Ejecuciones/ejecucion_ingresos_dependencia.js.
 */
headerAdmin($data);
?>
<div class="pantalla-paneles">
    <p v-if="!objAvisosCerrados.ayuda" class="nota-ayuda nota-ayuda--cerrable">
        <button type="button" class="nota-ayuda__cerrar" aria-label="Cerrar aviso" title="Cerrar" @click="cerrarAviso('ayuda')">×</button>
        Lo presupuestado y lo recaudado de los ingresos entre dos fechas, por sección presupuestal y dependencia, con sus gráficas y el pronóstico del SGP.
        Doble clic en el rubro abre su auxiliar. Las filas en amarillo tienen el definitivo negativo.
    </p>
    <p v-if="arrSinLeer.length && !objAvisosCerrados.sinLeer" class="nota-ayuda nota-ayuda--alerta nota-ayuda--cerrable">
        <button type="button" class="nota-ayuda__cerrar" aria-label="Cerrar aviso" title="Cerrar" @click="cerrarAviso('sinLeer')">×</button>
        No se pudo leer la sección presupuestal {{ arrSinLeer.join(', ') }}: su ejecución no está incluida.
    </p>

    <section class="panel-formulario" :class="{ 'panel-formulario--plegado': !blnFiltros }">
        <header v-show="blnFiltros" class="panel-formulario__encabezado">
            <h2>Filtros</h2>
        </header>
        <div v-show="blnFiltros" id="dependencia-filtros" class="panel-formulario__rejilla ejecucion-gastos__filtros">
            <div class="form-control">
                <label class="form-label" for="dependencia-fecha-inicial">Fecha inicial<span class="text-danger">*</span></label>
                <input id="dependencia-fecha-inicial" type="date" v-model="objFiltros.fecha_inicial" @change="cambiarVigencia()">
                <span v-if="objErrores.fecha_inicial" class="text-danger celda-secundaria">{{ objErrores.fecha_inicial[0] }}</span>
            </div>
            <div class="form-control">
                <label class="form-label" for="dependencia-fecha-final">Fecha final<span class="text-danger">*</span></label>
                <input id="dependencia-fecha-final" type="date" v-model="objFiltros.fecha_final">
                <span v-if="objErrores.fecha_final" class="text-danger celda-secundaria">{{ objErrores.fecha_final[0] }}</span>
            </div>
            <div class="form-control">
                <span class="form-label">Secciones presupuestales</span>
                <selector-multiple v-model="objFiltros.secciones" :opciones="objOpciones.bases" vacio="Todas"></selector-multiple>
            </div>
            <div class="form-control">
                <span class="form-label">Dependencias</span>
                <selector-multiple v-model="objFiltros.dependencias" :opciones="arrDependencias" vacio="Todas"></selector-multiple>
            </div>
            <div class="form-control ejecucion-gastos__filtro-doble">
                <span class="form-label">Situación (medio de pago)</span>
                <div class="segmentado" role="radiogroup" aria-label="Medio de pago">
                    <button v-for="(nombre, codigo) in medios" :key="codigo" type="button" role="radio" :aria-checked="objFiltros.medio_pago == codigo"
                        :class="{ 'segmentado--activo': objFiltros.medio_pago == codigo }" @click="objFiltros.medio_pago = codigo">{{ nombre }}</button>
                </div>
            </div>
            <div class="form-control">
                <span class="form-label">Vigencias del gasto</span>
                <selector-multiple v-model="objFiltros.vigencias_gasto" :opciones="objOpciones.vigencias_gasto" vacio="Todas"></selector-multiple>
            </div>
            <div class="form-control">
                <span class="form-label">Clasificadores</span>
                <selector-multiple v-model="objFiltros.clasificadores" :opciones="objOpciones.clasificadores" vacio="Ninguno"></selector-multiple>
                <span class="celda-secundaria">
                    Un clasificador es un catálogo con los rubros que usted elige, para sacar el reporte solo con ellos.
                    Se crean en <a href="<?= URL ?>/presupuesto/herramientas/clasificadores-ingresos/buscar" target="_blank" rel="noopener" title="Abrir los clasificadores de ingresos en otra pestaña">Herramientas &gt; Clasificadores de ingresos</a>.
                </span>
            </div>
            <div class="form-control ejecucion-gastos__filtro-fuentes">
                <span class="form-label">Fuentes <span class="celda-secundaria">(ninguna elegida: todas las de {{ strVigencia }})</span></span>
                <selector-multiple v-model="objFiltros.fuentes" :opciones="objOpciones.fuentes" vacio="Todas las fuentes"></selector-multiple>
            </div>
            <div class="ejecucion-dependencia__acciones ejecucion-ingresos-dependencia__acciones">
                <button type="button" class="btn btn-white" :disabled="blnCargando" @click="limpiar()">Limpiar filtros</button>
                <button type="button" class="btn btn-primary" :disabled="blnCargando" @click="generar()">{{ blnCargando ? 'Generando…' : 'Generar' }}</button>
            </div>
        </div>
        <button type="button" class="panel-formulario__plegar" :aria-expanded="blnFiltros" aria-controls="dependencia-filtros" @click="blnFiltros = !blnFiltros">
            <span>{{ blnFiltros ? 'Ocultar filtros' : 'Mostrar filtros' }}</span>
            <svg :class="{ 'panel-formulario__flecha--abierta': blnFiltros }" class="panel-formulario__flecha" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
    </section>

    <section v-if="blnGenerado" class="panel-formulario" :class="{ 'panel-formulario--plegado': !blnResumen }">
        <header v-show="blnResumen" class="panel-formulario__encabezado">
            <h2>Resumen</h2>
            <span class="panel-formulario__etiqueta">{{ strRango }}</span>
        </header>
        <div v-show="blnResumen" id="dependencia-resumen" class="resumen-modificacion" :class="{ 'resumen-modificacion--cargando': blnCargando }">
            <div class="resumen-modificacion__cifra">
                <span>Definitivo</span>
                <strong>${{ formato(objTotal.definitivo) }}</strong>
                <span class="celda-secundaria">Inicial ${{ formato(objTotal.inicial) }}</span>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Recaudo</span>
                <strong>${{ formato(objTotal.recaudo) }}</strong>
                <span class="celda-secundaria">{{ porcentaje(objTotal.recaudo, objTotal.definitivo) }} del definitivo</span>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Saldo por recaudar</span>
                <strong>${{ formato(objTotal.saldo) }}</strong>
                <span class="celda-secundaria">{{ porcentaje(objTotal.saldo, objTotal.definitivo) }} del definitivo</span>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Tiempo de respuesta</span>
                <strong>{{ blnCargandoGraficas ? '…' : (intTiempo / 1000).toFixed(1) + ' s' }}</strong>
                <span class="celda-secundaria">{{ objDatos.alertas }} {{ objDatos.alertas == 1 ? 'rubro' : 'rubros' }} en amarillo</span>
            </div>
        </div>
        <button type="button" class="panel-formulario__plegar" :aria-expanded="blnResumen" aria-controls="dependencia-resumen" @click="blnResumen = !blnResumen">
            <span>{{ blnResumen ? 'Ocultar resumen' : 'Mostrar resumen (' + strRango + ')' }}</span>
            <svg :class="{ 'panel-formulario__flecha--abierta': blnResumen }" class="panel-formulario__flecha" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
        </button>
    </section>

    <section v-if="blnGenerado" class="panel-formulario">
        <div class="opciones-tarjeta opciones-tarjeta--compacta" role="radiogroup" aria-label="Cómo ver la ejecución">
            <button v-for="(nombre, clave) in pestanas" :key="clave" type="button" role="radio" class="opciones-tarjeta__opcion"
                :class="{ 'opciones-tarjeta__opcion--activa': strPestana == clave }" :aria-checked="strPestana == clave" @click="strPestana = clave"><strong>{{ nombre }}</strong></button>
        </div>

        <!-- Tabla -->
        <div v-show="strPestana == 'tabla'">
            <div class="captura-ingresos__herramientas ejecucion-gastos__herramientas ejecucion-ingresos__herramientas">
                <div class="form-control">
                    <label class="form-label" for="dependencia-buscar">Buscar</label>
                    <input id="dependencia-buscar" type="search" v-model="strBuscar" placeholder="Rubro, nombre o fuente">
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
                <table class="table fw-normal ejecucion-gastos__tabla ejecucion-ingresos-dependencia__tabla">
                    <thead>
                        <tr>
                            <th>Rubro</th>
                            <th>Descripción</th>
                            <th v-for="columna in columnas" :key="columna.clave" class="text-right">{{ columna.nombre }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template v-for="fila in filasTabla" :key="fila.clave">
                            <tr v-if="fila.grupo == 'encabezado'" class="ejecucion-dependencia__grupo">
                                <td :colspan="2 + columnas.length">{{ fila.nombre }}</td>
                            </tr>
                            <tr v-else-if="fila.grupo == 'total'" class="ejecucion-dependencia__total">
                                <td></td>
                                <td>{{ fila.nombre }}</td>
                                <td v-for="columna in columnas" :key="columna.clave" class="text-right text-nowrap">{{ celda(fila, columna) }}</td>
                            </tr>
                            <tr v-else :class="{ 'ejecucion-gastos__mayor': fila.tipo == 'A', 'ejecucion-gastos__alerta': fila.alerta }">
                                <td class="text-nowrap" :style="{ paddingLeft: (0.5 + fila.profundidad * 0.6) + 'rem' }"
                                    :class="{ 'ejecucion-gastos__doble-clic': fila.tipo == 'C' }" :title="fila.tipo == 'C' ? rubroCompleto(fila) + ' · Doble clic: auxiliar del rubro' : ''"
                                    @dblclick="auxiliarRubro(fila)">{{ fila.codigo }}
                                    <button v-if="fila.tipo == 'C'" type="button" class="ejecucion-ingresos-dependencia__copiar" :aria-label="'Copiar el rubro ' + fila.codigo"
                                        title="Copiar el rubro" @click="copiarRubro(fila)" @dblclick.stop>{{ strCopiado == fila.clave ? 'Copiado' : 'Copiar' }}</button>
                                </td>
                                <td>{{ fila.nombre }}</td>
                                <td v-for="columna in columnas" :key="columna.clave" class="text-right text-nowrap" :class="{ 'text-danger': fila.valores[columna.clave] < 0 }">{{ celda(fila, columna) }}</td>
                            </tr>
                        </template>
                    </tbody>
                </table>
                <p v-if="blnCargando" class="text-center">Cargando…</p>
                <div v-else-if="!intRubros" class="panel-formulario__vacio">
                    <strong>Sin rubros</strong>
                    <span>No hay presupuesto ni movimientos de ingresos con estos filtros, o ninguno coincide con la búsqueda.</span>
                </div>
            </div>
        </div>

        <p v-if="strPestana != 'tabla' && blnCargandoGraficas" class="text-center">Armando las gráficas…</p>

        <!-- Gráficas -->
        <div v-if="strPestana == 'graficas' && graficas" class="ejecucion-dependencia__graficas">
            <figure><figcaption>Ejecución del periodo</figcaption><grafica :config="graficas.resumen"></grafica></figure>
            <figure><figcaption>Recaudado y por recaudar</figcaption><grafica :config="graficas.recaudado"></grafica></figure>
            <figure class="ejecucion-dependencia__ancha"><figcaption>Recaudo acumulado contra el definitivo</figcaption><grafica :config="graficas.acumulada"></grafica></figure>
            <figure><figcaption>Recaudo por mes</figcaption><grafica :config="graficas.mensual"></grafica></figure>
            <figure><figcaption>Definitivo y recaudo de cada mes</figcaption><grafica :config="graficas.comparacion"></grafica></figure>
            <figure class="ejecucion-dependencia__ancha"><figcaption>Adiciones y reducciones por mes</figcaption><grafica :config="graficas.modificaciones"></grafica></figure>
        </div>

        <!-- Pronóstico del SGP -->
        <div v-if="strPestana == 'predictivas' && pronostico">
            <div v-if="!pronostico.disponible" class="panel-formulario__vacio">
                <strong>Sin pronóstico</strong>
                <span>{{ pronostico.mensaje }}</span>
            </div>
            <template v-else>
                <p v-if="!objAvisosCerrados.pronostico" class="nota-ayuda nota-ayuda--cerrable">
                    <button type="button" class="nota-ayuda__cerrar" aria-label="Cerrar aviso" title="Cerrar" @click="cerrarAviso('pronostico')">×</button>
                    El recaudo que se espera del Sistema General de Participaciones (fuentes 1.2.4) hasta diciembre de {{ pronostico.anio }}, según los meses completos del rango y si el mes cierra trimestre.
                    Es una estimación: no conoce los giros ya programados.
                </p>
                <div class="resumen-modificacion">
                    <div class="resumen-modificacion__cifra">
                        <span>SGP recaudado en el rango</span>
                        <strong>${{ formato(pronostico.total_historico) }}</strong>
                    </div>
                    <div class="resumen-modificacion__cifra">
                        <span>Por recaudar a diciembre</span>
                        <strong>${{ formato(pronostico.total_proyectado) }}</strong>
                    </div>
                    <div class="resumen-modificacion__cifra">
                        <span>Total esperado</span>
                        <strong>${{ formato(pronostico.total) }}</strong>
                    </div>
                </div>
                <div class="ejecucion-dependencia__graficas">
                    <figure class="ejecucion-dependencia__ancha"><figcaption>Recaudo del SGP por mes</figcaption><grafica :config="graficas.sgp" :alto="340"></grafica></figure>
                </div>
                <p v-if="!pronostico.proyectados.length" class="celda-secundaria">El rango llega a diciembre: no quedan meses por proyectar.</p>
                <div v-else class="ejecucion-gastos__contenedor">
                    <table class="table fw-normal">
                        <thead><tr><th>Mes</th><th class="text-right">Proyectado</th><th class="text-right">Ya recaudado</th><th class="text-right">Por recaudar</th></tr></thead>
                        <tbody>
                            <tr v-for="mes in pronostico.proyectados" :key="mes.nombre">
                                <td>{{ mes.nombre }}</td>
                                <td class="text-right text-nowrap">{{ formato(mes.valor) }}</td>
                                <td class="text-right text-nowrap">{{ formato(mes.recaudado) }}</td>
                                <td class="text-right text-nowrap">{{ formato(mes.pendiente) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>
        </div>
    </section>
</div>
<?php footerAdmin($data); ?>
