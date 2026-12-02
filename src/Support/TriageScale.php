<?php
declare(strict_types=1);

namespace Salud\Support;

use Salud\Enum\TriageLevel;

/**
 * Escala visual de prioridades de triage.
 *
 * Devuelve HTML ya escapado para poder reutilizarla en la pantalla de espera
 * y en los resultados, resaltando la prioridad calculada.
 */
final class TriageScale
{
    public static function render(?TriageLevel $current = null): string
    {
        $items = '';

        foreach (TriageLevel::cases() as $level) {
            $isCurrent = $level === $current;
            $classes = 'triage-item triage-' . $level->value;
            if ($isCurrent) {
                $classes .= ' is-current';
            }

            $items .= '<li class="' . Html::escape($classes) . '">'
                . '<span class="triage-dot" aria-hidden="true"></span>'
                . '<span class="triage-level">' . Html::escape($level->shortLabel()) . '</span>'
                . '<span class="triage-wait">' . Html::escape($level->waitTime()) . '</span>'
                . ($isCurrent ? '<span class="triage-current">Su prioridad</span>' : '')
                . '</li>';
        }

        return '<ol class="triage-scale" aria-label="Niveles de triage, de mayor a menor gravedad">'
            . $items
            . '</ol>';
    }
}
