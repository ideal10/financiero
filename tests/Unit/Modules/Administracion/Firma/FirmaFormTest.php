<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Administracion\Firma;

use Modules\Administracion\Firma\FirmaForm;
use Modules\Administracion\InvalidFormulario;
use PHPUnit\Framework\TestCase;

final class FirmaFormTest extends TestCase
{
    private const array INPUT = ['nombre' => ' ESTADO DE SITUACIÓN ', 'modulo' => '0', 'fecha' => '2026-01-10', 'estado' => '2', 'firmantes' => '[]'];

    public function test_it_reads_the_document_and_its_signers(): void
    {
        $signer = ['clave' => 1, 'usuario' => 2, 'nombre' => 'Ana', 'cargo' => ' Alcaldesa  (E) ', 'desde' => '2026-01-01', 'hasta' => '2026-12-31', 'orden' => ''];
        $form = FirmaForm::fromInput([...self::INPUT, 'firmantes' => json_encode([$signer, $signer])]);

        $this->assertSame(['nombre' => 'Estado de situación', 'modulo_id' => 0, 'estado' => 2, 'fecha' => '2026-01-10'], $form->toRow());
        $this->assertCount(2, $form->signers, 'El mismo usuario puede estar varias veces.');
        $this->assertSame(['usuario' => 2, 'cargo' => 'Alcaldesa (E)', 'fecha_inicial' => '2026-01-01', 'fecha_final' => '2026-12-31', 'orden' => 0], $form->signers[0]->toRow());
    }

    public function test_it_says_what_is_missing_in_each_field(): void
    {
        $this->assertSame(['nombre', 'modulo', 'fecha', 'estado', 'firmantes'], array_keys(self::errors([])));
        $this->assertSame(['firmantes' => 'Firmante 1: escriba desde y hasta cuándo firma.'], self::errors([...self::INPUT, 'firmantes' => '[{"usuario":2,"desde":"2026-01-01"}]']));
        $this->assertSame(['nombre' => 'El nombre admite hasta 200 caracteres.'], self::errors([...self::INPUT, 'nombre' => str_repeat('a', 201)]));
    }

    /**
     * @param  array<string, string>  $input
     * @return array<string, string>
     */
    private static function errors(array $input): array
    {
        try {
            FirmaForm::fromInput($input);
        } catch (InvalidFormulario $e) {
            return $e->errors;
        }

        return [];
    }
}
