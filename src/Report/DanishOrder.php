<?php

declare(strict_types=1);

namespace App\Report;

/**
 * Sorts the names in the tables in the Danish order. Æ, Ø and Å come after Z, and "Aa" is the
 * same letter as "Å". The order of the bytes puts "Aa" first, and Å before Æ and Ø.
 */
final class DanishOrder
{
    private static ?\Collator $collator = null;

    /**
     * Gives the names in the Danish order. The empty name is "Ukendt", so it is last.
     *
     * @param array<int|string> $names a name with only digits can come as an integer key
     *
     * @return list<string>
     */
    public static function names(array $names): array
    {
        $names = array_map(strval(...), array_values($names));
        $known = array_values(array_filter($names, static fn (string $name): bool => '' !== $name));
        usort($known, self::compare(...));

        return \count($known) === \count($names) ? $known : [...$known, ''];
    }

    /**
     * Compares two names in the Danish order. The digits are compared as text, so "10" comes
     * before "9".
     */
    public static function compare(string $a, string $b): int
    {
        self::$collator ??= new \Collator('da_DK');

        return (int) self::$collator->compare($a, $b);
    }
}
