<?php
declare(strict_types=1);

namespace Salud\Tests\Health;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Salud\Enum\ConsciousnessLevel;
use Salud\Enum\TriageLevel;
use Salud\Health\TriageService;

final class TriageServiceTest extends TestCase
{
    #[DataProvider('triageProvider')]
    public function testAsignaElNivelDeTriage(
        int $heartRate,
        ?int $systolic,
        ?int $diastolic,
        TriageLevel $expected,
    ): void {
        self::assertSame(
            $expected,
            (new TriageService())->classify($heartRate, $systolic, $diastolic),
        );
    }

    /**
     * @return array<string, array{int, ?int, ?int, TriageLevel}>
     */
    public static function triageProvider(): array
    {
        return [
            'normal' => [80, 118, 76, TriageLevel::Blue],
            'normal 120/80' => [80, 120, 80, TriageLevel::Blue],
            'presion elevada' => [80, 132, 82, TriageLevel::Green],
            'frecuencia limítrofe' => [90, 118, 76, TriageLevel::Green],
            'taquicardia leve' => [100, 118, 76, TriageLevel::Yellow],
            'taquicardia límite' => [119, 118, 76, TriageLevel::Yellow],
            'taquicardia moderada' => [120, 118, 76, TriageLevel::Orange],
            'taquicardia marcada' => [140, 118, 76, TriageLevel::Orange],
            'hipertension grado 1' => [80, 150, 95, TriageLevel::Yellow],
            'crisis hipertensiva' => [80, 185, 100, TriageLevel::Orange],
            'hipotension' => [80, 85, 55, TriageLevel::Red],
        ];
    }

    public function testElParoCardiorrespiratorioEsNivelNegro(): void
    {
        $level = (new TriageService())->classify(0, null, null, false, true);

        self::assertSame(TriageLevel::Black, $level);
    }

    #[DataProvider('redFlagProvider')]
    public function testLasBanderasRojasLlevanANivelRojo(
        ?ConsciousnessLevel $consciousness,
        ?int $pain,
        ?int $respiratoryRate,
        ?int $spo2,
    ): void {
        $level = (new TriageService())->classify(
            80,
            null,
            null,
            false,
            false,
            $consciousness,
            $pain,
            $respiratoryRate,
            $spo2,
        );

        self::assertSame(TriageLevel::Red, $level);
    }

    /**
     * @return array<string, array{?ConsciousnessLevel, ?int, ?int, ?int}>
     */
    public static function redFlagProvider(): array
    {
        return [
            'responde al dolor' => [ConsciousnessLevel::Pain, null, null, null],
            'no responde' => [ConsciousnessLevel::Unresponsive, null, null, null],
            'dolor severo' => [null, 8, null, null],
            'bradipnea' => [null, null, 8, null],
            'hipoxemia' => [null, null, null, 89],
        ];
    }

    public function testLaAlteracionDeConcienciaSinBanderasRojasEsNaranja(): void
    {
        $level = (new TriageService())->classify(
            80,
            null,
            null,
            false,
            false,
            ConsciousnessLevel::Confusion,
        );

        self::assertSame(TriageLevel::Orange, $level);
    }

    public function testLaTaquicardiaConSintomasGravesEsRoja(): void
    {
        $level = (new TriageService())->classify(140, 120, 80, true);

        self::assertSame(TriageLevel::Red, $level);
    }

    public function testRechazaPresionDiastolicaMayorQueLaSistolica(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new TriageService())->classify(80, 90, 100);
    }

    public function testRechazaDolorFueraDeEscala(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new TriageService())->classify(80, null, null, false, false, null, 11);
    }
}
