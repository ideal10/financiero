<?php
/**
 * El estado de una fila de Buscar y, para quien puede actualizar, el
 * interruptor que lo cambia (en una columna «Activar»).
 */
?>
                    <td class="text-center"><span class="badge" :class="fila.active ? 'badge-success' : 'badge-danger'">{{ fila.active ? 'Activo' : 'Inactivo' }}</span></td>
                    <td v-if="isEscritura" @dblclick.stop>
                        <div class="d-flex justify-center">
                            <label class="form-switch" :title="fila.active ? 'Desactivar' : 'Activar'">
                                <input type="checkbox" :checked="fila.active" :aria-label="'Estado de ' + fila.name" @click.prevent="cambiarEstado(fila)">
                                <span></span>
                            </label>
                        </div>
                    </td>
