<?php
declare(strict_types=1);

namespace Salud\Health;

use Salud\Enum\ConsciousnessLevel;

/**
 * NEWS2 (National Early Warning Score 2), Royal College of Physicians.
 *
 * NOTA: la escala de SpO2 implementada es la escala 1 (paciente sin riesgo de
 * hipercapnia). La escala 2 (EPOC con retenedor de CO2) requiere valoración
 * clínica y no se aplica automáticamente.
 */
final class News2Score
{
    public function score(
        int $respiratoryRate,
        int $spo2,
        int $temperatureTenths,
        int $systolicBp,
        int $heartRate,
        ConsciousnessLevel $consciousness,
        bool $oxygenSupplement = false,
    ): int {
        return $this->assess(
            $respiratoryRate,
            $spo2,
            $temperatureTenths,
            $systolicBp,
            $heartRate,
            $consciousness,
            $oxygenSupplement,
        )->total;
    }

    public function assess(
        int $respiratoryRate,
        int $spo2,
        int $temperatureTenths,
        int $systolicBp,
        int $heartRate,
        ConsciousnessLevel $consciousness,
        bool $oxygenSupplement = false,
    ): News2Result {
        $this->assertPhysiologicalRange(
            $respiratoryRate,
            $spo2,
            $temperatureTenths,
            $systolicBp,
            $heartRate,
        );

        $parameters = [
            'respiratoryRate' => $this->respiratoryRateScore($respiratoryRate),
            'spo2' => $this->spo2Score($spo2),
            'oxygen' => $oxygenSupplement ? 2 : 0,
            'temperature' => $this->temperatureScore($temperatureTenths),
            'systolicBp' => $this->systolicBpScore($systolicBp),
            'heartRate' => $this->heartRateScore($heartRate),
            'consciousness' => $consciousness->score(),
        ];

        $total = (int) array_sum($parameters);
        $singleParameterThree = in_array(3, $parameters, true);

        return new News2Result(
            total: $total,
            risk: $this->risk($total, $singleParameterThree),
            parameters: $parameters,
            singleParameterThree: $singleParameterThree,
        );
    }

    /**
     * Riesgo agregado NEWS2. Un 3 aislado en un parámetro eleva el riesgo a
     * "bajo-medio" aunque el agregado sea bajo (regla del RCP).
     */
    public function risk(int $total, bool $singleParameterThree = false): string
    {
        if ($total < 0) {
            throw new \InvalidArgumentException('El score NEWS2 no puede ser negativo.');
        }

        return match (true) {
            $total >= 7 => 'Alto',
            $total >= 5 => 'Medio',
            $singleParameterThree => 'Bajo-medio',
            default => 'Bajo',
        };
    }

    private function respiratoryRateScore(int $respiratoryRate): int
    {
        return match (true) {
            $respiratoryRate <= 8, $respiratoryRate >= 25 => 3,
            $respiratoryRate <= 11 => 1,
            $respiratoryRate <= 20 => 0,
            default => 2,
        };
    }

    private function spo2Score(int $spo2): int
    {
        return match (true) {
            $spo2 <= 91 => 3,
            $spo2 <= 93 => 2,
            $spo2 <= 95 => 1,
            default => 0,
        };
    }

    private function temperatureScore(int $temperatureTenths): int
    {
        $temperature = $temperatureTenths / 10;

        return match (true) {
            $temperature <= 35.0 => 3,
            $temperature <= 36.0 => 1,
            $temperature <= 38.0 => 0,
            $temperature <= 39.0 => 1,
            default => 2,
        };
    }

    private function systolicBpScore(int $systolicBp): int
    {
        return match (true) {
            $systolicBp <= 90 => 3,
            $systolicBp <= 100 => 2,
            $systolicBp <= 110 => 1,
            $systolicBp <= 219 => 0,
            default => 3,
        };
    }

    private function heartRateScore(int $heartRate): int
    {
        return match (true) {
            $heartRate <= 40 => 3,
            $heartRate <= 50 => 1,
            $heartRate <= 90 => 0,
            $heartRate <= 110 => 1,
            $heartRate <= 130 => 2,
            default => 3,
        };
    }

    private function assertPhysiologicalRange(
        int $respiratoryRate,
        int $spo2,
        int $temperatureTenths,
        int $systolicBp,
        int $heartRate,
    ): void {
        if ($respiratoryRate < 0 || $respiratoryRate > 100) {
            throw new \InvalidArgumentException('Frecuencia respiratoria fuera de rango (0-100 rpm).');
        }
        if ($spo2 < 0 || $spo2 > 100) {
            throw new \InvalidArgumentException('SpO2 fuera de rango (0-100 %).');
        }
        if ($temperatureTenths < 200 || $temperatureTenths > 500) {
            throw new \InvalidArgumentException('Temperatura fuera de rango (20-50 °C).');
        }
        if ($systolicBp < 20 || $systolicBp > 300) {
            throw new \InvalidArgumentException('Presión sistólica fuera de rango (20-300 mmHg).');
        }
        if ($heartRate < 0 || $heartRate > 350) {
            throw new \InvalidArgumentException('Frecuencia cardíaca fuera de rango (0-350 bpm).');
        }
    }
}
