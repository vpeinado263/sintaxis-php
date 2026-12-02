<?php
declare(strict_types=1);

namespace Salud\Health;

final class BmiCalculator
{
    public function calculate(float $weightKg, float $heightMeters): float
    {
        if ($weightKg <= 0 || $heightMeters <= 0) {
            throw new \InvalidArgumentException('Peso y altura deben ser positivos.');
        }
        return round($weightKg / ($heightMeters * $heightMeters), 2);
    }

    public function classify(float $bmi): string
    {
        return match (true) {
            $bmi < 18.5 => 'Bajo peso',
            $bmi < 25.0 => 'Normal',
            $bmi < 30.0 => 'Sobrepeso',
            default => 'Obesidad',
        };
    }
}
