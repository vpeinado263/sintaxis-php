<?php
declare(strict_types=1);

namespace Salud\Tests\Support;

use PHPUnit\Framework\TestCase;
use Salud\Support\Html;

final class HtmlTest extends TestCase
{
    public function testEscapaCaracteresPeligrosos(): void
    {
        self::assertSame(
            '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;',
            Html::escape('<script>alert("x")</script>'),
        );
    }

    public function testEscapaComillasSimples(): void
    {
        self::assertSame('O&#039;Brien', Html::escape("O'Brien"));
    }

    public function testConvierteNullEnCadenaVacia(): void
    {
        self::assertSame('', Html::escape(null));
    }
}
