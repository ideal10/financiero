<?php

declare(strict_types=1);

namespace Modules\Planeacion\Documentos;

/**
 * La parte que se repite en la solicitud y en el certificado de proyecto: los
 * proyectos con sus indicadores, metas y fuentes, y las vigencias futuras.
 */
abstract class ComponentesPdf extends DocumentoPlaneacionPdf
{
    /**
     * @param  list<Componente>  $componentes
     * @param  bool  $conValor  muestra el valor de cada proyecto (solicitud)
     * @param  bool  $conCantidades  muestra lo programado y lo certificado de cada meta (certificado)
     */
    protected function componentes(array $componentes, bool $conValor, bool $conCantidades): void
    {
        foreach ($componentes as $indice => $componente) {
            $this->sectionTitle(count($componentes) > 1 ? 'Componente '.($indice + 1) : 'Componente');
            $this->dato('Código BPIN', $componente->bpin);
            $this->dato('Objeto', $componente->objeto);
            $this->dato('Sector', $componente->sector);
            $this->dato('Programa', $componente->programa);
            if ($conValor) {
                $this->dato('Valor solicitado', $this->money($componente->total), 'R');
            }
            $this->Ln(2.5);

            $this->sectionTitle('Características del componente');
            foreach ($componente->indicadores as $indicador) {
                $this->dato('Indicador', $indicador['codigo'].' - '.$indicador['nombre']);
                foreach ($indicador['actividades'] as $numero => $actividad) {
                    $this->dato('Actividad '.($numero + 1), $actividad);
                }
                foreach ($indicador['metas'] as $meta) {
                    $this->meta($meta, $conCantidades);
                }
            }
        }
    }

    protected function vigenciasFuturas(?VigenciasFuturas $futuras): void
    {
        if ($futuras === null) {
            return;
        }
        $this->sectionTitle('Vigencias futuras');
        $this->dato('Número de acuerdo', $futuras->acuerdo);
        $this->dato('Objeto', $futuras->objeto);
        $this->Ln(2);

        $ancho = ($this->contentWidth() - 18.0 - 32.0 - 34.0) / 2;
        $this->table(
            [
                ['label' => 'Vigencia', 'width' => 18.0, 'align' => 'C'],
                ['label' => 'Sector', 'width' => $ancho, 'align' => 'L'],
                ['label' => 'Fuente', 'width' => $ancho, 'align' => 'L'],
                ['label' => 'Proyecto', 'width' => 32.0, 'align' => 'L'],
                ['label' => 'Valor', 'width' => 34.0, 'align' => 'R'],
            ],
            array_map(fn (array $fila): array => [$fila['vigencia'], $fila['sector'], $fila['fuente'], $fila['proyecto'], $this->money($fila['valor'])], $futuras->filas),
            ['label' => 'Total vigencias futuras', 'values' => [$this->money($futuras->total)]],
        );
    }

    /**
     * @param  array{codigo: string, nombre: string, programada: string, certificada: string, fuentes: list<array{codigo: string, nombre: string, medioPago: string, valor: float}>}  $meta
     */
    private function meta(array $meta, bool $conCantidades): void
    {
        $this->dato('Meta', $meta['codigo'].' - '.$meta['nombre']);
        if ($conCantidades) {
            $ancho = $this->contentWidth() / 2 - 32.0;
            $this->fieldRow([
                ['label' => 'Cantidad programada', 'value' => $meta['programada'], 'labelWidth' => 32.0, 'valueWidth' => $ancho, 'align' => 'C'],
                ['label' => 'Cantidad certificada', 'value' => $meta['certificada'], 'labelWidth' => 32.0, 'valueWidth' => $ancho, 'align' => 'C'],
            ]);
        }
        $this->table(
            [
                ['label' => 'Fuente', 'width' => $this->contentWidth() - 60.0, 'align' => 'L'],
                ['label' => 'Medio pago', 'width' => 20.0, 'align' => 'C'],
                ['label' => 'Valor', 'width' => 40.0, 'align' => 'R'],
            ],
            array_map(fn (array $fuente): array => [$fuente['codigo'].' - '.$fuente['nombre'], $fuente['medioPago'], $this->money($fuente['valor'])], $meta['fuentes']),
            ['label' => 'Total solicitado', 'values' => [$this->money(array_sum(array_column($meta['fuentes'], 'valor')))]],
        );
    }
}
