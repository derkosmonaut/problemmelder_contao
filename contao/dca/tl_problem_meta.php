<?php

declare(strict_types=1);

use Contao\DC_Table;

/*
 * Interne Hilfstabelle (ohne Backend-Ansicht). Merkt sich z. B., welche
 * Standard-Benachrichtigungen bereits einmal angelegt wurden, damit sie bei
 * Updates nie erneut angelegt oder überschrieben werden.
 */
$GLOBALS['TL_DCA']['tl_problem_meta'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'closed' => true,
        'notEditable' => true,
        'notCopyable' => true,
        'notDeletable' => true,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'name' => 'unique',
            ],
        ],
    ],
    'fields' => [
        'id' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'autoincrement' => true]],
        'tstamp' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        'name' => ['sql' => ['type' => 'string', 'length' => 64, 'default' => '']],
        'value' => ['sql' => ['type' => 'string', 'length' => 255, 'default' => '']],
    ],
];
