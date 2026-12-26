<?php
/**
 * Los avisos y el borde que pliega los filtros, de los dos seguimientos al PDT.
 * Cierra el bloque de los filtros.
 */
?>
        <div v-if="arrAvisos.length" class="nota-ayuda nota-ayuda--alerta">
            <strong>Por revisar en todo el plan</strong>
            <div v-for="aviso in arrAvisos" :key="aviso">{{ aviso }}</div>
        </div>
    </div>
    <div class="filters-edge" :class="{ 'filters-edge-folded': isFiltrosOcultos }">
        <button type="button" class="filters-handle" @click="isFiltrosOcultos = !isFiltrosOcultos" :title="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-label="isFiltrosOcultos ? 'Mostrar los filtros' : 'Ocultar los filtros'" :aria-expanded="String(!isFiltrosOcultos)">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
        </button>
    </div>
