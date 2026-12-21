<?php
/**
 * The tab that folds the header above the table, so the table takes the
 * whole height (Crear, Ver and Editar).
 */
?>
<div class="filters-edge" :class="{ 'filters-edge-folded': isCabeceraOculta }">
    <button type="button" class="filters-handle" @click="isCabeceraOculta = !isCabeceraOculta" :title="isCabeceraOculta ? 'Mostrar la cabecera' : 'Recoger la cabecera'" :aria-label="isCabeceraOculta ? 'Mostrar la cabecera' : 'Recoger la cabecera'" :aria-expanded="String(!isCabeceraOculta)">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
    </button>
</div>
