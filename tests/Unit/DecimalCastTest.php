<?php

namespace Tests\Unit;

use App\Casts\Decimal;
use Illuminate\Database\Eloquent\Model;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

class DecimalCastTest extends TestCase
{
    private function cast(?int $escala = 4): Decimal
    {
        return new Decimal($escala);
    }

    #[Test]
    public function agrega_el_cero_que_quita_sql_server(): void
    {
        $modelo = new class extends Model {};

        $this->assertSame('0.1200', $this->cast()->get($modelo, 'x', '.1200', []));
        $this->assertSame('-0.5000', $this->cast()->get($modelo, 'x', '-.5', []));
        $this->assertSame('512.2500', $this->cast()->get($modelo, 'x', '512.25', []));
        $this->assertNull($this->cast()->get($modelo, 'x', null, []));
    }

    #[Test]
    public function guarda_texto_exacto_con_la_escala_de_la_columna(): void
    {
        $modelo = new class extends Model {};

        $this->assertSame('0.125000', $this->cast(6)->set($modelo, 'x', '0.125', []));
        $this->assertSame('0.1000', $this->cast()->set($modelo, 'x', 0.1, []));
        $this->assertNull($this->cast()->set($modelo, 'x', '', []));
    }
}
