<?php
/**
 * Presupuesto > CDP > Buscar: los filtros arriba (el estado, en botones) y
 * los CDP que encuentran, con lo que les queda por comprometer. Estilos:
 * "Pantallas en paneles" y "Buscar y ver CDP" de css/style.css; datos y
 * métodos: assets/js/Presupuesto/Procesos/Cdp/cdp_buscar.js.
 */
headerAdmin(['seccion' => 'Presupuesto › Procesos'] + $data);
?>
<div class="pantalla-paneles">
    <p class="nota-ayuda">Abra un CDP con clic en su número o con doble clic en la fila. Para anularlo, ábralo y use el botón Anular.</p>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Filtros</h2>
        </header>
        <div class="panel-formulario__rejilla cdp-buscar__filtros">
            <div class="form-control cdp-buscar__texto">
                <label class="form-label" for="cdp-texto">Buscar</label>
                <input id="cdp-texto" type="search" v-model="strTexto" placeholder="Número, solicitante o parte del objeto" @input="buscarConPausa()">
            </div>
            <div class="form-control">
                <label class="form-label" for="cdp-numero">Número</label>
                <input id="cdp-numero" type="search" v-model="strNumero" inputmode="numeric" placeholder="Parte del número" @input="buscarConPausa()">
            </div>
            <div class="form-control">
                <label class="form-label" for="cdp-desde">Fecha inicial</label>
                <input id="cdp-desde" type="date" v-model="strFechaInicial" @keyup.enter="buscar()">
            </div>
            <div class="form-control">
                <label class="form-label" for="cdp-hasta">Fecha final</label>
                <input id="cdp-hasta" type="date" v-model="strFechaFinal" @keyup.enter="buscar()">
            </div>
            <div class="cdp-buscar__accion">
                <button type="button" class="btn btn-primary" :disabled="isLoading" @click="buscar()">{{ isLoading ? 'Buscando…' : 'Buscar' }}</button>
            </div>
        </div>
        <div class="segmentado cdp-buscar__estados" role="radiogroup" aria-label="Estado">
            <button type="button" role="radio" :aria-checked="strEstado == ''" :class="{ 'segmentado--activo': strEstado == '' }" @click="elegirEstado('')">Todos</button>
            <button v-for="(estado, codigo) in estados" :key="codigo" type="button" role="radio" :aria-checked="strEstado == codigo"
                :class="{ 'segmentado--activo': strEstado == codigo }" @click="elegirEstado(codigo)">{{ estado.nombre }}</button>
        </div>
    </section>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Certificados de disponibilidad <span class="panel-formulario__contador">{{ intTotal.toLocaleString('en-US') }}</span></h2>
            <label class="cdp-buscar__por-pagina">Por página
                <select v-model="strPorPagina" @change="buscar()">
                    <option v-for="cantidad in ['25', '50', '100', '250', '500', '1000']" :key="cantidad" :value="cantidad">{{ cantidad }}</option>
                    <option value="">Todos</option>
                </select>
            </label>
        </header>
        <div v-if="!arrResultados.length" class="panel-formulario__vacio">
            <strong>{{ isLoading ? 'Buscando…' : 'No se encontraron CDP con esos filtros' }}</strong>
            <span v-if="!isLoading">Pruebe con otras fechas, otro estado o menos texto.</span>
        </div>
        <div v-else class="cdp-buscar__contenedor">
            <table class="table table-hover fw-normal cdp-tabla">
                <thead>
                    <tr>
                        <th class="text-center">CDP</th>
                        <th class="text-center">Fecha</th>
                        <th>Solicita</th>
                        <th>Objeto</th>
                        <th class="text-right">Valor</th>
                        <th class="text-right">Saldo</th>
                        <th class="text-center">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="cdp in arrResultados" :key="cdp.fiscalYear + '-' + cdp.number" :class="{ 'cdp-buscar__fila--anulada': cdp.status == 'N' }" title="Doble clic para ver el CDP" @dblclick="ver(cdp)">
                        <td class="text-center text-nowrap"><a :href="enlace(cdp)" class="fw-bold">{{ cdp.number }}</a><div class="celda-secundaria">{{ cdp.fiscalYear }}</div></td>
                        <td class="text-center text-nowrap">{{ cdp.date }}</td>
                        <td class="cdp-buscar__solicita">{{ cdp.requestedBy }}</td>
                        <td class="cdp-buscar__objeto">{{ cdp.purpose }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(cdp.value) }}</td>
                        <td class="text-right text-nowrap" :class="{ 'text-danger': cdp.balance < 0 }">
                            ${{ $formatNumber(cdp.balance) }}
                            <span v-if="cdp.value > 0 && cdp.status != 'N'" class="barra-avance" :title="porcentajeSaldo(cdp) + ' % sin usar'"><span :style="{ width: porcentajeSaldo(cdp) + '%' }"></span></span>
                        </td>
                        <td class="text-center"><span :class="['badge', estados[cdp.status]?.clase ?? 'badge-warning']">{{ estados[cdp.status]?.nombre ?? cdp.status }}</span></td>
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
