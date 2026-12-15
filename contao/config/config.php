<?php

declare(strict_types=1);

use Derkosmonaut\ProblemmelderBundle\Model\ProblemCategoryModel;
use Derkosmonaut\ProblemmelderBundle\Model\ProblemReportEntryModel;
use Derkosmonaut\ProblemmelderBundle\Model\ProblemReportModel;

// Backend-Module
$GLOBALS['BE_MOD']['content']['problemmelder'] = [
    'tables' => ['tl_problem_report', 'tl_problem_report_entry'],
];

$GLOBALS['BE_MOD']['content']['problemmelder_categories'] = [
    'tables' => ['tl_problem_category'],
];

// Models
$GLOBALS['TL_MODELS']['tl_problem_report'] = ProblemReportModel::class;
$GLOBALS['TL_MODELS']['tl_problem_report_entry'] = ProblemReportEntryModel::class;
$GLOBALS['TL_MODELS']['tl_problem_category'] = ProblemCategoryModel::class;
