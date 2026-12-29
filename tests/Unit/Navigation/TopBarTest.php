<?php

declare(strict_types=1);

namespace Tests\Unit\Navigation;

use App\Navigation\TopBar;
use PHPUnit\Framework\TestCase;

final class TopBarTest extends TestCase
{
    public function test_the_entity_name_drops_the_capitals_but_keeps_connectors_lowercase(): void
    {
        $this->assertSame('Municipio de Cubarral', TopBar::entityName('MUNICIPIO DE CUBARRAL'));
        $this->assertSame('Alcaldía Municipal de San Martín de los Llanos', TopBar::entityName('ALCALDÍA MUNICIPAL DE SAN MARTÍN DE LOS LLANOS'));
    }

    public function test_a_connector_that_opens_the_name_is_capitalized(): void
    {
        $this->assertSame('La Macarena', TopBar::entityName('LA MACARENA'));
    }

    public function test_acronyms_stay_in_capitals(): void
    {
        $this->assertSame('Empresa de Servicios Públicos ESP', TopBar::entityName('empresa de servicios públicos esp'));
        $this->assertSame('Ideal 10 S.A.S.', TopBar::entityName('IDEAL 10 S.A.S.'));
    }

    public function test_extra_spaces_collapse_and_an_empty_name_stays_empty(): void
    {
        $this->assertSame('Municipio de Cubarral', TopBar::entityName('  MUNICIPIO   DE CUBARRAL '));
        $this->assertSame('', TopBar::entityName(''));
    }

    public function test_only_a_long_name_gives_way_to_a_real_acronym(): void
    {
        $long = 'SERVICIOS PUBLICOS DOMICILIARIOS DE EL CASTILLO S.A. E.S.P.';

        $this->assertSame('IMDERCUT', TopBar::shortEntityName($long, ' imdercut '));
        $this->assertSame('Municipio de Cubarral', TopBar::shortEntityName('MUNICIPIO DE CUBARRAL', 'MC'));
        foreach (['', '0', 'AGUAS DEL CASTILLO S'] as $notAnAcronym) {
            $this->assertSame(TopBar::entityName($long), TopBar::shortEntityName($long, $notAnAcronym));
        }
    }

    public function test_person_names_capitalize_each_word_with_accents(): void
    {
        $this->assertSame('Administrador', TopBar::personName('ADMINISTRADOR'));
        $this->assertSame('José Ñañez', TopBar::personName('JOSÉ ÑAÑEZ'));
    }
}
