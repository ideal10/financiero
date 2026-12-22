<?php
/**
 * Presupuesto > Reportes > Valor de RP por rubros presupuestales: cuánto vale
 * hoy cada RP en cada uno de sus rubros. Estilos: los del reporte de
 * compromisos (css/style.css); datos y métodos:
 * assets/js/Presupuesto/Reportes/Ejecuciones/valor_rp_rubros.js.
 */
headerAdmin($data);
?>
<div class="pantalla-paneles">
    <p class="nota-ayuda">
        Los registros presupuestales expedidos entre las dos fechas, uno por rubro, con su valor de hoy: descuenta todas sus reversiones, también las posteriores a la fecha final.
        Sin fechas trae todos. Clic en el RP o en el CDP abre el documento en otra pestaña.
    </p>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Filtros</h2>
        </header>
        <div class="panel-formulario__rejilla ejecucion-gastos__filtros">
            <div class="form-control">
                <label class="form-label" for="rp-rubros-fecha-inicial">Fecha inicial</label>
                <input id="rp-rubros-fecha-inicial" type="date" v-model="objFiltros.fecha_inicial" data-inicial="<?= htmlspecialchars($data['fecha_inicial'], ENT_QUOTES, 'UTF-8') ?>">
                <span v-if="objErrores.fecha_inicial" class="text-danger celda-secundaria">{{ objErrores.fecha_inicial[0] }}</span>
            </div>
            <div class="form-control">
                <label class="form-label" for="rp-rubros-fecha-final">Fecha final</label>
                <input id="rp-rubros-fecha-final" type="date" v-model="objFiltros.fecha_final" data-inicial="<?= htmlspecialchars($data['fecha_final'], ENT_QUOTES, 'UTF-8') ?>">
                <span v-if="objErrores.fecha_final" class="text-danger celda-secundaria">{{ objErrores.fecha_final[0] }}</span>
            </div>
            <div class="ejecucion-dependencia__acciones">
                <button type="button" class="btn btn-primary" :disabled="blnCargando" @click="generar()">{{ blnCargando ? 'Generando…' : 'Generar' }}</button>
            </div>
        </div>
    </section>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Registros presupuestales</h2>
            <span v-if="objGenerado" class="panel-formulario__etiqueta">{{ strRango }} · {{ intCantidad }} RP · {{ arrFilas.length }} filas</span>
        </header>
        <div v-if="arrFilas.length" class="captura-ingresos__herramientas">
            <div class="form-control">
                <label class="form-label" for="rp-rubros-buscar">Buscar</label>
                <input id="rp-rubros-buscar" type="search" v-model="strBuscar" placeholder="Rubro, fuente, RP, CDP, tercero, contrato u objeto">
            </div>
        </div>
        <div class="ejecucion-gastos__contenedor">
            <table v-if="filasVisibles.length" class="table fw-normal ejecucion-gastos__tabla">
                <thead>
                    <tr>
                        <th>Rubro presupuestal</th>
                        <th>Nombre rubro</th>
                        <th>Fuente</th>
                        <th>Nombre fuente</th>
                        <th class="text-center">RP</th>
                        <th class="text-center">CDP</th>
                        <th class="text-center">Fecha RP</th>
                        <th>Tercero</th>
                        <th class="text-center">Contrato</th>
                        <th>Objeto</th>
                        <th class="text-right">Valor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(fila, indice) in filasVisibles" :key="indice">
                        <td>{{ fila.rubro }}</td>
                        <td class="consolidado-rp__texto">{{ fila.nombreRubro }}</td>
                        <td class="text-nowrap">{{ fila.fuente }}</td>
                        <td class="consolidado-rp__texto">{{ fila.nombreFuente }}</td>
                        <td class="text-center"><a :href="enlace('registro-presupuestal', fila.rp, fila.vigencia)" target="_blank" rel="noopener">{{ fila.rp }}</a></td>
                        <td class="text-center"><a :href="enlace('cdp', fila.cdp, fila.vigencia)" target="_blank" rel="noopener">{{ fila.cdp }}</a></td>
                        <td class="text-center text-nowrap">{{ fila.fecha }}</td>
                        <td>{{ fila.tercero }}</td>
                        <td class="text-center">{{ fila.contrato }}</td>
                        <td class="consolidado-rp__texto">{{ fila.objeto }}</td>
                        <td class="text-right text-nowrap" :class="{ 'consolidado-rp__negativo': fila.valor < 0 }">${{ formato(fila.valor) }}</td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="10">Total</th>
                        <th class="text-right text-nowrap">${{ formato(totalVisible) }}</th>
                    </tr>
                </tfoot>
            </table>
            <p v-else-if="blnCargando" class="text-center">Cargando…</p>
            <div v-else class="panel-formulario__vacio">
                <strong>{{ !objGenerado ? 'Aún no hay datos' : arrFilas.length ? 'Ninguna fila coincide' : 'No hay registros presupuestales' }}</strong>
                <span>{{ !objGenerado ? 'Elija las fechas y pulse Generar.' : arrFilas.length ? 'Cambie la búsqueda.' : 'Cambie las fechas.' }}</span>
            </div>
        </div>
    </section>
</div>
<?php footerAdmin($data); ?>
