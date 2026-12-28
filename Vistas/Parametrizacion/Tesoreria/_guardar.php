<?php
/**
 * Lo que falta para guardar y el botón, al pie del resumen de Crear y Editar.
 *
 * @var string $strGuardar  el botón de Crear
 */
?>
                    <ul class="lista-verificacion" aria-label="Lo que hace falta para guardar">
                        <li v-for="requisito in requisitos" :key="requisito.nombre" :class="{ 'lista-verificacion__item--listo': requisito.listo }">
                            <span aria-hidden="true">{{ requisito.listo ? '✓' : '' }}</span>{{ requisito.nombre }}
                        </li>
                    </ul>
                    <button type="button" class="btn btn-primary rp-basico__guardar" :disabled="isLoading || !hayCambios" @click="save()">{{ strCodigo ? 'Guardar cambios' : '<?= htmlspecialchars($strGuardar, ENT_QUOTES, 'UTF-8') ?>' }}</button>
