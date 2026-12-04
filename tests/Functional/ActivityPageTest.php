<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use App\DataFixtures\DrivingData\ExtractRow;
use App\DataFixtures\DrivingData\ExtractWriter;
use App\DataFixtures\DrivingData\ScenarioLoader;
use App\Entity\CancellationDayTotals;
use App\Entity\RouteDayTotals;
use App\Entity\SubAgreement;
use App\Entity\Supplier;
use App\Import\DrivingDataImporter;
use App\Import\ImportRangeDto;
use App\Import\Mapping\MappingProvider;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Response;

/**
 * Checks the "Kørselsaktivitet" page: the access, the filter bar and the figures of the base
 * scenario. The tests find the figures by their data-test attributes.
 */
final class ActivityPageTest extends WebTestCase
{
    use ClockSensitiveTrait;
    use LoginTrait;

    private const string SCENARIOS = __DIR__.'/../fixtures/driving_data';

    public function testAnonymousUserMustSignIn(): void
    {
        $client = static::createClient();

        $client->request('GET', '/activity');

        self::assertResponseRedirects('/openidconnect/login/default');
    }

    public function testUserWithNoPermissionRoleIsForbidden(): void
    {
        $client = static::createClient();
        $this->loginAs($client, 'user');

        $client->request('GET', '/activity');

        self::assertResponseStatusCodeSame(Response::HTTP_FORBIDDEN);
    }

    public function testViewerSeesThePage(): void
    {
        $crawler = $this->page('viewer');

        self::assertResponseIsSuccessful();
        self::assertSame('Kørselsaktivitet', $crawler->filter('h1')->text());
        self::assertSame('Kørselsaktivitet', trim($crawler->filter('[data-test="menu-item"][aria-current="page"]')->text()));
        self::assertSame('Kørselsaktivitet – Kørselsoverblik', $crawler->filter('title')->text());
    }

    public function testNoTextNamesThePlanningSystem(): void
    {
        $client = $this->client('viewer', importBase: true);
        $client->request('GET', '/activity');

        self::assertStringNotContainsString('Optiruns', (string) $client->getResponse()->getContent());
    }

    /**
     * The values of the base scenario, on 5 January 2026: 7 trips, of which 5 are completed, 1 is
     * cancelled and 1 has no registration, and 4 runs. The cancelled trip was cancelled 30 minutes
     * before the pickup, so it was cancelled too late. The routes have no supplier.
     */
    public function testBaseScenario(): void
    {
        $crawler = $this->page('viewer', importBase: true);

        self::assertSame('januar 2026', $crawler->filter('[data-test="period"]')->text());
        self::assertSame('7', self::value($crawler, 'trips'));
        self::assertSame('Også de aflyste ture · 1 uden registrering', $crawler->filter('[data-test="trips"] .tile__note')->text());
        self::assertSame('5', self::value($crawler, 'completed'));
        self::assertSame('71 % af de bestilte ture', $crawler->filter('[data-test="completed"] .tile__note')->text());
        self::assertSame('14 %', self::value($crawler, 'cancelled'));
        self::assertSame('1 aflyste ture', $crawler->filter('[data-test="cancelled"] .tile__note')->text());
        self::assertSame('14 %', self::value($crawler, 'cancelled-late'));
        self::assertSame('100 % af de aflyste ture', $crawler->filter('[data-test="cancelled-late"] .tile__note')->text());
        self::assertStringContainsString('60 minutter', $crawler->filter('#help-cancelled-late')->text());
        self::assertSame('4', self::value($crawler, 'runs'));
        // The late cancellation has the category "Afbud ved dør", so it is not a no-show.
        self::assertSame('0', self::value($crawler, 'no-shows'));
        self::assertSame('Bilen kom, borgeren var der ikke', $crawler->filter('[data-test="no-shows"] .tile__note')->text());
        self::assertStringContainsString('60 minutter', $crawler->filter('#help-no-shows')->text());
        // The volume is in the first row, and the cancellations in the second row.
        self::assertSame(
            ['trips', 'completed', 'runs', 'cancelled', 'cancelled-late', 'no-shows'],
            $crawler->filter('.tiles > [data-test]')->each(static fn (Crawler $tile): string => (string) $tile->attr('data-test')),
        );
        // December 2025 has no data, so there is no change.
        foreach (['trips', 'completed', 'cancelled', 'cancelled-late', 'runs', 'no-shows'] as $tile) {
            self::assertSame('ingen sammenligning', $crawler->filter(\sprintf('[data-test="%s-change"]', $tile))->text());
        }

        // The bar of the period splits the cancelled trips into in time and too late, and the total
        // is all trips. Each cancelled trip has a notice, so the part with no notice is not shown.
        self::assertSame('7 ture', $crawler->filter('[data-test="outcome-period"] .dist__total')->text());
        self::assertSame(
            ['Gennemført', 'Rettidigt aflyst', 'For sent aflyst', 'Uden registrering'],
            $crawler->filter('#outcome-months .legend li')->each(static fn (Crawler $item): string => $item->text()),
        );
        // The hidden data table of the columns gives the counts of January.
        self::assertSame(
            ['jan', '5', '0', '1', '1'],
            $crawler->filter('#outcome-months table tbody tr')->last()->filter('th, td')->each(static fn (Crawler $cell): string => $cell->text()),
        );
        // The line chart has the share of all cancelled trips and of the late cancellations.
        self::assertSame(
            ['Aflyst i alt', 'For sent aflyst'],
            $crawler->filter('#cancelled-share .legend li')->each(static fn (Crawler $item): string => $item->text()),
        );
        // The columns of the months are counts, so a month with no trips has 0 and no mark of no data.
        self::assertCount(0, $crawler->filter('#outcome-months .ch-nodata'));

        // The share is of the trips of all rows: 6 of 7 and 1 of 7.
        self::assertSame(
            [['R', 'Ukendt', '6', '86 %'], ['BOOKED', 'Ukendt', '1', '14 %']],
            self::rows($crawler, 'sub-agreement-row'),
        );
        // The late cancellations come after the cancelled trips. 5 completed trips on 4 runs.
        self::assertSame(
            [['Ukendt', '7', '5', '1', '14 %', '1', '14 %', '4', '1,3']],
            self::rows($crawler, 'activity-supplier-row'),
        );

        // The driver app gave the one cancelled trip, with a category, 30 minutes before the
        // pickup. Thus it is too late.
        self::assertSame([['Chaufførapp', '1', '100 %', '1']], self::rows($crawler, 'cause-channel-row'));
        self::assertSame([['Afbud ved dør', '1', '100 %', '1']], self::rows($crawler, 'cause-category-row'));
        // The panel of the causes comes after the panel of the cancellations, and the panel of the
        // places after the causes.
        self::assertSame(
            ['outcome', 'cancellations', 'cancellation-causes', 'cancellation-places', 'sub-agreements', 'activity-suppliers'],
            $crawler->filter('.panel[data-test]')->each(static fn (Crawler $panel): string => (string) $panel->attr('data-test')),
        );

        // Each tile has a "?".
        self::assertCount(6, $crawler->filter('.tiles [popover]'));
        // Each chart has a hidden data table.
        self::assertCount(2, $crawler->filter('figure.chart .sr-only table'));
    }

    /**
     * The tiles and the parts of the trips have the colours of the prototype: the completed trips
     * are blue, and the cancellations in time are light coral. The bar, its legend and the columns
     * of the months use the same colour for each part.
     */
    public function testColoursOfThePrototype(): void
    {
        $client = $this->client('viewer', importBase: true);
        // A sparkline needs two months, so December gets the totals of January.
        $entityManager = $this->entityManager();
        foreach ($entityManager->getRepository(RouteDayTotals::class)->findAll() as $row) {
            $entityManager->persist(new RouteDayTotals($row->getRoute(), $row->getServiceDate()->modify('-1 month'), $row->getToleranceMinutes(), $row->getNoticeMinutes(), $row->getTotals()));
        }
        $entityManager->flush();

        $crawler = $client->request('GET', '/activity');

        self::assertSame(
            ['trips' => 'spark series-spark', 'completed' => 'spark series-spark', 'runs' => 'spark series-spark', 'cancelled' => 'spark series-coral', 'cancelled-late' => 'spark series-danger', 'no-shows' => 'spark series-coral'],
            array_combine(
                $crawler->filter('.tiles .tile')->each(static fn (Crawler $tile): string => (string) $tile->attr('data-test')),
                $crawler->filter('.tiles .tile')->each(static fn (Crawler $tile): string => (string) $tile->filter('svg.spark')->attr('class')),
            ),
        );
        // The legend has all parts. The bar and the columns draw no part of 0 trips, and the base
        // scenario has no cancellation in time.
        self::assertSame(
            ['dist__swatch series-primary', 'dist__swatch series-coral-light', 'dist__swatch series-danger', 'dist__swatch series-gray'],
            $crawler->filter('#outcome .dist__swatch')->each(static fn (Crawler $swatch): string => (string) $swatch->attr('class')),
        );
        self::assertSame(
            ['series-primary', 'series-danger', 'series-gray'],
            $crawler->filter('#outcome .dist__bar rect')->each(static fn (Crawler $part): string => (string) $part->attr('class')),
        );
        self::assertSame(
            ['ch-bar series-primary', 'ch-bar series-danger', 'ch-bar series-gray'],
            array_values(array_unique($crawler->filter('#outcome-months rect.ch-bar')->each(static fn (Crawler $bar): string => (string) $bar->attr('class')))),
        );
        self::assertSame(
            ['ch-line series-coral', 'ch-line series-danger'],
            $crawler->filter('#cancelled-share path.ch-line')->each(static fn (Crawler $path): string => (string) $path->attr('class')),
        );
    }

    /**
     * The help text of the late cancellations shows the limit of the setting, not a fixed value.
     * The test uses another value than the default. The totals are built with the same value.
     */
    public function testHelpTextShowsTheNoticeLimitOfTheSetting(): void
    {
        $name = 'APP_CANCELLATION_NOTICE_MINUTES';
        $previous = [$_ENV[$name] ?? null, $_SERVER[$name] ?? null];
        $_ENV[$name] = $_SERVER[$name] = '45';
        try {
            $crawler = $this->page('viewer', importBase: true);
        } finally {
            [$_ENV[$name], $_SERVER[$name]] = $previous;
            self::ensureKernelShutdown();
        }

        foreach (['#help-cancelled-late', '#help-no-shows'] as $popover) {
            $help = $crawler->filter($popover)->text();
            self::assertStringContainsString('45 minutter', $help);
            self::assertStringNotContainsString('60 minutter', $help);
        }
    }

    /**
     * A cancelled trip with no time of the cancellation was cancelled neither in time nor too
     * late. The bar and the columns then show it in its own part, so that the parts add up to all
     * trips. No cancelled trip has a time, so the late cancellations are not known, and not 0.
     * A no-show is late, so the no-shows are not known either.
     */
    public function testCancelledTripWithNoNoticeHasItsOwnPart(): void
    {
        $client = $this->client('viewer');
        $this->importBase(timeOfTheCancellation: false);

        $crawler = $client->request('GET', '/activity');

        self::assertSame('–', self::value($crawler, 'cancelled-late'));
        self::assertCount(0, $crawler->filter('[data-test="cancelled-late"] .tile__note'));
        self::assertSame('–', self::value($crawler, 'no-shows'));
        self::assertCount(0, $crawler->filter('[data-test="no-shows"] .tile__note'));
        // The help tells why the tile shows "–".
        self::assertStringContainsString('viser feltet "–"', $crawler->filter('#help-no-shows')->text());
        self::assertSame([['Ukendt', '7', '5', '1', '14 %', '–', '–', '4', '1,3']], self::rows($crawler, 'activity-supplier-row'));
        self::assertSame(
            ['Gennemført', 'Rettidigt aflyst', 'For sent aflyst', 'Aflyst, varsel ukendt', 'Uden registrering'],
            $crawler->filter('#outcome-months .legend li')->each(static fn (Crawler $item): string => $item->text()),
        );
        self::assertSame(
            ['jan', '5', '0', '0', '1', '1'],
            $crawler->filter('#outcome-months table tbody tr')->last()->filter('th, td')->each(static fn (Crawler $cell): string => $cell->text()),
        );
        self::assertStringContainsString('Aflyst, varsel ukendt', $crawler->filter('[data-test="outcome-period"]')->text());
        // The panel of the causes shows "–" for the late cancellations, as the tile.
        self::assertSame([['Chaufførapp', '1', '100 %', '–']], self::rows($crawler, 'cause-channel-row'));
        self::assertSame([['Afbud ved dør', '1', '100 %', '–']], self::rows($crawler, 'cause-category-row'));
    }

    /**
     * BOOKED has no citizen in the car, so its run is not cancelled, but it has no citizen. The
     * column "Vognløb" counts it: 4 runs. The completed trips for each run do not: 5 completed
     * trips ÷ 3 runs with a citizen. A note under the table tells the difference.
     */
    public function testRunWithNoCitizenDoesNotLowerTheTripsPerRun(): void
    {
        $client = $this->client('viewer');
        $this->import(array_map(
            static fn (ExtractRow $row): ExtractRow => 'BOOKED' === $row->values['route']
                ? new ExtractRow(['passengers_after' => 0] + $row->values, $row->rowId, $row->raw, $row->kept)
                : $row,
            new ScenarioLoader()->load(self::SCENARIOS.'/base.yaml')->rows,
        ));

        $crawler = $client->request('GET', '/activity');

        self::assertSame([['Ukendt', '7', '5', '1', '14 %', '1', '14 %', '4', '1,7']], self::rows($crawler, 'activity-supplier-row'));
        self::assertStringContainsString('mindst én borger i bilen', $crawler->filter('[data-test="activity-suppliers-note"]')->text());
    }

    /**
     * With a supplier, the figures and the table of the sub-agreements only have the routes of
     * the supplier. The table of the suppliers has all suppliers, and highlights the row of the
     * selected supplier.
     */
    public function testSupplierFilter(): void
    {
        $client = $this->client('viewer', importBase: true);
        $supplier = $this->supplier('Vognmand A');
        $entityManager = $this->entityManager();
        $subAgreement = $entityManager->getRepository(SubAgreement::class)->findOneBy(['reference' => 'BOOKED']);
        self::assertInstanceOf(SubAgreement::class, $subAgreement);
        $subAgreement->setSupplier($supplier);
        $entityManager->flush();

        $crawler = $client->request('GET', '/activity?s='.$supplier->getId());

        self::assertSame('1', self::value($crawler, 'trips'));
        self::assertSame([['BOOKED', 'Vognmand A', '1', '100 %']], self::rows($crawler, 'sub-agreement-row'));
        self::assertSame(['Vognmand A', 'Ukendt'], array_map(static fn (array $row): string => $row[0], self::rows($crawler, 'activity-supplier-row')));
        self::assertSame(['Vognmand A'], $crawler->filter('[data-test="activity-supplier-row"][aria-current="true"] th')->each(static fn (Crawler $cell): string => $cell->text()));
    }

    /**
     * The figures do not include the routes of an ignored sub-agreement. The dialog "Om tallene"
     * tells this for all pages, so the lede and the panel of the sub-agreements do not tell it
     * again. The page does not name the ignored sub-agreements.
     */
    public function testIgnoredSubAgreementIsNotCounted(): void
    {
        $client = $this->client('viewer', importBase: true);
        $entityManager = $this->entityManager();
        $subAgreement = $entityManager->getRepository(SubAgreement::class)->findOneBy(['reference' => 'BOOKED']);
        self::assertInstanceOf(SubAgreement::class, $subAgreement);
        $subAgreement->setIgnored(true);
        $entityManager->flush();

        $crawler = $client->request('GET', '/activity');

        self::assertStringNotContainsString('Ignorerede', $crawler->filter('[data-test="lede"]')->text());
        self::assertStringContainsString('ignoreret delaftale', $crawler->filter('[data-test="about-dialog"]')->text());
        self::assertStringNotContainsString('BOOKED', $crawler->filter('.page-head')->text());
        self::assertStringNotContainsString('Ignorerede', $crawler->filter('[data-test="sub-agreements"] .panel__foot')->text());
        self::assertSame('6', self::value($crawler, 'trips'));
        self::assertSame([['R', 'Ukendt', '6', '100 %']], self::rows($crawler, 'sub-agreement-row'));
    }

    /**
     * A month with no data shows "–", not 0.
     */
    public function testMonthWithNoDataHasNoValues(): void
    {
        $crawler = $this->page('viewer', '?d=2025-12-01', importBase: true);

        self::assertSame('december 2025', $crawler->filter('[data-test="period"]')->text());
        foreach (['trips', 'completed', 'cancelled', 'cancelled-late', 'runs', 'no-shows'] as $tile) {
            self::assertSame('–', self::value($crawler, $tile));
            self::assertCount(0, $crawler->filter(\sprintf('[data-test="%s"] .tile__note', $tile)));
        }
        self::assertSame([], self::rows($crawler, 'sub-agreement-row'));
        self::assertSame([], self::rows($crawler, 'activity-supplier-row'));
        self::assertSame([], self::rows($crawler, 'cause-channel-row'));
        self::assertSame('Ingen data i perioden.', $crawler->filter('[data-test="cancellation-causes"] [data-test="no-data"]')->text());
        self::assertSame('Ingen data i perioden.', $crawler->filter('[data-test="cancellation-places"] [data-test="no-data"]')->text());
        self::assertCount(4, $crawler->filter('[data-test="no-data"]'));
    }

    /**
     * The panel shows the channels and the categories of the extract, the most first, with the
     * share of all cancelled trips and the late cancellations. A trip that is cancelled at the
     * pickup and at the drop-off counts one time. A cancelled trip with no category has its own
     * row. The late cancellations of each table add up to the late cancellations of the tile.
     */
    public function testCancellationCauses(): void
    {
        $client = $this->client('viewer');
        $this->import(new ScenarioLoader()->load(self::SCENARIOS.'/cancellation_causes.yaml')->rows);

        $crawler = $client->request('GET', '/activity');

        self::assertSame('4 aflyste ture', $crawler->filter('[data-test="cancelled"] .tile__note')->text());
        // Two trips have the category NoShow, but only P-001 is cancelled too late.
        self::assertSame('1', self::value($crawler, 'no-shows'));
        self::assertSame([['Ukendt', '5', '1', '4', '80 %', '2', '40 %', '1', '1,0']], self::rows($crawler, 'activity-supplier-row'));
        self::assertSame([['Chaufførapp', '3', '75 %', '2'], ['Institutionsportal', '1', '25 %', '0']], self::rows($crawler, 'cause-channel-row'));
        self::assertSame(
            [['NoShow', '2', '50 %', '1'], ['Afbestilt tidligt', '1', '25 %', '0'], ['Ingen kategori', '1', '25 %', '1']],
            self::rows($crawler, 'cause-category-row'),
        );
        self::assertSame(
            ['Aflyst af', 'Aflysninger', 'Andel', 'Heraf for sent', 'Årsag', 'Aflysninger', 'Andel', 'Heraf for sent'],
            $crawler->filter('[data-test="cancellation-causes"] thead th')->each(static fn (Crawler $cell): string => $cell->text()),
        );
        self::assertStringContainsString('60 minutters varsel', $crawler->filter('[data-test="cancellation-causes"] .panel__foot')->text());
    }

    /**
     * Totals of the causes from another notice limit give the page that asks for a build, as the
     * totals of the tiles do.
     */
    public function testCausesWithAnotherNoticeLimitAskForABuild(): void
    {
        $client = $this->client('viewer');
        $this->import(new ScenarioLoader()->load(self::SCENARIOS.'/cancellation_causes.yaml')->rows);
        $this->entityManager()->createQuery('UPDATE '.CancellationDayTotals::class.' totals SET totals.noticeMinutes = 30')->execute();

        $client->request('GET', '/activity');

        self::assertResponseStatusCodeSame(Response::HTTP_SERVICE_UNAVAILABLE);
        self::assertSelectorTextContains('body', 'app:driving-data:rebuild-totals');
    }

    /**
     * A channel that is not in the list shows its value. A cancelled trip with no channel shows
     * as "Ukendt".
     */
    public function testChannelThatIsNotInTheListShowsItsValue(): void
    {
        $client = $this->client('viewer');
        $rows = new ScenarioLoader()->load(self::SCENARIOS.'/cancellation_causes.yaml')->rows;
        $this->import(array_map(static fn (ExtractRow $row): ExtractRow => match ($row->values['person_id']) {
            'P-002' => new ExtractRow(['cancellation_channel' => 'Telefon'] + $row->values, $row->rowId, $row->raw, $row->kept),
            'P-004' => new ExtractRow(['cancellation_channel' => null] + $row->values, $row->rowId, $row->raw, $row->kept),
            default => $row,
        }, $rows));

        $crawler = $client->request('GET', '/activity');

        self::assertSame(
            [['Chaufførapp', '2', '50 %', '2'], ['Telefon', '1', '25 %', '0'], ['Ukendt', '1', '25 %', '0']],
            self::rows($crawler, 'cause-channel-row'),
        );
    }

    /**
     * The panel "Hvor og hvornår kommer aflysningerne?". "Skole A" has 5 cancelled drop-offs, and
     * "Skole B" has 1 cancelled pickup, so it is below the minimum of 5. A stop at a home has no
     * location. The time and the notice count the 6 cancelled trips at the pickup. See the
     * comments of the scenario.
     */
    public function testCancellationPlaces(): void
    {
        $client = $this->client('viewer');
        $this->import(new ScenarioLoader()->load(self::SCENARIOS.'/cancellation_places.yaml')->rows);

        $crawler = $client->request('GET', '/activity');

        self::assertSame([['Skole A', '5', '83 %']], self::rows($crawler, 'place-location-row'));
        self::assertSame('1 lokation med færre end 5 aflyste stop indgår ikke.', $crawler->filter('[data-test="places-left-out"]')->text());
        self::assertSame([['Hjem fra institution', '1', '17 %'], ['Ud til institution', '5', '83 %']], self::rows($crawler, 'place-direction-row'));
        self::assertSame(
            [['Morgen, 6–9', '5', '83 %'], ['Formiddag, 9–12', '0', '0 %'], ['Middag, 12–15', '1', '17 %'], ['Eftermiddag, 15–18', '0', '0 %'], ['Før 6 og efter 18', '0', '0 %']],
            self::rows($crawler, 'place-time-row'),
        );
        self::assertSame(
            [
                ['Efter planlagt afhentning', '1', '17 %'],
                ['60 minutter eller mindre før', '1', '17 %'],
                ['60 minutter til 3 timer før', '1', '17 %'],
                ['3–12 timer før', '1', '17 %'],
                ['Mere end 12 timer før', '1', '17 %'],
                ['Varsel ukendt', '1', '17 %'],
            ],
            self::rows($crawler, 'place-notice-row'),
        );
        // The panel comes after the panel of the causes.
        self::assertSame(
            ['cancellation-causes', 'cancellation-places'],
            $crawler->filter('[data-test="cancellation-causes"], [data-test="cancellation-places"]')->each(static fn (Crawler $panel): string => (string) $panel->attr('data-test')),
        );
    }

    /**
     * With no cancelled trips, the panel tells that the period has no data. With cancelled stops,
     * but no location with the minimum, the panel tells this, and not "no data".
     */
    public function testCancellationPlacesWithNoDataOrTooFewStops(): void
    {
        $client = $this->client('viewer');
        $this->import(array_values(array_filter(
            new ScenarioLoader()->load(self::SCENARIOS.'/cancellation_places.yaml')->rows,
            static fn (ExtractRow $row): bool => 'R-02' === $row->values['route'],
        )));

        $crawler = $client->request('GET', '/activity');

        self::assertSame('Ingen lokation har mindst 5 aflyste stop i perioden.', $crawler->filter('[data-test="cancellation-places"] [data-test="no-locations"]')->text());
        self::assertSame([['Middag, 12–15', '1', '100 %']], array_values(array_filter(self::rows($crawler, 'place-time-row'), static fn (array $row): bool => '0' !== $row[1])));

        $crawler = $client->request('GET', '/activity?d=2025-12-01');
        self::assertCount(1, $crawler->filter('[data-test="cancellation-places"] [data-test="no-data"]'));
        self::assertCount(0, $crawler->filter('[data-test="place-time-row"]'));
    }

    /**
     * The supplier filter and the ignored sub-agreements apply to the panel. The routes of the
     * scenario are in the sub-agreement "R".
     */
    public function testCancellationCausesFollowTheFilters(): void
    {
        $client = $this->client('viewer');
        $this->import(new ScenarioLoader()->load(self::SCENARIOS.'/cancellation_causes.yaml')->rows);
        $supplier = $this->supplier('Vognmand A');
        $entityManager = $this->entityManager();
        $subAgreement = $entityManager->getRepository(SubAgreement::class)->findOneBy(['reference' => 'R']);
        self::assertInstanceOf(SubAgreement::class, $subAgreement);
        $subAgreement->setSupplier($supplier);
        $entityManager->flush();

        self::assertCount(2, self::rows($client->request('GET', '/activity?s='.$supplier->getId()), 'cause-channel-row'));
        self::assertSame([], self::rows($client->request('GET', '/activity?s='.$this->supplier('Vognmand B')->getId()), 'cause-channel-row'));

        // The client boots a new kernel for each request, so the sub-agreement is read again.
        $entityManager = $this->entityManager();
        $subAgreement = $entityManager->getRepository(SubAgreement::class)->findOneBy(['reference' => 'R']);
        self::assertInstanceOf(SubAgreement::class, $subAgreement);
        $subAgreement->setIgnored(true);
        $entityManager->flush();

        self::assertSame([], self::rows($client->request('GET', '/activity'), 'cause-channel-row'));
    }

    /**
     * The tiles show the whole week, but the sparklines and the charts show months.
     */
    public function testPeriodThatIsNotAMonthHasANoteOfTheMonths(): void
    {
        $client = $this->client('viewer');

        self::assertSame('Kurverne viser hele måneder.', $client->request('GET', '/activity?p=week')->filter('[data-test="months-note"]')->text());
        self::assertCount(0, $client->request('GET', '/activity')->filter('[data-test="months-note"]'));
    }

    /**
     * Each view has one URL. The form sends the default values, so the page redirects them.
     */
    public function testQueryThatIsNotCanonicalRedirects(): void
    {
        $client = $this->client('viewer');
        $client->request('GET', '/activity?c=last_year&s=');

        self::assertResponseRedirects('/activity?c=last_year');
    }

    /**
     * The links of the filter bar stay on the page.
     */
    public function testLinksToThePreviousMonth(): void
    {
        $crawler = $this->page('viewer');

        self::assertSame('/activity?d=2025-12-01', $crawler->filter('a[data-test="previous-period"]')->attr('href'));
    }

    /**
     * The Content Security Policy does not allow style attributes, and a script needs the nonce.
     */
    public function testPageFollowsTheContentSecurityPolicy(): void
    {
        $client = $this->client('viewer', importBase: true);
        $crawler = $client->request('GET', '/activity');

        self::assertStringNotContainsString('style=', (string) $client->getResponse()->getContent());
        foreach ($crawler->filter('script') as $script) {
            self::assertInstanceOf(\DOMElement::class, $script);
            self::assertNotSame('', $script->getAttribute('nonce'));
        }
    }

    private function page(string $user, string $query = '', bool $importBase = false): Crawler
    {
        return $this->client($user, $importBase)->request('GET', '/activity'.$query);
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
     * @param bool $timeOfTheCancellation false to import the cancelled pickup with no time of the cancellation
     */
    private function importBase(bool $timeOfTheCancellation = true): void
    {
        $rows = new ScenarioLoader()->load(self::SCENARIOS.'/base.yaml')->rows;
        if (!$timeOfTheCancellation) {
            $rows = array_map(
                static fn (ExtractRow $row): ExtractRow => 'cancelled' === $row->values['stop_status'] && 'pickup' === $row->values['stop_type']
                    ? new ExtractRow(['cancelled_at' => null] + $row->values, $row->rowId, $row->raw, $row->kept)
                    : $row,
                $rows,
            );
        }
        $this->import($rows);
    }

    /**
     * Imports the rows for 5 January 2026 through the default mapping.
     *
     * @param list<ExtractRow> $rows
     */
    private function import(array $rows): void
    {
        $path = sys_get_temp_dir().'/'.uniqid('extract_', true).'.xlsx';
        $provider = self::getContainer()->get(MappingProvider::class);
        self::assertInstanceOf(MappingProvider::class, $provider);
        new ExtractWriter()->write($path, $provider->default(), $rows);
        $importer = self::getContainer()->get(DrivingDataImporter::class);
        self::assertInstanceOf(DrivingDataImporter::class, $importer);
        $importer->import($path, ImportRangeDto::create(new \DateTimeImmutable('2026-01-05'), new \DateTimeImmutable('2026-01-05'), 31), $provider->default(), null, 'base.xlsx');
        unlink($path);
    }

    private function supplier(string $name): Supplier
    {
        $supplier = new Supplier()->setName($name);
        $entityManager = $this->entityManager();
        $entityManager->persist($supplier);
        $entityManager->flush();

        return $supplier;
    }

    private function entityManager(): EntityManagerInterface
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        self::assertInstanceOf(EntityManagerInterface::class, $entityManager);

        return $entityManager;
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
