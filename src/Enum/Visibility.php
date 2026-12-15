<?php

declare(strict_types=1);

namespace Derkosmonaut\ProblemmelderBundle\Enum;

enum Visibility: string
{
    case Public = 'public';     // öffentliche Liste
    case Members = 'members';   // nur angemeldete Mitglieder
    case Internal = 'internal'; // nur Bearbeiter/Admins (und der Melder selbst)

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $v): string => $v->value, self::cases());
    }
}
