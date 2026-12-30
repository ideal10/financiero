<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Catalogo;

use Illuminate\Database\Connection;
use RuntimeException;

/**
 * Los códigos de una tabla de parametrización de nómina (`ccpethumvariables`,
 * `humparafiscalesccpet`). Son texto con ceros a la izquierda; las rutas de las
 * pantallas usan su número: `/ver/1` es el 01.
 */
final readonly class CodigosNomina
{
    /** `humnomina_det.tipopago` solo guarda dos cifras. */
    private const int MAXIMO = 99;

    public function __construct(private Connection $db, private string $tabla)
    {
    }

    /** El código de ese número; vacío si no existe. */
    public function deNumero(int $numero): string
    {
        return $numero < 1 ? '' : (string) $this->db->table($this->tabla)->whereRaw('CAST(codigo AS UNSIGNED) = ?', [$numero])->value('codigo');
    }

    /**
     * El siguiente al mayor. Va dentro de la transacción que lo guarda.
     *
     * @param  list<int>  $ocupados  números que no se usan aunque estén libres en la tabla
     */
    public function siguiente(array $ocupados = []): string
    {
        $mayor = (int) $this->db->table($this->tabla)->lockForUpdate()->selectRaw('MAX(CAST(codigo AS UNSIGNED)) AS mayor')->value('mayor');
        $siguiente = $mayor + 1;
        while (in_array($siguiente, $ocupados, true)) {
            $siguiente++;
        }
        if ($siguiente > self::MAXIMO) {
            throw new RuntimeException("No quedan códigos de dos cifras en {$this->tabla}.");
        }

        return str_pad((string) $siguiente, 2, '0', STR_PAD_LEFT);
    }

    /**
     * Los números del anterior y el siguiente; 0 si no hay.
     *
     * @return array{anterior: int, siguiente: int}
     */
    public function vecinos(int $numero): array
    {
        $vecino = fn (string $funcion, string $signo): int => (int) $this->db->table($this->tabla)
            ->whereRaw("CAST(codigo AS UNSIGNED) {$signo} ?", [$numero])
            ->selectRaw("{$funcion}(CAST(codigo AS UNSIGNED)) AS numero")->value('numero');

        return ['anterior' => $vecino('MAX', '<'), 'siguiente' => $vecino('MIN', '>')];
    }
}
