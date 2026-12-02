<?php
declare(strict_types=1);

namespace Salud\Tests\Support;

use PHPUnit\Framework\TestCase;
use Salud\Support\Request;

final class RequestTest extends TestCase
{
    protected function tearDown(): void
    {
        $_GET = [];
        $_POST = [];
        unset($_SERVER['REQUEST_METHOD']);
    }

    public function testLeeParametrosDePostCuandoElMetodoEsPost(): void
    {
        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['fc'] = '90';
        $_GET['fc'] = '80';

        self::assertSame(90, Request::int('fc'));
    }

    public function testLeeYRecortaTexto(): void
    {
        $_GET['nombre'] = '  Juan Pérez  ';

        self::assertSame('Juan Pérez', Request::text('nombre'));
    }

    public function testDevuelveNullParaTextoVacio(): void
    {
        $_GET['nombre'] = '   ';

        self::assertNull(Request::text('nombre'));
    }

    public function testRechazaTextoDemasiadoLargo(): void
    {
        $_GET['nombre'] = str_repeat('a', 121);

        self::assertNull(Request::text('nombre', 120));
    }

    public function testConvierteEnterosSoloConFormatoValido(): void
    {
        $_GET['fc'] = '88';
        $_GET['peso'] = '70.5';
        $_GET['malo'] = '12abc';

        self::assertSame(88, Request::int('fc'));
        self::assertNull(Request::int('peso'));
        self::assertNull(Request::int('malo'));
    }

    public function testConvierteDecimales(): void
    {
        $_GET['altura'] = '1.70';

        self::assertSame(1.70, Request::float('altura'));
    }

    public function testLeeBanderas(): void
    {
        $_GET['oxygen'] = '1';

        self::assertTrue(Request::flag('oxygen'));
        self::assertFalse(Request::flag('inexistente'));
    }

    public function testRestringeValoresPermitidos(): void
    {
        $_GET['consc'] = 'A';

        self::assertSame('A', Request::oneOf('consc', ['A', 'C', 'V', 'P', 'U']));
        self::assertNull(Request::oneOf('consc', ['M', 'F']));
    }
}
