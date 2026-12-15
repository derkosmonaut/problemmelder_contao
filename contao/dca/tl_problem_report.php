<?php

declare(strict_types=1);

use Contao\DataContainer;
use Contao\DC_Table;
use Derkosmonaut\ProblemmelderBundle\Enum\ReportStatus;
use Derkosmonaut\ProblemmelderBundle\Enum\Visibility;

$GLOBALS['TL_DCA']['tl_problem_report'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ctable' => ['tl_problem_report_entry'],
        'enableVersioning' => true,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'status,visibility' => 'index',
                'assignee' => 'index',
                'member' => 'index',
                'ip_hash,reported_at' => 'index',
            ],
        ],
    ],

    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_SORTED,
            'fields' => ['reported_at'],
            'flag' => DataContainer::SORT_DAY_DESC,
            'panelLayout' => 'filter;sort,search,limit',
        ],
        'label' => [
            'fields' => ['title', 'status', 'assignee', 'location_text'],
            'showColumns' => true,
        ],
        'operations' => ['edit', 'children', 'delete', 'show'],
    ],

    'palettes' => [
        'default' => '{title_legend},title,status,visibility,category;'
            .'{description_legend},description,images,images_public;'
            .'{location_legend},location_text,lat,lng,geo_accuracy,geo_source;'
            .'{people_legend},assignee,member,reporter_name,reporter_email,reported_at',
    ],

    'fields' => [
        'id' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'autoincrement' => true]],
        'tstamp' => ['sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0]],
        'title' => [
            'search' => true,
            'inputType' => 'text',
            'eval' => ['mandatory' => true, 'maxlength' => 255, 'tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],
        'status' => [
            'filter' => true,
            'sorting' => true,
            'inputType' => 'select',
            'options' => ReportStatus::values(),
            'reference' => &$GLOBALS['TL_LANG']['PM']['status'],
            'eval' => ['tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 16, 'default' => ReportStatus::New->value],
        ],
        'visibility' => [
            'filter' => true,
            'inputType' => 'select',
            'options' => Visibility::values(),
            'reference' => &$GLOBALS['TL_LANG']['PM']['visibility'],
            'eval' => ['tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 16, 'default' => Visibility::Internal->value],
        ],
        'category' => [
            'filter' => true,
            'inputType' => 'select',
            'foreignKey' => 'tl_problem_category.title',
            'eval' => ['includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
        ],
        'description' => [
            'search' => true,
            'inputType' => 'textarea',
            'eval' => ['mandatory' => true, 'tl_class' => 'clr'],
            'sql' => ['type' => 'text', 'notnull' => false],
        ],
        'images' => [
            'inputType' => 'fileTree',
            'eval' => ['multiple' => true, 'fieldType' => 'checkbox', 'filesOnly' => true, 'isGallery' => true, 'extensions' => 'jpg,jpeg,png,webp', 'tl_class' => 'clr'],
            'sql' => ['type' => 'blob', 'notnull' => false],
        ],
        'images_public' => [
            'inputType' => 'checkbox',
            'eval' => ['tl_class' => 'w50'],
            'sql' => ['type' => 'boolean', 'default' => false],
        ],
        'location_text' => [
            'search' => true,
            'inputType' => 'text',
            'eval' => ['maxlength' => 255, 'tl_class' => 'long'],
            'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],
        'lat' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'digit', 'tl_class' => 'w50'],
            'sql' => ['type' => 'decimal', 'precision' => 10, 'scale' => 7, 'notnull' => false],
        ],
        'lng' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'digit', 'tl_class' => 'w50'],
            'sql' => ['type' => 'decimal', 'precision' => 10, 'scale' => 7, 'notnull' => false],
        ],
        'geo_accuracy' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'natural', 'tl_class' => 'w50'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'geo_source' => [
            'inputType' => 'select',
            'options' => ['browser', 'photo', 'map'],
            'reference' => &$GLOBALS['TL_LANG']['PM']['geoSource'],
            'eval' => ['includeBlankOption' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 8, 'default' => ''],
        ],
        'assignee' => [
            'filter' => true,
            'inputType' => 'select',
            'foreignKey' => "tl_member.CONCAT(firstname, ' ', lastname)",
            'eval' => ['includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
        ],
        'member' => [
            'filter' => true,
            'inputType' => 'select',
            'foreignKey' => "tl_member.CONCAT(firstname, ' ', lastname)",
            'eval' => ['includeBlankOption' => true, 'chosen' => true, 'tl_class' => 'w50'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
            'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
        ],
        'reporter_name' => [
            'inputType' => 'text',
            'eval' => ['maxlength' => 128, 'tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 128, 'default' => ''],
        ],
        'reporter_email' => [
            'inputType' => 'text',
            'eval' => ['rgxp' => 'email', 'maxlength' => 255, 'tl_class' => 'w50'],
            'sql' => ['type' => 'string', 'length' => 255, 'default' => ''],
        ],
        'reported_at' => [
            'sorting' => true,
            'flag' => DataContainer::SORT_DAY_DESC,
            'default' => time(),
            'inputType' => 'text',
            'eval' => ['rgxp' => 'date', 'datepicker' => true, 'tl_class' => 'w50 wizard'],
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'closed_at' => [
            'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
        ],
        'ip_hash' => [
            'sql' => ['type' => 'string', 'length' => 64, 'default' => ''],
        ],
    ],
];
