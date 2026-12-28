<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Contabilidad\Exogena;

use Modules\Contabilidad\Exogena\Formato\ColumnaFormato;
use Modules\Contabilidad\Exogena\Formato\ConfiguracionFormatoForm;
use Modules\Contabilidad\Exogena\Formato\ConfiguracionFormatoRecorder;
use Modules\Contabilidad\Exogena\InvalidExogena;
use PHPUnit\Framework\TestCase;

final class ConfiguracionFormatoTest extends TestCase
{
    use ExogenaTables;

    public function test_the_form_refuses_a_hidden_column_and_a_limit_with_decimals(): void
    {
        $messages = [];
        foreach ([
            ['formato' => ''],
            ['formato' => '1001', 'columnas' => '[{"id":14,"valor":"1.5"}]'],
            ['formato' => '1001', 'columnas' => '[{"id":14,"valor":-1}]'],
            ['formato' => '1001', 'columnas' => '[{"id":14,"valor":1}]', 'cuentas' => '[{"concepto":"5002","cuenta":"5111","columna":15}]'],
        ] as $input) {
            try {
                ConfiguracionFormatoForm::fromInput($input);
            } catch (InvalidExogena $e) {
                $messages[] = $e->getMessage();
            }
        }

        $this->assertSame([
            'Escoja el formato.',
            'El valor límite debe ser un número entero, sin decimales ni signo.',
            'El valor límite debe ser un número entero, sin decimales ni signo.',
            'La cuenta 5111 está en una columna que no es visible.',
        ], $messages);
    }

    public function test_creates_a_row_per_column_and_per_account(): void
    {
        $con = $this->exogenaDatabase();
        $this->configuredConcept($con);

        $this->recorder()->create(self::form([1 => 0, 3 => 0, 14 => 100], ['5111' => 14]), $this->audit());

        $this->assertSame(
            [['1', '0', '1', '1'], ['2', '0', '1', '0'], ['3', '0', '1', '1'], ['13', '0', '1', '0'], ['14', '100', '2', '1'], ['15', '0', '2', '0']],
            $this->rows($con, "SELECT columna, valor, tipo, visible FROM contexogenaparametros_cab WHERE formato = '1001' AND columna NOT BETWEEN 4 AND 12 ORDER BY id"),
        );
        $this->assertSame([['5002', '5111', '14', '4'], ['5002', '2436', '0', '2']], $this->rows($con, "SELECT concepto, cuenta, columna_id, tipo FROM contexogenaparametros_det WHERE formato = '1001' ORDER BY id"));
        $this->assertSame([
            'cabecera' => ['Formato|1001'],
            'detalle' => ['columnas' => ['Tipo', 'Detalle', 'Columna'], 'contenido' => ['Columna visible|Fija|Fija 1', 'Columna visible|Fija|Fija 3', 'Columna visible|Valor límite 100|Pagos', 'Cuenta|5002 · 5111|Pagos', 'Cuenta|5002 · 2436|Sin columna']],
        ], $this->lastAuditDetail($con));
    }

    public function test_does_not_create_what_cannot_be_reported(): void
    {
        $con = $this->exogenaDatabase();
        $this->configuredConcept($con);
        $messages = [];
        foreach ([
            self::form([14 => 1], []),
            self::form([1 => 0, 14 => 1], ['5111' => 1]),
            self::form([16 => 1], ['5111' => 16]),
            self::form([14 => 1], ['5111' => 14], '1005'),
        ] as $form) {
            try {
                $this->recorder()->create($form, $this->audit());
            } catch (InvalidExogena $e) {
                $messages[] = $e->getMessage();
            }
        }
        $this->recorder()->create(self::form([14 => 1], ['5111' => 14]), $this->audit());
        try {
            $this->recorder()->create(self::form([14 => 1], ['5111' => 14]), $this->audit());
        } catch (InvalidExogena $e) {
            $messages[] = $e->getMessage();
        }

        $this->assertSame([
            'Al menos una columna calculada debe tener una cuenta.',
            'Las cuentas solo se asignan a columnas calculadas.',
            'Una de las columnas ya no existe o está inactiva. Vuelva a cargar la página.',
            'El formato 1005 no existe o está inactivo.',
            'La configuración del formato 1001 ya fue creada, pruebe con otro.',
        ], $messages);
    }

    public function test_editing_matches_each_account_by_its_code_not_by_its_position(): void
    {
        $con = $this->exogenaDatabase();
        $this->configuredConcept($con);
        $this->recorder()->create(self::form([14 => 100, 15 => 0], ['5111' => 14, '2436' => 15]), $this->audit());
        // The legacy edit gave each saved column to the account in the same place.
        $con->query("INSERT INTO contexogenaconce_det (id, codigo, cuenta, tipo, estado, nombre) VALUES (0, 1, '5111', '4', '', 'GENERALES')");
        $con->query('DELETE FROM contexogenaconce_det WHERE id = 1');
        $this->assertSame(['2436', '5111'], array_column($this->concepts()->linesOf('1001'), 'account'));

        $this->recorder()->update(self::form([14 => 100, 15 => 0], ['5111' => 14, '2436' => 15]), $this->audit());

        $this->assertSame([['2436', '15'], ['5111', '14']], $this->rows($con, 'SELECT cuenta, columna_id FROM contexogenaparametros_det ORDER BY id'));
        $this->assertSame(['Formato|1001', 'Cambios|Ninguno'], $this->lastAuditDetail($con)['cabecera']);
    }

    public function test_two_formats_with_the_same_concept_code_keep_their_own_accounts(): void
    {
        $con = $this->exogenaDatabase();
        $con->query("INSERT INTO contexogenaconceptos (codigo, formato, vigencia, nombre) VALUES ('01', '1001', '2026', 'Otro')");
        $con->query("INSERT INTO contexogenaconce_cab (codigo, formato, estado, usuario) VALUES ('01', '1003', 'S', ''), ('01', '1001', 'S', '')");
        $con->query("INSERT INTO contexogenaconce_det (codigo, cuenta, tipo, estado, nombre) VALUES (1, '5111', '1', '', 'A'), (2, '2436', '2', '', 'B')");

        $lines = fn (string $format): array => array_map(static fn (array $line): array => [$line['concept_name'], $line['account']], $this->concepts()->linesOf($format));

        $this->assertSame([['Renta', '5111']], $lines('1003'));
        $this->assertSame([['Otro', '2436']], $lines('1001'));
    }

    public function test_an_inactive_column_shows_only_where_it_was_saved(): void
    {
        $con = $this->exogenaDatabase();
        $this->configuredConcept($con);
        $this->recorder()->create(self::form([14 => 100], ['5111' => 14]), $this->audit());
        $con->query("INSERT INTO contexogenaparametros_cab (formato, columna, valor, tipo, visible) VALUES ('1001', 16, 5, 2, 1)");

        $ids = static fn (array $columns): array => array_map(static fn (ColumnaFormato $column): int => $column->id, $columns);

        $this->assertNotContains(16, $ids($this->formats()->columns()));
        $this->assertContains(16, $ids($this->formats()->columns($this->formats()->find('1001'))));
    }

    public function test_the_list_says_what_is_wrong_with_each_format(): void
    {
        $con = $this->exogenaDatabase();
        $this->configuredConcept($con);
        $types = fn (): array => array_map(static fn (array $row): array => [$row['code'], array_column($row['anomalies'], 'type')], $this->formats()->search());

        $this->recorder()->create(self::form([14 => 100, 15 => 0], ['5111' => 14, '2436' => 15]), $this->audit());
        $this->assertSame([['1001', []]], $types());

        $con->query("UPDATE contexogenaconce_det SET tipo = '1' WHERE cuenta = '5111'");
        $con->query("UPDATE contexogenaparametros_det SET columna_id = 0 WHERE cuenta = '5111'");
        $con->query('DELETE FROM contexogenaparametros_cab WHERE columna = 1');
        $con->query("DELETE FROM contexogenaformatos WHERE formato = '1001'");
        $this->assertSame([['1001', ['Sin formato', 'Columnas fijas', 'Sin columna principal', 'Cuentas sin columna', 'Cuentas cambiadas']]], $types());
        $this->assertSame([], $this->formats()->reportable());
    }

    /**
     * @param  array<int, int>  $visible  column => limit
     * @param  array<array-key, int>  $accounts  account of concept 5002 => column
     */
    private static function form(array $visible, array $accounts, string $format = '1001'): ConfiguracionFormatoForm
    {
        return ConfiguracionFormatoForm::fromInput([
            'formato' => $format,
            'columnas' => json_encode(array_map(static fn (int $id, int $limit): array => ['id' => $id, 'valor' => $limit], array_keys($visible), $visible)),
            'cuentas' => json_encode(array_map(static fn (int|string $account, int $column): array => ['concepto' => '5002', 'cuenta' => (string) $account, 'columna' => $column], array_keys($accounts), $accounts)),
        ]);
    }

    private function recorder(): ConfiguracionFormatoRecorder
    {
        return new ConfiguracionFormatoRecorder($this->throwawayConnection(), $this->formats(), $this->concepts());
    }
}
