<?php
/**
 * Cambio de banco > Buscar un documento, de cualquier tipo. Datos y métodos:
 * assets/js/utils/buscador.js y assets/js/Tesoreria/Herramientas/cambio_banco.js.
 *
 * @var array<string, mixed> $data  documento: el TipoDocumento; cuentas: las opciones del filtro
 */
use Modules\Tesoreria\CambioBanco\DocumentoBanco;

$ficha = $data['documento']->ficha();
$html = static fn (string $texto): string => htmlspecialchars($texto, ENT_QUOTES, 'UTF-8');
headerAdmin(['seccion' => 'Tesorería › Herramientas › Cambio de banco'] + $data);
$busqueda = [
    'numero' => 'Número',
    'texto' => ['Tercero o concepto', $ficha->isPayment ? 'Nombre, documento, concepto o cheque' : 'Nombre, documento o concepto'],
    'valor' => 'Valor',
    'todos' => 'Todos',
    'estados' => DocumentoBanco::STATUSES,
    'filtros' => [
        ...($ficha->related === null ? [] : [['campo' => 'relacionado', 'nombre' => 'N.º de '.mb_strtolower($ficha->related[0])]]),
        ['campo' => 'cuenta', 'nombre' => 'Cuenta bancaria', 'opciones' => $data['cuentas']],
    ],
];
?>
    <input type="hidden" id="tipoDocumento" value="<?= $data['documento']->value ?>" data-articulo="<?= $html($ficha->article) ?>" data-plural="<?= $html(mb_strtolower($ficha->plural)) ?>">
    <p class="nota-ayuda">Abra un documento con doble clic para cambiarle el banco. Salen los activos que pasaron por un banco y los que ya tuvieron cambios. El número busca solo ese documento; el texto busca en todas las fechas.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2"><?= $html($ficha->plural) ?> <span class="panel-formulario__contador">{{ intTotal }}</span></h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Número</th>
                    <th style="width: 1%">Fecha</th>
<?php if ($ficha->related !== null) { ?>
                    <th style="width: 1%"><?= $html($ficha->related[0]) ?></th>
<?php } ?>
                    <th>Tercero</th>
                    <th>Concepto</th>
                    <th>Cuenta bancaria</th>
                    <th style="width: 1%">Valor</th>
                    <th style="width: 1%">Cambios</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.number" class="cursor-pointer" :class="{ 'fw-bold': String(data.number) === strMarcado }" title="Doble clic para abrir el documento" @dblclick="abrir(data.number)">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ fechaCorta(data.date) }}</td>
<?php if ($ficha->related !== null) { ?>
                    <td class="text-center">{{ data.related || '—' }}</td>
<?php } ?>
                    <td>{{ data.third_party_name || '—' }}<div class="celda-secundaria">{{ data.third_party }}</div></td>
                    <td>{{ data.concept }}</td>
                    <td>{{ data.account_number || '—' }}<div class="celda-secundaria">{{ data.bank_name }}</div></td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                    <td class="text-center text-nowrap"><span class="badge" :class="claseEstado(data.status)">{{ data.status_label }}</span></td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="<?= $ficha->related === null ? 7 : 8 ?>" class="text-center">{{ isLoading || !isBuscado ? 'Buscando…' : textoSinResultados }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/paginacion.php'; ?>
<?php footerAdmin($data); ?>
