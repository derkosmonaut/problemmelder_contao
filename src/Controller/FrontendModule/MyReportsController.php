<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\Controller\FrontendModule;

use Contao\CoreBundle\Controller\FrontendModule\AbstractFrontendModuleController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsFrontendModule;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\ModuleModel;
use Contao\PageModel;
use Derkosmonaut\ProblemmelderBundle\Model\ProblemReportModel;
use Derkosmonaut\ProblemmelderBundle\Security\AccessChecker;
use Derkosmonaut\ProblemmelderBundle\Service\ReportPresenter;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * „Meine Meldungen“: was habe ich gemeldet und wie ist der Stand?
 */
#[AsFrontendModule(type: self::TYPE, category: 'problemmelder', template: 'frontend_module/problem_report_mine')]
final class MyReportsController extends AbstractFrontendModuleController
{
    public const TYPE = 'problem_report_mine';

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

        $jumpTo = $model->jumpTo ? PageModel::findById((int) $model->jumpTo) : null;
        $items = [];

        foreach (ProblemReportModel::findByReporter($memberId) ?? [] as $report) {
            $items[] = $this->presenter->present($report, [
                'showAssignee' => (bool) $model->pm_showAssignee,
                'showImages' => true,
                'imageModule' => (int) $model->id,
                'detailUrl' => $jumpTo ? $this->generateContentUrl($jumpTo, ['parameters' => '/'.$report->id]) : null,
            ]);
        }

        $template->set('items', $items);

        $response = $template->getResponse();
        $response->setPrivate();

        return $response;
    }
}
