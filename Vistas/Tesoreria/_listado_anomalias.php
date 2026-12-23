<?php
/**
 * La celda de parametrización de una fila de Buscar (ver _listado_filtros.php):
 * el motivo de cada anomalía; si no tiene, una palabra sin color, para que
 * resalten las que sí.
 *
 * @var bool $isEstadoAparte  true si la tabla ya tiene una columna con el estado
 */
$isEstadoAparte ??= false;
?>
                    <td>
<?php if (! $isEstadoAparte) { ?>
                        <strong v-if="!fila.active">Inactivo</strong>
<?php } ?>
                        <div v-for="anomalia in fila.anomalies" :key="anomalia.message">
                            <span :class="fila.active ? ['badge', anomalia.error ? 'badge-danger' : 'badge-warning'] : 'celda-secundaria'">{{ anomalia.type }}</span>
                            <div class="celda-secundaria">{{ anomalia.message }}</div>
                        </div>
                        <span v-if="<?= $isEstadoAparte ? '' : 'fila.active && ' ?>!fila.anomalies.length" class="celda-secundaria">Completa</span>
                    </td>
