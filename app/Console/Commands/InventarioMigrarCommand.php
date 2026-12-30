<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Audit\AuditContext;
use App\Console\EntityDatabase;
use App\Query;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Console\Command;
use Modules\Almacen\Inventario\Control;
use Modules\Almacen\Inventario\Decimales;
use Modules\Almacen\Inventario\InvalidInventario;
use Modules\Almacen\Inventario\InventarioRecorder;
use Modules\Almacen\Inventario\Migracion\MigracionInventario;
use Modules\Almacen\Inventario\Migracion\PlanMigracion;
use Modules\Contabilidad\Comprobante\InvalidComprobanteWrite;
use Modules\Contabilidad\Comprobante\WriteGuard;
use Modules\Contabilidad\PeriodoCerrado;
use mysqli;

/**
 * Moves one entity's warehouse to the perpetual inventory
 * (docs/es/almacen/inventario.md). Its output is for financiero's staff, so it
 * is in Spanish.
 */
final class InventarioMigrarCommand extends Command
{
    protected $signature = 'inventario:migrar {base : Base de datos de la entidad} {--fecha= : Corte, AAAA-MM-DD (hoy si no se dice)} {--usuario= : Documento de quien migra; puede registrar en esa fecha} {--dry-run : Mostrar los saldos sin guardar nada} {--solo-catalogos : Crear solo bodegas, grupos y artículos, para escoger antes el método de cada grupo} {--verify : Comparar lo migrado con las tablas de antes} {--report= : Archivo CSV con los saldos}';

    protected $description = 'Pasar el almacén de una entidad al inventario permanente';

    public function handle(): int
    {
        $base = (string) $this->argument('base');
        $now = new DateTimeImmutable('now', new DateTimeZone('America/Bogota'));
        $date = (string) ($this->option('fecha') ?: $now->format('Y-m-d'));
        if (DateTimeImmutable::createFromFormat('!Y-m-d', $date)?->format('Y-m-d') !== $date) {
            $this->error('La fecha debe ser AAAA-MM-DD.');

            return self::FAILURE;
        }

        $connection = EntityDatabase::open($base);
        $migration = new MigracionInventario($connection);
        if ($this->option('verify')) {
            return $this->verify($migration);
        }

        $plan = $migration->plan($date);
        $this->show($plan, $base, $date);
        if ($this->option('report')) {
            $this->report($plan, (string) $this->option('report'));
        }
        if ($plan->bloqueos !== [] || $this->option('dry-run')) {
            $this->line('No se guardó nada.');

            return $plan->bloqueos === [] ? self::SUCCESS : self::FAILURE;
        }

        try {
            if ($this->option('solo-catalogos')) {
                $migration->catalogos($date);
                $this->info('Catálogos creados. Revise el método de cada grupo antes de migrar los saldos: después no cambia.');

                return self::SUCCESS;
            }
            $user = $this->user($connection);
            $audit = new AuditContext(0, 0, $user['id'], 'consola', $now->format('Y-m-d H:i:s'));
            $recorder = new InventarioRecorder($connection, WriteGuard::forUser(new PeriodoCerrado($connection), $user['document']), $audit, $now->format('Y-m-d'));
            foreach ($migration->migrar($recorder, $date, $user['id'], $audit->recordedAt) as $document) {
                $this->line($document);
            }
        } catch (InvalidInventario|InvalidComprobanteWrite $e) {
            $this->error($e->getMessage());
            $this->line('No se guardó nada.');

            return self::FAILURE;
        }
        $this->info("Migrada, con corte al {$date}.");

        return $this->verify($migration);
    }

    private function verify(MigracionInventario $migration): int
    {
        $differences = $migration->verificar();
        array_map($this->warn(...), $differences);
        if ($differences === []) {
            $this->info('Verificada: lo nuevo es igual a lo de antes.');
        }

        return $differences === [] ? self::SUCCESS : self::FAILURE;
    }

    private function show(PlanMigracion $plan, string $base, string $date): void
    {
        $this->line("{$base}, con corte al {$date}");
        $rows = [];
        foreach ($plan->catalogos as $name => $count) {
            $rows[] = [ucfirst($name).' por crear', $count, ''];
        }
        foreach (Control::cases() as $control) {
            ['cuantos' => $count, 'costo' => $cost] = $plan->total($control);
            $rows[] = ['Saldos: '.$control->label(), $count, number_format($cost / 100, 2)];
        }
        $this->table(['', 'Cuántos', 'Valor'], $rows);
        array_map(fn (string $notice) => $this->line("Aviso: {$notice}"), $plan->avisos);
        array_map(fn (string $blocker) => $this->error($blocker), $plan->bloqueos);
    }

    private function report(PlanMigracion $plan, string $path): void
    {
        $file = fopen($path, 'w');
        fputcsv($file, ['Control', 'Bodega', 'Artículo', 'Cantidad', 'Valor', 'Último movimiento'], escape: '');
        foreach ($plan->saldos as $balance) {
            fputcsv($file, [$balance['control']->label(), $balance['bodega'], $balance['articulo'], Decimales::cantidad($balance['cantidad']), Decimales::texto($balance['costo'], Decimales::VALOR), $balance['ultimo']], escape: '');
        }
        fclose($file);
        $this->line("Saldos en {$path}");
    }

    /**
     * @return array{id: int, document: string}
     *
     * @throws InvalidInventario
     */
    private function user(mysqli $connection): array
    {
        $document = trim((string) $this->option('usuario'));
        $row = $document === '' ? null : (Query::select($connection, 'SELECT id_usu FROM usuarios WHERE cc_usu = ?', [$document])[0] ?? null);

        return ['id' => (int) ($row['id_usu'] ?? throw new InvalidInventario('Diga con --usuario el documento de un usuario de la entidad.')), 'document' => $document];
    }
}
