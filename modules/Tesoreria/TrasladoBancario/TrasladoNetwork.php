<?php

declare(strict_types=1);

namespace Modules\Tesoreria\TrasladoBancario;

use App\Database;
use App\TenantNetwork;
use Closure;
use mysqli;
use RuntimeException;

/**
 * La red de la entidad (TenantNetwork) como la usan los traslados: cuál es la
 * propia, a cuáles se les puede trasladar y la conexión a la base de cada una.
 */
final class TrasladoNetwork
{
    /** @var list<array<string, mixed>>|null */
    private ?array $members = null;

    /** @var Closure(): list<array<string, mixed>> */
    private readonly Closure $load;

    /** @var Closure(string, string): mysqli */
    private readonly Closure $connect;

    /**
     * @param  (Closure(): list<array<string, mixed>>)|null  $load  los miembros, con la forma de TenantNetwork::members()
     * @param  (Closure(string, string): mysqli)|null  $connect  la conexión a una base con su usuario
     */
    public function __construct(?Closure $load = null, ?Closure $connect = null)
    {
        $this->load = $load ?? static fn (): array => TenantNetwork::members();
        $this->connect = $connect ?? static fn (string $database, string $user): mysqli => Database::mysqli($database, $user);
    }

    /**
     * El código de la entidad propia: el primer miembro interno; vacío si no hay.
     */
    public function localCode(): string
    {
        foreach ($this->members() as $member) {
            if ($member['tipo'] === 'IN') {
                return (string) $member['codigo'];
            }
        }

        return '';
    }

    /**
     * Las entidades a las que se puede trasladar.
     *
     * @return list<array{code: string, name: string}>
     */
    public function destinations(): array
    {
        return array_values(array_map(
            static fn (array $member): array => ['code' => (string) $member['codigo'], 'name' => (string) $member['nombre']],
            array_filter($this->members(), static fn (array $member): bool => $member['tipo'] === 'EX'),
        ));
    }

    /**
     * "18 - EMPRESA DE SERVICIOS"; solo el código si ya no está en la red.
     */
    public function label(string $code): string
    {
        foreach ($this->members() as $member) {
            if ((string) $member['codigo'] === $code) {
                return $code.' - '.$member['nombre'];
            }
        }

        return $code;
    }

    /**
     * @throws InvalidTraslado si no es un destino de la red o su base no responde
     */
    public function connect(string $code): mysqli
    {
        foreach ($this->members() as $member) {
            if ($member['tipo'] === 'EX' && (string) $member['codigo'] === $code) {
                try {
                    return ($this->connect)((string) $member['base'], (string) $member['usuario']);
                } catch (RuntimeException) {
                    throw new InvalidTraslado("No fue posible conectarse con la entidad {$this->label($code)}.");
                }
            }
        }

        throw new InvalidTraslado('Elija la entidad a la que se traslada.');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function members(): array
    {
        return $this->members ??= ($this->load)();
    }
}
