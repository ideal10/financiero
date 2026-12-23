<?php
/**
 * Las páginas de Buscar (assets/js/utils/buscador.js). Va después
 * de la tabla.
 */
?>
    <div v-if="arrData.length > 0 && intPaginas > 1" class="list-pagination-container">
        <p>Página {{ intPagina }} de {{ intPaginas }}</p>
        <ul class="list-pagination">
            <li v-show="intPagina > 1" @click="getBusqueda(1)">&lt;&lt;</li>
            <li v-show="intPagina > 1" @click="getBusqueda(intPagina - 1)">&lt;</li>
            <li v-for="pagina in botonesPagina" :key="pagina" :class="intPagina == pagina ? 'active' : ''" @click="getBusqueda(pagina)">{{ pagina }}</li>
            <li v-show="intPagina < intPaginas" @click="getBusqueda(intPagina + 1)">&gt;</li>
            <li v-show="intPagina < intPaginas" @click="getBusqueda(intPaginas)">&gt;&gt;</li>
        </ul>
    </div>
