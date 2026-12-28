<?php
/**
 * Cambio de banco > Historial de todos los documentos. Datos y métodos:
 * assets/js/utils/buscador.js y assets/js/Tesoreria/Herramientas/cambio_banco.js.
 *
 * @var array<string, mixed> $data
 */
use Modules\Tesoreria\CambioBanco\DocumentoBanco;
use Modules\Tesoreria\CambioBanco\TipoDocumento;

headerAdmin(['seccion' => 'Tesorería › Herramientas › Cambio de banco'] + $data);
$busqueda = [
    'numero' => 'N.º de documento',
    'texto' => ['Causa, cuenta o usuario', 'Causa, cuenta, cheque o documento del usuario'],
    'estados' => [],
    'filtros' => [
        ['campo' => 'tipo', 'nombre' => 'Tipo de documento', 'codigos' => false, 'opciones' => array_map(static fn (TipoDocumento $tipo): array => ['code' => $tipo->value, 'name' => $tipo->ficha()->plural], TipoDocumento::cases())],
    ],
];
?>
    <input type="hidden" id="tipoDocumento" value="historial" data-articulo="ningún cambio del documento" data-plural="cambios de banco">
    <p class="nota-ayuda">Abra el documento con doble clic en la fila. Las fechas son las del cambio, no las del documento. El Excel lleva todas las páginas de la última búsqueda.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Cambios de banco <span class="panel-formulario__contador">{{ intTotal }}</span></h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Fecha</th>
                    <th>Documento</th>
                    <th style="width: 1%">Cambio</th>
                    <th>Estaba en</th>
                    <th>Pasó a</th>
                    <th>Causa</th>
                    <th>Usuario</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.type + data.number + '-' + data.order" class="cursor-pointer" title="Doble clic para abrir el documento" @dblclick="abrirCambio(data)">
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date.slice(0, 10)) || '—' }}</td>
                    <td>{{ data.type_label }} <strong>{{ data.number }}</strong></td>
                    <td class="text-center text-nowrap">{{ data.order }} de <?= DocumentoBanco::MAX_CHANGES ?></td>
                    <td>{{ data.previous_number || data.previous_account || '—' }}<div class="celda-secundaria">{{ data.previous_payment }}</div></td>
                    <td>{{ data.new_number || data.new_account }}<div class="celda-secundaria">{{ data.new_payment }}</div></td>
                    <td>{{ data.reason || '—' }}</td>
                    <td>{{ data.user }}</td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="7" class="text-center">{{ isLoading || !isBuscado ? 'Buscando…' : textoSinResultados }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/paginacion.php'; ?>
<?php footerAdmin($data); ?>
