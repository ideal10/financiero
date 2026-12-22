<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Mipg\TiposTarea;

use App\Query;
use Modules\Mipg\InvalidParametroMipg;
use Modules\Mipg\TiposTarea\TipoTareaForm;
use Modules\Mipg\TiposTarea\TipoTareaRecorder;
use Modules\Mipg\TiposTarea\TipoTareaRepository;
use mysqli;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\Unit\Modules\Mipg\ParametroTables;

final class TipoTareaRecorderTest extends TestCase
{
    use ParametroTables;

    public function test_only_the_types_of_task_are_listed(): void
    {
        $this->database();

        $this->assertSame(['4', '6'], array_column($this->repository()->all(), 'code'));
        $this->assertSame(['15 días hábiles', 'Sí', 'Petición'], [$this->repository()->find('4')['term'], $this->repository()->find('4')['file_label'], $this->repository()->find('4')['classification_label']]);
        $this->assertNull($this->repository()->find('5'));
    }

    public function test_a_new_type_follows_the_codes_of_the_filings_too(): void
    {
        $con = $this->database();

        $code = (new TipoTareaRecorder($con))->create(self::form(), self::auditContext());

        $this->assertSame('8', $code);
        $this->assertSame([['nombre' => "Informe d'control", 'dias' => 5, 'tdias' => 'C', 'slectura' => 'S', 'adjunto' => 'N', 'estado' => 'S', 'radotar' => 'TA', 'clasificacion' => 'N']], Query::select($con, 'SELECT nombre, dias, tdias, slectura, adjunto, estado, radotar, clasificacion FROM plantiporadicacion WHERE codigo = 8'));
        $audit = self::lastAudit($con);
        $this->assertSame('crear', $audit['accion']);
        $this->assertContains('Plazo|5 días calendario', $audit['cabecera']);
    }

    public function test_without_an_answer_there_are_no_days(): void
    {
        $con = $this->database();

        (new TipoTareaRecorder($con))->update('4', self::form(['nombre' => 'COMPROMISOS', 'descripcion' => 'Compromisos', 'responde' => '0', 'adjunto' => '1', 'clase' => 'P']), self::auditContext());

        $this->assertSame(['Sin límite', 0, false], [$this->repository()->find('4')['term'], $this->repository()->find('4')['days'], $this->repository()->find('4')['needs_answer']]);
        $this->assertSame(['Código|4', 'Pide respuesta|Sí → No', 'Plazo|15 días hábiles → Sin límite'], self::lastAudit($con)['cabecera']);
    }

    public function test_the_switch_is_audited(): void
    {
        $con = $this->database();

        (new TipoTareaRecorder($con))->changeStatus('4', false, self::auditContext());

        $this->assertFalse($this->repository()->find('4')['active']);
        $this->assertSame(['Código|4', 'Nombre|COMPROMISOS', 'Estado|Activo → Inactivo'], self::lastAudit($con)['cabecera']);
    }

    public function test_a_type_of_filing_is_never_changed(): void
    {
        $con = $this->database();
        $recorder = new TipoTareaRecorder($con);
        foreach ([fn () => $recorder->update('5', self::form(), self::auditContext()), fn () => $recorder->changeStatus('5', false, self::auditContext())] as $write) {
            try {
                $write();
                $this->fail('It was changed.');
            } catch (InvalidParametroMipg $e) {
                $this->assertSame('El tipo de tarea 5 no existe.', $e->getMessage());
            }
        }

        $this->assertSame([['nombre' => 'QUEJA', 'estado' => 'S']], Query::select($con, 'SELECT nombre, estado FROM plantiporadicacion WHERE codigo = 5'));
        $this->assertSame(0, self::auditCount($con));
    }

    /**
     * @return array<string, array{array<string, string>, string}>
     */
    public static function invalidForms(): array
    {
        return [
            'no name' => [['nombre' => ' '], 'Falta el nombre'],
            'no description' => [['descripcion' => ''], 'Falta la descripción'],
            'long description' => [['descripcion' => str_repeat('ñ', 101)], '100 caracteres'],
            'no days' => [['dias' => ''], 'entre 1 y'],
            'zero days' => [['dias' => '0'], 'entre 1 y'],
            'unknown days' => [['tipo_dias' => 'X'], 'cómo se cuentan'],
            'unknown class' => [['clase' => 'Z'], 'PQRSDF'],
        ];
    }

    /**
     * @param  array<string, string>  $changes
     */
    #[DataProvider('invalidForms')]
    public function test_a_form_that_is_not_complete(array $changes, string $message): void
    {
        $this->expectException(InvalidParametroMipg::class);
        $this->expectExceptionMessage($message);
        self::form($changes);
    }

    /**
     * @param  array<string, string>  $changes
     */
    private static function form(array $changes = []): TipoTareaForm
    {
        return TipoTareaForm::fromInput(['nombre' => "Informe d'control", 'descripcion' => 'Informes', 'responde' => '1', 'dias' => '5', 'tipo_dias' => 'C', 'adjunto' => '0', 'clase' => 'N', 'activo' => '1', ...$changes]);
    }

    private function repository(): TipoTareaRepository
    {
        return new TipoTareaRepository($this->throwawayConnection());
    }

    private function database(): mysqli
    {
        $con = $this->parameterDatabase();
        $con->query("CREATE TABLE plantiporadicacion (codigo INT(11) NOT NULL PRIMARY KEY, nombre VARCHAR(100) NOT NULL, descripcion VARCHAR(100) NOT NULL, dias INT(11) NOT NULL, tdias VARCHAR(2) NOT NULL, slectura VARCHAR(1) NOT NULL, adjunto VARCHAR(1) NOT NULL, estado VARCHAR(1) NOT NULL, radotar VARCHAR(2) NOT NULL, fechalimite DATE NOT NULL, horalimite TIME NOT NULL, clasificacion ENUM('N','P','Q','R','S','D','F') NOT NULL) CHARSET=latin1");
        $con->query("INSERT INTO plantiporadicacion (codigo, nombre, descripcion, dias, tdias, slectura, adjunto, estado, radotar, clasificacion) VALUES
            (4, 'COMPROMISOS', 'Compromisos', 15, 'H', 'S', 'S', 'S', 'TA', 'P'), (5, 'QUEJA', 'Quejas', 15, 'H', 'S', 'N', 'S', 'RA', 'Q'),
            (6, 'INFORMATIVA', 'Para leer', 0, 'N', 'N', 'N', 'N', 'TA', 'N'), (7, 'TUTELA', 'Tutelas', 1, 'H', 'S', 'N', 'S', 'RA', 'N')");

        return $con;
    }
}
