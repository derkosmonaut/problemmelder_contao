<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\Cron;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCronJob;
use Contao\CoreBundle\Framework\ContaoFramework;
use Derkosmonaut\ProblemmelderBundle\Model\ProblemReportModel;
use Derkosmonaut\ProblemmelderBundle\Service\ImageProcessor;
use Doctrine\DBAL\Connection;

/**
 * Datenschutz-Aufräumen, täglich:
 *  - unbestätigte Gast-Meldungen nach 24 h löschen
 *  - bei erledigten/abgelehnten Meldungen nach X Tagen Fotos und Gast-E-Mail entfernen
 */
#[AsCronJob('daily')]
final class CleanupCron
{
    public function __construct(
        private readonly ContaoFramework $framework,
        private readonly Connection $connection,
        private readonly ImageProcessor $imageProcessor,
        private readonly int $retentionDays,
    ) {
    }

    public function __invoke(): void
    {
        $this->framework->initialize();

        foreach (ProblemReportModel::findBy(['status=?', 'reported_at<?'], ['unconfirmed', time() - 86400]) ?? [] as $report) {
            $this->imageProcessor->delete($report->images);
            $this->connection->delete('tl_problem_report_entry', ['pid' => (int) $report->id]);
            $report->delete();
        }

        if ($this->retentionDays < 1) {
            return;
        }

        $reports = ProblemReportModel::findBy(
            ["status IN ('done','rejected')", 'closed_at>0', 'closed_at<?', "(images IS NOT NULL OR reporter_email!='')"],
            [time() - $this->retentionDays * 86400],
        );

        foreach ($reports ?? [] as $report) {
            $this->imageProcessor->delete($report->images);
            $report->images = null;
            $report->reporter_email = '';
            $report->ip_hash = '';
            $report->save();
        }
    }
}
