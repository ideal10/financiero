<?php
/**
 * Presupuesto > Registro presupuestal > Buscar: los filtros arriba (el
 * estado, en botones) y los RP que encuentran. Estilos: "Pantallas en
 * paneles", "Buscar y ver CDP" y "Registro de contratos" de css/style.css;
 * datos y métodos:
 * assets/js/Presupuesto/Procesos/RegistroPresupuestal/rp_buscar.js.
 */
headerAdmin(['seccion' => 'Presupuesto › Procesos'] + $data);
?>
<div class="pantalla-paneles">
    <p class="nota-ayuda">Abra un RP con clic en su número o con doble clic en la fila. Para anularlo, ábralo y use el botón Anular.</p>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Filtros</h2>
        </header>
        <div class="panel-formulario__rejilla rp-buscar__filtros">
            <div class="form-control">
                <label class="form-label" for="rp-texto">Objeto o CDP</label>
                <input id="rp-texto" type="search" v-model="strTexto" placeholder="Parte del objeto o del número del CDP" @input="buscarConPausa()">
            </div>
            <div class="form-control">
                <label class="form-label" for="rp-tercero">Tercero</label>
                <input id="rp-tercero" type="search" v-model="strTercero" placeholder="Documento o nombre" @input="buscarConPausa()">
            </div>
            <div class="form-control">
                <label class="form-label" for="rp-numero">Número</label>
                <input id="rp-numero" type="search" v-model="strNumero" inputmode="numeric" placeholder="Parte del RP" @input="buscarConPausa()">
            </div>
            <div class="form-control">
                <label class="form-label" for="rp-desde">Fecha inicial</label>
                <input id="rp-desde" type="date" v-model="strFechaInicial" @keyup.enter="buscar()">
            </div>
            <div class="form-control">
                <label class="form-label" for="rp-hasta">Fecha final</label>
                <input id="rp-hasta" type="date" v-model="strFechaFinal" @keyup.enter="buscar()">
            </div>
        </div>
        <div class="contrato-buscar__pie">
            <div class="segmentado cdp-buscar__estados" role="radiogroup" aria-label="Estado">
                <button type="button" role="radio" :aria-checked="strEstado == ''" :class="{ 'segmentado--activo': strEstado == '' }" @click="elegirEstado('')">Todos</button>
                <button v-for="(estado, codigo) in estados" :key="codigo" type="button" role="radio" :aria-checked="strEstado == codigo"
                    :class="{ 'segmentado--activo': strEstado == codigo }" @click="elegirEstado(codigo)">{{ estado.nombre }}</button>
            </div>
            <button type="button" class="btn btn-primary" :disabled="isLoading" @click="buscar()">{{ isLoading ? 'Buscando…' : 'Buscar' }}</button>
        </div>
    </section>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Registros presupuestales <span class="panel-formulario__contador">{{ intTotal.toLocaleString('en-US') }}</span></h2>
            <label class="cdp-buscar__por-pagina">Por página
                <select v-model="strPorPagina" @change="buscar()">
                    <option v-for="cantidad in ['25', '50', '100', '250', '500', '1000']" :key="cantidad" :value="cantidad">{{ cantidad }}</option>
                    <option value="">Todos</option>
                </select>
            </label>
        </header>
        <div v-if="!arrResultados.length" class="panel-formulario__vacio">
            <strong>{{ isLoading ? 'Buscando…' : 'No se encontraron RP con esos filtros' }}</strong>
            <span v-if="!isLoading">Pruebe con otras fechas, otro estado o menos texto.</span>
        </div>
        <div v-else class="cdp-buscar__contenedor">
            <table class="table table-hover fw-normal cdp-tabla">
                <thead>
                    <tr>
                        <th class="text-center">RP</th>
                        <th class="text-center">Fecha</th>
                        <th class="text-center">CDP</th>
                        <th>Tercero</th>
                        <th>Objeto</th>
                        <th class="text-right">Valor</th>
                        <th class="text-center">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="rp in arrResultados" :key="rp.fiscalYear + '-' + rp.number" :class="{ 'cdp-buscar__fila--anulada': rp.status == 'N' }" title="Doble clic para ver el RP" @dblclick="ver(rp)">
                        <td class="text-center text-nowrap"><a :href="enlace(rp)" class="fw-bold">{{ rp.number }}</a><div class="celda-secundaria">{{ rp.fiscalYear }}</div></td>
                        <td class="text-center text-nowrap">{{ rp.date }}</td>
                        <td class="text-center">{{ rp.cdp }}</td>
                        <td class="cdp-buscar__solicita">{{ rp.thirdPartyName }}<div class="celda-secundaria">{{ rp.thirdParty }}</div></td>
                        <td class="cdp-buscar__objeto">{{ rp.purpose }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(rp.value) }}</td>
                        <td class="text-center"><span :class="['badge', estados[rp.status]?.clase ?? 'badge-warning']">{{ estados[rp.status]?.nombre ?? rp.status }}</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div v-if="intPaginas > 1" class="panel-formulario__pie">
            <span class="celda-secundaria">Página {{ intPagina }} de {{ intPaginas }}</span>
            <ul class="list-pagination p-0">
                <li v-show="intPagina > 1" title="Primera página" @click="buscar(1)">&lt;&lt;</li>
                <li v-show="intPagina > 1" title="Página anterior" @click="buscar(intPagina - 1)">&lt;</li>
                <li v-for="pagina in arrBotones" :key="pagina" :class="intPagina == pagina ? 'active' : ''" @click="buscar(pagina)">{{ pagina }}</li>
                <li v-show="intPagina < intPaginas" title="Página siguiente" @click="buscar(intPagina + 1)">&gt;</li>
                <li v-show="intPagina < intPaginas" title="Última página" @click="buscar(intPaginas)">&gt;&gt;</li>
            </ul>
        </div>
    </section>
</div>
<?php footerAdmin($data); ?>
