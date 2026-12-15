<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\Model;

use Contao\Model;
use Contao\Model\Collection;

/**
 * @property int         $id
 * @property int         $tstamp
 * @property string      $title
 * @property string      $description
 * @property string      $status
 * @property string      $visibility
 * @property int         $category
 * @property string      $location_text
 * @property string|null $lat
 * @property string|null $lng
 * @property int         $geo_accuracy
 * @property string      $geo_source
 * @property string|null $images
 * @property bool        $images_public
 * @property int         $member
 * @property string      $reporter_name
 * @property string      $reporter_email
 * @property int         $assignee
 * @property int         $reported_at
 * @property int         $closed_at
 * @property string      $ip_hash
 */
class ProblemReportModel extends Model
{
    protected static $strTable = 'tl_problem_report';

    /**
     * @param list<string> $statuses
     * @param list<string> $visibilities
     *
     * @return Collection<self>|null
     */
    public static function findForList(array $statuses, array $visibilities, array $filter = [], int $limit = 0, int $offset = 0): Collection|null
    {
        [$columns, $values] = self::buildListQuery($statuses, $visibilities, $filter);

        return static::findBy($columns, $values, [
            'order' => 'reported_at DESC, id DESC',
            'limit' => $limit,
            'offset' => $offset,
        ]);
    }

    /**
     * @param list<string> $statuses
     * @param list<string> $visibilities
     */
    public static function countForList(array $statuses, array $visibilities, array $filter = []): int
    {
        [$columns, $values] = self::buildListQuery($statuses, $visibilities, $filter);

        return static::countBy($columns, $values);
    }

    /**
     * @return Collection<self>|null
     */
    public static function findByReporter(int $memberId): Collection|null
    {
        return static::findBy(['member=?', 'status!=?'], [$memberId, 'unconfirmed'], ['order' => 'reported_at DESC']);
    }

    /**
     * Unterstützte Filter: category (int), assignee (int), unassigned (bool), visibleOrOwn (int Mitglieds-ID: eigene Meldungen
     * des Melders immer zeigen, auch wenn intern).
     *
     * @return array{0: list<string>, 1: list<mixed>}
     */
    private static function buildListQuery(array $statuses, array $visibilities, array $filter): array
    {
        $t = static::$strTable;
        $columns = [];
        $values = [];

        // Unbestätigte Gast-Meldungen nie anzeigen
        $statuses = array_values(array_diff($statuses, ['unconfirmed'])) ?: ['__none__'];
        $columns[] = "$t.status IN (".implode(',', array_fill(0, \count($statuses), '?')).')';
        array_push($values, ...$statuses);

        $visibilities = $visibilities ?: ['__none__'];
        $visibilityClause = "$t.visibility IN (".implode(',', array_fill(0, \count($visibilities), '?')).')';
        array_push($values, ...$visibilities);

        if (!empty($filter['visibleOrOwn'])) {
            $visibilityClause = "($visibilityClause OR $t.member=?)";
            $values[] = (int) $filter['visibleOrOwn'];
        }

        $columns[] = $visibilityClause;

        if (!empty($filter['category'])) {
            $columns[] = "$t.category=?";
            $values[] = (int) $filter['category'];
        }

        if (!empty($filter['assignee'])) {
            $columns[] = "$t.assignee=?";
            $values[] = (int) $filter['assignee'];
        }

        if (!empty($filter['unassigned'])) {
            $columns[] = "$t.assignee=0";
        }

        return [$columns, $values];
    }
}
