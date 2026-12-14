<?php

namespace Tests\Unit;

use App\Support\Rut;
use PHPUnit\Framework\TestCase;

class RutTest extends TestCase
{
    public function test_normaliza(): void
    {
        $this->assertSame('76123456-K', Rut::normalizar('76.123.456-k'));
        $this->assertSame('11111111-1', Rut::normalizar(' 11.111.111-1 '));
    }

    public function test_valida_digito_verificador(): void
    {
        $this->assertTrue(Rut::esValido('11.111.111-1'));
        $this->assertTrue(Rut::esValido('12.345.678-5'));
        $this->assertFalse(Rut::esValido('12.345.678-9'));
        $this->assertFalse(Rut::esValido('abc'));
    }
}
