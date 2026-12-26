<?php
/**
 * La ventana de búsqueda de ingresos (la de terceros es de selector-tercero).
 * Va antes de page-scroll-body, y también el aviso de que cambió la
 * parametrización.
 *
 * @var array<string, mixed> $data  parametriza: si puede modificar los códigos de ingreso
 */
$enlaceParametros = static fn (string $ingreso, string $texto): string => '<a class="btn btn-white btn-sm" :href="urlParametros('.$ingreso.')" target="_blank" rel="noopener" title="Abre los parámetros del ingreso en otra pestaña, sin perder lo que lleva aquí" @click.stop>'.$texto.'</a>';
?>
    <div v-if="strModal == 'ingresos'" class="modal" style="display: flex;">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Códigos de ingreso</h5>
                    <button type="button" @click="strModal = ''" class="btn btn-close"><div></div><div></div></button>
                </div>
                <div class="modal-body">
                    <div class="formulario-fila">
                        <div class="form-control campo-xl">
                            <label class="form-label" for="ingresoTexto">Buscar</label>
                            <input type="search" id="ingresoTexto" ref="buscarModal" placeholder="Código, nombre, fuente o rubro (completo o una parte)" v-model="strBuscarModal" @keyup.enter="ingresosFiltrados.length === 1 && elegirIngreso(ingresosFiltrados[0])">
                        </div>
                        <div class="form-control campo-md">
                            <label class="form-label" for="ingresoTipo">Tipo</label>
                            <select id="ingresoTipo" v-model="objFiltroIngreso.tipo">
                                <option value="">Todos</option>
                                <option value="S">Simple</option>
                                <option value="C">Compuesto</option>
                            </select>
                        </div>
                        <div class="form-control campo-md">
                            <label class="form-label" for="ingresoPrecio">Precio</label>
                            <select id="ingresoPrecio" v-model="objFiltroIngreso.precio">
                                <option value="">Todos</option>
                                <option value="1">Con precio fijo</option>
                                <option value="2">Valor libre</option>
                            </select>
                        </div>
                    </div>
                    <div class="resumen-busqueda">
                        <span>Resultados: <strong>{{ ingresosFiltrados.length }}</strong> · clic en una fila para escoger el ingreso</span>
                        <button v-if="hayFiltrosIngreso" type="button" class="btn btn-primary btn-sm" @click="limpiarFiltrosIngreso()">Limpiar filtros</button>
                    </div>
                    <div class="overflow-auto max-vh-50 overflow-x-hidden">
                        <table class="table table-hover fw-normal">
                            <thead>
                                <tr class="text-center">
                                    <th>Ingreso</th>
                                    <th>Rubro presupuestal</th>
                                    <th style="width: 1%">Tipo</th>
                                    <th style="width: 1%">Precio</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="ingreso in ingresosFiltrados" :key="ingreso.code" class="cursor-pointer" :class="{ 'fila-seleccionada': ingreso.code === objIngreso?.code }"
                                    :title="ingreso.usable ? 'Clic para escoger el ingreso' : 'No se puede escoger: ' + ingreso.missing" @click="elegirIngreso(ingreso)">
                                    <td>
                                        <div class="fw-bold">{{ ingreso.code }}
                                            <span v-if="ingreso.code === objIngreso?.code" class="badge badge-success">Elegido</span>
                                            <span v-else-if="codigosAgregados.includes(ingreso.code)" class="badge badge-warning">Ya agregado</span>
                                            <span v-if="!ingreso.usable" class="badge badge-danger">Parametrización incompleta</span>
                                        </div>
                                        <div class="celda-secundaria">{{ ingreso.name }}</div>
                                        <div v-if="!ingreso.usable" class="celda-secundaria">{{ ingreso.missing }}</div>
<?php if ($data['parametriza']) { ?>
                                        <div v-if="!ingreso.usable"><?= $enlaceParametros('ingreso.code', 'Completar sus parámetros') ?></div>
<?php } ?>
                                    </td>
                                    <td>
                                        <div v-for="(fuente, i) in rubrosDe(ingreso).slice(0, 2)" :key="i">
                                            <template v-if="ingreso.lines.length > 1">{{ fuente.percentage }}% · </template>{{ fuente.rubro }}
                                            <div class="celda-secundaria">{{ fuente.rubro_name }}{{ fuente.source_name ? ' · ' + fuente.source_name : '' }}</div>
                                        </div>
                                        <div v-if="rubrosDe(ingreso).length > 2" class="celda-secundaria">y {{ rubrosDe(ingreso).length - 2 }} más</div>
                                        <div v-if="!rubrosDe(ingreso).length" class="celda-secundaria">{{ ingreso.usable ? 'No afecta el presupuesto' : '—' }}</div>
                                    </td>
                                    <td class="text-center">{{ ingreso.type == 'C' ? 'Compuesto' : 'Simple' }}</td>
                                    <td class="text-right text-nowrap">{{ ingreso.price > 0 ? '$' + $formatNumber(ingreso.price) : 'Libre' }}</td>
                                </tr>
                                <tr v-if="!ingresosFiltrados.length">
                                    <td colspan="4" class="text-center">{{ arrCatalogo.length ? 'No hay ingresos que coincidan con la búsqueda.' : 'Cargando…' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
