<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\Service;

use Contao\MemberModel;
use Contao\ModuleModel;
use Contao\StringUtil;
use Derkosmonaut\ProblemmelderBundle\Enum\ReportStatus;
use Derkosmonaut\ProblemmelderBundle\Enum\Visibility;
use Derkosmonaut\ProblemmelderBundle\Model\ProblemReportModel;
use Derkosmonaut\ProblemmelderBundle\Security\AccessChecker;
use Symfony\Component\HttpFoundation\Request;

/**
 * Gemeinsame Bearbeitungslogik für Detailansicht und Admin-Modul:
 * Status, Zuständigkeit, Sichtbarkeit, Kommentar.
 */
final class ReportEditHandler
{
    public function __construct(
        private readonly AccessChecker $access,
        private readonly ReportWorkflow $workflow,
        private readonly ReportNotifier $notifier,
    ) {
    }

    public static function formId(ProblemReportModel $report): string
    {
        return 'pm_edit_'.$report->id;
    }

    /**
     * Daten für das Bearbeitungsformular im Template (oder null, wenn keine Rechte).
     *
     * @return array<string, mixed>|null
     */
    public function buildForm(ProblemReportModel $report, ModuleModel $module): array|null
    {
        if (!$this->access->canEdit($report, $module)) {
            return null;
        }

        $canAssign = $this->access->canAssign($module);

        return [
            'id' => self::formId($report),
            'statuses' => ReportStatus::values(true),
            'visibilities' => $canAssign ? Visibility::values() : [],
            'assignees' => $canAssign ? $this->getAssigneeOptions($module) : [],
            'can_assign' => $canAssign,
            'current' => [
                'status' => $report->status,
                'visibility' => $report->visibility,
                'assignee' => (int) $report->assignee,
            ],
        ];
    }

    /**
     * @return bool true, wenn das Formular dieser Meldung abgeschickt und verarbeitet wurde
     */
    public function handle(Request $request, ProblemReportModel $report, ModuleModel $module): bool
    {
        if (!$request->isMethod('POST') || $request->request->get('FORM_SUBMIT') !== self::formId($report)) {
            return false;
        }

        if (!$this->access->canEdit($report, $module)) {
            return false;
        }

        $memberId = $this->access->getMemberId();
        $assigneeBefore = (int) $report->assignee;
        $comment = trim(mb_substr((string) $request->request->get('comment', ''), 0, 500));
        $internal = (bool) $request->request->get('internal');

        if ($this->access->canAssign($module)) {
            $assignee = (int) $request->request->get('assignee', 0);

            if (0 === $assignee || \array_key_exists($assignee, $this->getAssigneeOptions($module))) {
                $this->workflow->assign($report, $assignee, $memberId);
            }

            if ($visibility = Visibility::tryFrom((string) $request->request->get('visibility'))) {
                $this->workflow->setVisibility($report, $visibility, $memberId);
            }
        }

        $status = ReportStatus::tryFrom((string) $request->request->get('status'));

        // Nur übernehmen, wenn der Nutzer den Status im Formular wirklich geändert hat
        // (sonst würde ein automatisches „zugewiesen“ durch die Zuweisung wieder überschrieben)
        $statusChanged = $status && $status->value !== (string) $request->request->get('status_before');

        if ((int) $report->assignee !== $assigneeBefore) {
            $this->notifier->notifyAssigned($report, $memberId);
        }

        if ($statusChanged && \in_array($status, ReportStatus::selectable(), true)) {
            $statusBefore = $report->status;

            // Kommentar hängt am Statuswechsel („erledigt – Firma war da“)
            $this->workflow->changeStatus($report, $status, $memberId, 0, $comment, $internal);
            $this->notifier->notifyStatusChanged($report, $statusBefore, $internal ? '' : $comment, $memberId);
        } else {
            $this->workflow->comment($report, $comment, $internal, $memberId);

            if (!$internal) {
                $this->notifier->notifyComment($report, $comment, $memberId);
            }
        }

        return true;
    }

    /**
     * Zuweisbare Mitglieder = Mitglieder der Gruppen aus pm_assigneeGroups.
     *
     * @return array<int, string>
     */
    public function getAssigneeOptions(ModuleModel $module): array
    {
        $groups = array_map('intval', StringUtil::deserialize($module->pm_assigneeGroups, true));
        $options = [];

        if ([] === $groups) {
            return $options;
        }

        foreach (MemberModel::findBy(['disable=?'], [0], ['order' => 'lastname, firstname']) ?? [] as $member) {
            $memberGroups = array_map('intval', StringUtil::deserialize($member->groups, true));

            if ([] !== array_intersect($groups, $memberGroups)) {
                $options[(int) $member->id] = trim($member->firstname.' '.$member->lastname);
            }
        }

        return $options;
    }
}
