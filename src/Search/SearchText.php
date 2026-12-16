<?php

namespace App\Search;

use Symfony\Component\String\Slugger\AsciiSlugger;

final class SearchText
{
    /**
     * Minuscules sans accent ni ponctuation : SQLite ne met en minuscules que l'ASCII,
     * on normalise donc en PHP, une fois pour la base et une fois pour la recherche.
     */
    public static function normalize(string $text): string
    {
        return (string) (new AsciiSlugger('fr'))->slug($text, ' ')->lower();
    }
}
