<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Contrato;

use App\Audit\AuditDetail;
use App\Audit\AuditSnapshot;
use DateTimeImmutable;
use Illuminate\Database\Connection;

/**
 * La fecha de retiro de un contrato, que se escribe al retirar o en Historial
 * (NovedadContratoRecorder). Con ella se liquidan las prestaciones de quien se va
 * (Modules\GestionHumana\Prestacion).
 */
final readonly class RetiroRepository
{
    public const string TABLA = 'hum_contratos_novedades';

    /** `hum_contratos_novedades.tipo`. */
    public const int RENOVACION = 1;

    public const int RETIRO = 2;

    /** Cuántos meses después del retiro se le puede pagar en Preliquidación. */
    private const int MESES = 12;

    private const array CAMPOS = ['contrato' => 'Contrato', 'motivo' => 'Motivo de retiro', 'fecha_retiro' => 'Fecha de retiro'];

    public function __construct(private Connection $db)
    {
    }

    /** Si la base ya tiene la columna. La agrega una migración que corre al abrir la página de ingreso. */
    public function actualizada(): bool
    {
        return $this->db->getSchemaBuilder()->hasColumn(self::TABLA, 'fecha_retiro');
    }

    /**
     * @param  string  $fecha  la que manda el formulario
     *
     * @throws InvalidContrato si falta, no existe o es anterior al ingreso
     */
    public function revisar(int $contrato, string $fecha): string
    {
        $retiro = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
        if ($retiro === false || $retiro->format('Y-m-d') !== $fecha) {
            throw new InvalidContrato('Escriba la fecha de retiro: el último día que trabajó.', 'fecha');
        }
        $ingreso = $this->db->table('hum_contratos')->where('id', $contrato)->value('fecha_inicial') ?? throw new InvalidContrato('El contrato no existe.');
        if ($fecha < substr((string) $ingreso, 0, 10)) {
            throw new InvalidContrato('La fecha de retiro no puede ser anterior a la de ingreso, '.(new DateTimeImmutable((string) $ingreso))->format('d/m/Y').'.', 'fecha');
        }

        return $fecha;
    }

    /**
     * Corrige la fecha de un retiro ya guardado.
     *
     * @throws InvalidContrato si no es un retiro o la fecha no sirve
     */
    public function corregir(int $novedad, string $fecha): void
    {
        $contrato = $this->db->table(self::TABLA)->where('id', $novedad)->where('tipo', self::RETIRO)->value('contrato_id') ?? throw new InvalidContrato('El retiro no existe.');
        $this->db->table(self::TABLA)->where('id', $novedad)->update(['fecha_retiro' => $this->revisar((int) $contrato, $fecha)]);
    }

    /**
     * Los contratos terminados que se pueden pagar ese mes: los que se retiran después y los que
     * se retiraron en el último año. Los que no tienen fecha no salen.
     *
     * @return array<int, string>  la fecha de retiro (Y-m-d) por contrato
     */
    public function pagables(int $anio, int $mes): array
    {
        if (! $this->actualizada()) {
            return [];
        }
        $desde = (new DateTimeImmutable(sprintf('%04d-%02d-01', $anio, $mes)))->modify('-'.self::MESES.' months')->format('Y-m-d');
        $ultimas = $this->db->table(self::TABLA)->selectRaw('MAX(id)')->groupBy('contrato_id');

        return $this->db->table(self::TABLA.' AS n')->join('hum_contratos AS c', 'c.id', '=', 'n.contrato_id')
            ->whereIn('n.id', $ultimas)->where('n.tipo', self::RETIRO)->where('c.estado', 'TERMINADO')->where('n.fecha_retiro', '>=', $desde)
            ->pluck('n.fecha_retiro', 'c.id')->map(strval(...))->all();
    }

    /** La fecha de retiro de un contrato terminado (Y-m-d); null si no la tiene. */
    public function fecha(int $contrato): ?string
    {
        if (! $this->actualizada()) {
            return null;
        }
        $fecha = $this->db->table(self::TABLA)->where('contrato_id', $contrato)->where('tipo', self::RETIRO)->orderByDesc('id')->value('fecha_retiro');

        return $fecha === null ? null : (string) $fecha;
    }

    /** @return array<int, string|null>  la del último retiro de cada contrato que tuvo uno, Y-m-d */
    public function fechas(): array
    {
        return $this->actualizada() ? $this->db->table(self::TABLA)->where('tipo', self::RETIRO)->orderBy('id')->pluck('fecha_retiro', 'contrato_id')->all() : [];
    }

    /** @return array<string, string>  cómo está guardado, para auditar() */
    public function foto(int $novedad): array
    {
        return AuditSnapshot::fields($this->db->table(self::TABLA.' AS n')->leftJoin('hum_contratos_motivos AS m', 'm.id', '=', 'n.motivo_id')->where('n.id', $novedad)
            ->first(['n.contrato_id AS contrato', 'm.motivo', 'n.fecha_retiro']), self::CAMPOS);
    }

    /** @param  array<string, string>|null  $antes  de foto(); null si se acaba de crear */
    public function auditar(int $novedad, ?array $antes = null): AuditDetail
    {
        $ahora = $this->foto($novedad);

        return $antes === null ? new AuditDetail($ahora) : AuditDetail::changes(['Contrato' => $antes['Contrato'] ?? ''], $antes, $ahora);
    }
}
