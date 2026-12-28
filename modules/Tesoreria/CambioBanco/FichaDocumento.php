<?php

declare(strict_types=1);

namespace Modules\Tesoreria\CambioBanco;

/**
 * Cómo se llama y dónde se guarda un tipo de documento que mueve plata de una
 * cuenta bancaria. Los campos de la tabla son expresiones SQL sobre su alias
 * `r`: están escritas en TipoDocumento::ficha() y nunca vienen de la petición.
 */
final readonly class FichaDocumento
{
    /**
     * @param  string  $name  en singular: "Egreso"
     * @param  string  $article  "el egreso", para los mensajes
     * @param  string  $plural  "Egresos"
     * @param  string  $help  qué documentos son, para el menú
     * @param  bool  $isPayment  saca plata del banco: tiene forma de pago y la cuenta nueva necesita saldo
     * @param  int  $voucherType  `comprobante_cab.tipo_comp`; el comprobante lleva el número del documento
     * @param  string  $account  la cuenta contable del banco (o de la caja), o '' si solo guarda el número
     * @param  string  $bankNumber  el número de la cuenta en el banco, o '' si solo guarda la contable
     * @param  array{0: string, 1: string}|null  $movement  columna y valor que distinguen el documento de su reversión
     * @param  string  $withoutFunds  cuándo no pasó por un banco (sin situación de fondos)
     * @param  array{0: string, 1: string}|null  $related  rótulo y número del documento de donde viene
     * @param  string  $url  dónde se ve el documento, o '' si no tiene pantalla propia
     * @param  bool  $needsVoucher  false si puede existir sin comprobante contable
     */
    public function __construct(
        public string $name,
        public string $article,
        public string $plural,
        public string $help,
        public bool $isPayment,
        public int $voucherType,
        public string $table,
        public string $key,
        public string $value,
        public string $concept,
        public string $thirdParty,
        public string $account,
        public string $bankNumber,
        public string $auditFunction,
        public ?array $movement = null,
        public string $withoutFunds = '0',
        public string $method = "''",
        public string $reference = "''",
        public ?array $related = null,
        public string $url = '',
        public bool $needsVoucher = true,
    ) {
    }
}
