<?php
/**
 * Los datos del PAA que cambian, lado a lado. $columnas: los dos títulos.
 *
 * @var array{string, string} $columnas
 */
?>
                    <div class="overflow-auto">
                        <table class="table fw-normal">
                            <thead><tr class="text-center"><th>Dato</th><th><?= $columnas[0] ?></th><th><?= $columnas[1] ?></th></tr></thead>
                            <tbody>
                                <tr v-for="cambio in arrCambios" :key="cambio.label">
                                    <td class="fw-bold">{{ cambio.label }}</td>
                                    <td>{{ cambio.before || '—' }}</td>
                                    <td>{{ cambio.after || '—' }}</td>
                                </tr>
                                <tr v-for="producto in arrAgregados" :key="'a' + producto.code">
                                    <td class="fw-bold">Código UNSPSC</td><td>—</td><td><span class="badge badge-success">Se agrega</span> {{ producto.code }} {{ producto.name }}</td>
                                </tr>
                                <tr v-for="producto in arrQuitados" :key="'q' + producto.code">
                                    <td class="fw-bold">Código UNSPSC</td><td>{{ producto.code }} {{ producto.name }}</td><td><span class="badge badge-danger">Se quita</span></td>
                                </tr>
                                <tr v-if="!arrCambios.length && !arrAgregados.length && !arrQuitados.length"><td colspan="3" class="text-center">El PAA ya tiene estos datos.</td></tr>
                            </tbody>
                        </table>
                    </div>
