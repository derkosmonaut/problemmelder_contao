<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\NotificationType;

use Terminal42\NotificationCenterBundle\NotificationType\NotificationTypeInterface;
use Terminal42\NotificationCenterBundle\Token\Definition\EmailTokenDefinition;
use Terminal42\NotificationCenterBundle\Token\Definition\Factory\TokenDefinitionFactoryInterface;
use Terminal42\NotificationCenterBundle\Token\Definition\TextTokenDefinition;

/**
 * Gemeinsame Tokens aller Problemmelder-Benachrichtigungen.
 * Beschreibungen: contao/languages/de/nc_tokens.php
 */
abstract class AbstractReportNotificationType implements NotificationTypeInterface
{
    public function __construct(protected readonly TokenDefinitionFactoryInterface $factory)
    {
    }

    public function getTokenDefinitions(): array
    {
        $text = [
            'report_id', 'report_title', 'report_description', 'report_status', 'report_category',
            'report_location', 'report_coordinates', 'report_date', 'report_link', 'report_backend_link',
            'reporter_name', 'assignee_name', 'actor_name',
        ];

        $email = ['reporter_email', 'assignee_email'];

        $definitions = [];

        foreach ($text as $token) {
            $definitions[] = $this->factory->create(TextTokenDefinition::class, $token, 'problemmelder.'.$token);
        }

        foreach ($email as $token) {
            $definitions[] = $this->factory->create(EmailTokenDefinition::class, $token, 'problemmelder.'.$token);
        }

        foreach ($this->getAdditionalTextTokens() as $token) {
            $definitions[] = $this->factory->create(TextTokenDefinition::class, $token, 'problemmelder.'.$token);
        }

        foreach ($this->getAdditionalEmailTokens() as $token) {
            $definitions[] = $this->factory->create(EmailTokenDefinition::class, $token, 'problemmelder.'.$token);
        }

        return $definitions;
    }

    /**
     * @return list<string>
     */
    protected function getAdditionalTextTokens(): array
    {
        return [];
    }

    /**
     * @return list<string>
     */
    protected function getAdditionalEmailTokens(): array
    {
        return [];
    }
}
