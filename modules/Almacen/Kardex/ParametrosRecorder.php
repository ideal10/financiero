<?php

declare(strict_types=1);

namespace Modules\Almacen\Kardex;

use App\Audit\AuditAction;
use App\Audit\AuditDetail;

/**
 * Guarda los parámetros del kardex.
 */
final readonly class ParametrosRecorder
{
    private const string AUDIT_FUNCTION = 'Kardex de prueba - Parámetros';

    public function __construct(private Registro $registro)
    {
    }

    /**
     * @param  array<array-key, mixed>  $input
     *
     * @throws InvalidKardex
     */
    public function save(array $input): void
    {
        $nuevos = $this->read(new Input($input));
        $this->registro->db->transaction(function () use ($nuevos): void {
            $db = $this->registro->db;
            $db->table(Parametros::TABLE)->where('id', 1)->lockForUpdate()->first(['id']);
            $antes = $this->registro->parametros();
            $usado = $db->table(Catalogo::Bodegas->table())->where('activo', 1)->whereNotIn('metodo', array_column($nuevos->metodos, 'value'))->first();
            if ($usado !== null) {
                throw new InvalidKardex('No se puede quitar el método '.Metodo::from((string) $usado->metodo)->label().": lo usa la bodega {$usado->codigo} - {$usado->nombre}.");
            }
            if ($antes->separaFlujos !== $nuevos->separaFlujos && $db->table(Libro::MOVIMIENTOS)->exists()) {
                throw new InvalidKardex('No se puede cambiar si lo contable va por aparte: ya hay movimientos.');
            }
            $db->table(Parametros::TABLE)->where('id', 1)->update($nuevos->toRow());
            $this->registro->auditar(AuditAction::Edit, self::AUDIT_FUNCTION, 'Parámetros', AuditDetail::changes(['Registro' => 'Parámetros del kardex'], self::shown($antes), self::shown($nuevos)));
        });
    }

    private function read(Input $read): Parametros
    {
        $metodos = array_values(array_filter(array_map(Metodo::tryFrom(...), $read->words('metodos'))));
        $moneda = mb_strtoupper($read->required('moneda', 'la moneda', 3));
        $decimales = $read->number('decimales', 'los decimales de la moneda', 1, 0);
        $cerradoHasta = $read->date('cerrado_hasta');

        return new Parametros(
            $read->choice('entidad', Parametros::ENTIDADES, 'Escoja el tipo de entidad.'),
            $metodos !== [] ? $metodos : throw new InvalidKardex('Habilite al menos un método de valuación.'),
            preg_match('/^[A-Z]{3}$/', $moneda) === 1 ? $moneda : throw new InvalidKardex('La moneda va con su sigla de tres letras: COP.'),
            $decimales <= 2 ? $decimales : throw new InvalidKardex('La moneda admite hasta 2 decimales.'),
            $read->choice('impuesto', Parametros::IMPUESTOS, 'Diga si el impuesto hace parte del costo.'),
            $read->flag('separa_flujos'),
            $read->choice('stock_negativo', Parametros::AVISOS, 'Diga qué hacer si no alcanza la existencia.'),
            $read->choice('soporte_duplicado', Parametros::AVISOS, 'Diga qué hacer con un soporte repetido.'),
            $read->choice('entrada_usada', Parametros::ENTRADA_USADA, 'Diga qué hacer al revertir una entrada con salidas posteriores.'),
            $read->choice('metodos_distintos', Parametros::METODOS_DISTINTOS, 'Diga si un artículo puede tener dos métodos.'),
            $cerradoHasta <= $this->registro->hoy() ? $cerradoHasta : throw new InvalidKardex('El cierre no puede ser de una fecha futura.'),
        );
    }

    /**
     * @return array<string, string>
     */
    private static function shown(Parametros $parametros): array
    {
        return [
            'Tipo de entidad' => Parametros::ENTIDADES[$parametros->entidad],
            'Métodos habilitados' => implode(', ', array_map(static fn (Metodo $metodo): string => $metodo->label(), $parametros->metodos)),
            'Moneda' => $parametros->moneda,
            'Decimales' => (string) $parametros->decimales,
            'Impuesto en el costo' => Parametros::IMPUESTOS[$parametros->impuesto],
            'Contable y no contable por aparte' => $parametros->separaFlujos ? 'Sí' : 'No',
            'Salir sin existencia' => Parametros::AVISOS[$parametros->stockNegativo],
            'Soporte repetido' => Parametros::AVISOS[$parametros->soporteDuplicado],
            'Revertir una entrada con salidas posteriores' => Parametros::ENTRADA_USADA[$parametros->entradaUsada],
            'Un artículo con dos métodos' => Parametros::METODOS_DISTINTOS[$parametros->metodosDistintos],
            'Cerrado hasta' => $parametros->cerradoHasta === '' ? '' : Registro::dia($parametros->cerradoHasta),
        ];
    }
}
