<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\NotificationType;

/**
 * Status wurde von einem Bearbeiter geändert (z. B. „erledigt“) – für den Melder.
 */
final class StatusChangedNotificationType extends AbstractReportNotificationType
{
    public const NAME = 'problemmelder_status';

    public function getName(): string
    {
        return self::NAME;
    }

    protected function getAdditionalTextTokens(): array
    {
        return ['status_old', 'status_new', 'comment_text'];
    }
}
