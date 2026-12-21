<?php
/**
 * Presupuesto > Captura de presupuesto inicial > Diferencia entre fuentes de
 * financiamiento: la vigencia con los totales y, por fuente, los ingresos,
 * los gastos (funcionamiento y deuda, e inversión) y la diferencia.
 * Estilos: "Pantallas en paneles" y "Diferencia entre fuentes de
 * financiamiento" de css/style.css; datos y métodos:
 * assets/js/Presupuesto/Procesos/PresupuestoInicial/presupuesto_inicial_diferencia_fuentes.js.
 */
headerAdmin($data);
?>
<div class="pantalla-paneles">
    <p class="nota-ayuda">
        Compara, por fuente, el presupuesto inicial de ingresos con el de gastos (funcionamiento, deuda e inversión de todas las bases de la red).
        Una fuente cuadra cuando la diferencia es cero; si no, corrija el valor en Inicial de ingresos, de gastos o de inversión.
    </p>
    <p v-if="arrSinLeer.length" class="nota-ayuda nota-ayuda--alerta">
        No se pudo leer la base de {{ arrSinLeer.join(', ') }}: sus gastos no están incluidos.
    </p>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Resumen de la vigencia</h2>
            <span class="d-flex align-items-center gap-2">
                <label class="form-label m-0" for="diferencia-vigencia">Vigencia</label>
                <select id="diferencia-vigencia" v-model="strVigencia" class="pasos-proceso__vigencia" @change="cargar()" :disabled="blnCargando">
                    <option v-for="vigencia in arrVigencias" :key="vigencia" :value="vigencia">{{ vigencia }}</option>
                </select>
            </span>
        </header>
        <div class="resumen-modificacion" :class="{ 'resumen-modificacion--cargando': blnCargando }">
            <div class="resumen-modificacion__cifra">
                <span>Ingresos</span>
                <strong>${{ formato(objResumen.ingresos) }}</strong>
            </div>
            <div class="resumen-modificacion__cifra">
                <span>Gastos</span>
                <strong>${{ formato(objResumen.gastos) }}</strong>
                <span class="celda-secundaria">Funcionamiento y deuda ${{ formato(objResumen.funcionamiento) }} · Inversión ${{ formato(objResumen.inversion) }}</span>
            </div>
            <div class="resumen-modificacion__cifra" :class="objResumen.diferencia != 0 ? 'resumen-modificacion__cifra--error' : 'resumen-modificacion__cifra--completa'">
                <span>Diferencia (ingresos − gastos)</span>
                <strong>${{ formato(objResumen.diferencia) }}</strong>
            </div>
            <div class="resumen-modificacion__cifra" :class="objResumen.fuentes_descuadradas ? 'resumen-modificacion__cifra--error' : (objResumen.fuentes.length ? 'resumen-modificacion__cifra--completa' : '')">
                <span>Fuentes</span>
                <strong>{{ estado }}</strong>
                <span class="celda-secundaria">{{ objResumen.fuentes.length }} con valor</span>
            </div>
        </div>
    </section>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Fuentes</h2>
            <span class="panel-formulario__etiqueta">{{ fuentesVisibles.length }} de {{ objResumen.fuentes.length }}</span>
        </header>
        <div class="captura-ingresos__herramientas">
            <div class="form-control">
                <label class="form-label" for="diferencia-buscar">Buscar</label>
                <input id="diferencia-buscar" type="search" v-model="strBuscar" placeholder="Código o nombre de la fuente">
            </div>
            <div class="form-control">
                <span class="form-label">Mostrar</span>
                <div class="segmentado" role="radiogroup" aria-label="Mostrar">
                    <button v-for="(nombre, codigo) in vistas" :key="codigo" type="button" role="radio" :aria-checked="strVista == codigo"
                        :class="{ 'segmentado--activo': strVista == codigo }" @click="strVista = codigo">{{ nombre }}</button>
                </div>
            </div>
        </div>
        <div class="overflow-auto">
            <table class="table table-hover fw-normal diferencia-fuentes__tabla">
                <thead>
                    <tr>
                        <th>Fuente</th>
                        <th class="text-right">Ingresos</th>
                        <th class="text-right">Funcionamiento y deuda</th>
                        <th class="text-right">Inversión</th>
                        <th class="text-right">Gastos</th>
                        <th class="text-right">Diferencia</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="fuente in fuentesVisibles" :key="fuente.codigo" class="diferencia-fuentes__fuente"
                        :class="{ 'diferencia-fuentes__fuente--descuadrada': descuadrada(fuente) }">
                        <td>
                            <strong class="text-nowrap">{{ fuente.codigo }}</strong>
                            <span class="celda-secundaria d-block">{{ fuente.nombre || 'Sin nombre en el catálogo de fuentes' }}</span>
                        </td>
                        <td class="text-right text-nowrap">${{ formato(fuente.ingresos) }}</td>
                        <td class="text-right text-nowrap">${{ formato(fuente.funcionamiento) }}</td>
                        <td class="text-right text-nowrap">${{ formato(fuente.inversion) }}</td>
                        <td class="text-right text-nowrap">${{ formato(fuente.gastos) }}</td>
                        <td class="text-right text-nowrap diferencia-fuentes__diferencia">${{ formato(fuente.diferencia) }}</td>
                    </tr>
                </tbody>
                <tfoot v-if="objResumen.fuentes.length">
                    <tr>
                        <th>Total de la vigencia</th>
                        <th class="text-right text-nowrap">${{ formato(objResumen.ingresos) }}</th>
                        <th class="text-right text-nowrap">${{ formato(objResumen.funcionamiento) }}</th>
                        <th class="text-right text-nowrap">${{ formato(objResumen.inversion) }}</th>
                        <th class="text-right text-nowrap">${{ formato(objResumen.gastos) }}</th>
                        <th class="text-right text-nowrap">${{ formato(objResumen.diferencia) }}</th>
                    </tr>
                </tfoot>
            </table>
            <p v-if="blnCargando" class="text-center">Cargando…</p>
            <div v-else-if="!objResumen.fuentes.length" class="panel-formulario__vacio">
                <strong>Sin presupuesto inicial en {{ strVigencia }}</strong>
                <span>Capture los ingresos y los gastos desde la captura de presupuesto inicial.</span>
            </div>
            <div v-else-if="!fuentesVisibles.length" class="panel-formulario__vacio">
                <strong>Ninguna fuente coincide</strong>
                <span>Cambie la búsqueda o lo que se muestra.</span>
            </div>
        </div>
    </section>
</div>
<?php footerAdmin($data); ?>
