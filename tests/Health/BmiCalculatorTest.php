<?php
declare(strict_types=1);

namespace Salud\Tests\Health;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Salud\Health\BmiCalculator;

final class BmiCalculatorTest extends TestCase
{
    public function testCalculaElImcRedondeadoADosDecimales(): void
    {
        $calculator = new BmiCalculator();

        self::assertSame(24.22, $calculator->calculate(70, 1.70));
    }

    #[DataProvider('bmiClassificationProvider')]
    public function testClasificaElImc(float $bmi, string $expected): void
    {
        self::assertSame($expected, (new BmiCalculator())->classify($bmi));
    }

    /**
     * @return array<string, array{float, string}>
     */
    public static function bmiClassificationProvider(): array
    {
        return [
            'bajo peso' => [18.49, 'Bajo peso'],
            'límite inferior normal' => [18.5, 'Normal'],
            'límite superior normal' => [24.99, 'Normal'],
            'límite inferior sobrepeso' => [25.0, 'Sobrepeso'],
            'límite superior sobrepeso' => [29.99, 'Sobrepeso'],
            'obesidad' => [30.0, 'Obesidad'],
        ];
    }

    public function testRechazaPesoNoPositivo(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new BmiCalculator())->calculate(0, 1.70);
    }

    public function testRechazaAlturaNoPositiva(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new BmiCalculator())->calculate(70, 0);
    }
}
