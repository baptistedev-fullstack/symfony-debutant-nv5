<?php

namespace App\Tests\Search;

use App\Search\SearchText;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SearchTextTest extends TestCase
{
    #[DataProvider('texts')]
    public function testNormalize(string $text, string $expected): void
    {
        $this->assertSame($expected, SearchText::normalize($text));
    }

    public static function texts(): iterable
    {
        yield 'accents, majuscules et symbole' => ['Été 100% réussi', 'ete 100 reussi'];
        yield 'ligature' => ['œuvre', 'oeuvre'];
        yield 'ponctuation seule' => ['!!!', ''];
        yield 'symboles retirés' => ['C++', 'c'];
        yield 'majuscules accentuées' => ['ÉTÉ', 'ete'];
    }
}
