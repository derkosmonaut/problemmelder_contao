<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\Service;

use Contao\Config;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\Routing\ContentUrlGenerator;
use Contao\MemberModel;
use Contao\PageModel;
use Contao\UserModel;
use Derkosmonaut\ProblemmelderBundle\Model\ProblemCategoryModel;
use Derkosmonaut\ProblemmelderBundle\Model\ProblemReportModel;
use Derkosmonaut\ProblemmelderBundle\NotificationType\AssignedNotificationType;
use Derkosmonaut\ProblemmelderBundle\NotificationType\CommentNotificationType;
use Derkosmonaut\ProblemmelderBundle\NotificationType\NewReportNotificationType;
use Derkosmonaut\ProblemmelderBundle\NotificationType\StatusChangedNotificationType;
use Psr\Log\LoggerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Terminal42\NotificationCenterBundle\NotificationCenter;

/**
 * Versendet die Problemmelder-Benachrichtigungen über das Notification Center.
 *
 * Es werden ALLE Benachrichtigungen des jeweiligen Typs verschickt. Abschalten geht
 * im Backend, indem man die Nachricht deaktiviert (oder die Benachrichtigung löscht).
 * Fehler beim Versand werden geloggt, unterbrechen aber nie die Bearbeitung.
 */
final class ReportNotifier
{
    public function __construct(
        private readonly NotificationCenter $notificationCenter,
        private readonly ContaoFramework $framework,
        private readonly ContentUrlGenerator $contentUrlGenerator,
        private readonly UrlGeneratorInterface $router,
        private readonly TranslatorInterface $translator,
        private readonly LoggerInterface $logger,
    ) {
    }

    public function notifyNew(ProblemReportModel $report, int $actorMemberId = 0): void
    {
        $this->send(NewReportNotificationType::NAME, $this->getTokens($report, $actorMemberId));
    }

    public function notifyAssigned(ProblemReportModel $report, int $actorMemberId = 0, int $actorUserId = 0): void
    {
        // Wer sich selbst zuweist, braucht keine Mail
        if (!$report->assignee || ($actorMemberId > 0 && $actorMemberId === (int) $report->assignee)) {
            return;
        }

        $this->send(AssignedNotificationType::NAME, $this->getTokens($report, $actorMemberId, $actorUserId));
    }

    public function notifyStatusChanged(ProblemReportModel $report, string $oldStatus, string $comment = '', int $actorMemberId = 0, int $actorUserId = 0): void
    {
        $tokens = $this->getTokens($report, $actorMemberId, $actorUserId);

        // Der Melder ändert den Status nicht selbst – falls doch (z. B. Mitglied ist auch Bearbeiter): keine Mail an sich selbst
        if ('' === $tokens['reporter_email'] || ($actorMemberId > 0 && $actorMemberId === (int) $report->member)) {
            return;
        }

        $tokens['status_old'] = $this->statusLabel($oldStatus);
        $tokens['status_new'] = $this->statusLabel($report->status);
        $tokens['comment_text'] = $comment;

        $this->send(StatusChangedNotificationType::NAME, $tokens);
    }

    /**
     * Nur für öffentliche Kommentare. Empfänger ist die jeweils andere Seite.
     */
    public function notifyComment(ProblemReportModel $report, string $text, int $authorMemberId = 0, int $authorUserId = 0): void
    {
        if ('' === trim($text)) {
            return;
        }

        $tokens = $this->getTokens($report, $authorMemberId, $authorUserId);
        $fromReporter = $authorMemberId > 0 && $authorMemberId === (int) $report->member;

        $tokens['recipient_email'] = $fromReporter ? $tokens['assignee_email'] : $tokens['reporter_email'];
        $tokens['comment_text'] = $text;
        $tokens['comment_author'] = $tokens['actor_name'];

        // Kein Empfänger (z. B. noch niemand zugewiesen) oder Mail an sich selbst → nichts senden
        $authorEmail = $authorMemberId > 0 ? (string) MemberModel::findById($authorMemberId)?->email : '';

        if ('' === $tokens['recipient_email'] || ('' !== $authorEmail && 0 === strcasecmp($authorEmail, $tokens['recipient_email']))) {
            return;
        }

        $this->send(CommentNotificationType::NAME, $tokens);
    }

    /**
     * @param array<string, string> $tokens
     */
    private function send(string $type, array $tokens): void
    {
        try {
            foreach (array_keys($this->notificationCenter->getNotificationsForNotificationType($type)) as $id) {
                $this->notificationCenter->sendNotification((int) $id, $tokens);
            }
        } catch (\Throwable $e) {
            $this->logger->error('Problemmelder: Benachrichtigung "'.$type.'" konnte nicht versendet werden: '.$e->getMessage(), ['exception' => $e]);
        }
    }

    /**
     * @return array<string, string>
     */
    private function getTokens(ProblemReportModel $report, int $actorMemberId = 0, int $actorUserId = 0): array
    {
        $this->framework->initialize();

        $reporter = $report->member ? MemberModel::findById((int) $report->member) : null;
        $assignee = $report->assignee ? MemberModel::findById((int) $report->assignee) : null;
        $category = $report->category ? ProblemCategoryModel::findById((int) $report->category) : null;

        $actorName = '';

        if ($actorMemberId > 0) {
            $actorName = $this->memberName(MemberModel::findById($actorMemberId));
        } elseif ($actorUserId > 0) {
            $actorName = (string) UserModel::findById($actorUserId)?->name;
        }

        return [
            'report_id' => (string) $report->id,
            'report_title' => (string) $report->title,
            'report_description' => (string) $report->description,
            'report_status' => $this->statusLabel($report->status),
            'report_category' => (string) $category?->title,
            'report_location' => (string) $report->location_text,
            'report_coordinates' => $report->lat && $report->lng ? $report->lat.', '.$report->lng : '',
            'report_date' => date(Config::get('datimFormat') ?: 'd.m.Y H:i', (int) $report->reported_at),
            'report_link' => $this->getFrontendLink($report),
            'report_backend_link' => $this->router->generate('contao_backend', ['do' => 'problemmelder', 'act' => 'edit', 'id' => $report->id], UrlGeneratorInterface::ABSOLUTE_URL),
            'reporter_name' => $reporter ? $this->memberName($reporter) : (string) $report->reporter_name,
            'reporter_email' => $reporter ? (string) $reporter->email : (string) $report->reporter_email,
            'assignee_name' => $this->memberName($assignee),
            'assignee_email' => (string) $assignee?->email,
            'actor_name' => $actorName,
        ];
    }

    /**
     * Link zur Detailansicht – Seite wird unter System → Einstellungen → Problemmelder festgelegt.
     */
    private function getFrontendLink(ProblemReportModel $report): string
    {
        $pageId = (int) Config::get('pm_readerPage');
        $page = $pageId ? PageModel::findById($pageId) : null;

        if (null === $page) {
            return '';
        }

        try {
            return $this->contentUrlGenerator->generate($page, ['parameters' => '/'.$report->id], UrlGeneratorInterface::ABSOLUTE_URL);
        } catch (\Throwable) {
            return '';
        }
    }

    private function memberName(MemberModel|null $member): string
    {
        return $member ? trim($member->firstname.' '.$member->lastname) : '';
    }

    private function statusLabel(string $status): string
    {
        return $this->translator->trans('PM.status.'.$status, [], 'contao_default');
    }
}
