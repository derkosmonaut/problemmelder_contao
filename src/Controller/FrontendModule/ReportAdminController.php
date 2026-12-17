<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\Controller\FrontendModule;

use Contao\CoreBundle\Controller\FrontendModule\AbstractFrontendModuleController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsFrontendModule;
use Contao\CoreBundle\Exception\RedirectResponseException;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\ModuleModel;
use Contao\PageModel;
use Derkosmonaut\ProblemmelderBundle\Enum\ReportStatus;
use Derkosmonaut\ProblemmelderBundle\Enum\Visibility;
use Derkosmonaut\ProblemmelderBundle\Model\ProblemCategoryModel;
use Derkosmonaut\ProblemmelderBundle\Model\ProblemReportModel;
use Derkosmonaut\ProblemmelderBundle\Security\AccessChecker;
use Derkosmonaut\ProblemmelderBundle\Service\ReportEditHandler;
use Derkosmonaut\ProblemmelderBundle\Service\ReportPresenter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Arbeitsliste für Admins und Bearbeiter.
 *  - Admins: alle Meldungen (auch intern), Filter „mir zugewiesen“/„nicht zugewiesen“, Schnellbearbeitung inkl. Zuweisung
 *  - Bearbeiter: nur die ihnen zugewiesenen Meldungen („Meine Aufgaben“)
 */
#[AsFrontendModule(type: self::TYPE, category: 'problemmelder', template: 'frontend_module/problem_report_admin')]
final class ReportAdminController extends AbstractFrontendModuleController
{
    public const TYPE = 'problem_report_admin';

    public function __construct(
        private readonly AccessChecker $access,
        private readonly ReportPresenter $presenter,
        private readonly ReportEditHandler $editHandler,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ModuleModel $model, Request $request): Response
    {
        $template->set('include_css', (bool) $model->pm_includeCss);

        if (!$this->access->isEditor($model)) {
            // Nicht berechtigt: Modul gar nicht ausgeben
            return new Response('');
        }

        $isAdmin = $this->access->isAdmin($model);
        $memberId = $this->access->getMemberId();

        // Filter
        $statusFilter = (string) $request->query->get('status', '');
        $statuses = ReportStatus::tryFrom($statusFilter) && 'unconfirmed' !== $statusFilter
            ? [$statusFilter]
            : array_values(array_filter(ReportStatus::values(true), static fn (string $s): bool => ReportStatus::from($s)->isOpen()));

        if ('all' === $statusFilter) {
            $statuses = ReportStatus::values(true);
        }

        $assigneeFilter = (string) $request->query->get('assignee', $isAdmin ? '' : 'me');

        $filter = ['category' => (int) $request->query->get('category', 0)];

        if (!$isAdmin || 'me' === $assigneeFilter) {
            $filter['assignee'] = $memberId; // Bearbeiter sehen immer nur ihre eigenen
        } elseif ('none' === $assigneeFilter) {
            $filter['unassigned'] = true;
        }

        $perPage = max(1, (int) $model->perPage ?: 30);
        $page = max(1, (int) $request->query->get('page_pm'.$model->id, 1));

        $reports = ProblemReportModel::findForList($statuses, Visibility::values(), $filter, $perPage, ($page - 1) * $perPage);
        $total = ProblemReportModel::countForList($statuses, Visibility::values(), $filter);

        $jumpTo = $model->jumpTo ? PageModel::findById((int) $model->jumpTo) : null;
        $items = [];

        foreach ($reports ?? [] as $report) {
            // Schnellbearbeitung direkt in der Liste
            if ($this->editHandler->handle($request, $report, $model)) {
                throw new RedirectResponseException($request->getUri());
            }

            $item = $this->presenter->present($report, [
                'showAssignee' => true,
                'showReporter' => true,
                'showImages' => true,
                'imageModule' => (int) $model->id,
                'detailUrl' => $jumpTo ? $this->generateContentUrl($jumpTo, ['parameters' => '/'.$report->id]) : null,
            ]);
            $item['edit_form'] = $this->editHandler->buildForm($report, $model);
            $items[] = $item;
        }

        $categories = [];

        foreach (ProblemCategoryModel::findPublished() ?? [] as $category) {
            $categories[(int) $category->id] = $category->title;
        }

        $template->set('items', $items);
        $template->set('module_id', (int) $model->id);
        $template->set('is_admin', $isAdmin);
        $template->set('statuses', ReportStatus::values(true));
        $template->set('categories', $categories);
        $template->set('active', [
            'status' => $statusFilter,
            'assignee' => $assigneeFilter,
            'category' => $filter['category'],
        ]);
        $template->set('pagination', [
            'page' => $page,
            'pages' => (int) ceil($total / $perPage),
            'param' => 'page_pm'.$model->id,
            'total' => $total,
        ]);

        $response = $template->getResponse();
        $response->setPrivate();

        return $response;
    }
}
