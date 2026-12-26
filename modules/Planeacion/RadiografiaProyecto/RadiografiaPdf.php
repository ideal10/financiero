<?php

declare(strict_types=1);

namespace Modules\Planeacion\RadiografiaProyecto;

use App\Pdf\DocumentPdf;
use App\Pdf\Issuer;
use App\Pdf\Palette;

/**
 * La radiografía de un proyecto impresa: las mismas secciones de Ver, una
 * debajo de otra. Es un reporte de consulta: no lleva firmas.
 */
final class RadiografiaPdf extends DocumentPdf
{
    protected const string ORIENTATION = 'L';

    private const float LETRA = 6.5;

    private const float ANCHO_VALOR = 21.0;

    /** El inicial y lo modificado van arriba, en las cifras: aquí no caben con letra legible. */
    private const array VALORES = [
        'Banco' => 'proyectado', 'Definitivo' => 'definitivo', 'Diferencia' => 'diferencia', 'Certificado' => 'certificado',
        'CDP' => 'cdp', 'RP' => 'rp', 'Obligado' => 'cxp', 'Pagado' => 'egreso', 'Disponible' => 'disponible',
    ];

    private readonly EstadoCuadre $estado;

    /** @var list<Hallazgo> */
    private readonly array $hallazgos;

    /**
     * @param  array<string, mixed>|null  $ficha  la de FichaQuery::deProyecto(); null si no está en el banco
     * @param  list<DocumentoEjecucion>  $documentos
     */
    public function __construct(
        Issuer $issuer,
        private readonly Radiografia $proyecto,
        private readonly ?array $ficha,
        private readonly array $documentos,
        ?string $logoPath = null,
        string $printedBy = '',
        string $ipAddress = '',
        private readonly string $printedAt = '',
    ) {
        parent::__construct($issuer, $logoPath, $printedBy, $ipAddress);
        $this->hallazgos = $proyecto->hallazgos();
        $this->estado = EstadoCuadre::de($this->hallazgos);
        $this->SetTitle('Radiografía del proyecto '.$proyecto->bpin);
        $this->SetSubject('Radiografía de proyecto');
    }

    public function fileName(): string
    {
        return 'radiografia_'.preg_replace('/[^\w.-]/', '_', "{$this->proyecto->bpin}_{$this->proyecto->vigencia}").'.pdf';
    }

    public function render(): self
    {
        $this->AddPage();
        $this->summaryBoxes([
            ['label' => 'Proyecto', 'value' => $this->proyecto->nombre],
            ['label' => 'Programa', 'value' => $this->proyecto->programa ?: '—', 'width' => 80.0],
        ]);
        $this->cifras();
        $this->diagnostico();
        $this->recursos();
        $this->modificaciones();
        $this->solicitudes();
        $this->ejecucion();
        $this->planeacion();

        return $this;
    }

    private function cifras(): void
    {
        $total = $this->proyecto->totales();
        $caja = fn (string $rotulo, float $valor): array => ['label' => $rotulo, 'value' => $this->dinero($valor), 'align' => 'R', 'emphasis' => true];

        $this->sectionTitle('DE LO PROYECTADO A LO PAGADO');
        $this->summaryBoxes([
            $caja('Banco de proyectos', $total['proyectado']),
            $caja('Presupuesto inicial', $total['inicial']),
            $caja('Modificaciones', round($total['definitivo'] - $total['inicial'], 2)),
            $caja('Presupuesto definitivo', $total['definitivo']),
            $caja('Diferencia', $total['diferencia']),
            $caja('Disponible para solicitar', $total['disponible']),
        ]);
        $this->summaryBoxes([
            $caja('Por certificar', $total['solicitado']),
            $caja('Certificado', $total['certificado']),
            $caja('CDP', $total['cdp']),
            $caja('RP', $total['rp']),
            $caja('Obligado', $total['cxp']),
            $caja('Pagado', $total['egreso']),
        ]);
        if ($total['descuadre'] > abs($total['diferencia'])) {
            $this->nota('La diferencia total es '.$this->dinero($total['diferencia']).', pero sumando recurso por recurso hay '.$this->dinero($total['descuadre']).' sin cuadrar: lo que sobra en unos tapa lo que falta en otros.');
        }
    }

    private function diagnostico(): void
    {
        $this->seccion('Qué hay que revisar', count($this->hallazgos), 'Todo cuadra: el banco y Presupuesto tienen lo mismo en cada recurso, y no hay nada pendiente.', [
            ['label' => 'Tipo', 'width' => 17.0, 'align' => 'C'],
            ['label' => 'Qué pasa', 'width' => 62.0, 'align' => 'L'],
            ['label' => 'Valor', 'width' => 26.0, 'align' => 'R'],
            ['label' => 'Por qué', 'width' => 80.0, 'align' => 'L'],
            ['label' => 'Cómo se arregla', 'align' => 'L'],
        ], array_map(fn (Hallazgo $hallazgo): array => [
            $hallazgo->nombreNivel(),
            implode("\n", array_filter([$hallazgo->titulo, $hallazgo->rubro])),
            $hallazgo->valor != 0.0 ? $this->dinero($hallazgo->valor) : '—',
            $hallazgo->porque,
            $hallazgo->solucion,
        ], $this->hallazgos));
    }

    private function recursos(): void
    {
        $totales = $this->proyecto->totales();
        $this->seccion('Recursos', count($this->proyecto->rubros), 'No tiene recursos en esta vigencia.', [
            ['label' => 'Indicador, fuente y medio de pago', 'align' => 'L'],
            ...array_map(static fn (string $titulo): array => ['label' => $titulo, 'width' => self::ANCHO_VALOR, 'align' => 'R'], array_keys(self::VALORES)),
        ], array_map(function (RubroProyecto $rubro): array {
            $valores = $rubro->toArray();

            return [
                trim("{$rubro->indicador} - {$rubro->nombreIndicador}", ' -')."\n".trim("{$rubro->fuente} - {$rubro->nombreFuente}", ' -')." ({$rubro->medioPago})",
                ...array_map(fn (string $campo): string => $valores[$campo] === null ? 'No está' : self::numero((float) $valores[$campo]), array_values(self::VALORES)),
            ];
        }, $this->proyecto->rubros), ['label' => 'Total', 'values' => array_map(static fn (string $campo): string => self::numero($totales[$campo]), array_values(self::VALORES))]);
    }

    private function modificaciones(): void
    {
        $filas = [];
        foreach (['En Planeación' => true, 'En Presupuesto' => false] as $titulo => $planeacion) {
            $suyas = array_filter($this->proyecto->modificaciones, static fn (ModificacionRubro $fila): bool => $fila->planeacion === $planeacion);
            if ($suyas !== []) {
                $filas[] = ['cells' => [$titulo.' ('.count($suyas).')'], 'kind' => 'group'];
            }
            foreach ($suyas as $fila) {
                $filas[] = [self::fecha($fila->fecha), $fila->consecutivo, $fila->descripcion, $fila->nombre(), $fila->indicador, "{$fila->fuente} ({$fila->medioPago})", $this->dinero($fila->movimiento()), $fila->nombreEstado()];
            }
        }
        $this->seccion('Modificaciones', count($this->proyecto->modificaciones), 'No tiene modificaciones.', [
            ['label' => 'Fecha', 'width' => 18.0, 'align' => 'C'],
            ['label' => 'Acto', 'width' => 16.0, 'align' => 'C'],
            ['label' => 'Descripción', 'align' => 'L'],
            ['label' => 'Movimiento', 'width' => 24.0, 'align' => 'C'],
            ['label' => 'Indicador', 'width' => 22.0, 'align' => 'C'],
            ['label' => 'Fuente', 'width' => 32.0, 'align' => 'C'],
            ['label' => 'Valor', 'width' => 28.0, 'align' => 'R'],
            ['label' => 'Estado', 'width' => 22.0, 'align' => 'C'],
        ], $filas);
    }

    private function solicitudes(): void
    {
        $this->seccion('Solicitudes y certificados', count($this->proyecto->solicitudes), 'No tiene solicitudes en esta vigencia.', [
            ['label' => 'Solicitud', 'width' => 16.0, 'align' => 'C'],
            ['label' => 'Fecha', 'width' => 18.0, 'align' => 'C'],
            ['label' => 'Vence', 'width' => 18.0, 'align' => 'C'],
            ['label' => 'Objeto', 'align' => 'L'],
            ['label' => 'Área', 'width' => 45.0, 'align' => 'L'],
            ['label' => 'Valor de este proyecto', 'width' => 28.0, 'align' => 'R'],
            ['label' => 'Estado', 'width' => 20.0, 'align' => 'C'],
            ['label' => 'Certificado', 'width' => 28.0, 'align' => 'C'],
        ], array_map(fn (SolicitudDelProyecto $fila): array => [
            (string) $fila->numero, self::fecha($fila->fecha), self::fecha($fila->vencimiento), $fila->objeto, $fila->area, $this->dinero($fila->valor()), $fila->estado->nombre(),
            implode("\n", array_filter([
                $fila->certificado > 0 ? $fila->certificado.' del '.self::fecha($fila->fechaCertificado) : '',
                $fila->anulados === [] ? '' : 'Anulado: '.implode(', ', $fila->anulados),
            ])) ?: '—',
        ], $this->proyecto->solicitudes));
    }

    private function ejecucion(): void
    {
        $clases = [];
        foreach ($this->documentos as $documento) {
            $clases[$documento->clase][] = $documento;
        }
        $filas = [];
        foreach ($clases as $clase => $suyos) {
            $valor = array_sum(array_map(static fn (DocumentoEjecucion $documento): float => $documento->valor, $suyos));
            $filas[] = ['cells' => [$clase.' ('.count($suyos).') · '.$this->dinero($valor)], 'kind' => 'group'];
            foreach ($suyos as $documento) {
                $filas[] = [
                    $documento->numero, $documento->fecha, $documento->objeto, implode(', ', $documento->fuentes),
                    $clase === DocumentoEjecucion::CDP ? '' : self::algunos($documento->cdps),
                    $clase === DocumentoEjecucion::RP ? '' : self::algunos($documento->rps),
                    $this->dinero($documento->valor), $documento->reversado != 0.0 ? $this->dinero($documento->reversado) : '—',
                ];
            }
        }
        $this->seccion('Documentos de ejecución', count($this->documentos), 'No tiene documentos de ejecución.', [
            ['label' => 'Número', 'width' => 16.0, 'align' => 'C'],
            ['label' => 'Fecha', 'width' => 18.0, 'align' => 'C'],
            ['label' => 'Objeto', 'align' => 'L'],
            ['label' => 'Fuentes', 'width' => 34.0, 'align' => 'L'],
            ['label' => 'CDP', 'width' => 20.0, 'align' => 'C'],
            ['label' => 'RP', 'width' => 20.0, 'align' => 'C'],
            ['label' => 'Valor de este proyecto', 'width' => 28.0, 'align' => 'R'],
            ['label' => 'Reversado', 'width' => 26.0, 'align' => 'R'],
        ], $filas);
    }

    private function planeacion(): void
    {
        if ($this->ficha === null) {
            $this->sectionTitle('BANCO DE PROYECTOS', 6.0);
            $this->nota('El proyecto no está en el banco de proyectos.');

            return;
        }
        $ficha = $this->ficha;
        $this->sectionTitle('BANCO DE PROYECTOS');
        $ancho = $this->contentWidth() / 3 - 28.0;
        foreach (array_chunk([
            'Plan de desarrollo' => $ficha['plan'],
            'Sector' => $ficha['sector'],
            'Dependencia' => $ficha['dependencia'],
            'Estado del proyecto' => $ficha['estado_proyecto'],
            'Registrado' => self::fecha($ficha['fecha_registro']),
            'Actualizado' => self::fecha($ficha['fecha_actualizacion']),
            'Registro' => $this->proyecto->activo ? 'Activo' : 'Anulado',
            'Inscrito' => $this->proyecto->inscrito ? 'Sí' : 'No',
            'Inscripciones' => implode("\n", array_map(
                fn (array $fila): string => "{$fila['numero']} del ".self::fecha($fila['fecha'])." por {$this->dinero($fila['valor'])}".($fila['vigente'] ? '' : ' (anulada)'),
                $ficha['inscripciones'],
            )),
        ], 3, true) as $campos) {
            $this->fieldRow(array_map(
                static fn (string $rotulo, string $valor): array => ['label' => $rotulo, 'value' => $valor ?: '—', 'labelWidth' => 28.0, 'valueWidth' => $ancho],
                array_keys($campos),
                $campos,
            ));
        }
        $this->Ln(2.5);

        $this->seccion('Metas del plan', count($ficha['metas']), 'No tiene recursos en el banco para esta vigencia.', [
            ['label' => 'Meta', 'align' => 'L'],
            ['label' => 'Indicador', 'width' => 90.0, 'align' => 'L'],
            ['label' => 'Programado en '.$this->proyecto->vigencia, 'width' => 34.0, 'align' => 'C'],
            ['label' => 'Valor en el banco', 'width' => 30.0, 'align' => 'R'],
        ], array_map(fn (array $meta): array => [
            trim("{$meta['codigo']} - {$meta['nombre']}", ' -'), trim("{$meta['indicador']} - {$meta['nombre_indicador']}", ' -'),
            $meta['programada'] === null ? 'No está en el plan' : trim("{$meta['programada']} {$meta['unidad']}"), $this->dinero($meta['valor']),
        ], $ficha['metas']));

        $this->seccion('Actividades', count($ficha['actividades']), 'No tiene actividades.', [
            ['label' => 'Indicador', 'width' => 26.0, 'align' => 'C'],
            ['label' => 'Actividad', 'align' => 'L'],
        ], array_map(static fn (array $actividad): array => [$actividad['indicador'], $actividad['descripcion']], $ficha['actividades']));
    }

    /**
     * Un título con cuántos hay y su tabla, o el texto si no hay. La columna
     * sin ancho toma lo que dejan las demás.
     *
     * @param  list<array{label: string, width?: float, align: string}>  $columnas
     * @param  list<list<string>|array{cells: list<string>, kind: string}>  $filas
     * @param  array{label: string, values: list<string>}|null  $totales
     */
    private function seccion(string $titulo, int $cantidad, string $vacio, array $columnas, array $filas, ?array $totales = null): void
    {
        $this->sectionTitle(mb_strtoupper($titulo)." ({$cantidad})", $filas === [] ? 6.0 : 22.0);
        if ($filas === []) {
            $this->nota($vacio);

            return;
        }
        $resto = $this->contentWidth() - array_sum(array_column($columnas, 'width'));
        $this->table(array_map(static fn (array $columna): array => $columna + ['width' => $resto], $columnas), $filas, $totales, self::LETRA);
    }

    private function nota(string $texto): void
    {
        $this->SetTextColor(...Palette::MUTED);
        $this->SetFont('helvetica', 'I', 7.5);
        $this->MultiCell(0, 5, $texto, 0, 'L');
        $this->Ln(2.5);
    }

    /**
     * Un CDP grande tiene decenas de RP.
     *
     * @param  list<string>  $numeros
     */
    private static function algunos(array $numeros): string
    {
        return implode(', ', array_slice($numeros, 0, 4)).(count($numeros) > 4 ? ' y '.(count($numeros) - 4).' más' : '');
    }

    private function dinero(float $valor): string
    {
        return ($valor < 0 ? '-' : '').$this->money(abs($valor));
    }

    private static function numero(float $valor): string
    {
        return number_format($valor, 2, '.', ',');
    }

    private static function fecha(string $fecha): string
    {
        $dia = substr($fecha, 0, 10);

        return $dia === '' || $dia === '0000-00-00' ? '—' : implode('/', array_reverse(explode('-', $dia)));
    }

    protected function documentTitle(): string
    {
        return 'Radiografía de proyecto';
    }

    protected function headerFields(): array
    {
        return ['BPIN' => $this->proyecto->bpin, 'Vigencia' => $this->proyecto->vigencia, 'Estado' => $this->estado->nombre()];
    }

    protected function footerPeople(): array
    {
        return array_values(array_filter([...parent::footerPeople(), $this->printedAt !== '' ? 'Fecha: '.$this->printedAt : '']));
    }
}
