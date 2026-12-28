<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Exogena;

use Modules\Contabilidad\Exogena\Catalogo\Catalogo;
use Modules\Contabilidad\Exogena\Catalogo\CatalogoForm;
use Modules\Contabilidad\Exogena\Catalogo\CatalogoRecorder;
use Modules\Contabilidad\Exogena\InvalidExogena;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class CatalogoTest extends TestCase
{
    use ExogenaTables;

    /**
     * @return array<string, array{Catalogo, array<string, string>, string}>
     */
    public static function invalidForms(): array
    {
        return [
            'format without code' => [Catalogo::Formatos, ['nombre' => 'X'], 'Escriba el código del formato.'],
            'concept without format' => [Catalogo::Conceptos, ['codigo' => '1', 'nombre' => 'X'], 'Escoja el formato.'],
            'concept without code' => [Catalogo::Conceptos, ['formato' => '1001', 'nombre' => 'X'], 'Escriba el código del concepto.'],
            'long code' => [Catalogo::Formatos, ['formato' => str_repeat('1', 21), 'nombre' => 'X'], 'El código admite hasta 20 caracteres.'],
            'without name' => [Catalogo::Columnas, ['nombre' => ' '], 'Escriba el nombre.'],
        ];
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('invalidForms')]
    public function test_the_form_says_what_is_wrong(Catalogo $catalog, array $input, string $message): void
    {
        $this->expectException(InvalidExogena::class);
        $this->expectExceptionMessage($message);

        CatalogoForm::fromInput($catalog, $input);
    }

    public function test_only_column_names_are_capitalized_as_the_legacy_screen_did(): void
    {
        $this->assertSame('Pago A Terceros', CatalogoForm::fromInput(Catalogo::Columnas, ['nombre' => ' pago a terceros '])->name);
        $this->assertSame('pago a terceros', CatalogoForm::fromInput(Catalogo::Formatos, ['formato' => '1', 'nombre' => 'pago a terceros'])->name);
    }

    public function test_creates_each_kind_and_audits_it(): void
    {
        $con = $this->exogenaDatabase();
        $recorder = $this->recorder();

        $format = $recorder->create(Catalogo::Formatos, self::form(Catalogo::Formatos, ['formato' => '1007', 'nombre' => 'Ingresos']), '2026', $this->audit());
        $concept = $recorder->create(Catalogo::Conceptos, self::form(Catalogo::Conceptos, ['formato' => '1007', 'codigo' => '4001', 'nombre' => 'Ordinarios']), '2026', $this->audit());
        $column = $recorder->create(Catalogo::Columnas, self::form(Catalogo::Columnas, ['nombre' => 'devoluciones']), '2026', $this->audit());

        $this->assertSame([['1007', 'Ingresos', 'S']], $this->rows($con, "SELECT formato, nombre, estado FROM contexogenaformatos WHERE id = {$format}"));
        $this->assertSame([['1007', '4001', '2026', 'Ordinarios', 'S']], $this->rows($con, "SELECT formato, codigo, vigencia, nombre, estado FROM contexogenaconceptos WHERE id = {$concept}"));
        $this->assertSame([['2', 'Devoluciones', 'S']], $this->rows($con, "SELECT tipo, nombre, estado FROM contexogenacolumnas WHERE id = {$column}"));
        $this->assertSame([
            ['crear', 'Formatos de exógena', '1007', '{"cabecera":["Formato|1007","Nombre|Ingresos","Estado|Activo"],"detalle":{"columnas":[],"contenido":[]}}'],
            ['crear', 'Conceptos de exógena', '1007-4001', '{"cabecera":["Formato|1007","Concepto|4001","Nombre|Ordinarios","Estado|Activo"],"detalle":{"columnas":[],"contenido":[]}}'],
            ['crear', 'Columnas calculadas de exógena', (string) $column, '{"cabecera":["Nombre|Devoluciones","Estado|Activo"],"detalle":{"columnas":[],"contenido":[]}}'],
        ], $this->rows($con, 'SELECT accion, nombre_funcion, consecutivo, detalle FROM auditoria'));
    }

    /**
     * @return array<string, array{Catalogo, array<string, string>, string}>
     */
    public static function repeated(): array
    {
        return [
            'format, active or not' => [Catalogo::Formatos, ['formato' => '1005', 'nombre' => 'X'], 'El formato ya existe, pruebe con otro.'],
            'concept of the same format' => [Catalogo::Conceptos, ['formato' => '1001', 'codigo' => '5002', 'nombre' => 'X'], 'El concepto ya existe, pruebe con otro.'],
            'name of a fixed column' => [Catalogo::Columnas, ['nombre' => 'fija 1'], 'La columna ya existe, pruebe con otro.'],
            'concept of an inactive format' => [Catalogo::Conceptos, ['formato' => '1005', 'codigo' => '9', 'nombre' => 'X'], 'El formato 1005 no existe o está inactivo.'],
        ];
    }

    /**
     * @param  array<string, string>  $input
     */
    #[DataProvider('repeated')]
    public function test_does_not_create_a_repeated_one_or_without_format(Catalogo $catalog, array $input, string $message): void
    {
        $con = $this->exogenaDatabase();

        try {
            $this->recorder()->create($catalog, self::form($catalog, $input), '2026', $this->audit());
            $this->fail('It was created.');
        } catch (InvalidExogena $e) {
            $this->assertSame($message, $e->getMessage());
        }
        $this->assertSame([], $this->rows($con, 'SELECT * FROM auditoria'));
    }

    public function test_the_same_concept_code_fits_in_another_format(): void
    {
        $con = $this->exogenaDatabase();

        $this->recorder()->create(Catalogo::Conceptos, self::form(Catalogo::Conceptos, ['formato' => '1001', 'codigo' => '01', 'nombre' => 'X']), '2026', $this->audit());

        $this->assertSame([['1001'], ['1003'], ['1005']], $this->rows($con, "SELECT formato FROM contexogenaconceptos WHERE codigo = '01' ORDER BY formato"));
    }

    public function test_one_in_use_only_changes_its_name(): void
    {
        $con = $this->exogenaDatabase();
        $this->configuredConcept($con);
        $recorder = $this->recorder();

        $recorder->update(Catalogo::Conceptos, 1, self::form(Catalogo::Conceptos, ['formato' => '1001', 'codigo' => '5002', 'nombre' => 'Honorarios pagados']), $this->audit());
        $this->assertSame(['Registro|1001-5002', 'Nombre|Honorarios → Honorarios pagados'], $this->lastAuditDetail($con)['cabecera']);

        $this->expectExceptionMessage('El concepto ya está en uso: solo se puede cambiar su nombre.');
        $recorder->update(Catalogo::Conceptos, 1, self::form(Catalogo::Conceptos, ['formato' => '1001', 'codigo' => '5003', 'nombre' => 'Honorarios']), $this->audit());
    }

    public function test_one_not_in_use_changes_its_code(): void
    {
        $con = $this->exogenaDatabase();

        $this->recorder()->update(Catalogo::Conceptos, 2, self::form(Catalogo::Conceptos, ['formato' => '1003', 'codigo' => '02', 'nombre' => 'Servicios']), $this->audit());

        $this->assertSame([['1003', '02']], $this->rows($con, 'SELECT formato, codigo FROM contexogenaconceptos WHERE id = 2'));
        $this->assertSame(['Registro|1001-5004', 'Formato|1001 → 1003', 'Concepto|5004 → 02'], $this->lastAuditDetail($con)['cabecera']);
    }

    public function test_activating_twice_is_audited_once(): void
    {
        $con = $this->exogenaDatabase();

        $this->recorder()->setActive(Catalogo::Formatos, 1, false, $this->audit());
        $this->recorder()->setActive(Catalogo::Formatos, 1, false, $this->audit());

        $this->assertSame([['N']], $this->rows($con, 'SELECT estado FROM contexogenaformatos WHERE id = 1'));
        $this->assertSame([['editar', '{"cabecera":["Registro|1001","Nombre|Pagos","Estado|Activo → Inactivo"],"detalle":{"columnas":[],"contenido":[]}}']], $this->rows($con, 'SELECT accion, detalle FROM auditoria'));
    }

    public function test_the_fixed_columns_cannot_be_opened_or_changed(): void
    {
        $this->exogenaDatabase();

        $this->assertNull($this->catalogs()->find(Catalogo::Columnas, 1));
        $this->assertSame(['previous' => null, 'next' => 15], $this->catalogs()->neighbors(Catalogo::Columnas, 14));
        $this->expectExceptionMessage('La columna no existe.');
        $this->recorder()->setActive(Catalogo::Columnas, 1, false, $this->audit());
    }

    public function test_lists_in_the_legacy_order_and_says_which_are_in_use(): void
    {
        $con = $this->exogenaDatabase();
        $this->configuredConcept($con);
        $con->query("DELETE FROM contexogenaconceptos WHERE formato = '1003'");
        $list = fn (Catalogo $catalog): array => array_map(static fn (array $row): array => [$row['code'], $row['active'], $row['used']], $this->catalogs()->search($catalog));

        $this->assertSame([['1005', false, true], ['1003', true, false], ['1001', true, true]], $list(Catalogo::Formatos));
        $this->assertSame([['1001-5002', true, true], ['1001-5004', true, false], ['1005-01', true, false]], $list(Catalogo::Conceptos));
        $this->assertSame([['14', true, false], ['15', true, false], ['16', false, false]], $list(Catalogo::Columnas));
    }

    /**
     * @param  array<string, string>  $input
     */
    private static function form(Catalogo $catalog, array $input): CatalogoForm
    {
        return CatalogoForm::fromInput($catalog, $input);
    }

    private function recorder(): CatalogoRecorder
    {
        return new CatalogoRecorder($this->throwawayConnection(), $this->catalogs());
    }
}
