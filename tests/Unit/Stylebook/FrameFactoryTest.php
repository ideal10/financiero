<?php

declare(strict_types=1);

namespace Tests\Unit\Stylebook;

use App\Stylebook\FrameFactory;
use Closure;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class FrameFactoryTest extends TestCase
{
    private const string URL = 'https://app.test/financiero';

    private const array ENTITY = ['razonsocial' => 'MUNICIPIO DE EJEMPLO', 'nit' => '900000000-0', 'sigla' => 'MUNEJ'];

    public function test_the_page_finds_its_module_by_the_code_it_gives(): void
    {
        $this->assertSame(['id' => 9, 'name' => 'Contabilidad'], $this->frame('cont-otra.php', moduleCode: 'cont')['module']);
        $this->assertSame(['id' => null, 'name' => ''], $this->frame('cont-otra.php')['module']);
    }

    public function test_the_page_is_looked_up_under_the_app_root(): void
    {
        $this->assertSame(['Procesos', 'Comprobantes'], $this->frame('cont-comprobantes.php?codpag=4', moduleCode: 'cont')['trail']);
        $this->assertSame(['Procesos', 'Comprobantes'], $this->frame('cont-otra.php', moduleCode: 'cont', declared: 'cont-comprobantes')['trail']);
    }

    public function test_the_title_of_the_page_goes_before_the_name_of_the_module(): void
    {
        $this->assertSame(['id' => 9, 'name' => 'Agenda'], $this->frame('cont-otra.php', moduleCode: 'cont', title: 'Agenda')['module']);
    }

    public function test_the_entity_is_the_row_it_is_given_and_is_empty_when_it_cannot_be_read(): void
    {
        $this->assertSame('Municipio de Ejemplo · NIT 900000000-0', $this->frame('x.php')['entity']['title']);

        $log = ini_set('error_log', '/dev/null');
        try {
            $entities = array_map(fn (Closure $read): array => $this->frame('x.php', entity: $read)['entity'], [
                'no row, as mysqli says it' => static fn (): ?array => null,
                'no row, as PDO says it' => static fn (): bool => false,
                'a row of nulls' => static fn (): array => ['razonsocial' => null, 'nit' => null, 'sigla' => null],
                'no database' => static fn (): array => throw new RuntimeException('down'),
            ]);
        } finally {
            ini_set('error_log', (string) $log);
        }

        foreach ($entities as $case => $entity) {
            $this->assertSame(['name' => '', 'detail' => '', 'logo' => 'escudo.jpg', 'title' => ''], $entity, $case);
        }
    }

    public function test_a_session_without_a_user_is_a_closed_one_whatever_else_it_keeps(): void
    {
        foreach ([[], ['codigo_dominio' => '01'], ['login' => false, 'usuario' => '']] as $session) {
            $this->assertNull((new FrameFactory(static fn (): array => self::ENTITY, self::URL))->make($session, '/financiero/x.php', self::URL.'/x.php', '')->toArray()['user']);
        }
        $this->assertSame('Persona', $this->frame('x.php')['user']['name']);
    }

    /**
     * @return array<string, mixed>
     */
    private function frame(string $page, string $moduleCode = '', string $declared = '', ?string $title = null, ?Closure $entity = null): array
    {
        $session = ['usuario' => 'PERSONA', 'navegacion' => [[
            'id' => '9', 'nombre' => 'Contabilidad', 'ruta_temp' => 'cont-principal',
            'niveles' => ['data' => [['r' => 1, 'nombre' => 'Procesos', 'opciones' => ['data' => [['r' => 1, 'nombre' => 'Comprobantes', 'ruta' => 'cont-comprobantes']]]]]],
        ]]];

        return (new FrameFactory($entity ?? static fn (): array => self::ENTITY, self::URL))
            ->make($session, '/financiero/'.strtok($page, '?'), self::URL.'/'.$page, 'escudo.jpg', $moduleCode, $declared, title: $title)
            ->toArray();
    }
}
