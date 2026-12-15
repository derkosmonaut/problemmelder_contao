<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\Security;

use Contao\FrontendUser;
use Contao\ModuleModel;
use Contao\StringUtil;
use Derkosmonaut\ProblemmelderBundle\Enum\ReportStatus;
use Derkosmonaut\ProblemmelderBundle\Enum\Visibility;
use Derkosmonaut\ProblemmelderBundle\Model\ProblemReportModel;
use Symfony\Bundle\SecurityBundle\Security;

/**
 * Rollen werden über Mitgliedergruppen im jeweiligen Frontend-Modul festgelegt:
 *  - pm_adminGroups:  sehen alles, weisen zu, setzen Sichtbarkeit
 *  - pm_editorGroups: sehen und bearbeiten die ihnen zugewiesenen Meldungen.
 */
final class AccessChecker
{
    public function __construct(private readonly Security $security)
    {
    }

    public function getMember(): FrontendUser|null
    {
        $user = $this->security->getUser();

        return $user instanceof FrontendUser ? $user : null;
    }

    public function getMemberId(): int
    {
        return (int) ($this->getMember()?->id ?? 0);
    }

    public function isAdmin(ModuleModel $module): bool
    {
        return $this->isInGroups($module->pm_adminGroups);
    }

    public function isEditor(ModuleModel $module): bool
    {
        return $this->isAdmin($module) || $this->isInGroups($module->pm_editorGroups);
    }

    /**
     * Sichtbarkeiten, die der aktuelle Besucher in Listen sehen darf.
     *
     * @return list<string>
     */
    public function getVisibleVisibilities(ModuleModel $module): array
    {
        if ($this->isAdmin($module)) {
            return Visibility::values();
        }

        return null !== $this->getMember()
            ? [Visibility::Public->value, Visibility::Members->value]
            : [Visibility::Public->value];
    }

    public function canView(ProblemReportModel $report, ModuleModel $module): bool
    {
        if (ReportStatus::Unconfirmed->value === $report->status) {
            return false;
        }

        if ($this->isAdmin($module) || $this->isOwnReport($report) || $this->isAssignedToMe($report)) {
            return true;
        }

        return \in_array($report->visibility, $this->getVisibleVisibilities($module), true);
    }

    /**
     * Status ändern + kommentieren: Admins immer, Bearbeiter nur bei eigener Zuständigkeit.
     */
    public function canEdit(ProblemReportModel $report, ModuleModel $module): bool
    {
        if ($this->isAdmin($module)) {
            return true;
        }

        return $this->isInGroups($module->pm_editorGroups) && $this->isAssignedToMe($report);
    }

    /**
     * Zuständigkeit und Sichtbarkeit ändern dürfen nur Admins.
     */
    public function canAssign(ModuleModel $module): bool
    {
        return $this->isAdmin($module);
    }

    /**
     * Interne Kommentare und Fotos sehen nur Beteiligte.
     */
    public function isStaffFor(ProblemReportModel $report, ModuleModel $module): bool
    {
        return $this->isAdmin($module) || $this->isAssignedToMe($report);
    }

    public function isOwnReport(ProblemReportModel $report): bool
    {
        $id = $this->getMemberId();

        return $id > 0 && (int) $report->member === $id;
    }

    public function isAssignedToMe(ProblemReportModel $report): bool
    {
        $id = $this->getMemberId();

        return $id > 0 && (int) $report->assignee === $id;
    }

    private function isInGroups(mixed $groups): bool
    {
        $member = $this->getMember();

        if (null === $member) {
            return false;
        }

        $allowed = array_map('intval', StringUtil::deserialize($groups, true));
        $memberGroups = array_map('intval', StringUtil::deserialize($member->groups, true));

        return [] !== array_intersect($allowed, $memberGroups);
    }
}
