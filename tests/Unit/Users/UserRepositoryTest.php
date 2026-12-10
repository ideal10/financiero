<?php

declare(strict_types=1);

namespace Tests\Unit\Users;

use App\Users\UserRepository;
use PHPUnit\Framework\TestCase;
use Tests\Unit\ThrowawayDatabase;

final class UserRepositoryTest extends TestCase
{
    use ThrowawayDatabase;

    public function test_it_finds_a_user_name_by_identity_document(): void
    {
        $con = $this->throwawayDatabase();
        $con->query('CREATE TABLE usuarios (cc_usu VARCHAR(20), nom_usu VARCHAR(100))');
        $con->query("INSERT INTO usuarios VALUES ('1121', 'Carlos Vega')");

        $users = new UserRepository($con);

        $this->assertSame('Carlos Vega', $users->nameByDocument('1121'));
        $this->assertSame('', $users->nameByDocument("x' OR '1'='1"));
    }
}
