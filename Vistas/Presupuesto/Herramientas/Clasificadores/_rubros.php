<?php
/**
 * Clasificadores de ingresos y de gastos: a la izquierda los rubros de la
 * ejecución, que entran y salen con un clic en su fila; a la derecha el
 * clasificador que se va armando. Las dos zonas se desplazan por separado
 * (.doble-lista). Quien solo consulta ve la de la derecha.
 *
 * @var array<string, mixed> $data
 */
use Modules\Presupuesto\Clasificador\NuevoClasificador;

$fuenteAparte = ! $data['clasificador']['fuente_en_nombre'];
?>
    <p v-if="arrSinLeer.length" class="nota-ayuda nota-ayuda--alerta">No se pudo leer la ejecución de: {{ arrSinLeer.join(', ') }}. Sus rubros no están en la lista.</p>
    <div v-if="isListo" class="doble-lista" :class="{ 'doble-lista--una': !isEditable }">
        <section v-if="isEditable" class="panel-formulario" aria-labelledby="titulo-disponibles">
            <div class="panel-formulario__encabezado">
                <h2 id="titulo-disponibles">Rubros para elegir <span class="panel-formulario__contador">{{ arrVisibles.length }}</span></h2>
                <button v-if="arrVisibles.length" type="button" class="btn btn-sm btn-primary" @click="alternar(arrVisibles)">{{ isTodosMarcados ? 'Quitar todos' : 'Elegir todos' }}</button>
            </div>
            <div class="formulario-fila">
                <div class="form-control campo-lg">
                    <label class="form-label" for="filtroRubro">Buscar rubro</label>
                    <input type="search" id="filtroRubro" placeholder="Código, nombre o fuente" v-model="strFiltro">
                </div>
                <div v-if="arrDependencias.length > 1" class="form-control campo-sm">
                    <label class="form-label" for="dependencia">Dependencia</label>
                    <select id="dependencia" v-model="strDependencia">
                        <option value="">Todas</option>
                        <option v-for="dependencia in arrDependencias" :key="dependencia.codigo" :value="dependencia.codigo">{{ dependencia.codigo }} - {{ dependencia.nombre }}</option>
                    </select>
                </div>
                <div v-if="arrClases.length > 1" class="form-control campo-sm">
                    <label class="form-label" for="clase">Tipo de gasto</label>
                    <select id="clase" v-model="strClase">
                        <option value="">Todos</option>
                        <option v-for="clase in arrClases" :key="clase.codigo" :value="clase.codigo">{{ clase.codigo }} - {{ clase.nombre }}</option>
                    </select>
                </div>
                <div class="form-control campo-xs">
                    <label class="form-label" for="vigencia">Vigencia</label>
                    <select id="vigencia" v-model="strVigencia" title="Se ofrecen los rubros de la ejecución de esta vigencia" @change="getRubros()">
                        <option v-for="vigencia in arrVigencias" :key="vigencia" :value="vigencia">{{ vigencia }}</option>
                    </select>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover fw-normal">
                    <thead>
                        <tr class="text-center">
                            <th>Rubro</th>
                            <th>Nombre</th>
                            <th style="width: 1%">Elegido</th>
                        </tr>
                    </thead>
                    <tbody>
                        <template v-for="fila in arrFilas" :key="fila.tipo + fila.clase + fila.codigo">
                            <tr v-if="fila.tipo === 'A'" class="fw-bold cursor-pointer" :class="{ 'fila-seleccionada': fila.marcados === fila.rubros.length }" tabindex="0" :title="fila.marcados === fila.rubros.length ? 'Clic para quitar todos sus rubros' : 'Clic para elegir todos sus rubros'" @click="alternar(fila.rubros)" @keydown.enter="alternar(fila.rubros)" @keydown.space.prevent="alternar(fila.rubros)">
                                <td>{{ fila.codigo }}</td>
                                <td>{{ fila.nombre }}</td>
                                <td class="text-center text-nowrap">{{ fila.marcados }} de {{ fila.rubros.length }}</td>
                            </tr>
                            <tr v-else class="cursor-pointer" :class="{ 'fila-seleccionada': isMarcado(fila) }" tabindex="0" :title="isCubierto(fila) ? 'Ya entra por el rubro ' + cobertura(fila) : fila.codigo" @click="alternarRubro(fila)" @keydown.enter="alternarRubro(fila)" @keydown.space.prevent="alternarRubro(fila)">
                                <td>{{ fila.visible }}<div v-if="isRepetido(fila)" class="celda-secundaria">{{ fila.codigo }}</div></td>
                                <td>{{ fila.nombre || 'La cuenta no está en el catálogo' }}<?php if ($fuenteAparte) { ?><div class="celda-secundaria">{{ fila.fuente }} - {{ fila.nombre_fuente }}</div><?php } ?></td>
                                <td class="text-center">{{ isMarcado(fila) ? '✓' : '' }}</td>
                            </tr>
                        </template>
                        <tr v-if="!arrFilas.length">
                            <td colspan="3" class="text-center">{{ textoVacio }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
        <section class="panel-formulario" aria-labelledby="titulo-elegidos">
            <div class="panel-formulario__encabezado">
                <h2 id="titulo-elegidos">Rubros del clasificador <span class="panel-formulario__contador">{{ intElegidos }}</span></h2>
            </div>
            <div v-if="isEditable" class="formulario-fila">
                <div class="form-control campo-xl">
                    <label class="form-label" for="nombre">Nombre del clasificador <span class="text-danger">*</span></label>
                    <input type="text" id="nombre" maxlength="<?= NuevoClasificador::LARGO_NOMBRE ?>" placeholder="Para reconocerlo en los reportes" v-model="strNombre">
                </div>
            </div>
            <div v-if="intElegidos" class="table-responsive">
                <table class="table table-hover fw-normal">
                    <thead>
                        <tr class="text-center">
                            <th>Rubro</th>
                            <th>Nombre</th>
                            <th v-if="isEditable" style="width: 1%">Quitar</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="fila in arrFilasElegidas" :key="fila.tipo + fila.clase + fila.codigo" :class="{ 'fw-bold': fila.tipo === 'A' }">
                            <td v-if="fila.tipo === 'A'">{{ fila.codigo }}</td>
                            <td v-else :title="fila.codigo">{{ fila.visible }}<div v-if="isRepetido(fila)" class="celda-secundaria">{{ fila.codigo }}</div></td>
                            <td v-if="fila.tipo === 'A'">{{ fila.nombre }}</td>
                            <td v-else>{{ fila.nombre || 'La cuenta no está en el catálogo' }}<?php if ($fuenteAparte) { ?><div class="celda-secundaria">{{ fila.fuente }} - {{ fila.nombre_fuente }}</div><?php } ?><div v-if="!fila.completo" class="celda-secundaria">Vale para todas las dependencias, vigencias y medios de pago</div></td>
                            <td v-if="isEditable" class="text-center"><button type="button" class="btn btn-sm btn-danger" :aria-label="'Quitar ' + (fila.visible ?? fila.codigo)" :title="fila.tipo === 'A' ? 'Quitar todos sus rubros' : 'Quitar el rubro'" @click="marcar(fila.rubros ?? [fila], false)">×</button></td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <div v-else class="panel-formulario__vacio">
                <strong>Todavía no hay rubros</strong>
                <span v-if="isEditable">Haga clic en un rubro de la izquierda para agregarlo, o en una cuenta mayor para agregar todos los suyos.</span>
            </div>
        </section>
    </div>
