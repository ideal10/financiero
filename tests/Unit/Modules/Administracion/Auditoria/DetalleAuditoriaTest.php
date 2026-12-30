<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Auditoria;

use App\Audit\AuditDetail;
use Modules\Administracion\Auditoria\DetalleAuditoria;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DetalleAuditoriaTest extends TestCase
{
    public function test_it_reads_what_the_audit_log_writes(): void
    {
        $detail = AuditDetail::changes(['Número' => '245'], ['Valor' => '100.00'], ['Valor' => '250.00'], ['Rubro'], [['2.1']], [['2.2']]);

        $this->assertSame([
            'cabecera' => [['Número', '245'], ['Valor', '100.00 → 250.00']],
            'columnas' => ['Cambio', 'Rubro'],
            'contenido' => [['Eliminada', '2.1'], ['Agregada', '2.2']],
        ], DetalleAuditoria::fromJson($detail->toJson())->toArray());
    }

    #[DataProvider('withoutDetail')]
    public function test_an_empty_or_damaged_detail_has_no_data(string $json): void
    {
        $this->assertSame(['cabecera' => [], 'columnas' => [], 'contenido' => []], DetalleAuditoria::fromJson($json)->toArray());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function withoutDetail(): iterable
    {
        yield 'nothing' => [''];
        yield 'an empty list, as some legacy screens save it' => ['[]'];
        yield 'cut JSON' => ['{"cabecera": ["Núm'];
        yield 'another shape' => ['{"cabecera": "x", "detalle": "y"}'];
    }
}
