<?php

declare(strict_types=1);

namespace App\Tests\Integration\Twig;

use App\Twig\CancellationExtension;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Checks the labels of the notice bands on the activity page. The edge of the second band is
 * APP_CANCELLATION_NOTICE_MINUTES, so its label follows the limit: whole hours when possible, else
 * minutes. The tests use the Danish translations.
 */
final class CancellationExtensionTest extends KernelTestCase
{
    #[DataProvider('limits')]
    public function testLabelsFollowTheNoticeLimit(int $minutes, string $late, string $upToThreeHours): void
    {
        $translator = self::getContainer()->get(TranslatorInterface::class);
        self::assertInstanceOf(TranslatorInterface::class, $translator);

        $params = new CancellationExtension($translator)->noticeBandParams($minutes);

        self::assertSame($late, $translator->trans('activity.places.notice.late', $params));
        self::assertSame($upToThreeHours, $translator->trans('activity.places.notice.up_to_3_hours', $params));
    }

    /**
     * @return iterable<string, array{int, string, string}>
     */
    public static function limits(): iterable
    {
        yield 'one hour' => [60, 'Højst 1 time', '1–3 timer'];
        yield 'two hours' => [120, 'Højst 2 timer', '2–3 timer'];
        yield 'no whole hours' => [90, 'Højst 90 min.', '90 min.–3 timer'];
        yield 'less than an hour' => [45, 'Højst 45 min.', '45 min.–3 timer'];
    }
}
