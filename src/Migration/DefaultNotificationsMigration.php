<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\Migration;

use Contao\CoreBundle\Migration\AbstractMigration;
use Contao\CoreBundle\Migration\MigrationResult;
use Derkosmonaut\ProblemmelderBundle\NotificationType\AssignedNotificationType;
use Derkosmonaut\ProblemmelderBundle\NotificationType\CommentNotificationType;
use Derkosmonaut\ProblemmelderBundle\NotificationType\NewReportNotificationType;
use Derkosmonaut\ProblemmelderBundle\NotificationType\StatusChangedNotificationType;
use Doctrine\DBAL\Connection;

/**
 * Legt die Standard-Benachrichtigungen im Notification Center an – pro Typ GENAU EINMAL.
 *
 * Ob ein Typ schon angelegt wurde, steht in tl_problem_meta. Dadurch gilt:
 *  - Änderungen an Texten/Empfängern werden bei Updates nie überschrieben.
 *  - Eine gelöschte Benachrichtigung wird nicht wieder angelegt.
 *  - Bestehende Benachrichtigungen desselben Typs (selbst angelegt) bleiben unangetastet;
 *    dann wird für diesen Typ nichts angelegt.
 *  - Kommt in einer späteren Version ein neuer Typ dazu, wird nur dieser ergänzt.
 *
 * Läuft beim „Datenbank aktualisieren“ im Contao Manager bzw. Install-Tool.
 */
final class DefaultNotificationsMigration extends AbstractMigration
{
    private const MARKER_PREFIX = 'nc_default_';

    public function __construct(private readonly Connection $connection)
    {
    }

    public function getName(): string
    {
        return 'Problemmelder: Standard-Benachrichtigungen anlegen';
    }

    public function shouldRun(): bool
    {
        $schemaManager = $this->connection->createSchemaManager();

        if (!$schemaManager->tablesExist(['tl_problem_meta', 'tl_nc_notification', 'tl_nc_message', 'tl_nc_language', 'tl_nc_gateway'])) {
            return false;
        }

        return [] !== $this->getPendingTypes();
    }

    public function run(): MigrationResult
    {
        $gatewayId = $this->getOrCreateGateway();
        $created = [];

        foreach ($this->getPendingTypes() as $type) {
            $alreadyExists = (int) $this->connection->fetchOne('SELECT COUNT(*) FROM tl_nc_notification WHERE type=?', [$type]) > 0;

            if (!$alreadyExists) {
                $this->createNotification($type, $gatewayId, self::DEFAULTS[$type]);
                $created[] = self::DEFAULTS[$type]['title'];
            }

            // Merken – auch wenn schon eine eigene Benachrichtigung existierte
            $this->connection->insert('tl_problem_meta', [
                'tstamp' => time(),
                'name' => self::MARKER_PREFIX.$type,
                'value' => $alreadyExists ? 'existing' : 'created',
            ]);
        }

        return $this->createResult(true, [] === $created
            ? 'Problemmelder: keine neuen Benachrichtigungen nötig.'
            : 'Problemmelder: Benachrichtigungen angelegt: '.implode(', ', $created));
    }

    /**
     * @return list<string>
     */
    private function getPendingTypes(): array
    {
        $done = $this->connection->fetchFirstColumn(
            'SELECT name FROM tl_problem_meta WHERE name LIKE ?',
            [self::MARKER_PREFIX.'%'],
        );

        return array_values(array_filter(
            array_keys(self::DEFAULTS),
            static fn (string $type): bool => !\in_array(self::MARKER_PREFIX.$type, $done, true),
        ));
    }

    private function getOrCreateGateway(): int
    {
        $id = $this->connection->fetchOne("SELECT id FROM tl_nc_gateway WHERE type='mailer' ORDER BY id LIMIT 1");

        if (false !== $id) {
            return (int) $id;
        }

        $this->connection->insert('tl_nc_gateway', [
            'tstamp' => time(),
            'title' => 'E-Mail (Standard)',
            'type' => 'mailer',
        ]);

        return (int) $this->connection->lastInsertId();
    }

    /**
     * @param array{title: string, recipients: string, subject: string, text: string} $config
     */
    private function createNotification(string $type, int $gatewayId, array $config): void
    {
        $this->connection->insert('tl_nc_notification', [
            'tstamp' => time(),
            'title' => $config['title'],
            'type' => $type,
        ]);

        $notificationId = (int) $this->connection->lastInsertId();

        $this->connection->insert('tl_nc_message', [
            'pid' => $notificationId,
            'tstamp' => time(),
            'sorting' => 128,
            'title' => $config['title'],
            'gateway' => $gatewayId,
            'published' => 1,
        ]);

        $messageId = (int) $this->connection->lastInsertId();

        $this->connection->insert('tl_nc_language', [
            'pid' => $messageId,
            'tstamp' => time(),
            'language' => 'de',
            'fallback' => 1,
            'recipients' => $config['recipients'],
            'email_subject' => $config['subject'],
            'email_mode' => 'textOnly',
            'email_text' => $config['text'],
        ]);
    }

    private const DEFAULTS = [
        NewReportNotificationType::NAME => [
            'title' => 'Problemmelder: neue Meldung',
            'recipients' => '##admin_email##',
            'subject' => 'Neue Meldung: ##report_title##',
            'text' => <<<'TXT'
                Hallo,

                es ist eine neue Meldung eingegangen.

                Problem: ##report_title##
                Kategorie: ##report_category##
                Ort: ##report_location##
                Koordinaten: ##report_coordinates##
                Gemeldet am: ##report_date## von ##reporter_name##
                Zuständig: ##assignee_name##

                ##report_description##

                Im Frontend: ##report_link##
                Im Backend: ##report_backend_link##
                TXT,
        ],
        AssignedNotificationType::NAME => [
            'title' => 'Problemmelder: Zuweisung',
            'recipients' => '##assignee_email##',
            'subject' => 'Dir wurde eine Meldung zugewiesen: ##report_title##',
            'text' => <<<'TXT'
                Hallo ##assignee_name##,

                dir wurde folgende Meldung zugewiesen:

                Problem: ##report_title##
                Kategorie: ##report_category##
                Ort: ##report_location##
                Koordinaten: ##report_coordinates##
                Gemeldet am: ##report_date##
                Status: ##report_status##

                ##report_description##

                Zur Meldung: ##report_link##
                TXT,
        ],
        StatusChangedNotificationType::NAME => [
            'title' => 'Problemmelder: Statusänderung an Melder',
            'recipients' => '##reporter_email##',
            'subject' => 'Ihre Meldung „##report_title##“: ##status_new##',
            'text' => <<<'TXT'
                Hallo ##reporter_name##,

                der Status Ihrer Meldung „##report_title##“ hat sich geändert:

                ##status_old## → ##status_new##

                ##comment_text##

                Zur Meldung: ##report_link##

                Vielen Dank für Ihren Hinweis!
                TXT,
        ],
        CommentNotificationType::NAME => [
            'title' => 'Problemmelder: neuer Kommentar',
            'recipients' => '##recipient_email##',
            'subject' => 'Neuer Kommentar zu „##report_title##“',
            'text' => <<<'TXT'
                Hallo,

                ##comment_author## hat die Meldung „##report_title##“ kommentiert:

                ##comment_text##

                Status: ##report_status##
                Zur Meldung: ##report_link##
                TXT,
        ],
    ];
}
