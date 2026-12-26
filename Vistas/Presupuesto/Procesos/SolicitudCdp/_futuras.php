<?php
/**
 * El panel de vigencias futuras. Si se pueden cambiar y no hay, abre plegado; si
 * no se pueden cambiar, solo sale cuando hay.
 */
?>
            <section v-if="isEditable || isParcial || hayFuturas" class="panel-formulario" :class="{ 'panel-formulario--plegado': !isFuturasAbierto && !hayFuturas }">
                <template v-if="isFuturasAbierto || hayFuturas">
                    <header class="panel-formulario__encabezado">
                        <h2>Vigencias futuras</h2>
                        <span class="panel-formulario__contador">${{ $formatNumber(totalFuturas) }}</span>
                    </header>
                    <vigencias-futuras v-model="objVigencias" :editable="isEditable || isParcial"></vigencias-futuras>
                </template>
                <button v-if="!hayFuturas" type="button" class="panel-formulario__plegar" :aria-expanded="isFuturasAbierto" @click="isFuturasAbierto = !isFuturasAbierto">
                    <span>{{ isFuturasAbierto ? 'Ocultar' : '¿Un acuerdo compromete vigencias futuras?' }}</span>
                    <svg :class="{ 'panel-formulario__flecha--abierta': isFuturasAbierto }" class="panel-formulario__flecha" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </button>
            </section>
