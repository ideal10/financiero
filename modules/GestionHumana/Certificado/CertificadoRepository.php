<?php

declare(strict_types=1);

namespace Modules\GestionHumana\Certificado;

use App\Audit\AuditDetail;
use Illuminate\Database\Connection;
use Modules\GestionHumana\Contrato\RetiroRepository;
use Modules\GestionHumana\Contrato\TipoContrato;
use Modules\GestionHumana\Contrato\TipoVinculacion;
use Modules\GestionHumana\NivelSalarial\NivelSalarialRepository;
use Modules\Tesoreria\Tercero\TerceroRecord;

/** Arma los certificados con lo guardado en el contrato, y guarda los que se expiden. */
final readonly class CertificadoRepository
{
    public const string TABLA = 'hum_certificados_laborales';

    /** `terceros.tipodoc`, de la DIAN. */
    private const array DOCUMENTOS = [
        '11' => 'registro civil', '12' => 'tarjeta de identidad', '13' => 'cédula de ciudadanía', '21' => 'tarjeta de extranjería',
        '22' => 'cédula de extranjería', '31' => 'NIT', '41' => 'pasaporte',
    ];

    public function __construct(private Connection $db)
    {
    }

    /** Si la base ya tiene la tabla. La crea una migración que corre al abrir la página de ingreso. */
    public function actualizada(): bool
    {
        return $this->db->getSchemaBuilder()->hasTable(self::TABLA);
    }

    /**
     * Lo que se certificaría hoy de un contrato, con su salario y sin funciones.
     *
     * @param  string  $hoy  Y-m-d
     *
     * @throws InvalidCertificado si al contrato le falta un dato que el certificado afirma
     */
    public function preparar(int $contrato, string $hoy): CertificadoLaboral
    {
        $fila = $this->db->table('hum_contratos')->where('id', $contrato)->first(['tercero', 'tipo', 'tipo_vinculacion', 'fecha_inicial', 'cargo_id', 'estado']) ?? throw new InvalidCertificado('El contrato no existe.');
        $vinculacion = TipoVinculacion::tryFrom((string) $fila->tipo_vinculacion) ?? TipoVinculacion::PorDefinir;
        if ($vinculacion === TipoVinculacion::PorDefinir) {
            throw new InvalidCertificado('Escoja primero el tipo de vinculación del contrato y guárdelo: el certificado lo dice.');
        }
        if ($vinculacion === TipoVinculacion::Pensionado) {
            throw new InvalidCertificado('Es un pensionado: recibe una mesada, no tiene un cargo que certificar.');
        }
        $ingreso = substr((string) $fila->fecha_inicial, 0, 10);
        if ($ingreso > $hoy) {
            throw new InvalidCertificado('La fecha de ingreso, '.CertificadoLaboral::fechaLarga($ingreso).', todavía no ha llegado.');
        }
        $retiro = null;
        if ($fila->estado === 'TERMINADO') {
            $retiro = (new RetiroRepository($this->db))->fecha($contrato)
                ?? throw new InvalidCertificado('El contrato está terminado y no tiene fecha de retiro. Escríbala en Contratos > Novedades de contratos, en Ver.');
            // Se puede registrar el retiro antes de que la persona se vaya.
            $retiro = $retiro > $hoy ? null : $retiro;
        }
        $renovacion = $fila->estado === 'ACTIVO' ? null : $this->db->table('hum_contratos_renovacion AS r')->join('hum_contratos_novedades AS n', 'n.id', '=', 'r.novedad_id')
            ->where('n.contrato_id', $contrato)->orderByDesc('n.id')->orderByDesc('r.fecha_inicial')->first(['r.cargo_id', 'r.tipo']);
        $cargoId = (int) ($renovacion->cargo_id ?? $fila->cargo_id);
        $cargo = $this->db->table('planaccargos AS c')->leftJoin('planacareas AS a', 'a.codarea', '=', 'c.dependencia')->where('c.codcargo', $cargoId)
            ->select('c.nombrecargo', 'a.nombrearea')->selectRaw(NivelSalarialRepository::valorSql((int) substr($retiro ?? $hoy, 0, 4), 'c.clasificacion').' AS salario')->first();
        $tercero = $this->db->table('terceros')->where('cedulanit', $fila->tercero)->first(['tipodoc', ...TerceroRecord::NAME_COLUMNS]);
        if ($cargo === null || $tercero === null) {
            throw new InvalidCertificado('El contrato no tiene un '.($cargo === null ? 'cargo' : 'tercero').' que exista.');
        }

        return new CertificadoLaboral(
            0,
            $contrato,
            $hoy,
            TerceroRecord::name($tercero),
            (self::DOCUMENTOS[(string) $tercero->tipodoc] ?? 'documento').' '.$fila->tercero,
            $vinculacion,
            $vinculacion->contrato((int) ($renovacion->tipo ?? $fila->tipo)),
            $cargoId,
            trim((string) $cargo->nombrecargo),
            trim((string) $cargo->nombrearea),
            $ingreso,
            $retiro,
            (float) $cargo->salario,
        );
    }

    /**
     * Las funciones del último certificado de ese cargo que las llevó, para no volver a
     * escribirlas: el sistema no tiene un manual de funciones.
     */
    public function funcionesDelCargo(int $cargo): string
    {
        return (string) $this->db->table(self::TABLA)->where('cargo_id', $cargo)->where('funciones', '!=', '')->orderByDesc('id')->value('funciones');
    }

    /** Lo guarda y le da su número. */
    public function expedir(CertificadoLaboral $certificado): CertificadoLaboral
    {
        return $certificado->conNumero((int) $this->db->table(self::TABLA)->insertGetId([
            'contrato_id' => $certificado->contrato, 'fecha' => $certificado->fecha, 'nombre' => $certificado->nombre, 'identificacion' => $certificado->identificacion,
            'tipo_vinculacion' => $certificado->vinculacion->value, 'tipo_contrato' => $certificado->tipoContrato->value,
            'cargo_id' => $certificado->cargoId, 'cargo' => $certificado->cargo, 'dependencia' => $certificado->dependencia,
            'ingreso' => $certificado->ingreso, 'retiro' => $certificado->retiro, 'salario' => $certificado->salario,
            'dirigido_a' => $certificado->dirigidoA, 'funciones' => implode("\n", $certificado->funciones),
        ]));
    }

    public function encontrar(int $numero): ?CertificadoLaboral
    {
        $fila = $this->db->table(self::TABLA)->where('id', $numero)->first();

        return $fila === null ? null : new CertificadoLaboral(
            (int) $fila->id,
            (int) $fila->contrato_id,
            (string) $fila->fecha,
            (string) $fila->nombre,
            (string) $fila->identificacion,
            TipoVinculacion::from((string) $fila->tipo_vinculacion),
            TipoContrato::from((int) $fila->tipo_contrato),
            (int) $fila->cargo_id,
            (string) $fila->cargo,
            (string) $fila->dependencia,
            (string) $fila->ingreso,
            $fila->retiro === null ? null : (string) $fila->retiro,
            $fila->salario === null ? null : (float) $fila->salario,
            (string) $fila->dirigido_a,
            $fila->funciones === '' ? [] : explode("\n", (string) $fila->funciones),
        );
    }

    /** @return list<array{numero: int, fecha: string, cargo: string, dirigido_a: string, con_salario: bool, con_funciones: bool}> los de un contrato, el último primero */
    public function delContrato(int $contrato): array
    {
        return $this->db->table(self::TABLA)->where('contrato_id', $contrato)->orderByDesc('id')->get(['id', 'fecha', 'cargo', 'dirigido_a', 'salario', 'funciones'])
            ->map(static fn (object $fila): array => [
                'numero' => (int) $fila->id,
                'fecha' => implode('/', array_reverse(explode('-', (string) $fila->fecha))),
                'cargo' => (string) $fila->cargo,
                'dirigido_a' => (string) $fila->dirigido_a,
                'con_salario' => $fila->salario !== null,
                'con_funciones' => $fila->funciones !== '',
            ])->all();
    }

    public function auditar(CertificadoLaboral $certificado): AuditDetail
    {
        return new AuditDetail(array_filter([
            'Certificado' => (string) $certificado->numero, 'Contrato' => (string) $certificado->contrato, 'Nombre' => $certificado->nombre,
            'Cargo' => $certificado->cargo, 'Fecha de ingreso' => $certificado->ingreso, 'Fecha de retiro' => (string) $certificado->retiro,
            'Salario' => $certificado->salario === null ? 'No se certificó' : AuditDetail::amount($certificado->salario),
            'Dirigido a' => $certificado->dirigidoA, 'Funciones' => implode("\n", $certificado->funciones),
        ], static fn (string $valor): bool => $valor !== ''));
    }
}
