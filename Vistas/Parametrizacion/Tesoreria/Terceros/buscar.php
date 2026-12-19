<?php headerAdmin($data); ?>
    <div class="d-flex align-items-end">
        <div class="form-control w-50">
            <label class="form-label">Buscar tercero:</label>
            <input type="search" v-model="strTexto" placeholder="Documento, razón social o nombre" @input="buscarConPausa()">
        </div>
        <div class="form-control w-15">
            <label class="form-label">Por página:</label>
            <select v-model="strPorPagina" @change="buscar()">
                <option v-for="cantidad in ['25', '50', '100', '250', '500']" :key="cantidad" :value="cantidad">{{ cantidad }}</option>
                <option value="">Todos</option>
            </select>
        </div>
        <div class="form-control" style="width: auto; flex-shrink: 0;">
            <button type="button" class="btn btn-primary text-nowrap" @click="buscar()">Buscar</button>
        </div>
    </div>

    <h2 class="titulos m-0 mt-2">Terceros encontrados: {{ intTotal }}</h2>
    <div class="table-responsive" style="height: 60vh;">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%;">Item</th>
                    <th style="width: 1%;">Documento</th>
                    <th>Razón social</th>
                    <th>Nombre</th>
                    <th style="width: 1%;">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(tercero, index) in arrResultados" :key="tercero.id" title="Doble clic para editar el tercero" @dblclick="abrir(tercero)">
                    <td class="text-center">{{ (intPagina - 1) * (Number(strPorPagina) || 0) + index + 1 }}</td>
                    <td class="text-center">{{ tercero.document }}</td>
                    <td>{{ tercero.companyName }}</td>
                    <td>{{ tercero.name }}</td>
                    <td class="text-center">
                        <span :class="['badge', tercero.status == 'S' ? 'badge-success' : 'badge-danger']">{{ tercero.status == 'S' ? 'Activo' : 'Desactivado' }}</span>
                    </td>
                </tr>
                <tr v-if="!arrResultados.length">
                    <td colspan="5" class="text-center">{{ isLoading ? 'Buscando…' : 'No se encontraron terceros.' }}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <div v-if="intPaginas > 1" class="list-pagination-container">
        <p>Página {{ intPagina }} de {{ intPaginas }}</p>
        <ul class="list-pagination">
            <li v-show="intPagina > 1" @click="buscar(1)">&lt;&lt;</li>
            <li v-show="intPagina > 1" @click="buscar(intPagina - 1)">&lt;</li>
            <li v-for="pagina in arrBotones" :key="pagina" :class="intPagina == pagina ? 'active' : ''" @click="buscar(pagina)">{{ pagina }}</li>
            <li v-show="intPagina < intPaginas" @click="buscar(intPagina + 1)">&gt;</li>
            <li v-show="intPagina < intPaginas" @click="buscar(intPaginas)">&gt;&gt;</li>
        </ul>
    </div>
<?php footerAdmin($data); ?>
