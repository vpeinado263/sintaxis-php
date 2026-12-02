<?php
declare(strict_types=1);

namespace Salud\Tests\Enum;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Salud\Enum\ConsciousnessLevel;
use Salud\Enum\TriageLevel;

final class EnumsTest extends TestCase
{
    #[DataProvider('triageLevelProvider')]
    public function testCadaNivelDeTriageTieneEtiquetaEsperaYDescripcion(TriageLevel $level): void
    {
        self::assertNotSame('', $level->label());
        self::assertNotSame('', $level->waitTime());
        self::assertNotSame('', $level->description());
        self::assertNotSame('', $level->shortLabel());
        self::assertNotSame('', $level->patientLabel());
        self::assertNotSame('', $level->patientExplanation());
    }

    /**
     * @return array<string, array{TriageLevel}>
     */
    public static function triageLevelProvider(): array
    {
        $data = [];
        foreach (TriageLevel::cases() as $level) {
            $data[$level->value] = [$level];
        }

        return $data;
    }

    public function testSoloAlertaPuntuaCeroEnAcvpu(): void
    {
        self::assertSame(0, ConsciousnessLevel::Alert->score());

        foreach (ConsciousnessLevel::cases() as $level) {
            if ($level !== ConsciousnessLevel::Alert) {
                self::assertSame(3, $level->score());
            }
        }
    }
}
