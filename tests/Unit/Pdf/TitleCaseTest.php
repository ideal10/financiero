<?php

declare(strict_types=1);

namespace Tests\Unit\Pdf;

use App\Pdf\TitleCase;
use PHPUnit\Framework\TestCase;

final class TitleCaseTest extends TestCase
{
    public function test_each_word_starts_in_upper_case_and_connectors_stay_lower(): void
    {
        $this->assertSame(
            'Depósitos en Instituciones Financieras y Cuentas de Ahorro',
            TitleCase::convert('DEPÓSITOS EN INSTITUCIONES FINANCIERAS Y CUENTAS DE AHORRO'),
        );
    }

    public function test_a_connector_that_opens_the_text_is_capitalized(): void
    {
        $this->assertSame('De la Nación', TitleCase::convert('de la NACIÓN'));
    }

    public function test_spacing_inside_the_text_is_kept_and_the_ends_trimmed(): void
    {
        $this->assertSame('Caja  General', TitleCase::convert(' CAJA  GENERAL '));
        $this->assertSame('', TitleCase::convert(''));
    }
}
