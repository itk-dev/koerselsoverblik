<?php

declare(strict_types=1);

namespace App\Report;

/**
 * The fixed list of the channels that give a cancellation, with the values of the extract. Each
 * channel has a Danish label. See "Cancellation cause" in docs/architecture.md.
 */
enum CancellationChannel: string
{
    case PassengerApp = 'Passenger app';
    case DriverApp = 'Driver app';
    case OfficePortal = 'Office portal';
    case InstitutionPortal = 'Institution portal';
    case System = 'System';

    /**
     * Gives the translation key of the label.
     */
    public function labelKey(): string
    {
        return 'activity.causes.channel.'.match ($this) {
            self::PassengerApp => 'passenger_app',
            self::DriverApp => 'driver_app',
            self::OfficePortal => 'office_portal',
            self::InstitutionPortal => 'institution_portal',
            self::System => 'system',
        };
    }
}
