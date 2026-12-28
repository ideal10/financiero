<?php
/**
 * Los filtros de una pantalla Buscar. Es la búsqueda estándar de las pantallas
 * nuevas: número exacto, documento relacionado, texto, valor exacto y fechas;
 * debajo, los estados con cuántos hay en cada uno. Datos y métodos:
 * assets/js/utils/buscador.js; en el servidor los lee App\Search\SearchInput.
 *
 * La vista arma `$busqueda` antes de incluirla:
 *
 * @var array{
 *     numero: string,
 *     texto: array{0: string, 1: string},
 *     valor?: string,
 *     todos?: string,
 *     estados: array<string, string>,
 *     filtros?: list<array{campo: string, nombre: string, opciones?: list<array{code: string, name: string}>, codigos?: bool}>,
 * } $busqueda  numero, valor: su rótulo; texto: rótulo y ayuda; todos: "Todos" o "Todas";
 *     estados va vacío si todos los documentos tienen el mismo, y no se muestra;
 *     filtros: los propios de la pantalla, un número exacto (en la primera fila) o, si trae opciones, una lista (en la segunda); codigos en false
 *     muestra solo los nombres, si los códigos son internos
 */
$html = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
$filtrosNumero = array_filter($busqueda['filtros'] ?? [], static fn (array $filtro): bool => ! isset($filtro['opciones']));
$filtrosLista = array_filter($busqueda['filtros'] ?? [], static fn (array $filtro): bool => isset($filtro['opciones']));
// Con dos números propios o más, los campos se angostan para que la fila no se parta.
[$anchoNumero, $anchoTexto] = count($filtrosNumero) > 1 ? ['campo-sm', 'campo-lg'] : ['campo-md', 'campo-xl'];
?>
    <div class="formulario-fila">
        <div class="form-control <?= $anchoNumero ?>">
            <label class="form-label" for="numero"><?= $html($busqueda['numero']) ?></label>
            <input type="search" id="numero" inputmode="numeric" maxlength="9" placeholder="Búsqueda exacta" :value="objBuscar.numero" @input="escribirNumero($event, 'numero')" @keyup.enter="getBusqueda(1)">
        </div>
<?php foreach ($filtrosNumero as $filtro) { ?>
        <div class="form-control <?= $anchoNumero ?>">
            <label class="form-label" for="<?= $filtro['campo'] ?>"><?= $html($filtro['nombre']) ?></label>
            <input type="search" id="<?= $filtro['campo'] ?>" inputmode="numeric" maxlength="9" placeholder="Búsqueda exacta" :value="objBuscar.<?= $filtro['campo'] ?>" :disabled="isNumeroExacto" @input="escribirNumero($event, '<?= $filtro['campo'] ?>')" @keyup.enter="getBusqueda(1)">
        </div>
<?php } ?>
        <div class="form-control <?= $anchoTexto ?>">
            <label class="form-label" for="texto"><?= $html($busqueda['texto'][0]) ?></label>
            <input type="search" id="texto" placeholder="<?= $html($busqueda['texto'][1]) ?>" v-model="objBuscar.texto" :disabled="isNumeroExacto" @keyup.enter="getBusqueda(1)">
        </div>
<?php if (isset($busqueda['valor'])) { ?>
        <div class="form-control campo-md">
            <label class="form-label" for="valorBuscado"><?= $html($busqueda['valor']) ?></label>
            <input type="text" id="valorBuscado" class="text-right" inputmode="decimal" placeholder="Exacto, 0.00" :value="objBuscar.valor" :disabled="isNumeroExacto" @input="escribirValorBuscado($event)" @keyup.enter="getBusqueda(1)">
        </div>
<?php } ?>
        <div class="form-control campo-md">
            <label class="form-label" for="fechaInicial">Fecha inicial</label>
            <input type="date" id="fechaInicial" v-model="objBuscar.fecha_inicial" :disabled="isSinFechas">
        </div>
        <div class="form-control campo-md">
            <label class="form-label" for="fechaFinal">Fecha final</label>
            <input type="date" id="fechaFinal" v-model="objBuscar.fecha_final" :disabled="isSinFechas">
        </div>
        <div class="form-control campo-accion">
            <button type="button" class="btn btn-md btn-primary d-flex align-items-center" @click="getBusqueda(1)"><svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path fill="currentColor" d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"/></svg>Buscar</button>
        </div>
        <div class="form-control campo-accion">
            <button type="button" class="btn btn-md btn-white" title="Volver a los filtros iniciales" @click="limpiarBusqueda()">Limpiar</button>
        </div>
    </div>
    <div class="formulario-fila">
<?php if ($busqueda['estados'] !== []) { ?>
        <div class="form-control campo-xl">
            <span class="form-label">Estado</span>
            <div class="segmentado" role="radiogroup" aria-label="Estado">
<?php foreach (['' => $busqueda['todos']] + $busqueda['estados'] as $estado => $nombre) { ?>
                <button type="button" role="radio" :disabled="isNumeroExacto" :aria-checked="objBuscar.estado === '<?= $estado ?>'" :class="{ 'segmentado--activo': objBuscar.estado === '<?= $estado ?>' }" @click="elegirEstado('<?= $estado ?>')"><?= $html($nombre) ?> ({{ <?= $estado === '' ? 'intTodos' : "objEstados.{$estado}?.count ?? 0" ?> }})</button>
<?php } ?>
            </div>
        </div>
<?php } ?>
<?php foreach ($filtrosLista as $filtro) { ?>
        <div class="form-control campo-md">
            <label class="form-label" for="<?= $filtro['campo'] ?>"><?= $html($filtro['nombre']) ?></label>
            <select id="<?= $filtro['campo'] ?>" v-model="objBuscar.<?= $filtro['campo'] ?>" :disabled="isNumeroExacto" @change="getBusqueda(1)">
                <option value="">Todas</option>
<?php foreach ($filtro['opciones'] as $opcion) { ?>
                <option value="<?= $html($opcion['code']) ?>"><?= $html(($filtro['codigos'] ?? true) ? implode(' - ', array_filter([$opcion['code'], $opcion['name']])) : $opcion['name']) ?></option>
<?php } ?>
            </select>
        </div>
<?php } ?>
        <div class="form-control campo-xs">
            <label class="form-label" for="porPagina">Por página</label>
            <select id="porPagina" v-model="strPorPagina" @change="getBusqueda(1)">
                <option v-for="tamano in [25, 50, 100, 250, 500, 1000]" :key="tamano" :value="String(tamano)">{{ tamano }}</option>
                <option value="">Todo</option>
            </select>
        </div>
    </div>
