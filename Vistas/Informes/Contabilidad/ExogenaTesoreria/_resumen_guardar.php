<?php
/**
 * Lo que falta para guardar y el botón (requisitos y save() de la pantalla).
 */
?>
                        <template v-if="isEditable">
                            <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                                <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                                    <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                                </li>
                            </ul>
                            <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading" @click="save()">{{ strId ? 'Guardar cambios' : 'Guardar' }}</button>
                        </template>
