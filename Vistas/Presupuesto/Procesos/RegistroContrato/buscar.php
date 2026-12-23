<?php
/**
 * Presupuesto > Registro de contratos > Buscar: los filtros arriba (si es
 * adición, en botones) y los registros de todas las vigencias, con el botón
 * Anular en los pendientes. Estilos: "Pantallas en paneles", "Buscar y ver
 * CDP" y "Registro de contratos" de css/style.css; datos y métodos:
 * assets/js/Presupuesto/Procesos/RegistroContrato/registro_contrato_buscar.js.
 */
headerAdmin(['seccion' => 'Presupuesto › Procesos'] + $data);
?>
<div class="pantalla-paneles">
    <p class="nota-ayuda">Abra un registro con clic en su consecutivo o con doble clic en la fila.<template v-if="blnPuedeAnular"> Solo se anulan los pendientes de respuesta.</template></p>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado"><h2>Filtros</h2></header>
        <div class="panel-formulario__rejilla contrato-buscar__filtros">
            <div class="form-control">
                <label class="form-label" for="contrato-tercero">Beneficiario</label>
                <input id="contrato-tercero" type="search" v-model="strTercero" placeholder="Documento o nombre" @input="buscarConPausa()">
            </div>
            <div class="form-control">
                <label class="form-label" for="contrato-objeto">Objeto</label>
                <input id="contrato-objeto" type="search" v-model="strObjeto" placeholder="Parte del objeto" @input="buscarConPausa()">
            </div>
            <div class="form-control">
                <label class="form-label" for="contrato-desde">Fecha inicial</label>
                <input id="contrato-desde" type="date" v-model="strFechaInicial" @change="buscar()">
            </div>
            <div class="form-control">
                <label class="form-label" for="contrato-hasta">Fecha final</label>
                <input id="contrato-hasta" type="date" v-model="strFechaFinal" @change="buscar()">
            </div>
            <div class="form-control">
                <label class="form-label" for="contrato-consecutivo">Consecutivo</label>
                <input id="contrato-consecutivo" type="search" v-model="strNumero" inputmode="numeric" placeholder="Inicio del número" @input="buscarConPausa()">
            </div>
            <div class="form-control">
                <label class="form-label" for="contrato-cdp">CDP</label>
                <input id="contrato-cdp" type="search" v-model="strCdp" inputmode="numeric" placeholder="Número completo" @input="buscarConPausa()">
            </div>
            <div class="form-control">
                <label class="form-label" for="contrato-contrato">Contrato</label>
                <input id="contrato-contrato" type="search" v-model="strContrato" placeholder="Inicio del número" @input="buscarConPausa()">
            </div>
            <div class="form-control">
                <label class="form-label" for="contrato-secop">Código SECOP</label>
                <input id="contrato-secop" type="search" v-model="strSecop" placeholder="Parte del código" @input="buscarConPausa()">
            </div>
        </div>
        <div class="contrato-buscar__pie">
            <div class="segmentado cdp-buscar__estados" role="radiogroup" aria-label="¿Es adición?">
                <button v-for="opcion in [{ valor: '', nombre: 'Todos' }, { valor: '0', nombre: 'Sin las adiciones' }, { valor: '1', nombre: 'Solo adiciones' }]" :key="opcion.valor" type="button" role="radio"
                    :aria-checked="strEsAdicion == opcion.valor" :class="{ 'segmentado--activo': strEsAdicion == opcion.valor }" @click="elegirAdicion(opcion.valor)">{{ opcion.nombre }}</button>
            </div>
            <button type="button" class="btn btn-primary" :disabled="isLoading" @click="buscar()">{{ isLoading ? 'Buscando…' : 'Buscar' }}</button>
        </div>
    </section>

    <section class="panel-formulario">
        <header class="panel-formulario__encabezado">
            <h2>Registros de contratos y resoluciones <span class="panel-formulario__contador">{{ intTotal.toLocaleString('en-US') }}</span></h2>
            <label class="cdp-buscar__por-pagina">Por página
                <select v-model="strPorPagina" @change="buscar()">
                    <option v-for="cantidad in ['25', '50', '100', '250', '500', '1000']" :key="cantidad" :value="cantidad">{{ cantidad }}</option>
                    <option value="">Todos</option>
                </select>
            </label>
        </header>
        <div v-if="!arrResultados.length" class="panel-formulario__vacio">
            <strong>{{ isLoading ? 'Buscando…' : 'No se encontraron registros con esos filtros' }}</strong>
            <span v-if="!isLoading">Pruebe con otras fechas o menos texto.</span>
        </div>
        <div v-else class="cdp-buscar__contenedor">
            <table class="table table-hover fw-normal cdp-tabla">
                <thead>
                    <tr>
                        <th class="text-center">Consecutivo</th>
                        <th class="text-center">Fecha</th>
                        <th class="text-center">CDP</th>
                        <th>Contrato o acto</th>
                        <th>Beneficiario</th>
                        <th>Objeto</th>
                        <th class="text-right">Valor</th>
                        <th class="text-center">Estado</th>
                        <th v-if="blnPuedeAnular"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="registro in arrResultados" :key="registro.id" :class="{ 'cdp-buscar__fila--anulada': registro.status == 'N' }" title="Doble clic para abrir el registro" @dblclick="abrir(registro)">
                        <td class="text-center">
                            <a :href="enlace(registro)" class="fw-bold" title="Abrir el registro">{{ registro.number }}</a>
                            <div class="celda-secundaria">{{ registro.fiscalYear }}</div>
                            <div v-if="registro.principalNumber" class="celda-secundaria text-nowrap">Adición al {{ registro.principalNumber }}</div>
                        </td>
                        <td class="text-center text-nowrap">{{ registro.date }}</td>
                        <td class="text-center">{{ registro.cdp }}</td>
                        <td>
                            <div v-if="registro.contractNumber">{{ registro.contractNumber }}</div>
                            <div v-if="registro.actNumber">Acto {{ registro.actNumber }}</div>
                            <div v-if="registro.secopCode" class="celda-secundaria">SECOP {{ registro.secopCode }}</div>
                        </td>
                        <td>{{ registro.thirdPartyName }}<div class="celda-secundaria">{{ registro.thirdParty }}</div></td>
                        <td class="cdp-buscar__objeto">{{ registro.purpose }}</td>
                        <td class="text-right text-nowrap">${{ $formatNumber(registro.value) }}</td>
                        <td class="text-center"><span :class="['badge', estados[registro.status]?.clase ?? 'badge-success']">{{ estados[registro.status]?.nombre ?? 'Aprobado' }}</span></td>
                        <td v-if="blnPuedeAnular" class="text-center"><button v-if="registro.status == 'S'" type="button" class="btn btn-danger btn-sm" @click="anular(registro)" @dblclick.stop>Anular</button></td>
                    </tr>
                </tbody>
            </table>
        </div>
        <div v-if="intPaginas > 1" class="panel-formulario__pie">
            <span class="celda-secundaria">Página {{ intPagina }} de {{ intPaginas }}</span>
            <ul class="list-pagination p-0">
                <li v-show="intPagina > 1" title="Primera página" @click="buscar(1)">&lt;&lt;</li>
                <li v-show="intPagina > 1" title="Página anterior" @click="buscar(intPagina - 1)">&lt;</li>
                <li v-for="pagina in botones(intPagina, intPaginas)" :key="pagina" :class="intPagina == pagina ? 'active' : ''" @click="buscar(pagina)">{{ pagina }}</li>
                <li v-show="intPagina < intPaginas" title="Página siguiente" @click="buscar(intPagina + 1)">&gt;</li>
                <li v-show="intPagina < intPaginas" title="Última página" @click="buscar(intPaginas)">&gt;&gt;</li>
            </ul>
        </div>
    </section>
</div>
<?php footerAdmin($data); ?>
