<?php

declare(strict_types=1);

use Contao\DataContainer;
use Contao\DC_Table;
use Derkosmonaut\ProblemmelderBundle\Enum\EntryType;

$GLOBALS['TL_DCA']['tl_problem_report_entry'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ptable' => 'tl_problem_report',
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'pid' => 'index',
            ],
        ],
    ],

    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_PARENT,
            'fields' => ['tstamp'],
            'headerFields' => ['title', 'status', 'assignee', 'reported_at'],
            'panelLayout' => 'filter;search,limit',
        ],
        // Darstellung: ReportBackendListener::renderEntry()
        'operations' => ['edit', 'delete', 'show'],
    ],

    // Im Backend werden nur Kommentare angelegt; Status-/Zuweisungseinträge entstehen automatisch
    'palettes' => [
        'default' => '{comment_legend},text,internal',
    ],

    'fields' => [
        'id' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'autoincrement' => true]],
        'pid' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        'tstamp' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        'type' => [
            'filter' => true,
            'options' => EntryType::values(),
            'reference' => &$GLOBALS['TL_LANG']['PM']['entryType'],
            'sql' => ['type' => 'string', 'length' => 16, 'default' => EntryType::Comment->value],
        ],
        'author_member' => [
            'foreignKey' => "tl_member.CONCAT(firstname, ' ', lastname)",
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
        ],
        'author_user' => [
            'foreignKey' => 'tl_user.name',
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
        ],
        'text' => [
            'search' => true,
            'inputType' => 'textarea',
            'eval' => ['mandatory' => true, 'maxlength' => 1000, 'rows' => 4, 'tl_class' => 'clr'],
            'sql' => ['type' => 'text', 'notnull' => false],
        ],
        'old_value' => ['sql' => ['type' => 'string', 'length' => 64, 'default' => '']],
        'new_value' => ['sql' => ['type' => 'string', 'length' => 64, 'default' => '']],
        'internal' => [
            'filter' => true,
            'inputType' => 'checkbox',
            'eval' => ['tl_class' => 'w50'],
            'sql' => ['type' => 'boolean', 'default' => false],
        ],
    ],
];
