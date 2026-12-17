<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\EventListener\DataContainer;

use Contao\BackendUser;
use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Derkosmonaut\ProblemmelderBundle\Enum\EntryType;
use Derkosmonaut\ProblemmelderBundle\Enum\ReportStatus;
use Derkosmonaut\ProblemmelderBundle\Model\ProblemReportModel;
use Derkosmonaut\ProblemmelderBundle\Model\ProblemReportEntryModel;
use Derkosmonaut\ProblemmelderBundle\Service\ImageProcessor;
use Derkosmonaut\ProblemmelderBundle\Service\ReportNotifier;
use Derkosmonaut\ProblemmelderBundle\Service\ReportPresenter;
use Derkosmonaut\ProblemmelderBundle\Service\ReportWorkflow;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Backend: Änderungen an Status/Zuständigkeit/Sichtbarkeit protokollieren,
 * Kommentare dem Backend-User zuordnen, Listenansicht hübsch machen.
 */
final class ReportBackendListener
{
    /** Merkt sich Änderungen zwischen onbeforesubmit und onsubmit */
    private array $pendingChanges = [];

    /** Neu angelegte Kommentare (für die Benachrichtigung nach dem Speichern) */
    private array $newEntries = [];

    public function __construct(
        private readonly Security $security,
        private readonly ReportWorkflow $workflow,
        private readonly ReportPresenter $presenter,
        private readonly ImageProcessor $imageProcessor,
        private readonly TranslatorInterface $translator,
        private readonly ReportNotifier $notifier,
    ) {
    }

    #[AsCallback(table: 'tl_problem_report', target: 'config.onbeforesubmit')]
    public function collectChanges(array $values, DataContainer $dc): array
    {
        $current = $dc->getCurrentRecord() ?? [];

        foreach (['status', 'assignee', 'visibility'] as $field) {
            if (\array_key_exists($field, $values) && (string) $values[$field] !== (string) ($current[$field] ?? '')) {
                $this->pendingChanges[(int) $dc->id][$field] = [(string) ($current[$field] ?? ''), (string) $values[$field]];
            }
        }

        // Abschlussdatum setzen/zurücksetzen
        if (isset($values['status'])) {
            $closed = ReportStatus::tryFrom((string) $values['status'])?->isClosed() ?? false;
            $values['closed_at'] = $closed ? ((int) ($current['closed_at'] ?? 0) ?: time()) : 0;
        }

        return $values;
    }

    #[AsCallback(table: 'tl_problem_report', target: 'config.onsubmit')]
    public function logChanges(DataContainer $dc): void
    {
        $changes = $this->pendingChanges[(int) $dc->id] ?? [];
        unset($this->pendingChanges[(int) $dc->id]);

        if ([] === $changes || null === ($report = ProblemReportModel::findById((int) $dc->id))) {
            return;
        }

        $userId = $this->getBackendUserId();
        $types = ['status' => EntryType::Status, 'assignee' => EntryType::Assign, 'visibility' => EntryType::Visibility];

        foreach ($changes as $field => [$old, $new]) {
            $this->workflow->log($report, $types[$field], '', $old, $new, 'visibility' === $field, 0, $userId);
        }

        if (isset($changes['assignee']) && $report->assignee) {
            $this->notifier->notifyAssigned($report, 0, $userId);
        }

        if (isset($changes['status'])) {
            $this->notifier->notifyStatusChanged($report, $changes['status'][0], '', 0, $userId);
        }
    }

    #[AsCallback(table: 'tl_problem_report', target: 'config.ondelete')]
    public function deleteImages(DataContainer $dc): void
    {
        $this->imageProcessor->delete($dc->getCurrentRecord()['images'] ?? null);
    }

    #[AsCallback(table: 'tl_problem_report_entry', target: 'config.onbeforesubmit')]
    public function setEntryAuthor(array $values, DataContainer $dc): array
    {
        $current = $dc->getCurrentRecord() ?? [];

        if (empty($current['author_user']) && empty($current['author_member'])) {
            $values['author_user'] = $this->getBackendUserId();
            $values['type'] = EntryType::Comment->value;
            $this->newEntries[(int) $dc->id] = true;
        }

        return $values;
    }

    #[AsCallback(table: 'tl_problem_report_entry', target: 'config.onsubmit')]
    public function notifyEntry(DataContainer $dc): void
    {
        if (!isset($this->newEntries[(int) $dc->id])) {
            return;
        }

        unset($this->newEntries[(int) $dc->id]);

        $entry = ProblemReportEntryModel::findById((int) $dc->id);
        $report = $entry ? ProblemReportModel::findById((int) $entry->pid) : null;

        if (null !== $report && !$entry->internal) {
            $this->notifier->notifyComment($report, (string) $entry->text, 0, (int) $entry->author_user);
        }
    }

    #[AsCallback(table: 'tl_problem_report_entry', target: 'list.sorting.child_record')]
    public function renderEntry(array $row): string
    {
        $date = date('d.m.Y H:i', (int) $row['tstamp']);
        $type = $this->translator->trans('PM.entryType.'.$row['type'], [], 'contao_default');
        $lock = $row['internal'] ? ' 🔒' : '';

        $change = '';

        if ('' !== $row['old_value'] || '' !== $row['new_value']) {
            [$old, $new] = 'assign' === $row['type']
                ? [$this->presenter->getMemberName((int) $row['old_value']) ?? '–', $this->presenter->getMemberName((int) $row['new_value']) ?? '–']
                : [$row['old_value'] ?: '–', $row['new_value'] ?: '–'];
            $change = \sprintf(' <span class="tl_gray">%s → %s</span>', htmlspecialchars($old), htmlspecialchars($new));
        }

        $text = '' !== (string) $row['text'] ? '<br>'.nl2br(htmlspecialchars((string) $row['text'])) : '';

        return \sprintf('<div><strong>%s</strong> · %s%s%s%s</div>', $date, $type, $change, $lock, $text);
    }

    private function getBackendUserId(): int
    {
        $user = $this->security->getUser();

        return $user instanceof BackendUser ? (int) $user->id : 0;
    }
}
