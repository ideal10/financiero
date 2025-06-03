<div v-if="arrData.length > 0" class="list-pagination-container">
    <p>Página {{ intPagina }} de {{ intTotalPaginas }}</p>
    <ul class="list-pagination">
        <li v-show="intPagina > 1" @click="getSearch(intPagina = 1,'<?=$data?>')"><< </li>
        <li v-show="intPagina > 1" @click="getSearch(--intPagina,'<?=$data?>')"><</li>
        <li v-for="(pagina,index) in arrBotones" :class="intPagina == pagina ? 'active' : ''" @click="getSearch(pagina,'<?=$data?>')" :key="index">{{pagina}}</li>
        <li v-show="intPagina < intTotalPaginas" @click="getSearch(++intPagina,'<?=$data?>')">></li>
        <li v-show="intPagina < intTotalPaginas" @click="getSearch(intPagina = intTotalPaginas,'<?=$data?>')" >>></li>
    </ul>
</div>
