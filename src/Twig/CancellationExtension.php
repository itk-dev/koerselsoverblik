<?php

declare(strict_types=1);

namespace App\Twig;

use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Attribute\AsTwigFunction;

/**
 * Gives the texts of the cancellations on the activity page that depend on the configuration.
 */
final readonly class CancellationExtension
{
    private const int MINUTES_IN_AN_HOUR = 60;

    public function __construct(
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * Gives the parameters of the labels of the notice bands: the notice limit as a text
     * ("limit"), and as the lower edge of the band up to 3 hours ("lower"). A limit of whole hours
     * shows in hours, for example "1 time" and "1". Another limit shows in minutes, for example
     * "90 min." for both.
     *
     * @param int $minutes the value of APP_CANCELLATION_NOTICE_MINUTES
     *
     * @return array{limit: string, lower: string}
     */
    #[AsTwigFunction('notice_band_params')]
    public function noticeBandParams(int $minutes): array
    {
        if (0 !== $minutes % self::MINUTES_IN_AN_HOUR) {
            $text = $this->translator->trans('activity.places.limit_minutes', ['minutes' => $minutes]);

            return ['limit' => $text, 'lower' => $text];
        }
        $hours = intdiv($minutes, self::MINUTES_IN_AN_HOUR);

        return [
            'limit' => $this->translator->trans('activity.places.limit_hours', ['hours' => $hours]),
            'lower' => (string) $hours,
        ];
    }
}
