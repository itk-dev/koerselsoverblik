<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\DataFixtures\DrivingData\ExtractRow;
use App\DataFixtures\DrivingData\ExtractWriter;
use App\DataFixtures\DrivingData\ScenarioLoader;
use App\Entity\DriverChangeDayTotals;
use App\Entity\SubAgreement;
use App\Entity\Supplier;
use App\Import\DriverChangeDayTotalsBuilder;
use App\Import\DrivingDataImporter;
use App\Import\ImportRangeDto;
use App\Import\Mapping\MappingProvider;
use App\Report\DateRangeDto;
use App\Tests\BaseScenarioTrait;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Response;

/**
 * Checks the "Rettidighed" page: the access, the filter bar and the figures of the base
 * scenario. The tests find the figures by their data-test attributes.
 */
final class PunctualityPageTest extends WebTestCase
{
    use BaseScenarioTrait;
    use ClockSensitiveTrait;
    use LoginTrait;

    private const string SCENARIOS = __DIR__.'/../fixtures/driving_data';

    public function testAnonymousUserMustSignIn(): void
    {
        $client = static::createClient();

        $client->request('GET', '/punctuality');

        self::assertResponseRedirects('/openidconnect/login/default');
    }

    public function testUserWithNoPermissionRoleIsForbidden(): void
    {
        $client = static::createClient();
        $this->loginAs($client, 'user');

        $client->request('GET', '/punctuality');

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testViewerSeesThePage(): void
    {
        $crawler = $this->page('viewer');

        self::assertResponseIsSuccessful();
        self::assertSame('Rettidighed', $crawler->filter('h1')->text());
        self::assertSame('Rettidighed', trim($crawler->filter('[data-test="menu-item"][aria-current="page"]')->text()));
        self::assertSame('Rettidighed – Kørselsoverblik', $crawler->filter('title')->text());
    }

    public function testNoTextNamesThePlanningSystem(): void
    {
        $client = $this->client('viewer', importBase: true);
        $client->request('GET', '/punctuality');

        self::assertStringNotContainsString('Optiruns', (string) $client->getResponse()->getContent());
    }

    /**
     * The values of the base scenario, on 5 January 2026. The routes have no supplier.
     */
    public function testBaseScenario(): void
    {
        $crawler = $this->page('viewer', importBase: true);

        self::assertSame('januar 2026', $crawler->filter('[data-test="period"]')->text());
        self::assertSame('100 %', self::value($crawler, 'measure-pickup_per_citizen'));
        self::assertSame('83 %', self::value($crawler, 'measure-drop_off_per_citizen'));
        self::assertSame('100 %', self::value($crawler, 'measure-pickup_per_run'));
        self::assertSame('75 %', self::value($crawler, 'measure-drop_off_per_run'));
        self::assertSame('2 af 4 målinger når målet', $crawler->filter('[data-test="goal-status"]')->text());
        self::assertStringContainsString('7 pct.point under målet', $crawler->filter('[data-test="measure-drop_off_per_citizen"] .tile__note')->text());
        self::assertStringContainsString('Målet er nået', $crawler->filter('[data-test="measure-pickup_per_citizen"] .tile__note')->text());
        // December 2025 has no data, so there is no change.
        self::assertSame('ingen sammenligning', $crawler->filter('[data-test="measure-pickup_per_citizen-change"]')->text());
        self::assertSame('1', self::value($crawler, 'late-runs'));
        self::assertSame('0', self::value($crawler, 'over-30'));
        // The note gives the share of the measured runs. The change is of the share.
        self::assertSame('25 % af 4 vognløb', $crawler->filter('[data-test="late-runs"] .tile__note')->text());
        self::assertSame('0 % af 4 vognløb', $crawler->filter('[data-test="over-30"] .tile__note')->text());
        self::assertSame('ingen sammenligning', $crawler->filter('[data-test="late-runs-change"]')->text());
        // The chart of the delays shows the share of the measured runs, and the bar title keeps the count.
        // R-01 run 2 is 11 minutes late, so it is in the band 10–30.
        self::assertContains('jan · 10–30 min: 25 % (1 vognløb)', $crawler->filter('#severity title')->each(static fn (Crawler $title): string => $title->text()));
        // The hidden data table gives the share and the count of each band, as the bar titles do.
        self::assertSame(
            ['jan', '0 % (0)', '25 % (1)', '0 % (0)'],
            $crawler->filter('#severity table tbody tr')->last()->filter('th, td')->each(static fn (Crawler $cell): string => $cell->text()),
        );
        self::assertSame('4 vognløb', $crawler->filter('[data-test="bands"] .dist__total')->text());
        $bandLabels = ['Til tiden (inden for 5 min.)', '5–10 min. forsinket', '10–30 min. forsinket', 'Over 30 min. forsinket'];
        self::assertSame($bandLabels, $crawler->filter('[data-test="bands"] .dist__label')->each(static fn (Crawler $label): string => $label->text()));
        self::assertSame(['3', '0', '1', '0'], $crawler->filter('[data-test="bands"] .dist__value')->each(static fn (Crawler $value): string => $value->text()));
        // The panel per borger counts each measured drop-off, with the same bands.
        $citizenBands = $crawler->filter('[data-test="citizen-bands"]');
        self::assertStringContainsString('Afsætning pr. borger', $citizenBands->filter('.panel__title')->text());
        self::assertStringNotContainsString('sidste', mb_strtolower($citizenBands->text()));
        self::assertSame('6 afsætninger', $citizenBands->filter('.dist__total')->text());
        self::assertSame($bandLabels, $citizenBands->filter('.dist__label')->each(static fn (Crawler $label): string => $label->text()));
        self::assertSame(['5', '0', '1', '0'], $citizenBands->filter('.dist__value')->each(static fn (Crawler $value): string => $value->text()));
        self::assertStringContainsString('Hver afsætning tæller for sig', $citizenBands->filter('#help-citizen-bands')->text());
        // Each count tile has a "?". The late runs use the tolerance, and the runs over 30 minutes a fixed limit.
        self::assertStringContainsString('mere end 5 minutter', $crawler->filter('[data-test="late-runs"] #help-late-runs')->text());
        self::assertStringContainsString('mere end 30 minutter', $crawler->filter('[data-test="over-30"] #help-over-30')->text());

        // One day gives no regular citizen, so the driver tile has no value and no note.
        self::assertSame('–', self::value($crawler, 'driver-changes'));
        self::assertCount(0, $crawler->filter('[data-test="driver-changes"] .tile__note'));

        // The delay columns have the labels of the split bar. The driver changes come last.
        self::assertSame(
            ['5–10 min. forsinket', '10–30 min. forsinket', 'Over 30 min. forsinket', 'Anden chauffør'],
            \array_slice($crawler->filter('[data-test="suppliers"] thead th')->each(static fn (Crawler $cell): string => $cell->text()), -4),
        );
        // The runs are the runs on time and the three delay columns: 4 = 3 + 0 + 1 + 0.
        self::assertSame(
            [['Ukendt', '4', '100 %', '83 %', '100 %', '75 %', '0', '1', '0', '–']],
            self::rows($crawler, 'supplier-row'),
        );
        self::assertStringContainsString('sidste afsætning', $crawler->filter('[data-test="suppliers-note"]')->text());
        // The note names the bar by its title.
        self::assertStringContainsString('som i fordelingen "Afsætning pr. vognløb"', $crawler->filter('[data-test="suppliers-note"]')->text());
        // The routes with the most late runs are first. The punctuality is the last column, because it comes from the counts.
        // A route is a "rute". The runs of the route are "vognløb".
        self::assertStringContainsString('De ti ruter med flest forsinkede sidste afsætninger', $crawler->filter('[data-test="worst-routes"]')->text());
        self::assertSame(
            ['Rute', 'Leverandør', 'Vognløb kørt', 'Forsinkede', 'Rettidighed'],
            $crawler->filter('[data-test="worst-routes"] thead th')->each(static fn (Crawler $cell): string => $cell->text()),
        );
        // The two bars have the names of the measures: the last drop-off of each run, and each drop-off.
        $titles = $crawler->filter('h2.panel__title')->each(static fn (Crawler $title): string => $title->text());
        self::assertContains('Afsætning pr. vognløb', $titles);
        self::assertContains('Afsætning pr. borger', $titles);
        self::assertSame(
            [['R-01', 'Ukendt', '2', '1', '50 %']],
            self::rows($crawler, 'worst-route-row'),
        );
        // The location, the measured stops, the late stops and the punctuality, the worst first.
        // The test environment has a minimum of 2 stops, so "Skole C" with 1 stop is left out.
        self::assertSame(
            [['Skole A', '3', '1', '67 %'], ['Skole B', '3', '0', '100 %']],
            self::rows($crawler, 'worst-location-row'),
        );
        self::assertSame('1 lokation med færre end 2 målte stop indgår ikke.', $crawler->filter('[data-test="locations-left-out"]')->text());
        self::assertStringContainsString('mindst 2 målte', $crawler->filter('#help-locations')->text());
        self::assertStringContainsString('t-danger', (string) $crawler->filter('[data-test="worst-location-row"]')->first()->filter('td')->last()->attr('class'));
        // The locations are after the suppliers and before the worst routes.
        self::assertSame(
            ['supplier-row', 'worst-location-row', 'worst-route-row'],
            array_values(array_unique($crawler->filter('[data-test="supplier-row"], [data-test="worst-location-row"], [data-test="worst-route-row"]')->each(
                static fn (Crawler $row): string => (string) $row->attr('data-test'),
            ))),
        );

        // The chart of the delays is in a panel of half the width, so its viewBox has half the width.
        // Then its axis labels have the same size on screen as those of the trend chart.
        self::assertSame('0 0 840 280', $crawler->filter('#trend svg')->attr('viewBox'));
        self::assertSame('0 0 420 280', $crawler->filter('#severity svg')->attr('viewBox'));

        // Each chart has a hidden data table.
        self::assertCount(2, $crawler->filter('figure.chart .sr-only table'));
    }

    /**
     * A month with no data shows "–", not 0 %.
     */
    public function testMonthWithNoDataHasNoValues(): void
    {
        $crawler = $this->page('viewer', '?d=2025-12-01', importBase: true);

        self::assertSame('december 2025', $crawler->filter('[data-test="period"]')->text());
        foreach (['pickup_per_citizen', 'drop_off_per_citizen', 'pickup_per_run', 'drop_off_per_run'] as $measure) {
            self::assertSame('–', self::value($crawler, 'measure-'.$measure));
        }
        self::assertSame('0 af 4 målinger når målet', $crawler->filter('[data-test="goal-status"]')->text());
        // No data is not "no late runs", so the count tiles have no value and no tone.
        self::assertSame('–', self::value($crawler, 'late-runs'));
        self::assertSame('–', self::value($crawler, 'over-30'));
        self::assertSame('tile__value', $crawler->filter('[data-test="over-30-value"]')->attr('class'));
        // No month has measured runs, so the chart of the delays has no bar, and each month has
        // the mark of no data.
        self::assertCount(0, $crawler->filter('#severity .ch-bar'));
        self::assertCount(12, $crawler->filter('#severity .ch-nodata'));
        self::assertSame([], self::rows($crawler, 'supplier-row'));
        // With no columns, the note about the delay columns is not shown.
        self::assertCount(0, $crawler->filter('[data-test="suppliers-note"]'));
        self::assertSame([], self::rows($crawler, 'worst-route-row'));
        self::assertSame([], self::rows($crawler, 'worst-location-row'));
        self::assertSame(['Ingen data i perioden.'], $crawler->filter('[data-test="worst-locations"] [data-test="no-data"]')->each(static fn (Crawler $text): string => $text->text()));
        self::assertCount(0, $crawler->filter('[data-test="locations-left-out"]'));
        self::assertCount(3, $crawler->filter('[data-test="no-data"]'));
    }

    /**
     * The route BOOKED has one stop at "Skole C". The test environment has a minimum of 2 stops,
     * so the panel names the minimum, and not "no data".
     */
    public function testLocationsWithTooFewStopsAreNotRanked(): void
    {
        $client = $this->client('viewer');
        $this->importBase('BOOKED');

        $crawler = $client->request('GET', '/punctuality');

        self::assertSame([], self::rows($crawler, 'worst-location-row'));
        self::assertSame('Ingen lokation har mindst 2 målte stop i perioden.', $crawler->filter('[data-test="worst-locations"] [data-test="no-data"]')->text());
        self::assertSame('1 lokation med færre end 2 målte stop indgår ikke.', $crawler->filter('[data-test="locations-left-out"]')->text());
    }

    /**
     * The sub-agreement R has the supplier, and BOOKED has no supplier. The supplier table shows
     * all suppliers, and highlights the row of the selected supplier. With no supplier in the
     * filter, no row is highlighted.
     */
    public function testSupplierTableHighlightsTheSelectedSupplier(): void
    {
        $client = $this->client('viewer', importBase: true);
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $supplier = new Supplier()->setName('Vognmand A');
        $entityManager->persist($supplier);
        $entityManager->getRepository(SubAgreement::class)->findOneBy(['reference' => 'R'])?->setSupplier($supplier);
        $entityManager->flush();

        $crawler = $client->request('GET', '/punctuality?s='.$supplier->getId());

        self::assertSame(['Vognmand A', 'Ukendt'], array_map(static fn (array $row): string => $row[0], self::rows($crawler, 'supplier-row')));
        self::assertSame(['Vognmand A'], $crawler->filter('[data-test="supplier-row"][aria-current="true"] th')->each(static fn (Crawler $cell): string => $cell->text()));
        self::assertCount(0, $client->request('GET', '/punctuality')->filter('[data-test="supplier-row"][aria-current]'));
    }

    /**
     * A loose comparison sees "10" and "10.0" as the same number. The highlight compares the
     * names as text, so only the selected supplier has it.
     */
    public function testHighlightComparesTheNamesAsText(): void
    {
        $client = $this->client('viewer', importBase: true);
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $selected = new Supplier()->setName('10');
        $other = new Supplier()->setName('10.0');
        $entityManager->persist($selected);
        $entityManager->persist($other);
        $entityManager->getRepository(SubAgreement::class)->findOneBy(['reference' => 'R'])?->setSupplier($selected);
        $entityManager->getRepository(SubAgreement::class)->findOneBy(['reference' => 'BOOKED'])?->setSupplier($other);
        $entityManager->flush();

        $crawler = $client->request('GET', '/punctuality?s='.$selected->getId());

        self::assertCount(2, self::rows($crawler, 'supplier-row'));
        self::assertSame(['10'], $crawler->filter('[data-test="supplier-row"][aria-current="true"] th')->each(static fn (Crawler $cell): string => $cell->text()));
    }

    /**
     * The route BOOKED has one run, and it is on time. The period has data, so the panel of the
     * worst routes tells that no run is late, and not "no data".
     */
    public function testRoutesWithNoLateRunAreNotListed(): void
    {
        $client = $this->client('viewer');
        $this->importBase('BOOKED');

        $crawler = $client->request('GET', '/punctuality');

        self::assertSame([], self::rows($crawler, 'worst-route-row'));
        self::assertSame('Ingen rute havde en forsinket sidste afsætning i perioden.', $crawler->filter('[data-test="worst-routes"] [data-test="no-data"]')->text());
    }

    /**
     * The chart of the late bands marks a month with no measured runs, so that it does not look
     * as a month with no late runs. BOOKED has one run in January, and it is on time. Thus
     * January has no column and no mark. The 11 months before it have no data, so they have a
     * mark. The data table tells the same: "–" for no data, and "0 %" for no late runs.
     */
    public function testLateBandsChartMarksTheMonthsWithNoData(): void
    {
        $client = $this->client('viewer');
        $this->importBase('BOOKED');

        $chart = $client->request('GET', '/punctuality')->filter('#severity');

        $marks = $chart->filter('.ch-nodata')->each(static fn (Crawler $mark): string => $mark->filter('title')->text());
        self::assertCount(11, $marks);
        self::assertSame('feb: Ingen data', $marks[0]);
        self::assertNotContains('jan: Ingen data', $marks);
        self::assertCount(0, $chart->filter('.ch-bar'));
        self::assertContains('Ingen data', $chart->filter('.legend li')->each(static fn (Crawler $item): string => $item->text()));
        $rows = $chart->filter('table tbody tr')->each(static fn (Crawler $row): array => $row->filter('th, td')->each(static fn (Crawler $cell): string => $cell->text()));
        self::assertSame(['dec', '–', '–', '–'], $rows[10]);
        self::assertSame(['jan', '0 % (0)', '0 % (0)', '0 % (0)'], $rows[11]);
    }

    /**
     * The next month is after the current month, so the current month has no link to it. The
     * link to the current month has no date.
     */
    public function testLinksToThePreviousAndTheNextMonth(): void
    {
        $client = $this->client('viewer');
        $crawler = $client->request('GET', '/punctuality?d=2025-12-01');

        self::assertSame('/punctuality?d=2025-11-01', $crawler->filter('a[data-test="previous-period"]')->attr('href'));
        self::assertSame('/punctuality', $crawler->filter('a[data-test="next-period"]')->attr('href'));

        $crawler = $client->request('GET', '/punctuality');

        self::assertSame('/punctuality?d=2025-12-01', $crawler->filter('a[data-test="previous-period"]')->attr('href'));
        self::assertCount(0, $crawler->filter('a[data-test="next-period"]'));
    }

    /**
     * An invalid month gives the current month, so that a link always works.
     */
    public function testInvalidMonthGivesTheCurrentMonth(): void
    {
        $client = $this->client('viewer');

        foreach (['?d=abc', '?d[]=2025-12-01'] as $query) {
            $client->request('GET', '/punctuality'.$query);
            self::assertResponseRedirects('/punctuality');
            self::assertSame('januar 2026', $client->followRedirect()->filter('[data-test="period"]')->text());
        }
    }

    /**
     * The tiles show the whole week, but the sparklines and the charts show months.
     */
    public function testPeriodThatIsNotAMonthHasANoteOfTheMonths(): void
    {
        $client = $this->client('viewer');

        self::assertSame('Kurverne viser hele måneder.', $client->request('GET', '/punctuality?p=week')->filter('[data-test="months-note"]')->text());
        self::assertCount(0, $client->request('GET', '/punctuality')->filter('[data-test="months-note"]'));
    }

    /**
     * Each view has one URL. The form sends the default values, so the page redirects them.
     */
    public function testQueryThatIsNotCanonicalRedirects(): void
    {
        $client = $this->client('viewer');
        $client->request('GET', '/punctuality?c=last_year&s=');

        self::assertResponseRedirects('/punctuality?c=last_year');
    }

    /**
     * The Content Security Policy does not allow style attributes, and a script needs the nonce.
     */
    public function testPageFollowsTheContentSecurityPolicy(): void
    {
        $client = $this->client('viewer', importBase: true);
        $crawler = $client->request('GET', '/punctuality');

        self::assertStringNotContainsString('style=', (string) $client->getResponse()->getContent());
        foreach ($crawler->filter('script') as $script) {
            self::assertInstanceOf(\DOMElement::class, $script);
            self::assertNotSame('', $script->getAttribute('nonce'));
        }
    }

    /**
     * The base scenario on 10 days of January. Each day has 5 counted trips: P-001 to P-003 on
     * R-01, and P-004 and P-005 on R-02. On 2 days, another driver drives R-01. Thus D-101 drives
     * 8 of 10 trips of P-001 to P-003, and each of them has 2 driver changes: 6 of 50 trips.
     */
    public function testDriverChanges(): void
    {
        $client = $this->client('viewer');
        foreach (range(5, 14) as $day) {
            $this->importBaseOn(\sprintf('2026-01-%02d', $day));
        }
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $entityManager->getConnection()->executeStatement("UPDATE stop_row SET driver_id = 'D-999' WHERE service_date IN ('2026-01-13', '2026-01-14') AND route_id = (SELECT id FROM route WHERE source_key = 'R-01')");
        $builder = self::getContainer()->get(DriverChangeDayTotalsBuilder::class);
        self::assertInstanceOf(DriverChangeDayTotalsBuilder::class, $builder);
        $builder->rebuild(DateRangeDto::create(new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-01-31')));

        $crawler = $client->request('GET', '/punctuality');

        self::assertSame('12 %', self::value($crawler, 'driver-changes'));
        // All 5 citizens have a fixed driver, so all trips of the regular citizens count.
        self::assertSame('af 50 ture for borgere med fast chauffør · 100 % af de faste brugeres ture har fast chauffør', $crawler->filter('[data-test="driver-changes"] .tile__note')->text());
        // December has no data, so there is no change.
        self::assertSame('ingen sammenligning', $crawler->filter('[data-test="driver-changes-change"]')->text());
        // The help text writes the limit as "6 af 10", gives the highest share, and has no percent of the limit.
        $help = $crawler->filter('#help-driver-changes')->text();
        self::assertStringContainsString('mindst 8 ture', $help);
        self::assertStringContainsString('mindst 6 af 10 af dem', $help);
        self::assertStringContainsString('højst blive 40 %', $help);
        self::assertStringNotContainsString('60 %', $help);
        self::assertStringContainsString('Noten viser også', $help);
        self::assertSame('12 %', $crawler->filter('[data-test="supplier-other-driver"]')->text());
        // The page never shows a driver id.
        self::assertStringNotContainsString('D-10', (string) $client->getResponse()->getContent());
        self::assertStringNotContainsString('D-999', (string) $client->getResponse()->getContent());
    }

    /**
     * The base scenario on 8 days, with one driver on the first 4 days and another driver on the
     * last 4 days. The citizens are regular, but no driver has 6 of 10 trips. The tile then has no
     * value, but the note tells that no trip of the regular citizens has a fixed driver.
     */
    public function testRegularCitizensWithNoFixedDriver(): void
    {
        $client = $this->client('viewer');
        foreach (range(5, 12) as $day) {
            $this->importBaseOn(\sprintf('2026-01-%02d', $day));
        }
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $entityManager->getConnection()->executeStatement("UPDATE stop_row SET driver_id = 'D-999' WHERE service_date >= '2026-01-09' AND driver_id IS NOT NULL");
        $builder = self::getContainer()->get(DriverChangeDayTotalsBuilder::class);
        self::assertInstanceOf(DriverChangeDayTotalsBuilder::class, $builder);
        $builder->rebuild(DateRangeDto::create(new \DateTimeImmutable('2026-01-01'), new \DateTimeImmutable('2026-01-31')));

        $crawler = $client->request('GET', '/punctuality');

        self::assertSame('–', self::value($crawler, 'driver-changes'));
        self::assertSame('af 0 ture for borgere med fast chauffør · 0 % af de faste brugeres ture har fast chauffør', $crawler->filter('[data-test="driver-changes"] .tile__note')->text());
    }

    /**
     * Driver changes that were built with another rule give the page that names the command.
     */
    public function testDriverChangesWithAnotherRuleShowTheCommand(): void
    {
        $client = $this->client('viewer');
        foreach (range(5, 12) as $day) {
            $this->importBaseOn(\sprintf('2026-01-%02d', $day));
        }
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);
        $entityManager->createQuery('UPDATE '.DriverChangeDayTotals::class.' totals SET totals.minPercent = 70')->execute();

        $crawler = $client->request('GET', '/punctuality');

        self::assertResponseStatusCodeSame(Response::HTTP_SERVICE_UNAVAILABLE);
        $message = $crawler->filter('[data-test="other-setting"]')->text();
        self::assertStringContainsString('app:driving-data:rebuild-totals', $message);
        self::assertStringContainsString('Reglen for en fast chauffør er ændret', $message);
    }

    private function page(string $user, string $query = '', bool $importBase = false): Crawler
    {
        return $this->client($user, $importBase)->request('GET', '/punctuality'.$query);
    }

    /**
     * The current date is in January 2026, the month of the base scenario.
     */
    private function client(string $user, bool $importBase = false): KernelBrowser
    {
        self::ensureKernelShutdown();
        self::mockTime('2026-01-20 10:00:00');
        $client = static::createClient();
        $this->loginAs($client, $user);
        if ($importBase) {
            $this->importBase();
        }

        return $client;
    }

    /**
     * @param ?string $route the one route of the scenario to import, or null for all routes
     */
    private function importBase(?string $route = null): void
    {
        $rows = new ScenarioLoader()->load(self::SCENARIOS.'/base.yaml')->rows;
        if (null !== $route) {
            $rows = array_values(array_filter($rows, static fn (ExtractRow $row): bool => $route === $row->values['route']));
        }
        $path = sys_get_temp_dir().'/'.uniqid('extract_', true).'.xlsx';
        $provider = self::getContainer()->get(MappingProvider::class);
        self::assertInstanceOf(MappingProvider::class, $provider);
        new ExtractWriter()->write($path, $provider->default(), $rows);
        $importer = self::getContainer()->get(DrivingDataImporter::class);
        self::assertInstanceOf(DrivingDataImporter::class, $importer);
        $importer->import($path, ImportRangeDto::create(new \DateTimeImmutable('2026-01-05'), new \DateTimeImmutable('2026-01-05'), 31), $provider->default(), null, 'base.xlsx');
        unlink($path);
    }

    private static function value(Crawler $crawler, string $test): string
    {
        return $crawler->filter(\sprintf('[data-test="%s-value"]', $test))->text();
    }

    /**
     * @return list<list<string>>
     */
    private static function rows(Crawler $crawler, string $test): array
    {
        return $crawler->filter(\sprintf('[data-test="%s"]', $test))->each(
            static fn (Crawler $row): array => $row->filter('th, td')->each(static fn (Crawler $cell): string => $cell->text()),
        );
    }
}
