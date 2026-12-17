<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\Controller\FrontendModule;

use Contao\CoreBundle\Controller\FrontendModule\AbstractFrontendModuleController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsFrontendModule;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\ModuleModel;
use Contao\PageModel;
use Contao\StringUtil;
use Derkosmonaut\ProblemmelderBundle\Enum\ReportStatus;
use Derkosmonaut\ProblemmelderBundle\Model\ProblemCategoryModel;
use Derkosmonaut\ProblemmelderBundle\Model\ProblemReportModel;
use Derkosmonaut\ProblemmelderBundle\Security\AccessChecker;
use Derkosmonaut\ProblemmelderBundle\Service\ReportPresenter;
use Doctrine\DBAL\Connection;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Öffentliche (bzw. Mitglieder-)Liste, filterbar nach Status und Kategorie.
 * Interne Meldungen erscheinen hier nur für Admins und den Melder selbst.
 */
#[AsFrontendModule(type: self::TYPE, category: 'problemmelder', template: 'frontend_module/problem_report_list')]
final class ReportListController extends AbstractFrontendModuleController
{
    public const TYPE = 'problem_report_list';

    public function __construct(
        private readonly AccessChecker $access,
        private readonly ReportPresenter $presenter,
        private readonly Connection $connection,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ModuleModel $model, Request $request): Response
    {
        $template->set('include_css', (bool) $model->pm_includeCss);

        // Status, die dieses Modul überhaupt zeigt (Einstellung im Modul)
        $allowedStatuses = array_values(array_intersect(
            StringUtil::deserialize($model->pm_statuses, true) ?: ReportStatus::values(true),
            ReportStatus::values(true),
        ));

        // Filter aus der URL (?status=…&category=…)
        $statusFilter = (string) $request->query->get('status', '');
        $statuses = \in_array($statusFilter, $allowedStatuses, true) ? [$statusFilter] : $allowedStatuses;

        $filter = [
            'category' => (int) $request->query->get('category', 0),
            'visibleOrOwn' => $this->access->getMemberId(),
        ];

        // Filter nach Zuständigkeit (nur wenn Zuständigkeit angezeigt wird)
        $assigneeFilter = $model->pm_showAssignee ? (string) $request->query->get('assignee', '') : '';

        if ('none' === $assigneeFilter) {
            $filter['unassigned'] = true;
        } elseif ((int) $assigneeFilter > 0) {
            $filter['assignee'] = (int) $assigneeFilter;
        }

        $visibilities = $this->access->getVisibleVisibilities($model);
        $perPage = max(1, (int) $model->perPage ?: 20);
        $page = max(1, (int) $request->query->get('page_pm'.$model->id, 1));

        $total = ProblemReportModel::countForList($statuses, $visibilities, $filter);

        // Gesamtzahl begrenzen (z. B. „die 5 neuesten Meldungen“), 0 = alle
        $maxItems = (int) $model->pm_limit;

        if ($maxItems > 0) {
            $total = min($total, $maxItems);
        }

        $offset = ($page - 1) * $perPage;
        $limit = min($perPage, max(0, $total - $offset));

        $reports = $limit > 0 ? ProblemReportModel::findForList($statuses, $visibilities, $filter, $limit, $offset) : null;

        $jumpTo = $model->jumpTo ? PageModel::findById((int) $model->jumpTo) : null;
        $items = [];

        foreach ($reports ?? [] as $report) {
            $items[] = $this->presenter->present($report, [
                'showAssignee' => (bool) $model->pm_showAssignee,
                'showImages' => (bool) $report->images_public || $this->access->isAdmin($model) || $this->access->isOwnReport($report),
                'imageModule' => (int) $model->id,
                'detailUrl' => $jumpTo ? $this->generateContentUrl($jumpTo, ['parameters' => '/'.$report->id]) : null,
            ]);
        }

        $categories = [];

        foreach (ProblemCategoryModel::findPublished() ?? [] as $category) {
            $categories[(int) $category->id] = $category->title;
        }

        $template->set('items', $items);
        $template->set('module_id', (int) $model->id);
        $template->set('show_filter', !$model->pm_hideFilter);
        $template->set('assignees', $model->pm_showAssignee ? $this->getAssigneeOptions() : []);
        $template->set('statuses', $allowedStatuses);
        $template->set('categories', $categories);
        $template->set('active', ['status' => $statusFilter, 'category' => $filter['category'], 'assignee' => $assigneeFilter]);
        $template->set('show_assignee', (bool) $model->pm_showAssignee);
        $template->set('pagination', [
            'page' => $page,
            'pages' => (int) ceil($total / $perPage),
            'param' => 'page_pm'.$model->id,
            'total' => $total,
        ]);

        return $template->getResponse();
    }

    /**
     * Alle Mitglieder, denen aktuell mindestens eine Meldung zugewiesen ist.
     *
     * @return array<int, string>
     */
    private function getAssigneeOptions(): array
    {
        $options = [];
        $ids = $this->connection->fetchFirstColumn("SELECT DISTINCT assignee FROM tl_problem_report WHERE assignee>0 AND status!='unconfirmed'");

        foreach ($ids as $id) {
            if ($name = $this->presenter->getMemberName((int) $id)) {
                $options[(int) $id] = $name;
            }
        }

        asort($options, SORT_NATURAL | SORT_FLAG_CASE);

        return $options;
    }
}
