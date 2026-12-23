<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Planeacion\Documentos;

use Modules\Planeacion\Documentos\CodigoCcpet;
use PHPUnit\Framework\TestCase;

final class CodigoCcpetTest extends TestCase
{
    public function test_separa_los_niveles_que_tenga(): void
    {
        $this->assertSame('', CodigoCcpet::conPuntos(''));
        $this->assertSame('41.04', CodigoCcpet::conPuntos('4104'));
        $this->assertSame('41.04.008', CodigoCcpet::conPuntos('4104008'));
        $this->assertSame('41.04.008.00', CodigoCcpet::conPuntos('410400800'));
    }
}
