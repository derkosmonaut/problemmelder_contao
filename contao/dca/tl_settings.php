<?php

declare(strict_types=1);

use Contao\CoreBundle\DataContainer\PaletteManipulator;

// System → Einstellungen → Problemmelder: Seite der Detailansicht (für Links in E-Mails)
PaletteManipulator::create()
    ->addLegend('problemmelder_legend', 'chmod_legend', PaletteManipulator::POSITION_BEFORE)
    ->addField('pm_readerPage', 'problemmelder_legend', PaletteManipulator::POSITION_APPEND)
    ->applyToPalette('default', 'tl_settings')
;

$GLOBALS['TL_DCA']['tl_settings']['fields']['pm_readerPage'] = [
    'inputType' => 'pageTree',
    'eval' => ['fieldType' => 'radio', 'tl_class' => 'clr'],
];
