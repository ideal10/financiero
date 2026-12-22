<?php
/**
 * Presupuesto > Reportes > Reporte PAC: lo recaudado, lo pagado y su diferencia
 * por fuente y mes, las gráficas y la proyección del año. Estilos: "Pantallas
 * en paneles", "Ejecución presupuestal de gastos - General", "Ejecución de
 * gastos por dependencia" (las gráficas) y "Reporte PAC" de css/style.css;
 * datos y métodos: assets/js/Presupuesto/Reportes/Ejecuciones/reporte_pac.js.
 */
headerAdmin($data);
?>
<div class="pantalla-paneles">
    <p class="nota-ayuda">
        Lo recaudado y lo pagado entre las dos fechas, por fuente y mes, con las reglas de las ejecuciones de ingresos y de gastos.
        Lo pagado de otra vigencia no entra.
    </p>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Filtros</h2>
        </header>
        <div class="panel-formulario__rejilla ejecucion-gastos__filtros">
            <div class="form-control">
                <label class="form-label" for="pac-fecha-inicial">Fecha inicial<span class="text-danger">*</span></label>
                <input id="pac-fecha-inicial" type="date" v-model="objFiltros.fecha_inicial">
                <span v-if="objErrores.fecha_inicial" class="text-danger celda-secundaria">{{ objErrores.fecha_inicial[0] }}</span>
            </div>
            <div class="form-control">
                <label class="form-label" for="pac-fecha-final">Fecha final<span class="text-danger">*</span></label>
                <input id="pac-fecha-final" type="date" v-model="objFiltros.fecha_final">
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
            <span class="panel-formulario__etiqueta">{{ strRango }} · {{ arrFilas.length }} fuentes</span>
        </header>
        <div class="resumen-modificacion" :class="{ 'resumen-modificacion--cargando': blnCargando }">
            <div class="resumen-modificacion__cifra">
                <span>Recaudos</span>
                <strong>${{ formato(objResumen.recaudos) }}</strong>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Pagos</span>
                <strong>${{ formato(objResumen.pagos) }}</strong>
            </div>
            <div class="resumen-modificacion__cifra" :class="{ 'resumen-modificacion__cifra--error': objResumen.diferencias < 0 }">
                <span>Diferencia</span>
                <strong>${{ formato(objResumen.diferencias) }}</strong>
                <span class="celda-secundaria">{{ objResumen.diferencias < 0 ? 'Se pagó más de lo recaudado' : 'Recaudo menos pago' }}</span>
            </div>
        </div>
    </section>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Recaudos y pagos</h2>
        </header>
        <div class="opciones-tarjeta opciones-tarjeta--compacta" role="radiogroup" aria-label="Cómo ver el reporte">
            <button v-for="(nombre, clave) in pestanas" :key="clave" type="button" role="radio" class="opciones-tarjeta__opcion"
                :class="{ 'opciones-tarjeta__opcion--activa': strPestana == clave }" :aria-checked="strPestana == clave" @click="strPestana = clave"><strong>{{ nombre }}</strong></button>
        </div>
        <div v-if="!arrFilas.length" class="panel-formulario__vacio">
            <strong>{{ blnCargando ? 'Cargando…' : objGenerado ? 'Sin movimientos' : 'Aún no hay datos' }}</strong>
            <span v-if="!blnCargando">{{ objGenerado ? 'No hay recaudos ni pagos con estos filtros.' : 'Elija los filtros y pulse Generar.' }}</span>
        </div>
        <template v-else-if="strPestana == 'tabla'">
            <div class="captura-ingresos__herramientas">
                <div class="form-control">
                    <label class="form-label" for="pac-buscar">Buscar</label>
                    <input id="pac-buscar" type="search" v-model="strBuscar" placeholder="Código o nombre de la fuente">
                </div>
            </div>
            <div class="ejecucion-gastos__contenedor">
                <table v-if="filasVisibles.length" class="table fw-normal ejecucion-gastos__tabla reporte-pac__tabla">
                    <thead>
                        <tr>
                            <th>Fuente</th>
                            <th>Nombre</th>
                            <th v-for="mes in arrMeses" :key="mes.mes" class="text-right">{{ mes.nombre }}</th>
                            <th class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody v-for="(titulo, seccion) in secciones" :key="seccion">
                        <tr class="ejecucion-dependencia__grupo">
                            <td :colspan="arrMeses.length + 3">{{ titulo }}</td>
                        </tr>
                        <tr v-for="fila in filasVisibles" :key="fila.fuente">
                            <td class="text-nowrap">{{ fila.fuente }}</td>
                            <td>{{ fila.nombre }}</td>
                            <td v-for="(valor, indice) in fila[seccion]" :key="indice" class="text-right text-nowrap" :class="{ 'text-danger': valor < 0 }">{{ formato(valor) }}</td>
                        </tr>
                        <tr class="ejecucion-dependencia__total">
                            <td colspan="2">Total {{ titulo.toLowerCase() }}</td>
                            <td v-for="(valor, indice) in totalesVisibles(seccion)" :key="indice" class="text-right text-nowrap" :class="{ 'text-danger': valor < 0 }">{{ formato(valor) }}</td>
                        </tr>
                    </tbody>
                </table>
                <div v-else class="panel-formulario__vacio">
                    <strong>Ninguna fuente coincide</strong>
                    <span>Cambie la búsqueda.</span>
                </div>
            </div>
        </template>
        <div v-else-if="strPestana == 'graficas'" class="ejecucion-dependencia__graficas">
            <figure class="ejecucion-dependencia__ancha"><figcaption>Recaudos y pagos por mes</figcaption><grafica :config="graficaMeses" :alto="380"></grafica></figure>
        </div>
        <template v-else>
            <p class="nota-ayuda">
                {{ objProyeccion.aviso || 'Los meses que faltan son una estimación por la tendencia de los meses completos del rango, no una programación.' }}
            </p>
            <div v-if="objProyeccion.meses.length" class="ejecucion-dependencia__graficas">
                <figure class="ejecucion-dependencia__ancha"><figcaption>Proyección de {{ objProyeccion.anio }}</figcaption><grafica :config="graficaProyeccion" :alto="380"></grafica></figure>
            </div>
        </template>
    </section>
</div>
<?php footerAdmin($data); ?>
