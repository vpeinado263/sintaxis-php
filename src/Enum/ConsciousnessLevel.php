<?php
declare(strict_types=1);

namespace Salud\Enum;

/**
 * Nivel de conciencia según la escala ACVPU usada por NEWS2.
 */
enum ConsciousnessLevel: string
{
    case Alert = 'A';
    case Confusion = 'C';
    case Voice = 'V';
    case Pain = 'P';
    case Unresponsive = 'U';

    /**
     * ACVPU puntúa 0 solo si el paciente está alerta; cualquier alteración
     * (nueva confusión, responde a voz, responde a dolor o no responde) suma 3.
     */
    public function score(): int
    {
        return $this === self::Alert ? 0 : 3;
    }

    public function label(): string
    {
        return match ($this) {
            self::Alert => 'Alerta',
            self::Confusion => 'Confusión de nueva aparición',
            self::Voice => 'Responde a la voz',
            self::Pain => 'Responde al dolor',
            self::Unresponsive => 'No responde',
        };
    }
}
