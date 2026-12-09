<?php

declare(strict_types=1);

namespace App\Tests\Unit\Report;

use App\Report\DanishOrder;
use PHPUnit\Framework\TestCase;

/**
 * Checks the Danish order of the names in the tables.
 */
final class DanishOrderTest extends TestCase
{
    /**
     * Æ, Ø and Å come after Z, in this order. "Aa" is the same letter as "Å". The order of the
     * bytes is "Vognmand Aa", "Vognmand Z", "Vognmand Å", "Vognmand Æ", "Vognmand Ø".
     */
    public function testNamesAreInTheDanishOrder(): void
    {
        self::assertSame(
            ['Vognmand B', 'Vognmand Z', 'Vognmand Æ', 'Vognmand Ø', 'Vognmand Å', 'Vognmand Aa'],
            DanishOrder::names(['Vognmand Aa', 'Vognmand Å', 'Vognmand Ø', 'Vognmand Æ', 'Vognmand Z', 'Vognmand B']),
        );
    }

    /**
     * The empty name is "Ukendt", and it is always last.
     */
    public function testEmptyNameIsLast(): void
    {
        self::assertSame(['Vognmand B', 'Vognmand Å', ''], DanishOrder::names(['', 'Vognmand Å', 'Vognmand B']));
        self::assertSame([''], DanishOrder::names(['']));
        self::assertSame([], DanishOrder::names([]));
    }

    /**
     * A name with only digits is a string, also when PHP gave it as an integer key.
     */
    public function testNameWithOnlyDigitsIsAString(): void
    {
        self::assertSame(['10', '9', 'Vognmand A', ''], DanishOrder::names(['', 'Vognmand A', 9, 10]));
    }

    public function testCompare(): void
    {
        self::assertLessThan(0, DanishOrder::compare('Vognmand Z', 'Vognmand Æ'));
        self::assertGreaterThan(0, DanishOrder::compare('Vognmand Aa', 'Vognmand Ø'));
        self::assertSame(0, DanishOrder::compare('Vognmand A', 'Vognmand A'));
        // Digits are compared as text, so "10" comes before "9".
        self::assertLessThan(0, DanishOrder::compare('10', '9'));
    }

    /**
     * The collator gives 0 for two names that are not the same bytes, for example an "é" as one
     * character or as "e" and an accent, or a name with a soft hyphen. Then the bytes decide, so
     * that the order is always the same.
     */
    public function testNamesThatTheCollatorThinksAreEqualAreInTheOrderOfTheBytes(): void
    {
        $composed = "Caf\u{00E9}";
        $decomposed = "Cafe\u{0301}";

        self::assertGreaterThan(0, DanishOrder::compare($composed, $decomposed));
        self::assertLessThan(0, DanishOrder::compare($decomposed, $composed));
        self::assertLessThan(0, DanishOrder::compare('Taxa', "Ta\u{00AD}xa"));
        self::assertSame([$decomposed, $composed], DanishOrder::names([$composed, $decomposed]));
    }
}
