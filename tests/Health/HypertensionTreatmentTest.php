<?php
declare(strict_types=1);

namespace Salud\Tests\Health;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Salud\Health\BloodPressureClassifier;
use Salud\Health\HypertensionTreatment;

final class HypertensionTreatmentTest extends TestCase
{
    #[DataProvider('treatmentProvider')]
    public function testElEstadioCoincideConLaClasificacion(int $systolic, int $diastolic, string $expected): void
    {
        $recommendation = (new HypertensionTreatment())->recommend($systolic, $diastolic);

        self::assertSame($expected, $recommendation['estadio']);
        self::assertSame(
            (new BloodPressureClassifier())->classify($systolic, $diastolic),
            $recommendation['estadio'],
            'La recomendación no puede contradecir a la clasificación.',
        );
    }

    /**
     * @return array<string, array{int, int, string}>
     */
    public static function treatmentProvider(): array
    {
        return [
            'hipotension' => [85, 55, 'Hipotensión'],
            'normal' => [118, 76, 'Normal'],
            'normal 120/80' => [120, 80, 'Normal'],
            'elevada' => [125, 81, 'Presión elevada'],
            'grado 1' => [145, 95, 'Hipertensión grado 1'],
            'grado 1 por diastolica' => [120, 92, 'Hipertensión grado 1'],
            'grado 2' => [165, 105, 'Hipertensión grado 2'],
            'grado 2 discordante' => [118, 105, 'Hipertensión grado 2'],
            'crisis' => [185, 70, 'Crisis hipertensiva'],
        ];
    }

    public function testLaCrisisHipertensivaRecomiendaTratamientoIntravenoso(): void
    {
        $recommendation = (new HypertensionTreatment())->recommend(190, 110);

        self::assertSame('Crisis hipertensiva', $recommendation['estadio']);
        self::assertSame('Intravenosa', $recommendation['via']);
        self::assertStringContainsString('órgano blanco', $recommendation['conducta']);
    }

    public function testLaHipotensionNoRecomiendaAntihipertensivos(): void
    {
        $recommendation = (new HypertensionTreatment())->recommend(85, 55);

        self::assertSame('No indicado', $recommendation['farmaco']);
    }
}
