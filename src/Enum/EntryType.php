<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\Enum;

/**
 * Typ eines Verlaufseintrags (tl_problem_report_entry).
 */
enum EntryType: string
{
    case Created = 'created';
    case Comment = 'comment';
    case Status = 'status';
    case Assign = 'assign';
    case Visibility = 'visibility';
    case Merge = 'merge';

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $t): string => $t->value, self::cases());
    }
}
