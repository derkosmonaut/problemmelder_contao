<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\Enum;

/**
 * Feste Statuswerte. Bezeichnungen kommen aus den Sprachdateien
 * ($GLOBALS['TL_LANG']['PM']['status'][...]) und sind dort änderbar.
 */
enum ReportStatus: string
{
    case Unconfirmed = 'unconfirmed'; // Gast hat Opt-in noch nicht bestätigt
    case New = 'new';
    case Assigned = 'assigned';
    case InProgress = 'in_progress';
    case Waiting = 'waiting';
    case Done = 'done';
    case Rejected = 'rejected';

    public function isOpen(): bool
    {
        return !\in_array($this, [self::Done, self::Rejected, self::Unconfirmed], true);
    }

    public function isClosed(): bool
    {
        return \in_array($this, [self::Done, self::Rejected], true);
    }

    /**
     * Status, die Bearbeiter im Frontend/Backend setzen dürfen.
     *
     * @return list<self>
     */
    public static function selectable(): array
    {
        return [self::New, self::Assigned, self::InProgress, self::Waiting, self::Done, self::Rejected];
    }

    /**
     * @return list<string>
     */
    public static function values(bool $selectableOnly = false): array
    {
        return array_map(static fn (self $s): string => $s->value, $selectableOnly ? self::selectable() : self::cases());
    }
}
