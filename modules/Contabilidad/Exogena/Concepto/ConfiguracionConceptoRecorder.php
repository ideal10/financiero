<?php

declare(strict_types=1);

namespace Modules\Contabilidad\Exogena\Concepto;

use App\Audit\AuditAction;
use App\Audit\AuditContext;
use App\Audit\AuditDetail;
use App\Audit\AuditEntry;
use App\Audit\ConnectionAuditLog;
use Illuminate\Database\Connection;
use Modules\Contabilidad\Exogena\InvalidExogena;
use Modules\Contabilidad\Exogena\TipoValor;

/**
 * Saves the accounts of a concept. Replaces what
 * cont-conceptosExogena{Crear,Editar,Buscar}.php wrote.
 *
 * Deliberate differences: the account's name comes from the chart, not from
 * the browser, and an account outside it is refused; one saved before stays
 * even if it is no longer offered. Everything goes in one transaction.
 */
final readonly class ConfiguracionConceptoRecorder
{
    public const string NOT_FOUND = 'La configuración no existe.';

    public const string AUDIT_FUNCTION = 'Cuentas de los conceptos de exógena';

    /** The width of `contexogenaconce_cab.usuario`. */
    private const int USER_LENGTH = 20;

    public function __construct(private Connection $db, private ConfiguracionConceptoRepository $repository)
    {
    }

    /**
     * @param  string  $user  the name of who creates it
     *
     * @throws InvalidExogena
     */
    public function create(ConfiguracionConceptoForm $form, string $user, AuditContext $audit): int
    {
        return $this->db->transaction(function () use ($form, $user, $audit): int {
            $this->assertConcept($form);
            $accounts = $this->accounts($form, []);
            $id = (int) $this->db->table('contexogenaconce_cab')->insertGetId([
                'codigo' => $form->code,
                'formato' => $form->format,
                'usuario' => mb_substr($user, 0, self::USER_LENGTH),
                'estado' => 'S',
                'fecha' => $audit->recordedAt,
            ]);
            $this->writeAccounts($id, $accounts);
            $saved = new ConfiguracionConcepto($id, $form->format, $form->code, null, '', true, $accounts);
            $this->record($audit, AuditAction::Create, $id, new AuditDetail($saved->auditHeader(), ConfiguracionConcepto::AUDIT_COLUMNS, $saved->auditRows()));

            return $id;
        });
    }

    /**
     * @throws InvalidExogena
     */
    public function update(int $id, ConfiguracionConceptoForm $form, AuditContext $audit): void
    {
        $this->db->transaction(function () use ($id, $form, $audit): void {
            $before = $this->lock($id);
            if ($form->format !== $before->format || $form->code !== $before->code) {
                $this->assertConcept($form, $id);
            }
            $accounts = $this->accounts($form, $before->accounts);
            $this->db->table('contexogenaconce_cab')->where('id', $id)->update(['codigo' => $form->code, 'formato' => $form->format]);
            $this->db->table('contexogenaconce_det')->where('codigo', $id)->delete();
            $this->writeAccounts($id, $accounts);

            $after = new ConfiguracionConcepto($id, $form->format, $form->code, null, '', $before->isActive, $accounts);
            $this->record($audit, AuditAction::Edit, $id, AuditDetail::changes(
                ['Registro' => "{$before->format}-{$before->code}"],
                $before->auditHeader(),
                $after->auditHeader(),
                ConfiguracionConcepto::AUDIT_COLUMNS,
                $before->auditRows(),
                $after->auditRows(),
            ));
        });
    }

    /**
     * An inactive one is not offered when a format is configured; the formats
     * already configured keep its accounts.
     *
     * @throws InvalidExogena
     */
    public function setActive(int $id, bool $active, AuditContext $audit): void
    {
        $this->db->transaction(function () use ($id, $active, $audit): void {
            $before = $this->lock($id);
            if ($before->isActive === $active) {
                return;
            }
            $this->db->table('contexogenaconce_cab')->where('id', $id)->update(['estado' => $active ? 'S' : 'N']);
            $this->record($audit, AuditAction::Edit, $id, AuditDetail::changes(
                ['Registro' => "{$before->format}-{$before->code}"],
                ['Estado' => $before->isActive ? 'Activo' : 'Inactivo'],
                ['Estado' => $active ? 'Activo' : 'Inactivo'],
            ));
        });
    }

    /**
     * @throws InvalidExogena
     */
    private function lock(int $id): ConfiguracionConcepto
    {
        $this->db->table('contexogenaconce_cab')->where('id', $id)->lockForUpdate()->first();

        return $this->repository->find($id) ?? throw new InvalidExogena(self::NOT_FOUND);
    }

    /**
     * @throws InvalidExogena
     */
    private function assertConcept(ConfiguracionConceptoForm $form, int $exceptId = 0): void
    {
        $isInCatalog = array_any($this->repository->concepts(), static fn (array $concept): bool => $concept['format'] === $form->format && $concept['code'] === $form->code);
        if (! $isInCatalog) {
            throw new InvalidExogena("El concepto {$form->code} del formato {$form->format} no existe o está inactivo.");
        }
        if ($this->repository->exists($form->format, $form->code, $exceptId)) {
            throw new InvalidExogena('El concepto ya existe, pruebe con otro.');
        }
    }

    /**
     * @param  list<CuentaConcepto>  $saved
     * @return list<CuentaConcepto>
     *
     * @throws InvalidExogena
     */
    private function accounts(ConfiguracionConceptoForm $form, array $saved): array
    {
        $names = array_column($this->repository->accounts(), 'name', 'code');
        foreach ($saved as $account) {
            $names[$account->account] ??= $account->name;
        }

        return array_map(
            static fn (int|string $account, TipoValor $type): CuentaConcepto => new CuentaConcepto(
                (string) $account,
                $names[$account] ?? throw new InvalidExogena("La cuenta {$account} no es una cuenta mayor activa del catálogo."),
                $type,
            ),
            array_keys($form->accounts),
            $form->accounts,
        );
    }

    /**
     * @param  list<CuentaConcepto>  $accounts
     */
    private function writeAccounts(int $id, array $accounts): void
    {
        $this->db->table('contexogenaconce_det')->insert(array_map(
            static fn (CuentaConcepto $account): array => ['codigo' => $id, 'cuenta' => $account->account, 'nombre' => $account->name, 'tipo' => $account->type->value ?? 0, 'estado' => ''],
            $accounts,
        ));
    }

    private function record(AuditContext $audit, AuditAction $action, int $id, AuditDetail $detail): void
    {
        (new ConnectionAuditLog($this->db))->record(new AuditEntry($audit, $action, self::AUDIT_FUNCTION, (string) $id, $detail));
    }
}
