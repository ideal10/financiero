<?php headerAdmin(['seccion' => 'Presupuesto › Procesos'] + $data); ?>
    <div class="formulario-fila">
        <div class="form-control campo-xl">
            <label class="form-label">Buscar:</label>
            <input type="search" v-model="strTexto" placeholder="Número o descripción del acto" @input="buscarConPausa()">
        </div>
        <div class="form-control campo-sm">
            <label class="form-label">Vigencia:</label>
            <select v-model="strVigencia" @change="buscar()">
                <option v-for="vigencia in arrVigencias" :key="vigencia" :value="vigencia">{{ vigencia }}</option>
            </select>
        </div>
        <div class="form-control campo-md">
            <label class="form-label">Modificación:</label>
            <select v-model="strTipo" @change="buscar()">
                <option value="">Todas</option>
                <option v-for="(nombre, codigo) in tiposModificacion" :key="codigo" :value="codigo">{{ nombre }}</option>
            </select>
        </div>
        <div class="form-control campo-sm">
            <label class="form-label">Estado del acto:</label>
            <select v-model="strEstado" @change="buscar()">
                <option value="">Sin anulados</option>
                <option v-for="(estado, codigo) in estados" :key="codigo" :value="codigo">{{ estado.nombre }}</option>
            </select>
        </div>
        <div class="form-control campo-sm">
            <label class="form-label">Por página:</label>
            <select v-model="strPorPagina" @change="buscar()">
                <option v-for="cantidad in ['25', '50', '100', '250', '500', '1000']" :key="cantidad" :value="cantidad">{{ cantidad }}</option>
                <option value="">Todos</option>
            </select>
        </div>
        <div class="form-control campo-accion">
            <button type="button" class="btn btn-primary" @click="buscar()">Buscar</button>
        </div>
    </div>

    <h2 class="titulos m-0 mt-2">Resultados: {{ intTotal }}</h2>
    <p class="nota-ayuda">Para editar o imprimir el certificado de una modificación, ábrala con doble clic. En rojo, las que sus rubros no cuadran entre sí o con el valor del acto.</p>
    <p v-if="arrSinLeer.length" class="nota-ayuda nota-ayuda--alerta">No se pudo leer la base de {{ arrSinLeer.join(', ') }}: los valores de los rubros quedan en blanco.</p>
    <div class="table-responsive tabla-resultados">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%;">Id</th>
                    <th style="width: 1%;">Número</th>
                    <th style="width: 1%;">Fecha</th>
                    <th>Descripción</th>
                    <th style="width: 1%;">Modificación</th>
                    <th class="text-nowrap">Valor del acto</th>
                    <th class="text-nowrap">Ingreso / crédito</th>
                    <th class="text-nowrap">Gasto / contracrédito</th>
                    <th style="width: 1%;">Estado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="fila in arrResultados" :key="fila.tipo + '-' + fila.id" title="Doble clic para ver la modificación" :class="{ 'text-danger': descuadre(fila) }" @dblclick="ver(fila)">
                    <td class="text-center">{{ fila.id }}</td>
                    <td class="text-center">{{ fila.consecutivo }}</td>
                    <td class="text-center text-nowrap">{{ fila.fecha_formato }}</td>
                    <td>{{ fila.descripcion }}</td>
                    <td class="text-center">{{ fila.nombre_tipo }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(fila.valor) }}</td>
                    <td class="text-right text-nowrap">{{ fila.credito === null ? '' : '$' + $formatNumber(fila.credito) }}</td>
                    <td class="text-right text-nowrap">{{ fila.contracredito === null ? '' : '$' + $formatNumber(fila.contracredito) }}</td>
                    <td class="text-center">
                        <span :class="['badge', estados[fila.estado]?.clase ?? 'badge-warning']">{{ estados[fila.estado]?.nombre ?? fila.estado }}</span>
                    </td>
                </tr>
                <tr v-if="!arrResultados.length">
                    <td colspan="9" class="text-center">{{ isLoading ? 'Buscando…' : 'No se encontraron modificaciones con esos filtros.' }}</td>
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
