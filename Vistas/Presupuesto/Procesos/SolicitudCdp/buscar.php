<?php
/**
 * Presupuesto > Solicitud de CDP > Buscar: los filtros arriba (el estado, en
 * botones) y las solicitudes de la vigencia, con su CDP. Estilos: "Pantallas
 * en paneles" y "Buscar y ver CDP" de css/style.css; datos y métodos:
 * assets/js/Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_buscar.js.
 */
headerAdmin(['seccion' => 'Presupuesto › Procesos'] + $data);
?>
<div class="pantalla-paneles">
    <p class="nota-ayuda">Abra una solicitud con clic en su número o con doble clic en la fila. Para anularla, ábrala y use el botón Anular.</p>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Filtros</h2>
            <span class="panel-formulario__etiqueta">Vigencia <?= htmlspecialchars((string) $data['vigencia'], ENT_QUOTES, 'UTF-8') ?></span>
        </header>
        <div class="panel-formulario__rejilla cdp-buscar__filtros">
            <div class="form-control cdp-buscar__texto">
                <label class="form-label" for="solicitud-texto">Buscar</label>
                <input id="solicitud-texto" type="search" v-model="strTexto" placeholder="Parte del objeto" @input="buscarConPausa()">
            </div>
            <div class="form-control">
                <label class="form-label" for="solicitud-numero">Número</label>
                <input id="solicitud-numero" type="search" v-model="strNumero" inputmode="numeric" placeholder="Número completo" @input="buscarConPausa()">
            </div>
            <div class="form-control">
                <label class="form-label" for="solicitud-desde">Fecha inicial</label>
                <input id="solicitud-desde" type="date" v-model="strFechaInicial" @change="buscar()">
            </div>
            <div class="form-control">
                <label class="form-label" for="solicitud-hasta">Fecha final</label>
                <input id="solicitud-hasta" type="date" v-model="strFechaFinal" @change="buscar()">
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
            <h2>Solicitudes de CDP <span class="panel-formulario__contador">{{ intTotal.toLocaleString('en-US') }}</span></h2>
            <label class="cdp-buscar__por-pagina">Por página
                <select v-model="strPorPagina" @change="buscar()">
                    <option v-for="cantidad in ['25', '50', '100', '250', '500']" :key="cantidad" :value="cantidad">{{ cantidad }}</option>
                    <option value="">Todos</option>
                </select>
            </label>
        </header>
        <div v-if="!arrResultados.length" class="panel-formulario__vacio">
            <strong>{{ isLoading ? 'Buscando…' : 'No se encontraron solicitudes con esos filtros' }}</strong>
            <span v-if="!isLoading">Pruebe con otras fechas, otro estado o menos texto.</span>
        </div>
        <div v-else class="cdp-buscar__contenedor">
            <table class="table table-hover fw-normal cdp-tabla">
                <thead>
                    <tr>
                        <th class="text-center">Número</th>
                        <th class="text-center">Fecha</th>
                        <th>Área solicitante</th>
                        <th>Objeto</th>
                        <th class="text-right">Valor</th>
                        <th class="text-center">CDP</th>
                        <th class="text-center">Estado</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="solicitud in arrResultados" :key="solicitud.id" :class="{ 'cdp-buscar__fila--anulada': solicitud.status == 'N' }" title="Doble clic para ver la solicitud" @dblclick="ver(solicitud)">
                        <td class="text-center"><a :href="enlace(solicitud)" class="fw-bold">{{ solicitud.number }}</a></td>
                        <td class="text-center text-nowrap">{{ solicitud.requestDate }}<div class="celda-secundaria text-nowrap">Vence {{ solicitud.expiryDate }}</div></td>
                        <td class="cdp-buscar__solicita">{{ solicitud.areaName }}</td>
                        <td class="cdp-buscar__objeto">{{ solicitud.purpose }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(solicitud.value) }}</td>
                        <td class="text-center"><a v-if="solicitud.cdp" :href="urlCdp(solicitud)" title="Ver el CDP" @dblclick.stop>{{ solicitud.cdp }}</a></td>
                        <td class="text-center"><span :class="['badge', estados[solicitud.status]?.clase ?? 'badge-warning']">{{ estados[solicitud.status]?.nombre ?? solicitud.status }}</span></td>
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
