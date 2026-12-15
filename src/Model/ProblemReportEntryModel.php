<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\Model;

use Contao\Model;
use Contao\Model\Collection;

/**
 * Verlaufseintrag (Kommentar, Statuswechsel, Zuweisung …) zu einer Meldung.
 *
 * @property int    $id
 * @property int    $pid
 * @property int    $tstamp
 * @property string $type
 * @property int    $author_member
 * @property int    $author_user
 * @property string $text
 * @property string $old_value
 * @property string $new_value
 * @property bool   $internal
 */
class ProblemReportEntryModel extends Model
{
    protected static $strTable = 'tl_problem_report_entry';

    /**
     * @return Collection<self>|null
     */
    public static function findByReport(int $reportId, bool $includeInternal): Collection|null
    {
        $columns = ['pid=?'];
        $values = [$reportId];

        if (!$includeInternal) {
            $columns[] = 'internal=?';
            $values[] = 0;
        }

        return static::findBy($columns, $values, ['order' => 'tstamp ASC, id ASC']);
    }
}
