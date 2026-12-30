<?php

declare(strict_types=1);

namespace Modules\Almacen\Inventario;

/**
 * Lo que hace un documento. Cada tipo tiene sus reglas y sus cuentas, así que
 * no se crean desde una pantalla.
 */
enum TipoMovimiento: string
{
    case SaldoInicial = 'saldo_inicial';
    case Compra = 'compra';
    case Donacion = 'donacion';
    case DevolucionDependencia = 'devolucion_dependencia';
    case Sobrante = 'sobrante';

    case Traslado = 'traslado';

    case Consumo = 'consumo';
    case EntregaActivos = 'entrega_activos';
    case DistribucionGratuita = 'distribucion_gratuita';
    case DevolucionProveedor = 'devolucion_proveedor';
    case Baja = 'baja';
    case Faltante = 'faltante';

    public function label(): string
    {
        return match ($this) {
            self::SaldoInicial => 'Saldo inicial',
            self::Compra => 'Entrada por compra',
            self::Donacion => 'Entrada por donación',
            self::DevolucionDependencia => 'Devolución de una dependencia',
            self::Sobrante => 'Sobrante de toma física',
            self::Traslado => 'Traslado entre bodegas',
            self::Consumo => 'Salida para consumo',
            self::EntregaActivos => 'Entrega a activos fijos',
            self::DistribucionGratuita => 'Distribución gratuita',
            self::DevolucionProveedor => 'Devolución al proveedor',
            self::Baja => 'Baja de inventario',
            self::Faltante => 'Faltante de toma física',
        };
    }

    public function lado(): Lado
    {
        return match ($this) {
            self::SaldoInicial, self::Compra, self::Donacion, self::DevolucionDependencia, self::Sobrante => Lado::Entrada,
            self::Traslado => Lado::Traslado,
            default => Lado::Salida,
        };
    }

    /**
     * Si trae algo a un costo que dice el documento.
     */
    public function isEntrada(): bool
    {
        return $this->lado() === Lado::Entrada;
    }

    /**
     * El saldo inicial sale de la migración; las diferencias, de la toma física.
     */
    public function isManual(): bool
    {
        return ! in_array($this, [self::SaldoInicial, self::Sobrante, self::Faltante], true);
    }

    public function pideTercero(): bool
    {
        return in_array($this, [self::Compra, self::Donacion, self::DevolucionProveedor], true);
    }

    public function pideDependencia(): bool
    {
        return in_array($this, [self::DevolucionDependencia, self::Consumo, self::EntregaActivos], true);
    }

    /**
     * Si debe decir el contrato, la factura o el acta en que se apoya.
     */
    public function pideSoporte(): bool
    {
        return in_array($this, [self::Compra, self::Donacion, self::DistribucionGratuita, self::DevolucionProveedor, self::Baja], true);
    }

    /**
     * El tipo de comprobante, de los que Almacén ya usaba. No lo hacen el saldo
     * inicial, que ya está en la contabilidad, ni el traslado, que no cambia de
     * cuenta.
     */
    public function comprobante(): ?int
    {
        return match ($this) {
            self::SaldoInicial, self::Traslado => null,
            self::Compra => 50,
            self::Donacion => 51,
            self::DevolucionDependencia, self::Sobrante => 53,
            self::DevolucionProveedor => 61,
            self::EntregaActivos => 62,
            self::Baja => 63,
            self::Faltante => 64,
            self::Consumo, self::DistribucionGratuita => 65,
        };
    }

    /**
     * Los tipos de concepto contable de Almacén (módulo 5) de los que sale la
     * contrapartida; vacío, cualquier cuenta auxiliar.
     *
     * @return list<string>
     */
    public function conceptos(): array
    {
        return match ($this) {
            self::Donacion => ['ED'],
            self::Sobrante => ['EA'],
            self::Consumo, self::DevolucionDependencia => ['AG', 'AI'],
            self::EntregaActivos => ['AP', 'AT'],
            default => [],
        };
    }
}
