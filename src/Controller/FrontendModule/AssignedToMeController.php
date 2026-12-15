<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\Controller\FrontendModule;

use Contao\CoreBundle\Controller\FrontendModule\AbstractFrontendModuleController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsFrontendModule;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\ModuleModel;
use Contao\PageModel;
use Derkosmonaut\ProblemmelderBundle\Enum\ReportStatus;
use Derkosmonaut\ProblemmelderBundle\Enum\Visibility;
use Derkosmonaut\ProblemmelderBundle\Model\ProblemReportModel;
use Derkosmonaut\ProblemmelderBundle\Security\AccessChecker;
use Derkosmonaut\ProblemmelderBundle\Service\ReportPresenter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kompakte Hinweis-Box fürs Dashboard: „Dir sind 3 offene Meldungen zugewiesen“
 * mit den neuesten Einträgen und Link zur Verwaltung.
 */
#[AsFrontendModule(type: self::TYPE, category: 'problemmelder', template: 'frontend_module/problem_report_assigned')]
final class AssignedToMeController extends AbstractFrontendModuleController
{
    public const TYPE = 'problem_report_assigned';

    public function __construct(
        private readonly AccessChecker $access,
        private readonly ReportPresenter $presenter,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ModuleModel $model, Request $request): Response
    {
        $template->set('include_css', (bool) $model->pm_includeCss);

        $memberId = $this->access->getMemberId();

        if ($memberId < 1) {
            return new Response('');
        }

        $openStatuses = array_values(array_filter(
            ReportStatus::values(true),
            static fn (string $s): bool => ReportStatus::from($s)->isOpen(),
        ));

        $filter = ['assignee' => $memberId];
        $limit = max(1, (int) $model->perPage ?: 5);
        $total = ProblemReportModel::countForList($openStatuses, Visibility::values(), $filter);

        // Nichts zu tun: auf Wunsch komplett ausblenden
        if (0 === $total && $model->pm_hideEmpty) {
            return new Response('');
        }

        $readerPage = $model->jumpTo ? PageModel::findById((int) $model->jumpTo) : null;
        $adminPage = $model->pm_adminPage ? PageModel::findById((int) $model->pm_adminPage) : null;
        $items = [];

        foreach (ProblemReportModel::findForList($openStatuses, Visibility::values(), $filter, $limit) ?? [] as $report) {
            $items[] = $this->presenter->present($report, [
                'detailUrl' => $readerPage ? $this->generateContentUrl($readerPage, ['parameters' => '/'.$report->id]) : null,
            ]);
        }

        $template->set('items', $items);
        $template->set('total', $total);
        $template->set('more', max(0, $total - \count($items)));
        $template->set('admin_url', $adminPage ? $this->generateContentUrl($adminPage).'?assignee=me' : null);

        $response = $template->getResponse();
        $response->setPrivate();

        return $response;
    }
}
