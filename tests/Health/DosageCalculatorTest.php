<?php
declare(strict_types=1);

namespace Salud\Tests\Health;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Salud\Health\DosageCalculator;

final class DosageCalculatorTest extends TestCase
{
    public function testCalculaLaDosisPorPeso(): void
    {
        self::assertSame(350.0, (new DosageCalculator())->mgPerKg(70, 5));
    }

    public function testCalculaLaVelocidadDeInfusion(): void
    {
        self::assertSame(50.0, (new DosageCalculator())->infusionRateMlH(50, 1));
    }

    public function testRechazaConcentracionInvalida(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new DosageCalculator())->infusionRateMlH(50, 0);
    }

    public function testRechazaPesoInvalido(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new DosageCalculator())->mgPerKg(0, 5);
    }
}
