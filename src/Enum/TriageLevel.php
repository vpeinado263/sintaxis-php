<?php
declare(strict_types=1);

namespace Salud\Enum;

enum TriageLevel: string
{
    case Black = 'negro';
    case Red = 'rojo';
    case Orange = 'naranja';
    case Yellow = 'amarillo';
    case Green = 'verde';
    case Blue = 'azul';

    public function label(): string
    {
        return match ($this) {
            self::Black => 'NIVEL 0 - NEGRO (Fallecido / Paro cardiorrespiratorio)',
            self::Red => 'NIVEL 1 - ROJO (Resucitación)',
            self::Orange => 'NIVEL 2 - NARANJA (Emergencia)',
            self::Yellow => 'NIVEL 3 - AMARILLO (Urgencia)',
            self::Green => 'NIVEL 4 - VERDE (Urgencia menor)',
            self::Blue => 'NIVEL 5 - AZUL (No urgente)',
        };
    }

    public function waitTime(): string
    {
        return match ($this) {
            self::Black => 'No aplica',
            self::Red => 'Inmediato (0 minutos)',
            self::Orange => '10 a 15 minutos',
            self::Yellow => '30 a 60 minutos',
            self::Green => '120 minutos (2 horas)',
            self::Blue => '240 minutos (4 horas)',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Black => 'Sin signos de vida. Requiere confirmación médica y protocolo de fallecimiento.',
            self::Red => 'Riesgo vital inmediato. Requiere reanimación o atención en shock room.',
            self::Orange => 'Situación muy urgente. Taquicardia marcada o crisis hipertensiva sin daño agudo evidente.',
            self::Yellow => 'Paciente estable, pero con signos vitales alterados.',
            self::Green => 'Alteración leve. Sin riesgo inmediato.',
            self::Blue => 'Signos vitales dentro de parámetros normales. Consulta de control o rutina.',
        };
    }

    /**
     * Etiqueta breve para la escala visual de triage.
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Black => 'Negro · Crítico',
            self::Red => 'Rojo · Resucitación',
            self::Orange => 'Naranja · Emergencia',
            self::Yellow => 'Amarillo · Urgencia',
            self::Green => 'Verde · Urgencia menor',
            self::Blue => 'Azul · No urgente',
        };
    }

    /**
     * Etiqueta breve y comprensible para el paciente o familiar.
     */
    public function patientLabel(): string
    {
        return match ($this) {
            self::Black => 'Prioridad negra · situación crítica',
            self::Red => 'Prioridad roja · atención inmediata',
            self::Orange => 'Prioridad naranja · emergencia',
            self::Yellow => 'Prioridad amarilla · urgencia',
            self::Green => 'Prioridad verde · urgencia menor',
            self::Blue => 'Prioridad azul · no urgente',
        };
    }

    /**
     * Explicación en lenguaje claro de por qué se espera y cómo se prioriza.
     */
    public function patientExplanation(): string
    {
        return match ($this) {
            self::Black => 'No se detectan signos de vida. Se activa de inmediato el protocolo de reanimación y el aviso al equipo médico.',
            self::Red => 'Existe riesgo vital inmediato. Se atiende antes que a cualquier otra persona; no debe esperar.',
            self::Orange => 'La situación es muy urgente. Debe valorarse en los próximos 10 a 15 minutos.',
            self::Yellow => 'Es una urgencia que requiere atención en 30 a 60 minutos. No es una emergencia vital inmediata.',
            self::Green => 'Es una urgencia menor. La espera máxima orientativa es de 2 horas; se atiende antes a las personas más graves.',
            self::Blue => 'Con los datos introducidos no se detecta una urgencia. La espera máxima orientativa es de 4 horas; se atiende primero a los casos más graves.',
        };
    }
}