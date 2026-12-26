<?php
/**
 * Presupuesto > Solicitud de CDP > Buscar, siempre en la vigencia del usuario.
 * Datos y métodos: assets/js/utils/buscador.js y
 * assets/js/Presupuesto/Procesos/SolicitudCdp/solicitud_cdp_buscar.js.
 *
 * @var array<string, mixed> $data  vigencia; areas: las del filtro
 */
use Modules\Presupuesto\SolicitudCdp\SolicitudCdpSearch;

headerAdmin(['seccion' => 'Presupuesto › Procesos'] + $data);
$busqueda = [
    'numero' => 'N.º de solicitud',
    'texto' => ['Objeto o proyecto', 'Objeto, BPIN o nombre del proyecto'],
    'valor' => 'Valor',
    'todos' => 'Todas',
    'estados' => SolicitudCdpSearch::STATUS_NAMES,
    'filtros' => [
        ['campo' => 'cdp', 'nombre' => 'N.º de CDP'],
        ['campo' => 'certificado_paa', 'nombre' => 'Cert. del PAA'],
        ['campo' => 'certificado', 'nombre' => 'Cert. de proyecto'],
        ['campo' => 'area', 'nombre' => 'Área', 'opciones' => $data['areas'], 'codigos' => false],
        ['campo' => 'tipo', 'nombre' => 'Tipo de presupuesto', 'opciones' => array_map(static fn (int|string $code, string $name): array => ['code' => (string) $code, 'name' => $name], array_keys(SolicitudCdpSearch::BUDGET_TYPES), SolicitudCdpSearch::BUDGET_TYPES), 'codigos' => false],
    ],
];
?>
    <p class="nota-ayuda">Solicitudes de la vigencia <?= htmlspecialchars((string) $data['vigencia'], ENT_QUOTES, 'UTF-8') ?>. Abra una con doble clic en la fila o con el lápiz; allí se anula. El número busca solo esa solicitud, sin los demás filtros; el texto, el CDP y los certificados buscan en todas las fechas.</p>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/filtros.php'; ?>
    <h2 class="titulos m-0 mt-2">Solicitudes <span class="panel-formulario__contador">{{ intTotal }}</span> · Pendientes de CDP: ${{ $formatNumber(objEstados.S?.amount) }} · Con CDP: ${{ $formatNumber(objEstados.A?.amount) }}</h2>
    <div class="table-responsive">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th style="width: 1%">Número</th>
                    <th style="width: 1%">Fecha</th>
                    <th>Objeto</th>
                    <th>Área solicitante</th>
                    <th style="width: 1%">Certificados</th>
                    <th style="width: 1%">CDP</th>
                    <th style="width: 1%">Valor</th>
                    <th style="width: 1%">Estado</th>
                    <th style="width: 1%">Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="data in arrData" :key="data.id" class="cursor-pointer" :class="{ 'fw-bold': String(data.number) === strMarcado }" title="Doble clic para abrir la solicitud" @dblclick="abrir(data.number)">
                    <td class="text-center">{{ data.number }}</td>
                    <td class="text-center text-nowrap">{{ data.requestDate }}<div class="celda-secundaria text-nowrap">Vence {{ data.expiryDate }}</div></td>
                    <td>{{ data.purpose }}</td>
                    <td>{{ data.areaName }}</td>
                    <td class="text-center"><div v-if="data.procurementCertificate" class="text-nowrap">PAA {{ data.procurementCertificate }}</div><div v-if="data.certificates">Proyecto {{ data.certificates }}</div><template v-if="!data.procurementCertificate && !data.certificates">—</template></td>
                    <td class="text-center"><a v-if="data.cdp" :href="urlCdp(data)" title="Abrir el CDP" @dblclick.stop>{{ data.cdp }}</a><template v-else>—</template></td>
                    <td class="text-right text-nowrap">${{ $formatNumber(data.value) }}</td>
                    <td class="text-center"><span class="badge" :class="clases[data.status] ?? 'badge-warning'">{{ data.statusName }}</span></td>
                    <td class="text-center" @dblclick.stop><app-button size="sm" btn="editar" title="Abrir la solicitud" aria-label="Abrir la solicitud" @click="abrir(data.number)"></app-button></td>
                </tr>
                <tr v-if="!arrData.length">
                    <td colspan="9" class="text-center">{{ isLoading || !isBuscado ? 'Buscando…' : textoSinResultados }}</td>
                </tr>
            </tbody>
        </table>
    </div>
<?php require dirname(__DIR__, 3).'/Templates/Buscar/paginacion.php'; ?>
<?php footerAdmin($data); ?>
