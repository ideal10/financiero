<?php

declare(strict_types=1);

namespace Modules\Administracion\Firma;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\AuditSnapshot;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\Administracion\InvalidFormulario;

/**
 * Crea y edita los documentos de Firmas pdf con sus firmantes, en una
 * transacción con su registro de Auditoría (antes no quedaba ninguno). La
 * llave (`adm_firma.llave`), por la que los encuentra cada módulo, no se toca.
 */
final readonly class FirmaRecorder
{
    public const string AUDIT_FUNCTION = 'Firmas pdf';

    public const string NOT_FOUND = 'El documento no existe.';

    public const string TAKEN = 'El nombre de documento ya existe en el módulo, intente con otro.';

    /** ParejasDetalle conoce estas columnas: por ellas Auditoría sabe que es el mismo firmante con otras fechas, otro cargo u otro orden. */
    private const array SIGNER_LABELS = ['nombre' => 'Firmante', 'documento' => 'Identificación', 'cargo' => 'Cargo del firmante', 'desde' => 'Firma desde', 'hasta' => 'Firma hasta', 'orden' => 'Orden de firma'];

    public function __construct(private Connection $db, private FirmaRepository $catalog)
    {
    }

    /**
     * @throws InvalidFormulario
     */
    public function create(FirmaForm $form, AuditContext $audit): int
    {
        return $this->db->transaction(function () use ($form, $audit): int {
            $this->assertIsValid($form);
            $id = (int) $this->db->table('adm_firma')->insertGetId($form->toRow());
            $this->writeSigners($id, $form);
            [$header, $lines] = $this->snapshot($id);
            $this->record($audit, AuditAction::Create, $id, new AuditDetail($header, $lines === [] ? [] : array_values(self::SIGNER_LABELS), $lines));

            return $id;
        });
    }

    /**
     * Guardar sin cambios no deja registro.
     *
     * @return bool si cambió algo
     *
     * @throws InvalidFormulario
     */
    public function update(int $id, FirmaForm $form, AuditContext $audit): bool
    {
        return $this->db->transaction(function () use ($id, $form, $audit): bool {
            $saved = $this->db->table('adm_firma')->where('id', $id)->lockForUpdate()->first() ?? throw new InvalidFormulario(self::NOT_FOUND);
            $form = $form->keepingCaseOf((string) $saved->nombre);
            $this->assertIsValid($form, $id);
            [$headerBefore, $linesBefore] = $this->snapshot($id);
            $this->db->table('adm_firma')->where('id', $id)->update($form->toRow());
            $this->writeSigners($id, $form);
            [$header, $lines] = $this->snapshot($id);
            if ([$headerBefore, $linesBefore] === [$header, $lines]) {
                return false;
            }
            // También los datos que no cambiaron: dicen de qué documento es.
            $context = [...array_intersect_assoc($header, $headerBefore), ...self::signerSummary($linesBefore, $lines)];
            $this->record($audit, AuditAction::Edit, $id, AuditDetail::changes($context, $headerBefore, $header, array_values(self::SIGNER_LABELS), $linesBefore, $lines));

            return true;
        });
    }

    private function assertIsValid(FirmaForm $form, int $exceptId = 0): void
    {
        if (! $this->db->table('modulos')->where('id_modulo', $form->moduleId)->exists()) {
            throw InvalidFormulario::fields(['modulo' => 'Seleccione el módulo.']);
        }
        if ($this->db->table('adm_firma')->where('nombre', $form->name)->where('modulo_id', $form->moduleId)->where('id', '<>', $exceptId)->exists()) {
            throw InvalidFormulario::fields(['nombre' => self::TAKEN]);
        }
    }

    /**
     * Reemplaza toda la lista, como siempre: los de usuarios que ya no existen se pierden, y Auditoría lo dice.
     */
    private function writeSigners(int $id, FirmaForm $form): void
    {
        $this->db->table('adm_firma_det')->where('firma_id', $id)->delete();
        $this->db->table('adm_firma_det')->insert(array_map(static fn (Firmante $signer): array => ['firma_id' => $id, ...$signer->toRow()], $form->signers));
    }

    /**
     * @return array{array<string, string>, list<list<string>>} los datos y los firmantes como los muestra Auditoría
     */
    private function snapshot(int $id): array
    {
        $firma = $this->catalog->find($id) ?? throw new InvalidFormulario(self::NOT_FOUND);
        $module = (string) $this->db->table('modulos')->where('id_modulo', (int) $firma['modulo'])->value('nombre');
        $signers = [...$firma['firmantes'], ...array_map(
            static fn (array $signer): array => [...$signer, 'nombre' => "Usuario eliminado (código {$signer['usuario']})", 'documento' => ''],
            $this->catalog->signersWithoutUser($id),
        )];

        return [
            ['Nombre del documento' => $firma['nombre'], 'Módulo' => $module, 'Fecha' => $firma['fecha'], 'Estado' => $firma['estado'] === '1' ? 'Activo' : 'Inactivo'],
            AuditSnapshot::lines($signers, self::SIGNER_LABELS),
        ];
    }

    /**
     * Quién entró y quién salió. Uno por uno es un reemplazo. A quien solo le
     * cambiaron los datos no sale aquí: sus líneas dicen qué cambió.
     *
     * @param  list<list<string>>  $before
     * @param  list<list<string>>  $after
     * @return array<string, string>
     */
    private static function signerSummary(array $before, array $after): array
    {
        $names = static fn (array $lines): array => array_map(static fn (array $line): string => $line[1] === '' ? $line[0] : "{$line[0]} ({$line[1]})", $lines);
        [$out, $in] = [self::without($names($before), $names($after)), self::without($names($after), $names($before))];
        if (count($out) === 1 && count($in) === 1) {
            return ['Reemplazo de firmante' => "{$out[0]} → {$in[0]}"];
        }

        return array_filter(['Firmantes retirados' => implode(', ', $out), 'Firmantes agregados' => implode(', ', $in)]);
    }

    /**
     * @param  list<string>  $names
     * @param  list<string>  $others
     * @return list<string> los que sobran, contando los repetidos
     */
    private static function without(array $names, array $others): array
    {
        foreach ($others as $other) {
            $index = array_search($other, $names, true);
            if ($index !== false) {
                unset($names[$index]);
            }
        }

        return array_values($names);
    }

    private function record(AuditContext $audit, AuditAction $action, int $id, AuditDetail $detail): void
    {
        ConnectionAuditLog::forModuleZero($this->db)->record(new AuditEntry($audit, $action, self::AUDIT_FUNCTION, (string) $id, $detail));
    }
}
