<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\Controller\FrontendModule;

use Contao\CoreBundle\Controller\FrontendModule\AbstractFrontendModuleController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsFrontendModule;
use Contao\CoreBundle\Exception\PageNotFoundException;
use Contao\CoreBundle\Exception\RedirectResponseException;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\Input;
use Contao\ModuleModel;
use Derkosmonaut\ProblemmelderBundle\Model\ProblemReportModel;
use Derkosmonaut\ProblemmelderBundle\Security\AccessChecker;
use Derkosmonaut\ProblemmelderBundle\Service\ReportEditHandler;
use Derkosmonaut\ProblemmelderBundle\Service\ReportNotifier;
use Derkosmonaut\ProblemmelderBundle\Service\ReportPresenter;
use Derkosmonaut\ProblemmelderBundle\Service\ReportWorkflow;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Detailansicht einer Meldung mit Verlauf. Wer berechtigt ist, kann hier auch
 * Status/Zuständigkeit ändern und kommentieren. Der Melder kann (optional) Rückfragen stellen.
 */
#[AsFrontendModule(type: self::TYPE, category: 'problemmelder', template: 'frontend_module/problem_report_reader')]
final class ReportReaderController extends AbstractFrontendModuleController
{
    public const TYPE = 'problem_report_reader';

    public function __construct(
        private readonly AccessChecker $access,
        private readonly ReportPresenter $presenter,
        private readonly ReportEditHandler $editHandler,
        private readonly ReportWorkflow $workflow,
        private readonly ReportNotifier $notifier,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ModuleModel $model, Request $request): Response
    {
        $template->set('include_css', (bool) $model->pm_includeCss);

        $this->initializeContaoFramework();

        // Input::get() markiert den Parameter als verwendet – sonst antwortet Contao mit 404
        $id = (int) $this->getContaoAdapter(Input::class)->get('auto_item');

        // Seite ohne ID aufgerufen (z. B. Vorschau): einfach nichts ausgeben
        if ($id < 1) {
            return new Response('');
        }

        $report = ProblemReportModel::findById($id);

        if (null === $report || !$this->access->canView($report, $model)) {
            throw new PageNotFoundException('Problem report not found or not visible.');
        }

        $isStaff = $this->access->isStaffFor($report, $model);
        $isOwn = $this->access->isOwnReport($report);
        $selfUrl = $this->generateContentUrl($this->getPageModel(), ['parameters' => '/'.$report->id]);

        // Bearbeitung durch Admin/Bearbeiter
        if ($this->editHandler->handle($request, $report, $model)) {
            throw new RedirectResponseException($selfUrl);
        }

        // Rückfrage des Melders
        $canReporterComment = $isOwn && $model->pm_allowReporterComments;

        if ($canReporterComment && $request->isMethod('POST') && $request->request->get('FORM_SUBMIT') === 'pm_reply_'.$report->id) {
            $reply = trim(mb_substr((string) $request->request->get('comment', ''), 0, 500));
            $this->workflow->comment($report, $reply, false, $this->access->getMemberId());
            $this->notifier->notifyComment($report, $reply, $this->access->getMemberId());

            throw new RedirectResponseException($selfUrl);
        }

        $template->set('report', $this->presenter->present($report, [
            'showAssignee' => $isStaff || (bool) $model->pm_showAssignee,
            'showReporter' => $isStaff,
            'showImages' => $isStaff || $isOwn || (bool) $report->images_public,
            'imageModule' => (int) $model->id,
        ]));
        $template->set('timeline', $this->presenter->presentTimeline($report, $isStaff));
        $template->set('edit_form', $this->editHandler->buildForm($report, $model));
        $template->set('reply_form', $canReporterComment ? 'pm_reply_'.$report->id : null);
        $template->set('is_staff', $isStaff);

        // Detailseiten nicht cachen, da personenbezogene Inhalte
        $response = $template->getResponse();
        $response->setPrivate();

        return $response;
    }
}
