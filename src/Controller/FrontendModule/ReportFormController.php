<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\Controller\FrontendModule;

use Contao\CoreBundle\Controller\AltchaController;
use Contao\CoreBundle\Controller\FrontendModule\AbstractFrontendModuleController;
use Contao\CoreBundle\DependencyInjection\Attribute\AsFrontendModule;
use Contao\CoreBundle\Exception\RedirectResponseException;
use Contao\CoreBundle\OptIn\OptIn;
use Contao\CoreBundle\Twig\FragmentTemplate;
use Contao\ModuleModel;
use Contao\PageModel;
use Derkosmonaut\ProblemmelderBundle\Enum\EntryType;
use Derkosmonaut\ProblemmelderBundle\Enum\ReportStatus;
use Derkosmonaut\ProblemmelderBundle\Enum\Visibility;
use Derkosmonaut\ProblemmelderBundle\Model\ProblemCategoryModel;
use Derkosmonaut\ProblemmelderBundle\Model\ProblemReportModel;
use Derkosmonaut\ProblemmelderBundle\Security\AccessChecker;
use Derkosmonaut\ProblemmelderBundle\Security\SpamGuard;
use Derkosmonaut\ProblemmelderBundle\Service\ImageProcessor;
use Derkosmonaut\ProblemmelderBundle\Service\ReportNotifier;
use Derkosmonaut\ProblemmelderBundle\Service\ReportWorkflow;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

#[AsFrontendModule(type: self::TYPE, category: 'problemmelder', template: 'frontend_module/problem_report_form')]
final class ReportFormController extends AbstractFrontendModuleController
{
    public const TYPE = 'problem_report_form';

    private const OPT_IN_PREFIX = 'pm-';

    public function __construct(
        private readonly AccessChecker $access,
        private readonly SpamGuard $spamGuard,
        private readonly ImageProcessor $imageProcessor,
        private readonly ReportWorkflow $workflow,
        private readonly OptIn $optIn,
        private readonly TranslatorInterface $translator,
        private readonly ReportNotifier $notifier,
    ) {
    }

    protected function getResponse(FragmentTemplate $template, ModuleModel $model, Request $request): Response
    {
        $template->set('include_css', (bool) $model->pm_includeCss);

        $member = $this->access->getMember();
        $formId = 'pm_form_'.$model->id;

        $template->set('form_id', $formId);
        $template->set('is_guest', null === $member);
        $template->set('state', 'form');

        // Bestätigungslink aus der Opt-in-Mail
        if ($request->query->has('pm_token')) {
            $template->set('state', $this->confirmOptIn((string) $request->query->get('pm_token')));

            return $template->getResponse();
        }

        if ($request->query->has('pm_sent')) {
            $template->set('state', 'guest' === $request->query->get('pm_sent') ? 'sent_guest' : 'sent');

            return $template->getResponse();
        }

        if (null === $member && !$model->pm_allowGuests) {
            $template->set('state', 'login_required');

            return $template->getResponse();
        }

        $settings = [
            'location_mode' => $model->pm_locationMode ?: 'optional', // off | optional | mandatory
            'geolocation' => (bool) $model->pm_geolocation,
            'use_categories' => (bool) $model->pm_useCategories,
            'max_images' => max(0, (int) $model->pm_maxImages),
            'image_size' => max(800, (int) $model->pm_imageSize ?: 1600),
            'altcha' => null === $member && (bool) $model->pm_useAltcha,
        ];

        $categories = [];

        if ($settings['use_categories']) {
            foreach (ProblemCategoryModel::findPublished() ?? [] as $category) {
                $categories[(int) $category->id] = $category->title;
            }
        }

        $values = [];
        $errors = [];

        if ($request->isMethod('POST') && $request->request->get('FORM_SUBMIT') === $formId) {
            [$values, $errors] = $this->validate($request, $model, $settings, $categories, null === $member);

            if ([] === $errors) {
                $isGuest = null === $member;
                $report = $this->createReport($request, $model, $values, $settings, $member?->id, $isGuest);

                if ($isGuest) {
                    $this->sendOptIn($report, $request);
                }

                // Post/Redirect/Get – verhindert doppeltes Absenden
                $target = $model->jumpTo ? PageModel::findById((int) $model->jumpTo) : $this->getPageModel();
                $url = $this->generateContentUrl($target ?? $this->getPageModel());

                throw new RedirectResponseException($url.'?pm_sent='.($isGuest ? 'guest' : '1'));
            }
        }

        $template->set('settings', $settings);
        $template->set('categories', $categories);
        $template->set('values', $values);
        $template->set('errors', $errors);
        $template->set('stamp', $this->spamGuard->createFormStamp());
        $template->set('honeypot', SpamGuard::HONEYPOT_FIELD);
        $template->set('altcha', $settings['altcha'] ? [
            'challenge_url' => $this->generateUrl(AltchaController::class),
            'max_number' => $this->spamGuard->getAltchaRangeMax(),
            'secure' => $request->isSecure() || \in_array($request->getHost(), ['localhost', '127.0.0.1'], true),
        ] : null);
        $template->set('privacy_page', $model->pm_privacyPage ? PageModel::findById((int) $model->pm_privacyPage) : null);

        return $template->getResponse();
    }

    /**
     * @param array<string, mixed> $settings
     * @param array<int, string>   $categories
     *
     * @return array{0: array<string, mixed>, 1: array<string, string>}
     */
    private function validate(Request $request, ModuleModel $model, array $settings, array $categories, bool $isGuest): array
    {
        $post = $request->request;
        $errors = [];

        $values = [
            'title' => trim(mb_substr((string) $post->get('title', ''), 0, 255)),
            'description' => trim(mb_substr((string) $post->get('description', ''), 0, 5000)),
            'location_text' => trim(mb_substr((string) $post->get('location_text', ''), 0, 255)),
            'category' => (int) $post->get('category', 0),
            'lat' => $post->get('lat', ''),
            'lng' => $post->get('lng', ''),
            'geo_accuracy' => (int) $post->get('geo_accuracy', 0),
            'geo_source' => (string) $post->get('geo_source', ''),
            'reporter_name' => trim(mb_substr((string) $post->get('reporter_name', ''), 0, 128)),
            'reporter_email' => trim(mb_substr((string) $post->get('reporter_email', ''), 0, 255)),
        ];

        if ('' === $values['title']) {
            $errors['title'] = 'mandatory';
        }

        if ('' === $values['description']) {
            $errors['description'] = 'mandatory';
        }

        if ('mandatory' === $settings['location_mode'] && '' === $values['location_text'] && '' === $values['lat']) {
            $errors['location_text'] = 'locationMissing';
        }

        if ($settings['use_categories'] && [] !== $categories && !isset($categories[$values['category']])) {
            $errors['category'] = 'mandatory';
        }

        // Koordinaten: entweder beide gültig oder beide leer
        if ('' !== $values['lat'] || '' !== $values['lng']) {
            $lat = filter_var($values['lat'], FILTER_VALIDATE_FLOAT);
            $lng = filter_var($values['lng'], FILTER_VALIDATE_FLOAT);

            if (false === $lat || false === $lng || abs($lat) > 90 || abs($lng) > 180) {
                $values['lat'] = $values['lng'] = '';
            } else {
                $values['lat'] = number_format($lat, 7, '.', '');
                $values['lng'] = number_format($lng, 7, '.', '');
            }
        }

        if (!\in_array($values['geo_source'], ['browser', 'photo', 'map'], true) || '' === $values['lat']) {
            $values['geo_source'] = '';
            $values['geo_accuracy'] = 0;
        }

        // Fotos
        /** @var list<UploadedFile> $files */
        $files = array_values(array_filter((array) $request->files->get('images', [])));

        if (\count($files) > $settings['max_images']) {
            $errors['images'] = 'tooManyImages';
        } else {
            foreach ($files as $file) {
                if ($error = $this->imageProcessor->validate($file)) {
                    $errors['images'] = $error;
                    break;
                }
            }
        }

        $values['_files'] = $files;

        if ($isGuest) {
            if ('' === $values['reporter_name']) {
                $errors['reporter_name'] = 'mandatory';
            }

            if (!filter_var($values['reporter_email'], FILTER_VALIDATE_EMAIL)) {
                $errors['reporter_email'] = 'email';
            }

            if (!$post->get('privacy')) {
                $errors['privacy'] = 'privacy';
            }

            if ($spam = $this->spamGuard->check($request, (bool) $settings['altcha'])) {
                $errors['_form'] = $spam;
            }
        }

        return [$values, $errors];
    }

    /**
     * @param array<string, mixed> $values
     * @param array<string, mixed> $settings
     */
    private function createReport(Request $request, ModuleModel $model, array $values, array $settings, int|string|null $memberId, bool $isGuest): ProblemReportModel
    {
        $images = [];

        foreach ($values['_files'] as $file) {
            $images[] = $this->imageProcessor->process($file, $settings['image_size']);
        }

        $report = new ProblemReportModel();
        $report->tstamp = time();
        $report->reported_at = time();
        $report->title = $values['title'];
        $report->description = $values['description'];
        $report->location_text = $values['location_text'];
        $report->lat = '' !== $values['lat'] ? $values['lat'] : null;
        $report->lng = '' !== $values['lng'] ? $values['lng'] : null;
        $report->geo_accuracy = $values['geo_accuracy'];
        $report->geo_source = $values['geo_source'];
        $report->category = $values['category'];
        $report->images = [] !== $images ? serialize($images) : null;
        $report->member = (int) $memberId;
        $report->reporter_name = $isGuest ? $values['reporter_name'] : '';
        $report->reporter_email = $isGuest ? $values['reporter_email'] : '';
        $report->ip_hash = $this->spamGuard->ipHash($request);

        // Gast-Meldungen sind bis zur Bestätigung unsichtbar und danach erst einmal intern
        $report->status = $isGuest ? ReportStatus::Unconfirmed->value : ReportStatus::New->value;
        $report->visibility = $isGuest
            ? Visibility::Internal->value
            : (Visibility::tryFrom((string) $model->pm_defaultVisibility) ?? Visibility::Internal)->value;

        // Automatische Zuweisung über die Kategorie
        if ($values['category'] && ($category = ProblemCategoryModel::findById($values['category'])) && $category->assignee) {
            $report->assignee = (int) $category->assignee;

            if (!$isGuest) {
                $report->status = ReportStatus::Assigned->value;
            }
        }

        $report->save();

        $this->workflow->log($report, EntryType::Created, memberId: (int) $memberId);

        // Gäste: Benachrichtigungen erst nach der Bestätigung (confirmOptIn)
        if (!$isGuest) {
            $this->notifier->notifyNew($report, (int) $memberId);
            $this->notifier->notifyAssigned($report);
        }

        return $report;
    }

    private function sendOptIn(ProblemReportModel $report, Request $request): void
    {
        $token = $this->optIn->create(self::OPT_IN_PREFIX, $report->reporter_email, ['tl_problem_report' => [(int) $report->id]]);

        $link = $this->generateContentUrl($this->getPageModel(), [], UrlGeneratorInterface::ABSOLUTE_URL)
            .'?pm_token='.$token->getIdentifier();

        $token->send(
            $this->translator->trans('PM.optInSubject', [$request->getHost()], 'contao_default'),
            $this->translator->trans('PM.optInText', [$report->reporter_name, $report->title, $link], 'contao_default'),
        );
    }

    private function confirmOptIn(string $identifier): string
    {
        if (!str_starts_with($identifier, self::OPT_IN_PREFIX)) {
            return 'confirm_invalid';
        }

        $token = $this->optIn->find($identifier);

        if (null === $token || !$token->isValid() || $token->isConfirmed()) {
            return null !== $token && $token->isConfirmed() ? 'confirmed' : 'confirm_invalid';
        }

        $related = $token->getRelatedRecords();
        $token->confirm();

        foreach ($related['tl_problem_report'] ?? [] as $id) {
            $report = ProblemReportModel::findById((int) $id);

            if (null !== $report && ReportStatus::Unconfirmed->value === $report->status) {
                $target = $report->assignee ? ReportStatus::Assigned : ReportStatus::New;
                $this->workflow->changeStatus($report, $target);

                $this->notifier->notifyNew($report);
                $this->notifier->notifyAssigned($report);
            }
        }

        return 'confirmed';
    }
}
