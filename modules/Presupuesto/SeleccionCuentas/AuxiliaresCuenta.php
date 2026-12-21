<?php

declare(strict_types=1);

namespace Modules\Presupuesto\SeleccionCuentas;

/**
 * Los auxiliares de una cuenta de captura para una dependencia como los
 * envía la pantalla: si son por CPC y la lista de código y nombre. La lista
 * reemplaza a la guardada; vacía, la cuenta queda sin auxiliares.
 */
final readonly class AuxiliaresCuenta
{
    /**
     * @param  list<array{codigo_auxiliar: string, nombre: string}>  $auxiliares
     */
    public function __construct(
        public string $codigo,
        public string $dependencia,
        public bool $conCpc,
        public array $auxiliares,
    ) {
    }

    /**
     * Lee codigo, dependencia, cpc (1/0) y auxiliares[n][codigo_auxiliar|nombre],
     * y revisa cada auxiliar: código (solo letras y números; con CPC, el
     * grupo de 5 dígitos) sin repetir y nombre obligatorio. La legacy solo
     * revisaba el nombre del último auxiliar.
     *
     * @param  array<string, mixed>  $input
     *
     * @throws InvalidSeleccionCuentas
     */
    public static function fromInput(array $input, CatalogoPresupuestal $catalogo): self
    {
        $texto = static fn (mixed $valor): string => is_scalar($valor) ? trim((string) $valor) : '';
        $codigo = $texto($input['codigo'] ?? '');
        $dependencia = $texto($input['dependencia'] ?? '');
        $conCpc = $texto($input['cpc'] ?? '') === '1';
        if ($codigo === '' || $dependencia === '') {
            throw new InvalidSeleccionCuentas('Seleccione la dependencia y la cuenta.');
        }

        $auxiliares = [];
        $errores = [];
        $vistos = [];
        foreach (is_array($input['auxiliares'] ?? null) ? array_values($input['auxiliares']) : [] as $n => $fila) {
            $fila = is_array($fila) ? $fila : [];
            $auxiliar = $texto($fila['codigo_auxiliar'] ?? '');
            $nombre = preg_replace('/\s+/u', ' ', $texto($fila['nombre'] ?? '')) ?? '';
            $deFila = [];
            if (! preg_match($conCpc ? '/^\d{5}$/' : '/^[0-9A-Za-z]{1,20}$/', $auxiliar)) {
                $deFila[] = $conCpc ? 'El código debe ser un grupo CPC de 5 dígitos.' : 'El código solo lleva letras y números (hasta 20).';
            } elseif (isset($vistos[$auxiliar])) {
                $deFila[] = 'El código está repetido.';
            }
            $vistos[$auxiliar] = true;
            if ($nombre === '') {
                $deFila[] = 'El nombre es obligatorio.';
            } elseif (mb_strlen($nombre) > $catalogo->largoNombreAuxiliar()) {
                $deFila[] = 'El nombre no puede tener más de '.$catalogo->largoNombreAuxiliar().' caracteres.';
            }
            if ($deFila !== []) {
                $errores['auxiliares.'.$n] = $deFila;
            }
            $auxiliares[] = ['codigo_auxiliar' => $auxiliar, 'nombre' => $nombre];
        }
        if ($errores !== []) {
            throw new InvalidSeleccionCuentas('Por favor, revise los auxiliares.', $errores);
        }

        return new self($codigo, $dependencia, $conCpc, $auxiliares);
    }
}
