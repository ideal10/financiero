<?php

declare(strict_types=1);

namespace Modules\Planeacion\RadiografiaProyecto;

use Modules\Planeacion\SolicitudProyecto\EstadoSolicitud;

/**
 * Compara lo que un proyecto tiene en Planeación con su presupuesto y explica
 * cada diferencia. No corrige nada: dice dónde se hace.
 */
final readonly class Diagnostico
{
    /** Los certificados que se ofrecen abrir en un hallazgo. */
    private const int MAXIMO_ENLACES = 4;

    public function __construct(private Radiografia $proyecto)
    {
    }

    /**
     * Los errores primero, después las diferencias y al final lo pendiente.
     *
     * @return list<Hallazgo>
     */
    public function hallazgos(): array
    {
        $hallazgos = $this->delProyecto();
        $cambiosDeFuente = $this->proyecto->id === 0 ? [] : $this->cambiosDeFuente();
        foreach ($cambiosDeFuente as [$delBanco, $delPresupuesto]) {
            $hallazgos[] = $this->fuenteDistinta($delBanco, $delPresupuesto);
        }
        $explicados = array_merge([], ...array_map(static fn (array $par): array => [$par[0]->llave(), $par[1]->llave()], $cambiosDeFuente));
        foreach ($this->proyecto->rubros as $rubro) {
            if ($this->proyecto->id !== 0 && ! in_array($rubro->llave(), $explicados, true) && abs($rubro->diferencia()) >= 0.01) {
                $hallazgos[] = $this->diferencia($rubro);
            }
            array_push($hallazgos, ...$this->ejecucion($rubro));
        }
        array_push($hallazgos, ...$this->modificaciones(), ...$this->solicitudes());

        $orden = [Hallazgo::ERROR => 0, Hallazgo::AVISO => 1, Hallazgo::PENDIENTE => 2];
        usort($hallazgos, static fn (Hallazgo $uno, Hallazgo $otro): int => $orden[$uno->nivel] <=> $orden[$otro->nivel]);

        return $hallazgos;
    }

    /**
     * @return list<Hallazgo>
     */
    private function delProyecto(): array
    {
        $proyecto = $this->proyecto;
        if ($proyecto->id === 0) {
            return [new Hallazgo(
                Hallazgo::ERROR,
                'El proyecto tiene presupuesto y no está en el banco de proyectos',
                '',
                $proyecto->presupuesto()->definitivo(),
                "Presupuesto creó rubros con el BPIN {$proyecto->bpin}, pero Planeación no lo tiene registrado. Puede ser un proyecto anterior, uno que se reemplazó por otro o un BPIN mal escrito.",
                'Si el proyecto sigue vigente, créelo e inscríbalo con ese mismo BPIN. Si se reemplazó, traslade en Presupuesto lo que le quede al BPIN correcto. Mientras tanto no se puede solicitar ni certificar.',
                [Enlace::crearProyecto(), Enlace::modificacion(false, 0, 0, 'Trasladar en Presupuesto')],
            )];
        }
        $hallazgos = [];
        if (! $proyecto->activo) {
            $hallazgos[] = new Hallazgo(Hallazgo::ERROR, 'El proyecto está anulado en el banco', '', 0.0, 'Uno anulado no se puede solicitar, aunque tenga presupuesto.', 'Uno anulado no se reactiva: si hace falta, cree otro con el mismo BPIN.', [Enlace::banco($proyecto->id)]);
        } elseif (! $proyecto->inscrito) {
            $hallazgos[] = new Hallazgo(Hallazgo::ERROR, 'El proyecto no está inscrito', '', 0.0, 'Solo los proyectos inscritos aparecen en la solicitud.', 'Inscríbalo para poder solicitar sus recursos.', [Enlace::inscribir()]);
        }

        return $hallazgos;
    }

    /**
     * El mismo valor en el mismo indicador, con una fuente en el banco y otra
     * en Presupuesto.
     *
     * @return list<array{RubroProyecto, RubroProyecto}>
     */
    private function cambiosDeFuente(): array
    {
        $soloBanco = array_filter($this->proyecto->rubros, static fn (RubroProyecto $rubro): bool => (float) $rubro->proyectado > 0 && $rubro->presupuesto->definitivo() == 0.0);
        $soloPresupuesto = array_filter($this->proyecto->rubros, static fn (RubroProyecto $rubro): bool => ! $rubro->estaEnElBanco() && $rubro->presupuesto->definitivo() > 0);
        $pares = [];
        foreach ($soloBanco as $delBanco) {
            foreach ($soloPresupuesto as $posicion => $delPresupuesto) {
                if ($delBanco->dependencia === $delPresupuesto->dependencia && $delBanco->indicador === $delPresupuesto->indicador && abs((float) $delBanco->proyectado - $delPresupuesto->presupuesto->definitivo()) < 0.01) {
                    $pares[] = [$delBanco, $delPresupuesto];
                    unset($soloPresupuesto[$posicion]);

                    break;
                }
            }
        }

        return $pares;
    }

    private function fuenteDistinta(RubroProyecto $delBanco, RubroProyecto $delPresupuesto): Hallazgo
    {
        return new Hallazgo(
            Hallazgo::AVISO,
            'La fuente del banco no es la de Presupuesto',
            "Indicador {$delBanco->indicador}: {$delBanco->fuente} ({$delBanco->medioPago}) en el banco, {$delPresupuesto->fuente} ({$delPresupuesto->medioPago}) en Presupuesto",
            (float) $delBanco->proyectado,
            'El indicador tiene el mismo valor en los dos lados con fuentes distintas: parece un solo recurso al que le cambiaron la fuente en uno de ellos.',
            'Confirme cuál es la fuente correcta. Casi siempre es la de Presupuesto, porque con ella se ejecuta: cámbiela en el banco. Si no, haga el traslado en Presupuesto.',
            [Enlace::banco($this->proyecto->id), Enlace::modificacion(false, 0, 0, 'Trasladar en Presupuesto')],
        );
    }

    private function diferencia(RubroProyecto $rubro): Hallazgo
    {
        $diferencia = $rubro->diferencia();
        $valor = self::dinero(abs($diferencia));
        $banco = Enlace::banco($this->proyecto->id);
        $presupuesto = Enlace::modificacion(false, 0, 0, 'Modificar en Presupuesto');
        if (! $rubro->estaEnElBanco()) {
            return new Hallazgo(
                Hallazgo::AVISO,
                'El recurso está en Presupuesto y no en el banco',
                $rubro->nombre(),
                abs($diferencia),
                "Presupuesto tiene {$valor} en este recurso".$this->origen($rubro, -$diferencia).'. El banco no lo tiene, así que no aparece en la solicitud.',
                'Agréguelo en el banco, en la meta que corresponda. Si no es de este proyecto, trasládelo en Presupuesto.',
                [$banco, ...$this->actos($rubro, -$diferencia), $presupuesto],
            );
        }
        if (abs($diferencia - $rubro->porIncorporar) < 0.01) {
            return new Hallazgo(
                Hallazgo::AVISO,
                'El banco ya tiene la modificación y Presupuesto todavía no',
                $rubro->nombre(),
                abs($diferencia),
                "La diferencia de {$valor} es la modificación que hizo Planeación y que Presupuesto no ha registrado.",
                'Registre la modificación en Presupuesto, enlazada al acto de Planeación.',
                [$presupuesto],
            );
        }
        if ($rubro->presupuesto->definitivo() == 0.0 && $diferencia > 0) {
            $origen = $this->origen($rubro, -$diferencia);

            return new Hallazgo(
                Hallazgo::AVISO,
                'El recurso está en el banco y Presupuesto no tiene nada',
                $rubro->nombre(),
                $diferencia,
                "El banco tiene {$valor} y el presupuesto definitivo es cero".($origen !== '' ? $origen : ': nunca se incorporó, o salió completo por una modificación').'.',
                'Si el recurso existe, registre su adición o traslado en Presupuesto. Si ya no existe, quítelo o póngalo en cero en el banco.',
                [$banco, ...$this->actos($rubro, -$diferencia), $presupuesto],
            );
        }
        $origen = $this->origen($rubro, -$diferencia);

        return new Hallazgo(
            Hallazgo::AVISO,
            $diferencia > 0 ? 'El banco tiene más que Presupuesto' : 'Presupuesto tiene más que el banco',
            $rubro->nombre(),
            abs($diferencia),
            'El banco tiene '.self::dinero((float) $rubro->proyectado).' y el presupuesto definitivo es '.self::dinero($rubro->presupuesto->definitivo()).": {$valor} de diferencia".($origen !== '' ? $origen : '. Ninguna modificación de Presupuesto vale eso; pueden ser varias, o el valor inicial').'.',
            $origen !== ''
                ? 'El movimiento de Presupuesto no se llevó al banco: actualice allí el valor del recurso. Si el movimiento está mal, corríjalo en Presupuesto.'
                : 'Revise en la pestaña Modificaciones cuáles faltan en el banco y actualice el valor. Si el correcto es el del banco, registre la modificación en Presupuesto.',
            [$banco, ...$this->actos($rubro, -$diferencia), $presupuesto],
        );
    }

    /**
     * Los movimientos de Presupuesto que explican la diferencia: uno por ese
     * valor o, si no hay, todos los del rubro si juntos la suman.
     *
     * @return list<ModificacionRubro>
     */
    private function causa(RubroProyecto $rubro, float $movimiento): array
    {
        $delRubro = array_values(array_filter($this->proyecto->modificaciones, static fn (ModificacionRubro $modificacion): bool => ! $modificacion->planeacion && $modificacion->rubro === $rubro->llave()));
        foreach ($delRubro as $modificacion) {
            if (abs($modificacion->movimiento() - $movimiento) < 0.01) {
                return [$modificacion];
            }
        }
        $suma = array_sum(array_map(static fn (ModificacionRubro $modificacion): float => $modificacion->movimiento(), $delRubro));

        return $delRubro !== [] && abs($suma - $movimiento) < 0.01 ? $delRubro : [];
    }

    private function origen(RubroProyecto $rubro, float $movimiento): string
    {
        $causa = $this->causa($rubro, $movimiento);

        return match (count($causa)) {
            0 => '',
            1 => ". Coincide con {$this->enPalabras($causa[0])}",
            default => '. Coincide con la suma de sus '.count($causa).' modificaciones en Presupuesto',
        };
    }

    private function enPalabras(ModificacionRubro $modificacion): string
    {
        $articulo = in_array($modificacion->nombre(), ['Adición', 'Reducción'], true) ? 'la' : 'el';

        return "{$articulo} ".mb_strtolower($modificacion->nombre())." del acto {$modificacion->consecutivo} de Presupuesto (".self::fecha($modificacion->fecha).')';
    }

    /**
     * @return list<Enlace>
     */
    private function actos(RubroProyecto $rubro, float $movimiento): array
    {
        $enlaces = [];
        foreach ($this->causa($rubro, $movimiento) as $modificacion) {
            $enlaces[$modificacion->acto.'|'.$modificacion->tipo->value] = $modificacion->enlace();
        }

        return array_slice(array_values($enlaces), 0, self::MAXIMO_ENLACES);
    }

    /**
     * @return list<Hallazgo>
     */
    private function ejecucion(RubroProyecto $rubro): array
    {
        $presupuesto = $rubro->presupuesto;
        $definitivo = $presupuesto->definitivo();
        $hallazgos = [];
        if ($rubro->certificado - max(0.0, $definitivo) >= 0.01) {
            $sobra = round($rubro->certificado - max(0.0, $definitivo), 2);
            $hallazgos[] = new Hallazgo(
                Hallazgo::ERROR,
                'Se certificó más que el presupuesto',
                $rubro->nombre(),
                $sobra,
                'Hay certificados por '.self::dinero($rubro->certificado).' y el presupuesto definitivo es '.self::dinero($definitivo).'. Pasa si se certificó con otra fuente del mismo indicador, o antes de que Presupuesto redujera el recurso.',
                'Si falta la adición o el traslado, regístrelo en Presupuesto. Si se certificó con la fuente equivocada, anule el certificado y expídalo con la correcta. Mientras tanto el disponible sale negativo y no deja certificar más.',
                [Enlace::modificacion(false, 0, 0, 'Modificar en Presupuesto'), ...$this->certificados($rubro)],
            );
        }
        if ($presupuesto->cdp - max(0.0, $definitivo) >= 0.01) {
            $hallazgos[] = new Hallazgo(
                Hallazgo::ERROR,
                'Los CDP superan el presupuesto',
                $rubro->nombre(),
                round($presupuesto->cdp - max(0.0, $definitivo), 2),
                'Hay CDP por '.self::dinero($presupuesto->cdp).' y el presupuesto definitivo es '.self::dinero($definitivo).'. Casi siempre se redujo o se trasladó el recurso después de expedirlos.',
                'Registre en Presupuesto la adición o el traslado que falta, o libere lo que no se va a usar de los CDP (pestaña Ejecución).',
                [Enlace::modificacion(false, 0, 0, 'Modificar en Presupuesto')],
            );
        }
        if ($presupuesto->cdp - $rubro->certificado >= 0.01) {
            $hallazgos[] = new Hallazgo(
                Hallazgo::AVISO,
                'Hay CDP sin certificado de proyecto',
                $rubro->nombre(),
                round($presupuesto->cdp - $rubro->certificado, 2),
                'Los CDP suman '.self::dinero($presupuesto->cdp).' y lo certificado '.self::dinero($rubro->certificado).'. El CDP se expidió sin certificado, o con uno de otra fuente.',
                'El disponible ya descuenta los CDP, así que el saldo está bien. Si un CDP no tiene RP, libérelo, certifique con la fuente correcta y expídalo de nuevo. Si ya tiene RP, déjelo como está. En adelante, certifique antes de pedir el CDP.',
            );
        }
        foreach ([
            ['Hay más RP que CDP', $presupuesto->rp, $presupuesto->cdp, 'los RP', 'los CDP'],
            ['Hay más obligaciones que RP', $presupuesto->cxp, $presupuesto->rp, 'las obligaciones', 'los RP'],
            ['Hay más pagos que obligaciones', $presupuesto->egreso, $presupuesto->cxp, 'los pagos', 'las obligaciones'],
        ] as [$titulo, $mayor, $menor, $unos, $otros]) {
            if (round($mayor - $menor, 2) >= 0.01) {
                $hallazgos[] = new Hallazgo(Hallazgo::ERROR, $titulo, $rubro->nombre(), round($mayor - $menor, 2), ucfirst($unos).' suman '.self::dinero($mayor).' y '.$otros.' '.self::dinero($menor).'. Un documento quedó en otro rubro, o se reversó uno sin reversar los que salieron de él.', 'Busque el documento en la pestaña Ejecución y corríjalo en su módulo.');
            }
        }

        return $hallazgos;
    }

    /**
     * Los certificados vigentes del rubro, del más nuevo al más antiguo.
     *
     * @return list<Enlace>
     */
    private function certificados(RubroProyecto $rubro): array
    {
        $enlaces = [];
        foreach ($this->proyecto->solicitudes as $solicitud) {
            if ($solicitud->certificado > 0 && isset($solicitud->rubros[$rubro->llave()])) {
                $enlaces[$solicitud->certificado] = Enlace::certificado($solicitud->certificado, $solicitud->vigenciaCertificado);
            }
        }
        krsort($enlaces);

        return array_slice(array_values($enlaces), 0, self::MAXIMO_ENLACES);
    }

    /**
     * Lo que Presupuesto no ha registrado de Planeación, o registró con otro valor.
     *
     * @return list<Hallazgo>
     */
    private function modificaciones(): array
    {
        $hallazgos = [];
        foreach ($this->proyecto->rubros as $rubro) {
            // Si el banco ya la tiene, lo dice la diferencia.
            if ($rubro->porIncorporar == 0.0 || abs($rubro->diferencia() - $rubro->porIncorporar) < 0.01) {
                continue;
            }
            $hallazgos[] = new Hallazgo(
                Hallazgo::AVISO,
                'Presupuesto no ha registrado una modificación de Planeación',
                $rubro->nombre(),
                abs($rubro->porIncorporar),
                'Planeación '.($rubro->porIncorporar > 0 ? 'le agregó ' : 'le quitó ').self::dinero(abs($rubro->porIncorporar)).'. El disponible para solicitar ya lo cuenta, pero no se puede certificar hasta que esté en Presupuesto.',
                'En Presupuesto, abra la modificación del acto y enlácelo con el de Planeación: trae los rubros. El banco ya la tiene; si su valor no cuadra, revíselo allí.',
                [Enlace::modificacion(false, 0, 0, 'Registrar en Presupuesto'), Enlace::banco($this->proyecto->id)],
            );
        }
        foreach ($this->proyecto->modificaciones as $enPlaneacion) {
            if (! $enPlaneacion->planeacion) {
                continue;
            }
            $iguales = array_values(array_filter($this->proyecto->modificaciones, static fn (ModificacionRubro $otra): bool => ! $otra->planeacion
                && $otra->actoPlaneacion === $enPlaneacion->acto && $otra->tipo === $enPlaneacion->tipo && $otra->contracredito === $enPlaneacion->contracredito && $otra->rubro === $enPlaneacion->rubro));
            $enPresupuesto = round(array_sum(array_column($iguales, 'valor')), 2);
            if ($iguales === [] || abs($enPresupuesto - $enPlaneacion->valor) < 0.01) {
                continue;
            }
            $hallazgos[] = new Hallazgo(
                Hallazgo::AVISO,
                'La modificación tiene otro valor en Presupuesto',
                "{$enPlaneacion->nombre()}: indicador {$enPlaneacion->indicador}, fuente {$enPlaneacion->fuente} ({$enPlaneacion->medioPago})",
                abs(round($enPresupuesto - $enPlaneacion->valor, 2)),
                "El acto {$enPlaneacion->consecutivo} de Planeación dice ".self::dinero($enPlaneacion->valor)." y el acto {$iguales[0]->consecutivo} de Presupuesto, enlazado a él, ".self::dinero($enPresupuesto).'. Para el disponible vale el de Presupuesto.',
                'Corrija el que esté mal para que los dos digan lo mismo. Si el acto está finalizado, primero hay que quitarle el finalizado.',
                [$enPlaneacion->enlace(), $iguales[0]->enlace()],
            );
        }

        return $hallazgos;
    }

    /**
     * @return list<Hallazgo>
     */
    private function solicitudes(): array
    {
        $hallazgos = [];
        foreach ($this->proyecto->solicitudes as $solicitud) {
            if (! $solicitud->sinCertificar()) {
                continue;
            }
            $vencida = $solicitud->estado === EstadoSolicitud::Vencida;
            $hallazgos[] = new Hallazgo(
                Hallazgo::PENDIENTE,
                $vencida ? "La solicitud {$solicitud->numero} venció sin certificarse" : "La solicitud {$solicitud->numero} está por certificar",
                '',
                $solicitud->valor(),
                $vencida ? 'Pasaron los 120 días que tenía. No aparta presupuesto.' : 'Vence el '.self::fecha($solicitud->vencimiento).'. Mientras no se certifique no aparta presupuesto: otra solicitud puede usarlo.',
                $vencida ? 'Cámbiele la fecha si todavía se necesita, o anúlela.' : 'Certifíquela, o anúlela si ya no se necesita.',
                $vencida ? [Enlace::solicitud($solicitud->numero)] : [Enlace::certificar($solicitud->numero), Enlace::solicitud($solicitud->numero)],
            );
        }

        return $hallazgos;
    }

    private static function dinero(float $valor): string
    {
        return ($valor < 0 ? '-$' : '$').number_format(abs($valor), 2);
    }

    private static function fecha(string $fecha): string
    {
        return implode('/', array_reverse(explode('-', substr($fecha, 0, 10))));
    }
}
