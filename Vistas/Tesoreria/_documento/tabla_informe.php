<?php
/**
 * Las tablas de un informe, en pestañas: la última parte de su pantalla. Llegan
 * armadas del servidor (Modules\Tesoreria\Informe\TablaInforme) y las maneja el
 * mixin tablaInforme() de assets/js/Tesoreria/tabla_informe.js.
 */
?>
    <div v-if="arrTablas.length" class="nav-tabs p-1" role="tablist">
        <button v-for="tabla in arrTablas" :key="tabla.key" type="button" role="tab" class="nav-item border-0" :class="{ active: tabla.key === strTabla }" :aria-selected="String(tabla.key === strTabla)" @click="elegirTabla(tabla.key)">{{ tabla.name }}</button>
    </div>
    <div class="nav-tabs-content">
        <div class="nav-content active">
            <div class="table-responsive overflow-auto" ref="contenedor" @scroll.passive="ajustarFilas()">
                <table class="table table-hover fw-normal">
                    <thead v-if="objTabla">
                        <tr class="text-center">
                            <th v-for="columna in objTabla.columns" :key="columna.title" :style="columna.type === 'text' ? null : { width: '1%' }">{{ columna.title }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-if="!arrFilas.length">
                            <td :colspan="intColumnas" class="text-center">{{ textoVacio }}</td>
                        </tr>
                        <template v-for="(fila, indice) in arrFilasVisibles" :key="indice">
                            <tr v-if="fila.grupo" class="fw-bold bg-gray">
                                <td :colspan="intColumnas">{{ fila.grupo }}</td>
                            </tr>
                            <tr v-else-if="fila.subtotal" class="fw-bold">
                                <td :colspan="intColumnas - fila.subtotal.length" class="text-right">Subtotal:</td>
                                <td v-for="(valor, columna) in fila.subtotal" :key="columna" class="text-right text-nowrap">${{ $formatNumber(valor) }}</td>
                            </tr>
                            <tr v-else :class="{ 'cursor-pointer': fila.path }" :title="fila.path ? 'Doble clic para ver el documento' : null" @dblclick="abrir(fila)">
                                <td v-for="(celda, columna) in fila.cells" :key="columna" :class="claseCelda(objTabla.columns[columna].type)">{{ textoCelda(celda, objTabla.columns[columna].type) }}</td>
                            </tr>
                        </template>
                        <tr v-if="intVisibles < arrFilas.length">
                            <td :colspan="intColumnas" class="text-center">Mostrando {{ arrFilasVisibles.length }} de {{ arrFilas.length }} filas. Baje para ver más; el PDF y el Excel las llevan todas.</td>
                        </tr>
                    </tbody>
                    <tfoot v-if="objTabla && arrFilas.length" class="position-sticky" style="bottom: 0; z-index: 2;">
                        <tr class="fw-bold bg-gray">
                            <td :colspan="intColumnas - objTabla.totals.length"><div class="d-flex justify-between gap-2"><span class="fw-normal">{{ strLetras }}</span><span>Total:</span></div></td>
                            <td v-for="(valor, columna) in objTabla.totals" :key="columna" class="text-right text-nowrap">${{ $formatNumber(valor) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>
