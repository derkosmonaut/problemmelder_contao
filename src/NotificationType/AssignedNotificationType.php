<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\NotificationType;

/**
 * Meldung wurde jemandem zugewiesen (auch automatisch über die Kategorie).
 */
final class AssignedNotificationType extends AbstractReportNotificationType
{
    public const NAME = 'problemmelder_assign';

    public function getName(): string
    {
        return self::NAME;
    }
}
