<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\Model;

use Contao\Model;
use Contao\Model\Collection;

/**
 * Kategorie = WAS ist kaputt (Sanitär, Elektrik, Wege …).
 * Optional mit Standard-Zuständigem für die automatische Zuweisung.
 *
 * @property int    $id
 * @property string $title
 * @property int    $assignee
 * @property int    $sorting
 * @property bool   $published
 */
class ProblemCategoryModel extends Model
{
    protected static $strTable = 'tl_problem_category';

    /**
     * @return Collection<self>|null
     */
    public static function findPublished(): Collection|null
    {
        return static::findBy(['published=?'], [1], ['order' => 'sorting, title']);
    }
}
