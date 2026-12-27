<?php
/**
 * Presupuesto > Registro de contratos > Buscar, en todas las vigencias. Datos y
 * métodos: assets/js/utils/buscador.js y
 * assets/js/Presupuesto/Procesos/RegistroContrato/registro_contrato_buscar.js.
 *
 * @var array<string, mixed> $data
 */
use Modules\Contratacion\RegistroContrato\RegistroContratoSearch;

headerAdmin(['seccion' => 'Presupuesto › Procesos'] + $data);
$busqueda = [
    'numero' => 'Consecutivo',
    'texto' => ['Contratista, contrato u objeto', 'Documento, nombre, contrato, SECOP u objeto'],
    'valor' => 'Valor',
    'todos' => 'Todos',
    'estados' => RegistroContratoSearch::STATUS_NAMES,
    'filtros' => [
        ['campo' => 'cdp', 'nombre' => 'N.º de CDP'],
        ['campo' => 'rp', 'nombre' => 'N.º de RP'],
        ['campo' => 'adicion', 'nombre' => 'Adiciones', 'opciones' => array_map(static fn (string $code, string $name): array => ['code' => $code, 'name' => $name], array_keys(RegistroContratoSearch::ADDITIONS), RegistroContratoSearch::ADDITIONS), 'codigos' => false],
    ],
];
?>
    <p class="nota-ayuda">Registros de todas las vigencias. Abra uno con doble clic en la fila o con el lápiz; allí se anula. El consecutivo busca solo ese registro, uno por vigencia, sin los demás filtros; el texto, el CDP y el RP buscan en todas las fechas.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Registros <span class="panel-formulario__contador">{{ intTotal }}</span> · Pendientes de RP: ${{ $formatNumber(objEstados.S?.amount) }} · Con RP: ${{ $formatNumber(objEstados.A?.amount) }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Consecutivo</th>
                    <th style="width: 1%">Fecha</th>
                    <th>Contrato o acto</th>
                    <th>Contratista</th>
                    <th>Objeto</th>
                    <th style="width: 1%">CDP</th>
                    <th style="width: 1%">RP</th>
                    <th style="width: 1%">Valor</th>
                    <th style="width: 1%">Estado</th>
                    <th style="width: 1%">Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.id" class="cursor-pointer" :class="{ 'fw-bold': String(data.id) === strMarcado }" title="Doble clic para abrir el registro" @dblclick="abrir(data.id)">
                    <td class="text-center">{{ data.number }}<div class="celda-secundaria">{{ data.fiscalYear }}</div><div v-if="data.principalNumber" class="celda-secundaria text-nowrap">Adición al {{ data.principalNumber }}</div></td>
                    <td class="text-center text-nowrap">{{ data.date }}</td>
                    <td><div v-if="data.contractNumber">{{ data.contractNumber }}</div><div v-if="data.actNumber">Acto {{ data.actNumber }}</div><div v-if="data.secopCode" class="celda-secundaria">SECOP {{ data.secopCode }}</div></td>
                    <td>{{ data.thirdPartyName || '—' }}<div class="celda-secundaria">{{ data.thirdParty }}</div></td>
                    <td>{{ data.purpose }}</td>
                    <td class="text-center"><a :href="urlCdp(data)" title="Abrir el CDP" @dblclick.stop>{{ data.cdp }}</a></td>
                    <td class="text-center">{{ data.rps || '—' }}</td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                    <td class="text-center"><span class="badge" :class="estados[data.status]?.clase ?? 'badge-warning'">{{ data.statusName }}</span></td>
                    <td class="text-center" @dblclick.stop><app-button size="sm" btn="editar" title="Abrir el registro" aria-label="Abrir el registro" @click="abrir(data.id)"></app-button></td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="10" class="text-center">{{ isLoading || !isBuscado ? 'Buscando…' : textoSinResultados }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/paginacion.php'; ?>
<?php footerAdmin($data); ?>
