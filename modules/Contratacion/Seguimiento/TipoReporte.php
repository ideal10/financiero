<?php

declare(strict_types=1);

namespace Modules\Contratacion\Seguimiento;

/** Los reportes del seguimiento de contratos. */
enum TipoReporte: string
{
    case Contratos = 'contratos';
    case Vencimientos = 'vencimientos';
    case Liquidar = 'liquidar';
    case Supervisores = 'supervisores';
    case Contratistas = 'contratistas';
    case Plan = 'plan';
    case Novedades = 'novedades';
    case Polizas = 'polizas';

    public function nombre(): string
    {
        return match ($this) {
            self::Contratos => 'Contratos',
            self::Vencimientos => 'Contratos vigentes y su vencimiento',
            self::Liquidar => 'Contratos por liquidar',
            self::Supervisores => 'Contratos por supervisor',
            self::Contratistas => 'Contratos por contratista',
            self::Plan => 'Contratos y plan de desarrollo',
            self::Novedades => 'Novedades de los contratos',
            self::Polizas => 'Pólizas de los contratos',
        };
    }

    public function descripcion(): string
    {
        return match ($this) {
            self::Contratos => 'Todos, con su situación, sus alertas y sus cifras.',
            self::Vencimientos => 'Los que no han terminado, del que vence primero al último.',
            self::Liquidar => 'Los terminados sin liquidación, con el plazo que corre para cada uno.',
            self::Supervisores => 'Cuántos tiene cada supervisor, en qué van y cuáles no tienen informe.',
            self::Contratistas => 'Cuántos tiene cada contratista y por cuánto.',
            self::Plan => 'A qué proyecto, indicador y meta va cada contrato.',
            self::Novedades => 'Lo registrado en el seguimiento, por fecha de la novedad.',
            self::Polizas => 'Las vigentes y las vencidas, de la que vence primero a la última.',
        };
    }

    /**
     * @return list<array{value: string, label: string, note: string}>
     */
    public static function opciones(): array
    {
        return array_map(static fn (self $tipo): array => ['value' => $tipo->value, 'label' => $tipo->nombre(), 'note' => $tipo->descripcion()], self::cases());
    }
}
