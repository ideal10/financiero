<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Tesoreria\ImpuestoPredial\Contabilizacion;

use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\UsuarioAms;
use Modules\Tesoreria\ImpuestoPredial\Contabilizacion\InvalidPayloadException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Every AMS voucher request but electronic payments names the AMS user.
 */
final class UsuarioAmsTest extends TestCase
{
    public function test_the_document_is_read_trimmed(): void
    {
        $this->assertSame('1098765', UsuarioAms::document(['user_document' => ' 1098765 ']));
        $this->assertSame('1098765', UsuarioAms::document(['user_document' => 1098765]));
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function missingDocuments(): array
    {
        return [
            'absent' => [[]],
            'empty' => [['user_document' => '  ']],
            'null' => [['user_document' => null]],
            'a list' => [['user_document' => ['1098765']]],
        ];
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('missingDocuments')]
    public function test_a_request_without_a_user_is_refused(array $input): void
    {
        $this->expectExceptionObject(new InvalidPayloadException('Missing field: user_document'));

        UsuarioAms::document($input);
    }
}
