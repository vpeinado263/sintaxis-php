<?php
declare(strict_types=1);

namespace Salud\Tests\Health;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Salud\Enum\ConsciousnessLevel;
use Salud\Health\News2Score;

final class News2ScoreTest extends TestCase
{
    public function testUnPacienteEstablePuntuaCero(): void
    {
        self::assertSame(0, $this->score(consciousness: ConsciousnessLevel::Alert));
    }

    #[DataProvider('alteredConsciousnessProvider')]
    public function testCualquierAlteracionDeConcienciaSumaTres(ConsciousnessLevel $level): void
    {
        self::assertSame(3, $this->score(consciousness: $level));
    }

    /**
     * @return array<string, array{ConsciousnessLevel}>
     */
    public static function alteredConsciousnessProvider(): array
    {
        return [
            'confusion' => [ConsciousnessLevel::Confusion],
            'responde a la voz' => [ConsciousnessLevel::Voice],
            'responde al dolor' => [ConsciousnessLevel::Pain],
            'no responde' => [ConsciousnessLevel::Unresponsive],
        ];
    }

    public function testElOxigenoSuplementarioSumaDos(): void
    {
        self::assertSame(2, $this->score(oxygenSupplement: true));
    }

    public function testElScoreAgregadoSeDesglosaPorParametro(): void
    {
        $result = (new News2Score())->assess(
            25,
            91,
            350,
            90,
            131,
            ConsciousnessLevel::Unresponsive,
            true,
        );

        self::assertSame(3, $result->parameters['respiratoryRate']);
        self::assertSame(3, $result->parameters['spo2']);
        self::assertSame(2, $result->parameters['oxygen']);
        self::assertSame(3, $result->parameters['temperature']);
        self::assertSame(3, $result->parameters['systolicBp']);
        self::assertSame(3, $result->parameters['heartRate']);
        self::assertSame(3, $result->parameters['consciousness']);
        self::assertSame(20, $result->total);
        self::assertSame('Alto', $result->risk);
        self::assertTrue($result->singleParameterThree);
        self::assertTrue($result->requiresEscalation());
    }

    #[DataProvider('riskProvider')]
    public function testClasificaElRiesgoAgregado(int $total, bool $singleThree, string $expected): void
    {
        self::assertSame($expected, (new News2Score())->risk($total, $singleThree));
    }

    /**
     * @return array<string, array{int, bool, string}>
     */
    public static function riskProvider(): array
    {
        return [
            'sin alteraciones' => [0, false, 'Bajo'],
            'bajo' => [4, false, 'Bajo'],
            'tres aislado' => [3, true, 'Bajo-medio'],
            'medio' => [5, false, 'Medio'],
            'medio con tres' => [5, true, 'Medio'],
            'alto' => [7, false, 'Alto'],
        ];
    }

    public function testUnaAlteracionAisladaNoQuedaOcultaBajoElAgregado(): void
    {
        $result = (new News2Score())->assess(
            16,
            98,
            365,
            120,
            70,
            ConsciousnessLevel::Voice,
        );

        self::assertSame(3, $result->total);
        self::assertSame('Bajo-medio', $result->risk);
        self::assertTrue($result->singleParameterThree);
        self::assertTrue($result->requiresEscalation());
    }

    public function testRechazaValoresFueraDeRangoFisiologico(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new News2Score())->assess(10, 120, 365, 120, 70, ConsciousnessLevel::Alert);
    }

    private function score(
        int $respiratoryRate = 16,
        int $spo2 = 98,
        int $temperatureTenths = 365,
        int $systolicBp = 120,
        int $heartRate = 70,
        ConsciousnessLevel $consciousness = ConsciousnessLevel::Alert,
        bool $oxygenSupplement = false,
    ): int {
        return (new News2Score())->score(
            $respiratoryRate,
            $spo2,
            $temperatureTenths,
            $systolicBp,
            $heartRate,
            $consciousness,
            $oxygenSupplement,
        );
    }
}
