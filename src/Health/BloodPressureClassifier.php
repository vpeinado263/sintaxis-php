<?php
declare(strict_types=1);

namespace Salud\Health;

/**
 * Clasificación de presión arterial en adultos según la guía ISH 2026.
 *
 * Categorías de consulta estandarizada:
 *   - Normal: 90-129 / 60-80 mmHg (120/80 es normal).
 *   - Presión elevada: 130-139 / 81-89 mmHg (o 130-139 de sistólica).
 *   - Hipertensión grado 1: 140-159 / 90-99 mmHg.
 *   - Hipertensión grado 2: >= 160/100 mmHg.
 *   - Crisis hipertensiva: >= 180/120 mmHg.
 *
 * Se evalúan sistólica y diastólica de forma independiente y se toma la
 * categoría más alta, de modo que valores discordantes (p. ej. 118/95) no
 * queden subclasificados.
 */
final class BloodPressureClassifier
{
    public const SOURCE = 'Guía ISH 2026 de hipertensión arterial';

    public function classify(int $systolic, int $diastolic): string
    {
        $this->assertValid($systolic, $diastolic);

        if ($systolic < 90 || $diastolic < 60) {
            return 'Hipotensión';
        }
        if ($systolic >= 180 || $diastolic >= 120) {
            return 'Crisis hipertensiva';
        }
        if ($systolic >= 160 || $diastolic >= 100) {
            return 'Hipertensión grado 2';
        }
        if ($systolic >= 140 || $diastolic >= 90) {
            return 'Hipertensión grado 1';
        }
        if ($systolic >= 130 || $diastolic >= 81) {
            return 'Presión elevada';
        }

        return 'Normal';
    }

    private function assertValid(int $systolic, int $diastolic): void
    {
        if ($systolic < 20 || $systolic > 300) {
            throw new \InvalidArgumentException('Presión sistólica fuera de rango (20-300 mmHg).');
        }
        if ($diastolic < 10 || $diastolic > 200) {
            throw new \InvalidArgumentException('Presión diastólica fuera de rango (10-200 mmHg).');
        }
        if ($diastolic >= $systolic) {
            throw new \InvalidArgumentException('La presión diastólica debe ser menor que la sistólica.');
        }
    }
}
