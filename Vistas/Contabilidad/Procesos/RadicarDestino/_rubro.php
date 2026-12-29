<?php
/** Las columnas del rubro presupuestal, iguales en las pestañas del destino de compra y de la programación contable. */
?>
                        <td>
                            <div class="fw-bold text-nowrap">{{ item.cuenta }}</div>
                            <div class="celda-secundaria">{{ item.nombre_cuenta }}</div>
                            <div v-if="item.bpim" class="celda-secundaria">BPIM {{ item.bpim }}</div>
                        </td>
                        <td>{{ item.fuente }}<div class="celda-secundaria">{{ item.nombre_fuente }}</div></td>
                        <td>{{ item.seccion_presupuestal }}<div class="celda-secundaria">{{ item.nombre_seccion_presupuestal }}</div></td>
                        <td>{{ item.productoservicio }}<div class="celda-secundaria">{{ item.nombre_productoservicio }}</div></td>
                        <td>
                            {{ item.indicador_producto }}<div class="celda-secundaria">{{ item.nombre_indicador }}</div>
                            <div v-if="item.codigo_sector" class="celda-secundaria">Sector {{ item.codigo_sector }}<template v-if="item.nombre_sector"> - {{ item.nombre_sector }}</template></div>
                        </td>
                        <td>{{ item.codigo_vigenciag }}<div class="celda-secundaria">{{ item.nombre_vigenciag }}</div></td>
                        <td class="text-center">{{ item.medio_pago }}</td>
                        <td class="text-right text-nowrap">{{ formatNumber(item.valor) }}</td>
