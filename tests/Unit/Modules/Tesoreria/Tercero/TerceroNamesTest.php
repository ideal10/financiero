<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\Tercero;

use Modules\Tesoreria\Tercero\TerceroNames;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Contratacion\RegistroContrato\RegistroContratoDatabase;

final class TerceroNamesTest extends TestCase
{
    use RegistroContratoDatabase;

    public function test_da_el_nombre_de_cada_documento_con_cualquier_collation(): void
    {
        $this->registroDatabase();
        $this->thirdParty('900123', 'PAPELERIA SAS');
        $this->thirdParty('1006', '', ['nombre1' => 'LUIS', 'nombre2' => ' ', 'apellido1' => 'GOMEZ']);
        $this->thirdParty('1007', 'GOMEZ SAS');
        $this->db->statement('ALTER TABLE terceros CONVERT TO CHARACTER SET utf8mb3 COLLATE utf8mb3_spanish2_ci');

        $names = TerceroNames::of($this->db, [1006, '1006', ' 900123 ', null, '777']);
        ksort($names);
        $this->assertSame([1006 => 'LUIS GOMEZ', 900123 => 'PAPELERIA SAS'], $names);
        $this->assertSame([1006 => 'LUIS GOMEZ'], TerceroNames::of($this->db, [1006, 900123], 'luis gomez'), 'Busca con un solo espacio y solo en los pedidos.');
        $this->assertSame([], TerceroNames::of($this->db, []));
    }
}
