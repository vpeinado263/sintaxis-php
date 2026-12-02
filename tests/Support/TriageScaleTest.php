<?php
declare(strict_types=1);

namespace Salud\Tests\Support;

use PHPUnit\Framework\TestCase;
use Salud\Enum\TriageLevel;
use Salud\Support\TriageScale;

final class TriageScaleTest extends TestCase
{
    public function testIncluyeTodosLosNivelesDeTriage(): void
    {
        $html = TriageScale::render();

        foreach (TriageLevel::cases() as $level) {
            self::assertStringContainsString($level->shortLabel(), $html);
            self::assertStringContainsString($level->waitTime(), $html);
        }
    }

    public function testResaltaLaPrioridadActual(): void
    {
        $html = TriageScale::render(TriageLevel::Orange);

        self::assertStringContainsString('triage-naranja is-current', $html);
        self::assertStringContainsString('Su prioridad', $html);
    }

    public function testSinPrioridadActualNoMuestraEtiquetaDePrioridad(): void
    {
        self::assertStringNotContainsString('Su prioridad', TriageScale::render());
    }
}
