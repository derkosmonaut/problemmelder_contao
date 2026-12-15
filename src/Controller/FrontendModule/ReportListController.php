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

        $visibilities = $this->access->getVisibleVisibilities($model);
        $perPage = max(1, (int) $model->perPage ?: 20);
        $page = max(1, (int) $request->query->get('page_pm'.$model->id, 1));

        $total = ProblemReportModel::countForList($statuses, $visibilities, $filter);
        $reports = ProblemReportModel::findForList($statuses, $visibilities, $filter, $perPage, ($page - 1) * $perPage);

        $jumpTo = $model->jumpTo ? PageModel::findById((int) $model->jumpTo) : null;
        $items = [];

        foreach ($reports ?? [] as $report) {
            $items[] = $this->presenter->present($report, [
                'showAssignee' => (bool) $model->pm_showAssignee,
                'detailUrl' => $jumpTo ? $this->generateContentUrl($jumpTo, ['parameters' => '/'.$report->id]) : null,
            ]);
        }

        $categories = [];

        foreach (ProblemCategoryModel::findPublished() ?? [] as $category) {
            $categories[(int) $category->id] = $category->title;
        }

        $template->set('items', $items);
        $template->set('statuses', $allowedStatuses);
        $template->set('categories', $categories);
        $template->set('active', ['status' => $statusFilter, 'category' => $filter['category']]);
        $template->set('show_assignee', (bool) $model->pm_showAssignee);
        $template->set('pagination', [
            'page' => $page,
            'pages' => (int) ceil($total / $perPage),
            'param' => 'page_pm'.$model->id,
            'total' => $total,
        ]);

        return $template->getResponse();
    }
}
