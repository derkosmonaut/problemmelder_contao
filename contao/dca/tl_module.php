<?php

declare(strict_types=1);

use Derkosmonaut\ProblemmelderBundle\Controller\FrontendModule\AssignedToMeController;
use Derkosmonaut\ProblemmelderBundle\Controller\FrontendModule\MyReportsController;
use Derkosmonaut\ProblemmelderBundle\Controller\FrontendModule\ReportAdminController;
use Derkosmonaut\ProblemmelderBundle\Controller\FrontendModule\ReportFormController;
use Derkosmonaut\ProblemmelderBundle\Controller\FrontendModule\ReportListController;
use Derkosmonaut\ProblemmelderBundle\Controller\FrontendModule\ReportReaderController;
use Derkosmonaut\ProblemmelderBundle\Enum\ReportStatus;
use Derkosmonaut\ProblemmelderBundle\Enum\Visibility;

$dca = &$GLOBALS['TL_DCA']['tl_module'];

// Paletten
$dca['palettes'][ReportFormController::TYPE] = '{title_legend},name,headline,type;'
    .'{pm_form_legend},pm_locationMode,pm_geolocation,pm_useCategories,pm_maxImages,pm_imageSize,pm_defaultVisibility;'
    .'{pm_guest_legend},pm_allowGuests,pm_useAltcha,pm_privacyPage;'
    .'{redirect_legend},jumpTo;'
    .'{template_legend:hide},customTpl,pm_includeCss;{protected_legend:hide},protected;{expert_legend:hide},cssID';

$dca['palettes'][ReportListController::TYPE] = '{title_legend},name,headline,type;'
    .'{pm_list_legend},pm_statuses,pm_showAssignee,pm_limit,perPage,pm_hideFilter,imgSize;'
    .'{pm_roles_legend},pm_adminGroups;'
    .'{redirect_legend},jumpTo;'
    .'{template_legend:hide},customTpl,pm_includeCss;{protected_legend:hide},protected;{expert_legend:hide},cssID';

$dca['palettes'][ReportReaderController::TYPE] = '{title_legend},name,headline,type;'
    .'{pm_list_legend},pm_showAssignee,pm_allowReporterComments,imgSize;'
    .'{pm_roles_legend},pm_adminGroups,pm_editorGroups,pm_assigneeGroups;'
    .'{template_legend:hide},customTpl,pm_includeCss;{protected_legend:hide},protected;{expert_legend:hide},cssID';

$dca['palettes'][ReportAdminController::TYPE] = '{title_legend},name,headline,type;'
    .'{pm_roles_legend},pm_adminGroups,pm_editorGroups,pm_assigneeGroups;'
    .'{pm_list_legend},perPage,imgSize;'
    .'{redirect_legend},jumpTo;'
    .'{template_legend:hide},customTpl,pm_includeCss;{protected_legend:hide},protected;{expert_legend:hide},cssID';

$dca['palettes'][MyReportsController::TYPE] = '{title_legend},name,headline,type;'
    .'{pm_list_legend},pm_showAssignee,imgSize;'
    .'{redirect_legend},jumpTo;'
    .'{template_legend:hide},customTpl,pm_includeCss;{protected_legend:hide},protected;{expert_legend:hide},cssID';

$dca['palettes'][AssignedToMeController::TYPE] = '{title_legend},name,headline,type;'
    .'{pm_list_legend},perPage,pm_hideEmpty;'
    .'{redirect_legend},jumpTo,pm_adminPage;'
    .'{template_legend:hide},customTpl,pm_includeCss;{protected_legend:hide},protected;{expert_legend:hide},cssID';

// Felder
$memberGroups = [
    'inputType' => 'checkbox',
    'foreignKey' => 'tl_member_group.name',
    'eval' => ['multiple' => true, 'tl_class' => 'clr'],
    'sql' => ['type' => 'blob', 'notnull' => false],
    'relation' => ['type' => 'hasMany', 'load' => 'lazy'],
];

$dca['fields']['pm_adminGroups'] = $memberGroups;
$dca['fields']['pm_editorGroups'] = $memberGroups;
$dca['fields']['pm_assigneeGroups'] = $memberGroups;

$dca['fields']['pm_locationMode'] = [
    'inputType' => 'select',
    'options' => ['off', 'optional', 'mandatory'],
    'reference' => &$GLOBALS['TL_LANG']['tl_module']['pm_locationModes'],
    'eval' => ['tl_class' => 'w50'],
    'sql' => ['type' => 'string', 'length' => 16, 'default' => 'optional'],
];

$dca['fields']['pm_geolocation'] = [
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50 m12'],
    'sql' => ['type' => 'boolean', 'default' => false],
];

$dca['fields']['pm_useCategories'] = [
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50 m12'],
    'sql' => ['type' => 'boolean', 'default' => false],
];

$dca['fields']['pm_maxImages'] = [
    'inputType' => 'text',
    'eval' => ['rgxp' => 'natural', 'tl_class' => 'w50'],
    'sql' => ['type' => 'smallint', 'unsigned' => true, 'default' => 3],
];

$dca['fields']['pm_imageSize'] = [
    'inputType' => 'text',
    'eval' => ['rgxp' => 'natural', 'tl_class' => 'w50'],
    'sql' => ['type' => 'smallint', 'unsigned' => true, 'default' => 1600],
];

$dca['fields']['pm_defaultVisibility'] = [
    'inputType' => 'select',
    'options' => Visibility::values(),
    'reference' => &$GLOBALS['TL_LANG']['PM']['visibility'],
    'eval' => ['tl_class' => 'w50'],
    'sql' => ['type' => 'string', 'length' => 16, 'default' => Visibility::Internal->value],
];

$dca['fields']['pm_allowGuests'] = [
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50 m12'],
    'sql' => ['type' => 'boolean', 'default' => false],
];

$dca['fields']['pm_useAltcha'] = [
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50 m12'],
    'sql' => ['type' => 'boolean', 'default' => true],
];

$dca['fields']['pm_privacyPage'] = [
    'inputType' => 'pageTree',
    'foreignKey' => 'tl_page.title',
    'eval' => ['fieldType' => 'radio', 'tl_class' => 'clr'],
    'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
    'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
];

$dca['fields']['pm_statuses'] = [
    'inputType' => 'checkbox',
    'options' => ReportStatus::values(true),
    'reference' => &$GLOBALS['TL_LANG']['PM']['status'],
    'eval' => ['multiple' => true, 'tl_class' => 'clr'],
    'sql' => ['type' => 'blob', 'notnull' => false],
];

$dca['fields']['pm_showAssignee'] = [
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50 m12'],
    'sql' => ['type' => 'boolean', 'default' => false],
];

$dca['fields']['pm_allowReporterComments'] = [
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50 m12'],
    'sql' => ['type' => 'boolean', 'default' => false],
];

$dca['fields']['pm_includeCss'] = [
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50 m12'],
    'sql' => ['type' => 'boolean', 'default' => true],
];

$dca['fields']['pm_hideEmpty'] = [
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50 m12'],
    'sql' => ['type' => 'boolean', 'default' => false],
];

$dca['fields']['pm_adminPage'] = [
    'inputType' => 'pageTree',
    'foreignKey' => 'tl_page.title',
    'eval' => ['fieldType' => 'radio', 'tl_class' => 'clr'],
    'sql' => ['type' => 'integer', 'unsigned' => true, 'default' => 0],
    'relation' => ['type' => 'hasOne', 'load' => 'lazy'],
];

$dca['fields']['pm_limit'] = [
    'inputType' => 'text',
    'eval' => ['rgxp' => 'natural', 'tl_class' => 'w50'],
    'sql' => ['type' => 'smallint', 'unsigned' => true, 'default' => 0],
];

$dca['fields']['pm_hideFilter'] = [
    'inputType' => 'checkbox',
    'eval' => ['tl_class' => 'w50 m12'],
    'sql' => ['type' => 'boolean', 'default' => false],
];
