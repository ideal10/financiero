<?php

declare(strict_types=1);

namespace Tests\Unit\Budget;

use App\Budget\Signatory;
use PHPUnit\Framework\TestCase;

final class SignatoryTest extends TestCase
{
    public function test_it_maps_a_signed_document_row_in_capitals(): void
    {
        $this->assertEquals(
            new Signatory('JOSÉ RICARDO MORALES', 'ALMACENISTA MUNICIPAL'),
            Signatory::fromSignedDocumentRow(['nombre' => ' José Ricardo Morales ', 'cargo' => 'Almacenista municipal']),
        );
    }

    public function test_missing_columns_read_as_blank(): void
    {
        $this->assertEquals(new Signatory('', ''), Signatory::fromSignedDocumentRow(['nombre' => null]));
    }
}
