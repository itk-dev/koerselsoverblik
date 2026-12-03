<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;

/**
 * Checks the help texts ("?") of the figures. Each chart and table has a help text, and no help text
 * repeats a rule of the dialog "Om tallene". See docs/charts.md.
 */
final class HelpTextsTest extends WebTestCase
{
    use LoginTrait;

    /**
     * Texts of the rules that only the dialog "Om tallene" tells.
     */
    private const array COMMON_RULES = [
        'ignorere',
        'før tid',
        'uden indtastning indgår ikke',
        'uden registrering indgår ikke',
        'Én tur er',
        'Et vognløb er en',
        'Et vognløb er en blok',
    ];

    /**
     * Each panel has a "?" in its head. The goal panel has no head of its own, because each of its
     * tiles has a "?".
     */
    #[DataProvider('pages')]
    public function testEachPanelHasAHelpText(string $url, int $panels): void
    {
        $crawler = $this->page($url);

        $withoutHelp = $crawler->filter('section.panel:not(.goal-panel)')->reduce(static fn (Crawler $panel): bool => 0 === $panel->filter('.panel__head .help')->count());
        self::assertSame([], $withoutHelp->each(static fn (Crawler $panel): string => $panel->filter('.panel__title')->text()));
        self::assertCount($panels, $crawler->filter('section.panel:not(.goal-panel)'));
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function pages(): iterable
    {
        yield 'overview' => ['/', 2];
        yield 'punctuality' => ['/punctuality', 7];
        yield 'activity' => ['/activity', 5];
    }

    public function testConclusionHasAHelpText(): void
    {
        $help = $this->page('/')->filter('[data-test="conclusion"] .help__pop');

        self::assertCount(1, $help);
        self::assertStringContainsString('procentpoint', $help->text());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function urls(): iterable
    {
        foreach (self::pages() as $name => [$url]) {
            yield $name => [$url];
        }
    }

    #[DataProvider('urls')]
    public function testNoHelpTextRepeatsACommonRule(string $url): void
    {
        $texts = $this->page($url)->filter('.help__pop')->each(static fn (Crawler $help): string => $help->text());

        self::assertNotEmpty($texts);
        foreach ($texts as $text) {
            foreach (self::COMMON_RULES as $rule) {
                self::assertStringNotContainsString($rule, $text);
            }
        }
    }

    private function page(string $url): Crawler
    {
        $client = static::createClient();
        $this->loginAs($client, 'viewer');

        return $client->request('GET', $url);
    }
}
