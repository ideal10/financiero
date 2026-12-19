<?php headerAdmin($data); ?>
    <div class="d-flex flex-wrap align-items-end">
        <div class="form-control" style="flex: 0.8 1 0; min-width: 6rem;">
            <label class="form-label">Consecutivo:</label>
            <input type="search" v-model="strNumero" inputmode="numeric" @input="buscarConPausa()">
        </div>
        <div class="form-control" style="flex: 0.8 1 0; min-width: 6rem;">
            <label class="form-label">CDP:</label>
            <input type="search" v-model="strCdp" inputmode="numeric" @input="buscarConPausa()">
        </div>
        <div class="form-control" style="flex: 1 1 0; min-width: 8rem;">
            <label class="form-label">Contrato:</label>
            <input type="search" v-model="strContrato" placeholder="Inicio del número" @input="buscarConPausa()">
        </div>
        <div class="form-control" style="flex: 1 1 0; min-width: 8rem;">
            <label class="form-label">Código SECOP:</label>
            <input type="search" v-model="strSecop" @input="buscarConPausa()">
        </div>
        <div class="form-control" style="flex: 1.4 1 0; min-width: 10rem;">
            <label class="form-label">Beneficiario:</label>
            <input type="search" v-model="strTercero" placeholder="Documento o nombre" @input="buscarConPausa()">
        </div>
        <div class="form-control" style="flex: 1.6 1 0; min-width: 10rem;">
            <label class="form-label">Objeto:</label>
            <input type="search" v-model="strObjeto" placeholder="Parte del objeto" @input="buscarConPausa()">
        </div>
    </div>
    <div class="d-flex flex-wrap align-items-end">
        <div class="form-control" style="flex: 1 1 0; min-width: 8.5rem;">
            <label class="form-label">Fecha inicial:</label>
            <input type="date" v-model="strFechaInicial" @change="buscar()">
        </div>
        <div class="form-control" style="flex: 1 1 0; min-width: 8.5rem;">
            <label class="form-label">Fecha final:</label>
            <input type="date" v-model="strFechaFinal" @change="buscar()">
        </div>
        <div class="form-control" style="flex: 0.8 1 0; min-width: 6.5rem;">
            <label class="form-label">¿Es adición?:</label>
            <select v-model="strEsAdicion" @change="buscar()">
                <option value="">Todos</option>
                <option value="1">Sí</option>
                <option value="0">No</option>
            </select>
        </div>
        <div class="form-control" style="flex: 0.7 1 0; min-width: 5rem;">
            <label class="form-label">Por página:</label>
            <select v-model="strPorPagina" @change="buscar()">
                <option v-for="cantidad in ['25', '50', '100', '250', '500', '1000']" :key="cantidad" :value="cantidad">{{ cantidad }}</option>
                <option value="">Todos</option>
            </select>
        </div>
        <div class="form-control justify-end" style="width: auto;">
            <button type="button" class="btn btn-primary" @click="buscar()">Buscar</button>
        </div>
    </div>

    <h2 class="titulos m-0 mt-2">Registros de contratos y/o resoluciones: {{ intTotal }}</h2>
    <div class="table-responsive" style="height: 55vh;">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%;">Vigencia</th>
                    <th style="width: 1%;">Consecutivo</th>
                    <th v-if="hayAdiciones" style="width: 1%;">Registro principal</th>
                    <th style="width: 1%;">Fecha</th>
                    <th style="width: 1%;">CDP</th>
                    <th>Contrato</th>
                    <th>Act. Adm.</th>
                    <th>Código SECOP</th>
                    <th>Documento</th>
                    <th>Beneficiario</th>
                    <th style="width: 30%;">Objeto</th>
                    <th class="text-nowrap">Valor</th>
                    <th style="width: 1%;">Estado</th>
                    <th v-if="blnPuedeAnular" style="width: 1%;">Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="registro in arrResultados" :key="registro.id" title="Doble clic para abrir el registro" @dblclick="abrir(registro)">
                    <td class="text-center">{{ registro.fiscalYear }}</td>
                    <td class="text-center">{{ registro.number }}</td>
                    <td v-if="hayAdiciones" class="text-center">{{ registro.principalNumber }}</td>
                    <td class="text-center">{{ registro.date }}</td>
                    <td class="text-center">{{ registro.cdp }}</td>
                    <td class="text-center">{{ registro.contractNumber }}</td>
                    <td class="text-center">{{ registro.actNumber }}</td>
                    <td class="text-center">{{ registro.secopCode }}</td>
                    <td>{{ registro.thirdParty }}</td>
                    <td>{{ registro.thirdPartyName }}</td>
                    <td>{{ registro.purpose }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(registro.value) }}</td>
                    <td class="text-center">
                        <span :class="['badge', estados[registro.status]?.clase ?? 'badge-success']">{{ estados[registro.status]?.nombre ?? 'Aprobado' }}</span>
                    </td>
                    <td v-if="blnPuedeAnular" class="text-center">
                        <button v-if="registro.status == 'S'" type="button" class="btn btn-danger btn-sm m-1" @click="anular(registro)" @dblclick.stop>Anular</button>
                    </td>
                </tr>
                <tr v-if="!arrResultados.length">
                    <td colspan="14" class="text-center">{{ isLoading ? 'Buscando…' : 'No se encontraron registros con esos filtros.' }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div v-if="intPaginas > 1" class="list-pagination-container">
        <p>Página {{ intPagina }} de {{ intPaginas }}</p>
        <ul class="list-pagination">
            <li v-show="intPagina > 1" @click="buscar(1)">&lt;&lt;</li>
            <li v-show="intPagina > 1" @click="buscar(intPagina - 1)">&lt;</li>
            <li v-for="pagina in botones(intPagina, intPaginas)" :key="pagina" :class="intPagina == pagina ? 'active' : ''" @click="buscar(pagina)">{{ pagina }}</li>
            <li v-show="intPagina < intPaginas" @click="buscar(intPagina + 1)">&gt;</li>
            <li v-show="intPagina < intPaginas" @click="buscar(intPaginas)">&gt;&gt;</li>
        </ul>
    </div>
<?php footerAdmin($data); ?>
