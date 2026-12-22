<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\Entidad;

use App\Query;
use Modules\Mipg\Entidad\EntidadForm;
use Modules\Mipg\Entidad\EntidadRecorder;
use Modules\Mipg\Entidad\EntidadRepository;
use Modules\Mipg\InvalidParametroMipg;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Tests\Unit\Modules\Mipg\ParametroTables;

final class EntidadRecorderTest extends TestCase
{
    use ParametroTables;

    /**
     * The saved entity as its form sends it back, with $changes.
     *
     * @param  array<string, string>  $changes
     */
    private static function form(array $changes = []): EntidadForm
    {
        return EntidadForm::fromInput([
            'razon_social' => 'MUNICIPIO', 'nit' => '800-1', 'sigla' => 'MUN', 'direccion' => 'CALLE 1',
            'tipo_entidad' => 'EG', 'orden' => 'Mnpal', 'liquidacion' => 'N', 'version' => '1', 'area' => 'S', 'redondeo' => 'N', 'restriccion' => 'S',
            'departamento' => '50', 'municipio' => '001', 'representante' => '999', 'arl' => '860011153',
            'correos' => '{"1":"conta@x.co","4":""}',
            ...$changes,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private static function row(mysqli $con): array
    {
        return Query::select($con, 'SELECT * FROM configbasica')[0];
    }

    public function test_saving_keeps_the_parameters_the_form_does_not_show(): void
    {
        $con = $this->entityDatabase();
        $before = self::row($con);

        (new EntidadRecorder($con))->save(self::form(), self::auditContext());

        $this->assertSame($before, self::row($con));
        $this->assertSame(['Entidad|MUNICIPIO', 'Cambios|Ninguno'], self::lastAudit($con)['cabecera']);
    }

    public function test_a_representative_saved_without_document_keeps_the_name(): void
    {
        $con = $this->entityDatabase();
        $con->query("UPDATE configbasica SET cedulareplegal = ''");

        (new EntidadRecorder($con))->save(self::form(['representante' => '']), self::auditContext());

        $this->assertSame('ALCALDE ANTERIOR', self::row($con)['representante']);
    }

    public function test_an_edit_changes_the_nit_the_providers_and_the_emails_and_audits_it(): void
    {
        $con = $this->entityDatabase();

        (new EntidadRecorder($con))->save(
            self::form(['nit' => '800-2', 'tipo_entidad' => '', 'version' => '2', 'representante' => '100', 'arl' => '', 'icbf' => '899999239', 'correos' => '{"1":"nuevo@x.co","4":"","3":"otro@x.co","77":"no@x.co"}']),
            self::auditContext(),
        );

        $row = self::row($con);
        $this->assertSame(['800-2', '', 'ANA PEREZ', 'ICBF', 'art 5'], [$row['nit'], $row['tipo_entidad'], $row['representante'], $row['icbf_nombre'], $row['art_predial']]);
        $this->assertSame([['1', 'nuevo@x.co'], ['3', 'ppto@x.co'], ['4', '']], array_map(
            fn (array $line): array => array_map(strval(...), array_values($line)),
            Query::select($con, 'SELECT modulo_id, correo FROM configbasica_modulos ORDER BY modulo_id'),
        ));
        $this->assertSame([
            'accion' => 'editar',
            'consecutivo' => '800-2',
            'cabecera' => [
                'Entidad|MUNICIPIO', 'NIT|800-1 → 800-2', 'Tipo de entidad|Entidad de gobierno → (vacío)', 'Versión de Ideal|Versión 1 → Versión 2',
                'Representante legal|999 ALCALDE ANTERIOR → 100 ANA PEREZ', 'ARL|860011153 POSITIVA → (vacío)', 'ICBF|(vacío) → 899999239 ICBF',
            ],
            'lineas' => ['Eliminada|Contabilidad|conta@x.co', 'Agregada|Contabilidad|nuevo@x.co'],
        ], self::lastAudit($con));
    }

    public function test_the_operator_is_saved_in_ams_only_when_it_changes(): void
    {
        $con = $this->entityDatabase();
        $saved = [];
        $change = function (string $operator) use (&$saved): void {
            $saved[] = $operator;
        };
        $recorder = new EntidadRecorder($con);

        $recorder->save(self::form(['operador' => 'SOI']), self::auditContext(), 'SOI', $change);
        $recorder->save(self::form(), self::auditContext(), 'SOI', $change);
        $this->assertSame([], $saved);

        $recorder->save(self::form(['operador' => 'Asopagos']), self::auditContext(), 'SOI', $change);
        $this->assertSame(['Asopagos'], $saved);
        $this->assertSame(['Entidad|MUNICIPIO', 'Operador de planilla|SOI → Asopagos'], self::lastAudit($con)['cabecera']);
    }

    public function test_when_ams_fails_nothing_is_saved(): void
    {
        $con = $this->entityDatabase();

        try {
            (new EntidadRecorder($con))->save(self::form(['sigla' => 'OTRA', 'operador' => 'SOI']), self::auditContext(), '', fn () => throw new RuntimeException('AMS'));
            $this->fail('It was saved.');
        } catch (RuntimeException) {
            $this->assertSame('MUN', self::row($con)['sigla']);
            $this->assertSame(0, self::auditCount($con));
        }
    }

    public function test_a_database_without_the_row_gets_it(): void
    {
        $con = $this->entityDatabase();
        $con->query('DELETE FROM configbasica');

        (new EntidadRecorder($con))->save(self::form(['representante' => '', 'arl' => '']), self::auditContext());

        $row = self::row($con);
        $this->assertSame(['800-1', 'S', ''], [$row['nit'], $row['estado'], $row['cedulareplegal']]);
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function refused(): array
    {
        return [
            'no name' => [['razon_social' => ' '], 'Falta: Razón social.'],
            'no department' => [['departamento' => '0'], 'Falta: Departamento.'],
            'no municipality' => [['municipio' => ''], 'Falta: Municipio.'],
            'too long' => [['sigla' => str_repeat('A', 21)], 'Sigla no puede tener más de 20 caracteres.'],
            'municipality of another department' => [['municipio' => '002'], 'El municipio no es del departamento escogido.'],
            'unknown choice' => [['version' => '3'], 'Escoja una opción en: Versión de Ideal.'],
            'choice left empty' => [['area' => ''], 'Escoja una opción en: Presupuesto por áreas.'],
            'inactive third party' => [['representante' => '55'], 'no existe o está inactivo'],
            'document the column cannot keep' => [['sena' => '9999999999'], 'no se puede guardar'],
            'unknown operator' => [['operador' => 'Otro'], 'El operador de planilla no es válido.'],
        ];
    }

    /**
     * @param  array<string, string>  $changes
     */
    #[DataProvider('refused')]
    public function test_it_refuses(array $changes, string $message): void
    {
        $con = $this->entityDatabase();

        $this->expectException(InvalidParametroMipg::class);
        $this->expectExceptionMessage($message);
        (new EntidadRecorder($con))->save(self::form($changes), self::auditContext());
    }

    public function test_the_form_reads_what_is_saved(): void
    {
        $this->entityDatabase();
        $repository = new EntidadRepository($this->throwawayConnection());
        $settings = $repository->settings();

        $this->assertSame('MUNICIPIO', $settings['texts']['razon_social']);
        $this->assertSame(['50', '001', '1'], [$settings['department'], $settings['municipality'], $settings['choices']['version']]);
        $this->assertSame(['document' => '999', 'name' => 'ALCALDE ANTERIOR'], $settings['third_parties']['representante']);
        $this->assertSame(['document' => '', 'name' => ''], $settings['third_parties']['institutos']);
        $this->assertSame([['id' => 1, 'name' => 'Contabilidad', 'email' => 'conta@x.co'], ['id' => 4, 'name' => 'Tesoreria', 'email' => '']], $settings['emails']);
        $this->assertSame([['code' => '05', 'name' => 'ANTIOQUIA'], ['code' => '50', 'name' => 'META']], $repository->departments());
        $this->assertSame([['code' => '001', 'name' => 'VILLAVICENCIO']], $repository->municipalities('50'));
        $this->assertSame([['document' => '100', 'name' => 'ANA PEREZ']], $repository->thirdParties('ana per'));
        $this->assertSame([], $repository->thirdParties('55 X'));
        $this->assertSame([], $repository->thirdParties('%'));
    }
}
