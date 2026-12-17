<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\NotificationType;

/**
 * Neuer öffentlicher Kommentar. Empfänger (##recipient_email##) ist automatisch
 * die jeweils andere Seite: Kommentiert das Team, der Melder – fragt der Melder nach, der Zuständige.
 */
final class CommentNotificationType extends AbstractReportNotificationType
{
    public const NAME = 'problemmelder_comment';

    public function getName(): string
    {
        return self::NAME;
    }

    protected function getAdditionalTextTokens(): array
    {
        return ['comment_text', 'comment_author'];
    }

    protected function getAdditionalEmailTokens(): array
    {
        return ['recipient_email'];
    }
}
