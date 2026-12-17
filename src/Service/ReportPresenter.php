<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\Service;

use Contao\FilesModel;
use Contao\MemberModel;
use Contao\StringUtil;
use Contao\UserModel;
use Derkosmonaut\ProblemmelderBundle\Model\ProblemCategoryModel;
use Derkosmonaut\ProblemmelderBundle\Model\ProblemReportEntryModel;
use Derkosmonaut\ProblemmelderBundle\Model\ProblemReportModel;

/**
 * Bereitet Meldungen und Verlauf als einfache Arrays für die Twig-Templates auf.
 * Sensible Daten (Melder, E-Mail, Fotos) werden nur übergeben, wenn erlaubt.
 */
final class ReportPresenter
{
    /** @var array<int, string> */
    private array $memberNames = [];

    public function __construct(
        private readonly ImageUrlSigner $imageUrlSigner,
    ) {
    }

    /**
     * @param array{showAssignee?: bool, showReporter?: bool, showImages?: bool, imageModule?: int, detailUrl?: string|null} $options
     *
     * @return array<string, mixed>
     */
    public function present(ProblemReportModel $report, array $options = []): array
    {
        $category = $report->category ? ProblemCategoryModel::findById((int) $report->category) : null;
        $images = ($options['showImages'] ?? false) ? $this->getImages($report->images, (int) ($options['imageModule'] ?? 0)) : [];

        return [
            'id' => (int) $report->id,
            'title' => $report->title,
            'description' => $report->description,
            'status' => $report->status,
            'visibility' => $report->visibility,
            'category' => $category?->title,
            'location' => $report->location_text,
            'lat' => $report->lat,
            'lng' => $report->lng,
            'geo_accuracy' => (int) $report->geo_accuracy,
            'reported_at' => (int) $report->reported_at,
            'closed_at' => (int) $report->closed_at,
            'assignee_id' => (int) $report->assignee,
            'assignee' => ($options['showAssignee'] ?? false) ? $this->getMemberName((int) $report->assignee) : null,
            'reporter' => ($options['showReporter'] ?? false) ? $this->getReporterName($report) : null,
            'reporter_email' => ($options['showReporter'] ?? false) ? $report->reporter_email : null,
            'images' => $images,
            'thumb' => $images[0]['src'] ?? null,
            'image_count' => \count(StringUtil::deserialize($report->images, true)),
            'url' => $options['detailUrl'] ?? null,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function presentTimeline(ProblemReportModel $report, bool $includeInternal): array
    {
        $timeline = [];

        foreach (ProblemReportEntryModel::findByReport((int) $report->id, $includeInternal) ?? [] as $entry) {
            $timeline[] = [
                'type' => $entry->type,
                'date' => (int) $entry->tstamp,
                'author' => $this->getAuthorName($entry),
                'text' => $entry->text,
                'old' => $entry->old_value,
                'new' => $entry->new_value,
                // Bei Zuweisungen IDs in Namen übersetzen
                'old_label' => 'assign' === $entry->type ? $this->getMemberName((int) $entry->old_value) : $entry->old_value,
                'new_label' => 'assign' === $entry->type ? $this->getMemberName((int) $entry->new_value) : $entry->new_value,
                'internal' => (bool) $entry->internal,
            ];
        }

        return $timeline;
    }

    public function getMemberName(int $id): string|null
    {
        if ($id < 1) {
            return null;
        }

        if (!isset($this->memberNames[$id])) {
            $member = MemberModel::findById($id);
            $this->memberNames[$id] = $member ? trim($member->firstname.' '.$member->lastname) : '–';
        }

        return $this->memberNames[$id];
    }

    private function getReporterName(ProblemReportModel $report): string|null
    {
        if ($report->member) {
            return $this->getMemberName((int) $report->member);
        }

        return $report->reporter_name ?: null;
    }

    private function getAuthorName(ProblemReportEntryModel $entry): string|null
    {
        if ($entry->author_member) {
            return $this->getMemberName((int) $entry->author_member);
        }

        if ($entry->author_user) {
            return UserModel::findById((int) $entry->author_user)?->name;
        }

        return null;
    }

    /**
     * Fotos liegen im geschützten Ordner und werden über eine signierte,
     * zeitlich begrenzte URL ausgeliefert (siehe ImageController).
     *
     * @return list<array{src: string, full: string}> src = in Modul-Bildgröße, full = Original
     */
    private function getImages(string|null $images, int $moduleId): array
    {
        $urls = [];

        foreach (StringUtil::deserialize($images, true) as $uuid) {
            $file = FilesModel::findByUuid($uuid);

            if (null === $file) {
                continue;
            }

            $uuid = StringUtil::binToUuid($file->uuid);
            $urls[] = [
                'src' => $this->imageUrlSigner->generate($uuid, $moduleId),
                'full' => $this->imageUrlSigner->generate($uuid),
            ];
        }

        return $urls;
    }
}
