<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\NotificationType;

/**
 * Neue Meldung eingegangen (bei Gästen erst nach der Bestätigung per E-Mail).
 */
final class NewReportNotificationType extends AbstractReportNotificationType
{
    public const NAME = 'problemmelder_new';

    public function getName(): string
    {
        return self::NAME;
    }
}
