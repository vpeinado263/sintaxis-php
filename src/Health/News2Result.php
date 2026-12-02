<?php
declare(strict_types=1);

namespace Salud\Health;

/**
 * Resultado estructurado de una valoración NEWS2.
 */
final readonly class News2Result
{
    /**
     * @param array<string, int> $parameters Puntuación parcial por parámetro.
     */
    public function __construct(
        public int $total,
        public string $risk,
        public array $parameters,
        public bool $singleParameterThree,
    ) {
    }

    public function requiresEscalation(): bool
    {
        return $this->risk === 'Medio' || $this->risk === 'Alto' || $this->singleParameterThree;
    }

    public function clinicalResponse(): string
    {
        return match ($this->risk) {
            'Alto' => 'Evaluación de emergencia por equipo con competencias en cuidados críticos y monitorización continua.',
            'Medio' => 'Revisión urgente por un profesional con competencias clínicas y monitorización al menos horaria.',
            'Bajo-medio' => 'Comunicar al equipo médico responsable para que valore al paciente y defina la frecuencia de monitorización.',
            default => 'Mantener monitorización según protocolo (habitualmente cada 4-6 horas) y reevaluar si cambia el estado.',
        };
    }
}
