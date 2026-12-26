<?php
/**
 * Clasificadores presupuestales > Bienes transportables y Servicios: el camino
 * hasta el nivel abierto y, debajo, lo que contiene o lo que coincide con la búsqueda.
 * Datos y métodos: assets/js/utils/buscador.js y
 * assets/js/Presupuesto/Herramientas/clasificador_cpc.js.
 *
 * @var array<string, mixed> $data  catalogo: el CatalogoCpc que se consulta
 */
$isBienes = $data['catalogo']->hasGoodsData();
headerAdmin(['seccion' => 'Presupuesto › Clasificadores presupuestales'] + $data);
?>
    <p class="nota-ayuda">Haga clic en una fila para ver lo que contiene, y en una de las de arriba, en negrilla, para volver a ese nivel. La búsqueda se hace dentro del nivel abierto.</p>
    <div class="formulario-fila">
        <div class="form-control campo-xl">
            <label class="form-label" for="texto">Buscar en {{ objAbierto ? objAbierto.code + ' - ' + objAbierto.name : 'todo el catálogo' }}</label>
            <input type="search" id="texto" placeholder="Código o nombre, por ejemplo: <?= $isBienes ? 'trigo' : 'edificios' ?>" v-model="objBuscar.texto" @keyup.enter="getBusqueda(1)">
        </div>
        <div class="form-control campo-xs">
            <label class="form-label" for="porPagina">Por página</label>
            <select id="porPagina" v-model="strPorPagina" @change="getBusqueda(1)">
                <option v-for="tamano in [25, 50, 100, 250, 500, 1000]" :key="tamano" :value="String(tamano)">{{ tamano }}</option>
            </select>
        </div>
        <div class="form-control campo-accion">
            <button type="button" class="btn btn-primary" @click="getBusqueda(1)">Buscar</button>
        </div>
        <div class="form-control campo-accion">
            <button type="button" class="btn btn-white" title="Volver a las secciones" @click="limpiarBusqueda()">Limpiar</button>
        </div>
    </div>
    <h2 class="titulos m-0 mt-2">{{ isConTexto ? 'Resultados' : objAbierto ? 'Contenido' : 'Secciones' }} <span class="panel-formulario__contador">{{ intTotal }}</span></h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Código</th>
                    <th>Nombre</th>
<?php if ($isBienes) { ?>
                    <th style="width: 1%">Unidad</th>
<?php } ?>
                    <th class="text-nowrap" style="width: 1%">CIIU Rev. 4 A.C.</th>
<?php if ($isBienes) { ?>
                    <th class="text-nowrap" style="width: 1%">Sistema Armonizado 2012</th>
<?php } ?>
                    <th class="text-nowrap" style="width: 1%">CPC 2 A.C.</th>
                </tr>
            </thead>
            <tbody>
                <tr v-if="arrRuta.length" class="fw-bold cursor-pointer" title="Volver a las secciones" @click="abrirNivel('')">
                    <td></td>
                    <td colspan="<?= $isBienes ? 5 : 3 ?>"><a href="#" @click.prevent>Todas las secciones</a></td>
                </tr>
                <tr v-for="nivel in arrRuta" :key="'ruta' + nivel.code" class="fw-bold cursor-pointer" :title="'Ver lo que contiene ' + nivel.code" @click="abrirNivel(nivel.code)">
                    <td>{{ nivel.code }}<div class="celda-secundaria">{{ nivel.level }}</div></td>
                    <td><a href="#" @click.prevent>{{ nivel.name }}</a></td>
<?php if ($isBienes) { ?>
                    <td class="text-center">{{ nivel.unit }}</td>
<?php } ?>
                    <td class="text-center">{{ nivel.ciiu }}</td>
<?php if ($isBienes) { ?>
                    <td>{{ nivel.harmonized_system }}</td>
<?php } ?>
                    <td class="text-center">{{ nivel.cpc }}</td>
                </tr>
                <tr v-for="fila in arrData" :key="fila.code" :class="{ 'cursor-pointer': isAbrible(fila) }" @click="abrirFila(fila)">
                    <td>{{ fila.code }}<div class="celda-secundaria">{{ fila.level }}</div></td>
                    <td>
                        <a v-if="isAbrible(fila)" href="#" @click.prevent>{{ fila.name }}</a>
                        <template v-else>{{ fila.name }}</template>
                        <span v-if="fila.code === strMarcado" class="badge badge-success ms-2">Encontrado</span>
                        <div v-if="isConTexto && fila.parent_name" class="celda-secundaria">En {{ fila.parent }} - {{ fila.parent_name }}</div>
                    </td>
<?php if ($isBienes) { ?>
                    <td class="text-center">{{ fila.unit }}</td>
<?php } ?>
                    <td class="text-center">{{ fila.ciiu }}</td>
<?php if ($isBienes) { ?>
                    <td>{{ fila.harmonized_system }}</td>
<?php } ?>
                    <td class="text-center">{{ fila.cpc }}</td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="<?= $isBienes ? 6 : 4 ?>" class="text-center">{{ isLoading || !isBuscado ? 'Buscando…' : isConTexto ? 'Ningún código ni nombre coincide con la búsqueda.' : 'No tiene más detalle.' }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/paginacion.php'; ?>
<?php footerAdmin($data); ?>
