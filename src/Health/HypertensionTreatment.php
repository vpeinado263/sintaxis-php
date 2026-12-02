<?php
declare(strict_types=1);

namespace Salud\Health;

/**
 * Recomendación farmacológica de apoyo para hipertensión arterial en adultos.
 *
 * El estadio se delega en BloodPressureClassifier para que la clasificación y
 * la recomendación no puedan divergir. Material educativo: no sustituye el
 * juicio clínico ni la valoración de daño de órgano blanco.
 */
final class HypertensionTreatment
{
    public const SOURCE = BloodPressureClassifier::SOURCE;

    public function __construct(
        private readonly BloodPressureClassifier $classifier = new BloodPressureClassifier(),
    ) {
    }

    /**
     * @return array{estadio: string, farmaco: string, dosis: string, via: string, conducta: string}
     */
    public function recommend(int $systolic, int $diastolic): array
    {
        $classification = $this->classifier->classify($systolic, $diastolic);

        return match ($classification) {
            'Hipotensión' => [
                'estadio' => $classification,
                'farmaco' => 'No indicado',
                'dosis' => '-',
                'via' => '-',
                'conducta' => 'Suspender antihipertensivos y evaluar la causa (sangrado, sepsis, deshidratación, fármacos).',
            ],
            'Crisis hipertensiva' => [
                'estadio' => $classification,
                'farmaco' => 'Labetalol o nicardipino',
                'dosis' => 'Labetalol 20 mg IV en bolo; nicardipino 5 mg/h en infusión',
                'via' => 'Intravenosa',
                'conducta' => 'Evaluar de inmediato daño agudo de órgano blanco; con ≥180/120 mmHg y daño es una emergencia hipertensiva.',
            ],
            'Hipertensión grado 2' => [
                'estadio' => $classification,
                'farmaco' => 'IECA o ARA-II + calcioantagonista',
                'dosis' => 'Ej.: valsartán 80 mg + amlodipina 5 mg, 1 comprimido/día',
                'via' => 'Oral',
                'conducta' => 'Iniciar dos fármacos en un solo comprimido, confirmar con automedida/MAPA y controlar en 1 mes.',
            ],
            'Hipertensión grado 1' => [
                'estadio' => $classification,
                'farmaco' => 'IECA o ARA-II + calcioantagonista a dosis bajas',
                'dosis' => 'Ej.: enalapril 5 mg + amlodipina 2,5 mg, 1 comprimido/día',
                'via' => 'Oral',
                'conducta' => 'Iniciar dos fármacos en un solo comprimido; reforzar estilo de vida y controlar en 1 mes.',
            ],
            'Presión elevada' => [
                'estadio' => $classification,
                'farmaco' => 'No requiere de entrada si el riesgo es bajo',
                'dosis' => '-',
                'via' => '-',
                'conducta' => 'Confirmar fuera de la consulta; 3 meses de cambios en el estilo de vida y valorar monoterapia si el riesgo cardiovascular es alto.',
            ],
            default => [
                'estadio' => $classification,
                'farmaco' => 'No requiere',
                'dosis' => '-',
                'via' => '-',
                'conducta' => 'Mantener hábitos saludables y control anual de la presión arterial.',
            ],
        };
    }
}
