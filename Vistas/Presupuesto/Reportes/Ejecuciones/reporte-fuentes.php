<?php
/**
 * Presupuesto > Reportes > Reporte por fuente de recursos: el presupuesto de
 * ingresos y de gastos de cada fuente, lo recaudado, lo pagado y las gráficas.
 * Estilos: los de reporte-pac.php y "Reporte por fuente de recursos" de
 * css/style.css; datos y métodos:
 * assets/js/Presupuesto/Reportes/Ejecuciones/reporte_fuentes.js.
 */
headerAdmin($data);
?>
<div class="pantalla-paneles">
    <p class="nota-ayuda">
        El presupuesto de cada fuente entre las dos fechas, con lo recaudado y lo pagado, según las ejecuciones de ingresos y de gastos.
        En rojo, lo que no cuadra entre ingresos y gastos. Lo pagado de otra vigencia no entra.
    </p>
    <p v-if="arrSinLeer.length" class="nota-ayuda">No se pudieron leer estas bases de la red, y sus valores no están incluidos: {{ arrSinLeer.join(', ') }}.</p>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Filtros</h2>
        </header>
        <div class="panel-formulario__rejilla ejecucion-gastos__filtros reporte-fuentes__filtros">
            <div class="form-control">
                <label class="form-label" for="fuentes-fecha-inicial">Fecha inicial<span class="text-danger">*</span></label>
                <input id="fuentes-fecha-inicial" type="date" v-model="objFiltros.fecha_inicial">
                <span v-if="objErrores.fecha_inicial" class="text-danger celda-secundaria">{{ objErrores.fecha_inicial[0] }}</span>
            </div>
            <div class="form-control">
                <label class="form-label" for="fuentes-fecha-final">Fecha final<span class="text-danger">*</span></label>
                <input id="fuentes-fecha-final" type="date" v-model="objFiltros.fecha_final">
                <span v-if="objErrores.fecha_final" class="text-danger celda-secundaria">{{ objErrores.fecha_final[0] }}</span>
            </div>
            <div class="form-control ejecucion-gastos__filtro-doble">
                <span class="form-label">Vigencia del gasto</span>
                <selector-multiple v-model="objFiltros.vigencia_gasto" :opciones="arrVigencias" vacio="Todas"></selector-multiple>
            </div>
            <div class="form-control ejecucion-gastos__filtro-doble">
                <span class="form-label">Fuentes</span>
                <selector-multiple v-model="objFiltros.fuentes" :opciones="arrFuentes" vacio="Todas"></selector-multiple>
            </div>
            <div class="ejecucion-dependencia__acciones">
                <button type="button" class="btn btn-primary" :disabled="blnCargando" @click="generar()">{{ blnCargando ? 'Generando…' : 'Generar' }}</button>
            </div>
        </div>
    </section>

    <section v-if="objGenerado" class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Resumen</h2>
            <span class="panel-formulario__etiqueta">{{ strRango }} · {{ arrFilas.length }} filas</span>
        </header>
        <div class="resumen-modificacion" :class="{ 'resumen-modificacion--cargando': blnCargando }">
            <div class="resumen-modificacion__cifra">
                <span>Definitivo ingresos</span>
                <strong>${{ formato(objTotales.definitivo_ingresos) }}</strong>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Definitivo gastos</span>
                <strong>${{ formato(objTotales.definitivo_gastos) }}</strong>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Recaudos</span>
                <strong>${{ formato(objTotales.recaudo) }}</strong>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Pagos</span>
                <strong>${{ formato(objTotales.pago) }}</strong>
            </div>
            <div class="resumen-modificacion__cifra" :class="{ 'resumen-modificacion__cifra--error': objTotales.diferencia < 0 }">
                <span>Diferencia</span>
                <strong>${{ formato(objTotales.diferencia) }}</strong>
                <span class="celda-secundaria">{{ objTotales.diferencia < 0 ? 'Se pagó más de lo recaudado' : 'Recaudo menos pago' }}</span>
            </div>
        </div>
    </section>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Fuentes</h2>
        </header>
        <div class="opciones-tarjeta opciones-tarjeta--compacta" role="radiogroup" aria-label="Cómo ver las fuentes">
            <button v-for="(nombre, clave) in pestanas" :key="clave" type="button" role="radio" class="opciones-tarjeta__opcion"
                :class="{ 'opciones-tarjeta__opcion--activa': strPestana == clave }" :aria-checked="strPestana == clave" @click="strPestana = clave"><strong>{{ nombre }}</strong></button>
        </div>
        <div v-if="!arrFilas.length" class="panel-formulario__vacio">
            <strong>{{ blnCargando ? 'Cargando…' : objGenerado ? 'Sin movimientos' : 'Aún no hay datos' }}</strong>
            <span v-if="!blnCargando">{{ objGenerado ? 'Ninguna fuente tiene valores con estos filtros.' : 'Elija los filtros y pulse Generar.' }}</span>
        </div>
        <template v-else-if="strPestana == 'tabla'">
            <div class="captura-ingresos__herramientas">
                <div class="form-control">
                    <label class="form-label" for="fuentes-buscar">Buscar</label>
                    <input id="fuentes-buscar" type="search" v-model="strBuscar" placeholder="Código o nombre de la fuente">
                </div>
                <div class="form-control">
                    <label class="form-label" for="fuentes-mostrar">Mostrar</label>
                    <select id="fuentes-mostrar" v-model="strMostrar">
                        <option value="">Todas</option>
                        <option value="descuadradas">Las que no cuadran</option>
                    </select>
                </div>
            </div>
            <div class="ejecucion-gastos__contenedor">
                <table v-if="filasVisibles.length" class="table fw-normal ejecucion-gastos__tabla reporte-fuentes__tabla">
                    <thead>
                        <tr>
                            <th rowspan="2">Fuente</th>
                            <th rowspan="2">Nombre</th>
                            <th rowspan="2">Vigencia del gasto</th>
                            <th v-for="grupo in grupos" :key="grupo.nombre" :colspan="grupo.columnas.length" class="text-center">{{ grupo.nombre }}</th>
                        </tr>
                        <tr>
                            <template v-for="grupo in grupos" :key="grupo.nombre">
                                <th v-for="columna in grupo.columnas" :key="columna.campo" class="text-right">{{ columna.nombre }}</th>
                            </template>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="fila in filasVisibles" :key="fila.fuente + '|' + fila.vigencia">
                            <td class="text-nowrap">{{ fila.fuente }}</td>
                            <td>{{ fila.nombre }}</td>
                            <td class="text-nowrap">{{ fila.vigencia }}</td>
                            <td v-for="columna in columnas" :key="columna.campo" class="text-right text-nowrap" :class="{ 'reporte-fuentes__descuadre': fila.descuadres.includes(columna.campo) }">{{ formato(fila[columna.campo]) }}</td>
                        </tr>
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="3">Total</th>
                            <th v-for="columna in columnas" :key="columna.campo" class="text-right text-nowrap">{{ formato(totalVisible(columna.campo)) }}</th>
                        </tr>
                    </tfoot>
                </table>
                <div v-else class="panel-formulario__vacio">
                    <strong>{{ strMostrar && !strBuscar ? 'Todas las fuentes cuadran' : 'Ninguna fuente coincide' }}</strong>
                    <span>Cambie la búsqueda o lo que se muestra.</span>
                </div>
            </div>
        </template>
        <div v-else class="ejecucion-dependencia__graficas">
            <figure><figcaption>Superávit o déficit de caja</figcaption><grafica :config="graficaCaja" :alto="360"></grafica></figure>
            <figure><figcaption>Participación en el recaudo</figcaption><grafica :config="graficaParticipacion" :alto="360"></grafica></figure>
            <figure class="ejecucion-dependencia__ancha"><figcaption>Recaudo por fuente</figcaption><grafica :config="graficaFuentes" :alto="graficaFuentes.alto"></grafica></figure>
        </div>
    </section>
</div>
<?php footerAdmin($data); ?>
