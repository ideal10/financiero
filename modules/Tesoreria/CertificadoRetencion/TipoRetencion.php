<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CertificadoRetencion;

/**
 * A quién le corresponde el dinero retenido (`tesoretenciones.destino`). Un
 * certificado es de un solo tipo, porque lo que dice la ley de cada uno es
 * distinto.
 */
enum TipoRetencion: string
{
    case Nacional = 'N';
    case Departamental = 'D';
    case Municipal = 'M';

    /**
     * @return array<string, string>  valor => nombre
     */
    public static function options(): array
    {
        return array_column(array_map(static fn (self $type): array => [$type->value, $type->label()], self::cases()), 1, 0);
    }

    public function label(): string
    {
        return match ($this) {
            self::Nacional => 'Nacional',
            self::Departamental => 'Departamental',
            self::Municipal => 'Municipal',
        };
    }

    /** El título del PDF. */
    public function title(): string
    {
        return match ($this) {
            self::Nacional => 'Certificado de retención en la fuente',
            self::Departamental => 'Certificado de retenciones departamentales',
            self::Municipal => 'Certificado de retenciones municipales',
        };
    }

    /**
     * Las notas al pie del PDF. Antes todos decían lo de la DIAN, también los
     * de estampillas y retención de ICA, que no se le consignan a ella.
     *
     * @param  string  $city  donde se consignó; '' si la entidad no la tiene configurada
     * @param  string  $year  el año gravable, o los años: "2025 y 2026"
     * @return list<string>
     */
    public function legends(string $entity, string $city, string $year): array
    {
        $noSignature = 'No requiere firma autógrafa (artículo 10 del Decreto 836 de 1991, compilado en el artículo 1.6.1.12.12 del Decreto 1625 de 2016).';

        return match ($this) {
            self::Nacional => [
                'El presente certificado se expide en concordancia con lo dispuesto en el artículo 381 del Estatuto Tributario.',
                'Las retenciones fueron consignadas oportunamente a nombre de la Dirección de Impuestos y Aduanas Nacionales (DIAN)'.($city === '' ? '' : ' en '.$city).'.',
                "Recuerde que puede estar obligado(a) a declarar renta por el año gravable {$year}. Más información en www.dian.gov.co.",
                $noSignature,
            ],
            self::Departamental => ["Las retenciones certificadas corresponden a tributos departamentales practicados por {$entity}. No son retención en la fuente a título de renta ni de IVA."],
            self::Municipal => ["Las retenciones certificadas corresponden a tributos municipales practicados por {$entity}. No son retención en la fuente a título de renta ni de IVA."],
        };
    }
}
