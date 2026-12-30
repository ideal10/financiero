<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Almacen\Adquisiciones;

use Modules\Almacen\Adquisiciones\CarguePaaValidator;
use Modules\Almacen\Adquisiciones\DatosPaa;
use Modules\Almacen\Adquisiciones\InvalidPaa;
use Modules\Almacen\Adquisiciones\PaaSearch;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DatosPaaTest extends TestCase
{
    public function test_a_position_with_hyphens_is_kept_whole(): void
    {
        $this->assertSame(['name' => 'ANA', 'position' => 'JEFE-HACIENDA'], DatosPaa::splitResponsible('ANA - JEFE-HACIENDA'));
        $this->assertSame(['name' => 'ANA', 'position' => ''], DatosPaa::splitResponsible('ANA'));
        $this->assertSame('ANA-JEFE-HACIENDA', DatosPaa::joinResponsible('ANA', 'JEFE-HACIENDA'));
        $this->assertSame('ANA', DatosPaa::joinResponsible('ANA', ''));
    }

    #[DataProvider('contactCells')]
    public function test_it_tells_the_name_from_the_position_in_a_sheet(string $cell, string $name, string $position): void
    {
        $this->assertSame(['name' => $name, 'position' => $position], DatosPaa::splitResponsible(DatosPaa::readResponsible($cell)));
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function contactCells(): iterable
    {
        yield 'slash' => ['Ana Ruiz /  Hacienda', 'Ana Ruiz', 'Hacienda'];
        yield 'hyphen after spaces' => ['Ana Ruiz     - Jefe de Hacienda', 'Ana Ruiz', 'Jefe de Hacienda'];
        yield 'run of spaces, with an email' => ['Ana Ruiz              Gestora Social social@san-juan.gov.co', 'Ana Ruiz', 'Gestora Social'];
        yield 'line break' => ["Ana Ruiz\nGestora Social", 'Ana Ruiz', 'Gestora Social'];
        yield 'one space' => ['ANA RUIZ SECRETARIA FINANCIERA ', 'ANA RUIZ', 'SECRETARIA FINANCIERA'];
        yield 'accents' => ['Ana Ruiz Técnica de Planeación', 'Ana Ruiz', 'Técnica de Planeación'];
        yield 'only an email' => ['Ana Ruiz ana@san-juan.gov.co', 'Ana Ruiz', ''];
        yield 'only a position' => ['Secretaria Financiera', 'Secretaria Financiera', ''];
        yield 'only a name' => ['Ana  Ruiz', 'Ana Ruiz', ''];
        yield 'phones' => ['ANA RUIZ SECRETARIA SOCIAL 6771224512 3145148684', 'ANA RUIZ', 'SECRETARIA SOCIAL'];
        yield 'labels' => ["Ana Ruiz - Jefe de Hacienda - Tel: +57 (314) 514-8684 ext. 12\nCorreo: ana@san-juan.gov.co", 'Ana Ruiz', 'Jefe de Hacienda'];
        yield 'contact data in between' => ['Ana Ruiz / 677 122 4512 / Gestora Social', 'Ana Ruiz', 'Gestora Social'];
        yield 'name and phone' => ['Ana Ruiz/3145148684', 'Ana Ruiz', ''];
        yield 'a short number is not a phone' => ['Ana Ruiz / Profesional 219-03', 'Ana Ruiz', 'Profesional 219-03'];
        yield 'only contact data' => ['ana@san-juan.gov.co 3145148684', '', ''];
        yield 'empty' => ['', '', ''];
    }

    /**
     * @param  array<string, mixed>  $changes
     */
    #[DataProvider('wrongEntries')]
    public function test_it_says_the_first_thing_to_correct(array $changes, string $message): void
    {
        $this->expectException(InvalidPaa::class);
        $this->expectExceptionMessage($message);

        DatosPaa::fromInput([
            'registered_on' => '2026-01-08', 'start_date' => '2026-02-15', 'codes' => '80111701', 'description' => 'Aseo', 'months' => '3', 'days' => '0', 'method' => '12', 'source' => '1',
            'total' => '10', 'current_year' => '5', 'future_years' => 'No', 'future_status' => 'NA', 'responsible_name' => 'Ana', ...$changes,
        ])->assertValid(new CarguePaaValidator(['12'], ['1'], ['80111701' => true], []));
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function wrongEntries(): iterable
    {
        yield 'registration date' => [['registered_on' => '2026-02-31'], 'La fecha de creación no es válida.'];
        yield 'start date' => [['start_date' => ''], 'La fecha estimada de inicio no es válida.'];
        yield 'duration' => [['months' => '-3'], 'Falta la duración.'];
        yield 'year value' => [['current_year' => '11'], 'no puede ser mayor que el valor total'];
        yield 'responsible' => [['responsible_name' => ' '], 'El responsable no puede estar en blanco.'];
    }

    public function test_the_search_reads_its_filters(): void
    {
        $search = PaaSearch::fromInput(['vigencia' => '2026', 'estado' => 'x', 'texto' => ' aseo ', 'pagina' => '-1', 'por_pagina' => '0']);

        $this->assertSame(['2026', 'S', 'aseo', 1, null], [$search->fiscalYear, $search->status, $search->text, $search->page, $search->perPage]);
        $this->assertTrue(PaaSearch::fromInput(['estado' => 'N'])->isAnnulled());
        $this->assertSame([25, null, 50], [PaaSearch::fromInput([])->perPage, PaaSearch::fromInput(['por_pagina' => ''])->perPage, PaaSearch::fromInput(['por_pagina' => '50'])->perPage]);
    }
}
