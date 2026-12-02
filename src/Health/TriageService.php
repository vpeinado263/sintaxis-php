<?php
declare(strict_types=1);

namespace Salud\Health;

use Salud\Enum\ConsciousnessLevel;
use Salud\Enum\TriageLevel;

/**
 * Clasificador heurístico de urgencia (5 niveles) para el ejercicio de triage.
 *
 * No implementa un sistema validado (Manchester, ESI, START) ni sustituye la
 * valoración de un profesional. Combina banderas rojas y signos vitales para
 * ordenar la prioridad de atención. Los umbrales de presión siguen la
 * clasificación ISH 2026 (normal hasta 129/80; elevada 130-139/80-89).
 */
final class TriageService
{
    public function classify(
        int $heartRate,
        ?int $systolic = null,
        ?int $diastolic = null,
        bool $sintomasGraves = false,
        bool $paroCardio = false,
        ?ConsciousnessLevel $consciousness = null,
        ?int $pain = null,
        ?int $respiratoryRate = null,
        ?int $spo2 = null,
    ): TriageLevel {
        $this->assertValid($heartRate, $systolic, $diastolic, $pain, $respiratoryRate, $spo2);

        $consciousness ??= ConsciousnessLevel::Alert;
        $pain ??= 0;
        $crisisHipertensiva = ($systolic !== null && $systolic >= 180)
            || ($diastolic !== null && $diastolic >= 120);

        if ($paroCardio) {
            return TriageLevel::Black;
        }

        if (
            $consciousness === ConsciousnessLevel::Unresponsive
            || $consciousness === ConsciousnessLevel::Pain
            || $pain >= 8
        ) {
            return TriageLevel::Red;
        }

        if ($sintomasGraves && ($heartRate >= 140 || $crisisHipertensiva)) {
            return TriageLevel::Red;
        }

        if (
            ($systolic !== null && $systolic < 90)
            || ($spo2 !== null && $spo2 < 90)
            || ($respiratoryRate !== null && $respiratoryRate <= 8)
        ) {
            return TriageLevel::Red;
        }

        if ($consciousness === ConsciousnessLevel::Confusion || $consciousness === ConsciousnessLevel::Voice) {
            return TriageLevel::Orange;
        }

        if (
            $heartRate >= 120
            || $crisisHipertensiva
            || ($spo2 !== null && $spo2 <= 93)
            || ($respiratoryRate !== null && $respiratoryRate >= 25)
        ) {
            return TriageLevel::Orange;
        }

        if (
            $heartRate >= 100
            || ($systolic !== null && $systolic >= 140)
            || ($diastolic !== null && $diastolic >= 90)
            || ($spo2 !== null && $spo2 <= 95)
            || ($respiratoryRate !== null && $respiratoryRate >= 21)
        ) {
            return TriageLevel::Yellow;
        }

        if (
            $heartRate >= 90
            || ($systolic !== null && $systolic >= 130)
            || ($diastolic !== null && $diastolic >= 81)
        ) {
            return TriageLevel::Green;
        }

        return TriageLevel::Blue;
    }

    private function assertValid(
        int $heartRate,
        ?int $systolic,
        ?int $diastolic,
        ?int $pain,
        ?int $respiratoryRate,
        ?int $spo2,
    ): void {
        if ($heartRate < 0 || $heartRate > 350) {
            throw new \InvalidArgumentException('Frecuencia cardíaca fuera de rango (0-350 bpm).');
        }
        if ($systolic !== null && ($systolic < 20 || $systolic > 300)) {
            throw new \InvalidArgumentException('Presión sistólica fuera de rango (20-300 mmHg).');
        }
        if ($diastolic !== null && ($diastolic < 10 || $diastolic > 200)) {
            throw new \InvalidArgumentException('Presión diastólica fuera de rango (10-200 mmHg).');
        }
        if ($systolic !== null && $diastolic !== null && $diastolic >= $systolic) {
            throw new \InvalidArgumentException('La presión diastólica debe ser menor que la sistólica.');
        }
        if ($pain !== null && ($pain < 0 || $pain > 10)) {
            throw new \InvalidArgumentException('El dolor debe estar entre 0 y 10.');
        }
        if ($respiratoryRate !== null && ($respiratoryRate < 0 || $respiratoryRate > 100)) {
            throw new \InvalidArgumentException('Frecuencia respiratoria fuera de rango (0-100 rpm).');
        }
        if ($spo2 !== null && ($spo2 < 0 || $spo2 > 100)) {
            throw new \InvalidArgumentException('SpO2 fuera de rango (0-100 %).');
        }
    }
}
