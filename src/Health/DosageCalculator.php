<?php
declare(strict_types=1);

namespace Salud\Health;

final class DosageCalculator
{
    public function mgPerKg(float $weightKg, float $mgPerKg): float
    {
        if ($weightKg <= 0 || $mgPerKg <= 0) {
            throw new \InvalidArgumentException('Valores deben ser positivos.');
        }
        return round($weightKg * $mgPerKg, 2);
    }

    public function infusionRateMlH(float $doseMgH, float $concentrationMgMl): float
    {
        if ($concentrationMgMl <= 0) {
            throw new \InvalidArgumentException('Concentración inválida.');
        }
        return round($doseMgH / $concentrationMgMl, 2);
    }
}
