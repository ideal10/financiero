<?php

declare(strict_types=1);

namespace Modules\Contratacion\ReporteContratos;

/**
 * Lo que conviene revisar de un contrato. Avisan; no cambian ninguna cifra.
 */
enum AlertaContrato: string
{
    case ValorDistinto = 'Valor distinto al RP';
    case InicioAntesDelRp = 'Inició antes del RP';
    case AdicionMayor = 'Adiciones de más del 50 %';
    case AdicionSinMarcar = 'Adición sin marcar';
    case AdicionSinPrincipal = 'Adición sin contrato principal';
    case RegistroRepetido = 'Registro repetido';
    case NumeroRepetido = 'Número repetido';
    case ContratistaDistinto = 'Contratista distinto al del RP';
    case FechasInvertidas = 'Termina antes de iniciar';
    case OtraVigencia = 'Termina en otra vigencia';
    case SinSupervisor = 'Sin supervisor';
    case SinSecop = 'Sin código SECOP';

    public function explicacion(): string
    {
        return match ($this) {
            self::ValorDistinto => 'El valor del contrato con sus adiciones no es el comprometido en sus RP.',
            self::InicioAntesDelRp => 'La fecha de inicio es anterior al primer RP. La ejecución exige el registro presupuestal (Decreto 111 de 1996, art. 71; Ley 80 de 1993, art. 41).',
            self::AdicionMayor => 'Las adiciones pasan del 50 % del valor inicial (Ley 80 de 1993, art. 40, parágrafo).',
            self::AdicionSinMarcar => 'Tiene el número y el contratista de otro contrato, pero se registró sin marcarlo como adición. El reporte la suma a ese contrato.',
            self::AdicionSinPrincipal => 'Es una adición, pero no se encontró su contrato.',
            self::RegistroRepetido => 'El mismo contrato está registrado dos veces con el mismo CDP. Su valor cuenta una sola vez.',
            self::NumeroRepetido => 'Otro contratista tiene un contrato con el mismo número en la vigencia. Si es una cesión o una adición, el registro no lo dice.',
            self::ContratistaDistinto => 'Uno de sus RP está a nombre de otro tercero.',
            self::FechasInvertidas => 'La fecha de terminación es anterior a la de inicio: revise el plazo.',
            self::OtraVigencia => 'Termina después del 31 de diciembre. Si no es una reserva o una vigencia futura autorizada, revise el plazo.',
            self::SinSupervisor => 'El registro no tiene supervisor.',
            self::SinSecop => 'El registro no tiene código SECOP.',
        };
    }
}
