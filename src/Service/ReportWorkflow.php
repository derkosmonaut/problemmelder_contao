<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\Service;

use Derkosmonaut\ProblemmelderBundle\Enum\EntryType;
use Derkosmonaut\ProblemmelderBundle\Enum\ReportStatus;
use Derkosmonaut\ProblemmelderBundle\Enum\Visibility;
use Derkosmonaut\ProblemmelderBundle\Model\ProblemReportEntryModel;
use Derkosmonaut\ProblemmelderBundle\Model\ProblemReportModel;

/**
 * Alle Änderungen an einer Meldung laufen hier durch, damit der Verlauf
 * (tl_problem_report_entry) immer vollständig ist.
 *
 * Akteur: entweder Mitglied (Frontend) oder Backend-User.
 */
final class ReportWorkflow
{
    public function changeStatus(ProblemReportModel $report, ReportStatus $status, int $memberId = 0, int $userId = 0, string $comment = '', bool $internal = false): void
    {
        if ($report->status === $status->value) {
            return;
        }

        $old = $report->status;
        $report->status = $status->value;
        $report->closed_at = $status->isClosed() ? time() : 0;
        $report->tstamp = time();
        $report->save();

        $this->log($report, EntryType::Status, $comment, $old, $status->value, $internal, $memberId, $userId);
    }

    public function assign(ProblemReportModel $report, int $assigneeId, int $memberId = 0, int $userId = 0): void
    {
        if ((int) $report->assignee === $assigneeId) {
            return;
        }

        $old = (string) $report->assignee;
        $report->assignee = $assigneeId;

        // Neue Meldung wird mit der Zuweisung automatisch „zugewiesen“
        if ($assigneeId > 0 && ReportStatus::New->value === $report->status) {
            $this->changeStatus($report, ReportStatus::Assigned, $memberId, $userId);
        }

        $report->tstamp = time();
        $report->save();

        $this->log($report, EntryType::Assign, '', $old, (string) $assigneeId, false, $memberId, $userId);
    }

    public function setVisibility(ProblemReportModel $report, Visibility $visibility, int $memberId = 0, int $userId = 0): void
    {
        if ($report->visibility === $visibility->value) {
            return;
        }

        $old = $report->visibility;
        $report->visibility = $visibility->value;
        $report->tstamp = time();
        $report->save();

        // Sichtbarkeitswechsel sind nur für das Team interessant
        $this->log($report, EntryType::Visibility, '', $old, $visibility->value, true, $memberId, $userId);
    }

    public function comment(ProblemReportModel $report, string $text, bool $internal, int $memberId = 0, int $userId = 0): void
    {
        $text = trim($text);

        if ('' === $text) {
            return;
        }

        $this->log($report, EntryType::Comment, $text, '', '', $internal, $memberId, $userId);
    }

    public function log(ProblemReportModel $report, EntryType $type, string $text = '', string $old = '', string $new = '', bool $internal = false, int $memberId = 0, int $userId = 0): ProblemReportEntryModel
    {
        $entry = new ProblemReportEntryModel();
        $entry->pid = (int) $report->id;
        $entry->tstamp = time();
        $entry->type = $type->value;
        $entry->text = mb_substr($text, 0, 1000);
        $entry->old_value = $old;
        $entry->new_value = $new;
        $entry->internal = $internal ? 1 : 0;
        $entry->author_member = $memberId;
        $entry->author_user = $userId;
        $entry->save();

        return $entry;
    }
}
