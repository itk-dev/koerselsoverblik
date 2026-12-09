<?php

declare(strict_types=1);

namespace App\Tests\Unit\Report;

use App\Report\CancellationChannel;
use PHPUnit\Framework\TestCase;

/**
 * Checks the fixed list of the channels, with the values of the extract and the keys of the labels.
 */
final class CancellationChannelTest extends TestCase
{
    public function testEachChannelHasItsOwnLabel(): void
    {
        self::assertSame(
            [
                'Passenger app' => 'activity.causes.channel.passenger_app',
                'Driver app' => 'activity.causes.channel.driver_app',
                'Office portal' => 'activity.causes.channel.office_portal',
                'Institution portal' => 'activity.causes.channel.institution_portal',
                'System' => 'activity.causes.channel.system',
            ],
            array_combine(
                array_map(static fn (CancellationChannel $channel): string => $channel->value, CancellationChannel::cases()),
                array_map(static fn (CancellationChannel $channel): string => $channel->labelKey(), CancellationChannel::cases()),
            ),
        );
    }
}
