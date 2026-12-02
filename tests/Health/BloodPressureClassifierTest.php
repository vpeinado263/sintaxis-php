<?php
declare(strict_types=1);

namespace Salud\Tests\Health;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Salud\Health\BloodPressureClassifier;

final class BloodPressureClassifierTest extends TestCase
{
    #[DataProvider('pressureProvider')]
    public function testClasificaLaPresionArterial(int $systolic, int $diastolic, string $expected): void
    {
        self::assertSame($expected, (new BloodPressureClassifier())->classify($systolic, $diastolic));
    }

    /**
     * @return array<string, array{int, int, string}>
     */
    public static function pressureProvider(): array
    {
        return [
            'hipotension sistolica' => [85, 55, 'Hipotensión'],
            'hipotension diastolica' => [119, 59, 'Hipotensión'],
            'normal 120/80' => [120, 80, 'Normal'],
            'normal limite' => [129, 80, 'Normal'],
            'elevada sistolica' => [130, 79, 'Presión elevada'],
            'elevada diastolica' => [120, 81, 'Presión elevada'],
            'elevada limite' => [139, 89, 'Presión elevada'],
            'grado 1 sistolica' => [140, 80, 'Hipertensión grado 1'],
            'grado 1 diastolica' => [125, 90, 'Hipertensión grado 1'],
            'grado 1 limite' => [159, 99, 'Hipertensión grado 1'],
            'grado 2 sistolica' => [160, 80, 'Hipertensión grado 2'],
            'grado 2 diastolica' => [130, 100, 'Hipertensión grado 2'],
            'grado 2 discordante' => [118, 105, 'Hipertensión grado 2'],
            'crisis por sistolica' => [185, 70, 'Crisis hipertensiva'],
            'crisis limite' => [180, 119, 'Crisis hipertensiva'],
            'crisis por diastolica' => [170, 120, 'Crisis hipertensiva'],
        ];
    }

    public function testRechazaPresionDiastolicaMayorOIgualQueLaSistolica(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new BloodPressureClassifier())->classify(120, 120);
    }

    public function testRechazaValoresFueraDeRango(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new BloodPressureClassifier())->classify(0, 0);
    }
}
