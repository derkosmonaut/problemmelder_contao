<?php

declare(strict_types=1);

$GLOBALS['TL_LANG']['tl_module']['pm_form_legend'] = 'Problemmelder – Formular';
$GLOBALS['TL_LANG']['tl_module']['pm_guest_legend'] = 'Gäste (ohne Anmeldung)';
$GLOBALS['TL_LANG']['tl_module']['pm_list_legend'] = 'Problemmelder – Anzeige';
$GLOBALS['TL_LANG']['tl_module']['pm_roles_legend'] = 'Problemmelder – Rollen';

$GLOBALS['TL_LANG']['tl_module']['pm_locationMode'] = ['Ortsangabe (Freitext)', 'Soll ein Ort beschrieben werden?'];
$GLOBALS['TL_LANG']['tl_module']['pm_locationModes'] = ['off' => 'aus', 'optional' => 'optional', 'mandatory' => 'Pflicht (Freitext oder Standort)'];
$GLOBALS['TL_LANG']['tl_module']['pm_geolocation'] = ['Standort per GPS', 'Button „Meinen Standort verwenden“ anzeigen (nur über HTTPS).'];
$GLOBALS['TL_LANG']['tl_module']['pm_useCategories'] = ['Kategorien verwenden', 'Kategorie ist dann Pflicht und bestimmt den Standard-Zuständigen.'];
$GLOBALS['TL_LANG']['tl_module']['pm_maxImages'] = ['Maximale Anzahl Fotos', '0 = keine Fotos.'];
$GLOBALS['TL_LANG']['tl_module']['pm_imageSize'] = ['Maximale Bildgröße (px)', 'Längste Kante nach dem Verkleinern, z. B. 1600.'];
$GLOBALS['TL_LANG']['tl_module']['pm_defaultVisibility'] = ['Sichtbarkeit neuer Meldungen von Mitgliedern', 'Gast-Meldungen sind immer zunächst intern.'];
$GLOBALS['TL_LANG']['tl_module']['pm_allowGuests'] = ['Meldungen ohne Anmeldung erlauben', 'Gäste müssen Name und E-Mail angeben und die Meldung per Link bestätigen.'];
$GLOBALS['TL_LANG']['tl_module']['pm_useAltcha'] = ['ALTCHA-Prüfung für Gäste', 'Unsichtbare Rechenaufgabe gegen Bots, ohne Cookies (nur über HTTPS).'];
$GLOBALS['TL_LANG']['tl_module']['pm_privacyPage'] = ['Datenschutzseite', 'Wird im Zustimmungstext verlinkt.'];
$GLOBALS['TL_LANG']['tl_module']['pm_statuses'] = ['Angezeigte Status', 'Leer = alle außer „unbestätigt“.'];
$GLOBALS['TL_LANG']['tl_module']['pm_showAssignee'] = ['Zuständigkeit anzeigen', 'Name des Zuständigen in der Liste ausgeben.'];
$GLOBALS['TL_LANG']['tl_module']['pm_allowReporterComments'] = ['Rückfragen des Melders erlauben', 'Der Melder kann in der Detailansicht kommentieren.'];
$GLOBALS['TL_LANG']['tl_module']['pm_adminGroups'] = ['Admin-Gruppen', 'Sehen alle Meldungen, weisen zu, setzen die Sichtbarkeit.'];
$GLOBALS['TL_LANG']['tl_module']['pm_editorGroups'] = ['Bearbeiter-Gruppen', 'Sehen und bearbeiten die ihnen zugewiesenen Meldungen.'];
$GLOBALS['TL_LANG']['tl_module']['pm_assigneeGroups'] = ['Zuweisbare Gruppen', 'Mitglieder dieser Gruppen erscheinen in der Auswahl „Zuständig“.'];
$GLOBALS['TL_LANG']['tl_module']['pm_includeCss'] = ['Standard-CSS einbinden', 'Bindet bundles/problemmelder/problemmelder.css ein. Deaktivieren, wenn das Theme die Styles selbst mitbringt (SCSS liegt unter vendor/derkosmonaut/problemmelder-contao/scss).'];
$GLOBALS['TL_LANG']['tl_module']['pm_hideEmpty'] = ['Ausblenden, wenn nichts zugewiesen ist', 'Ohne offene Aufgaben wird das Modul gar nicht ausgegeben.'];
$GLOBALS['TL_LANG']['tl_module']['pm_adminPage'] = ['Seite der Verwaltung', 'Link „Alle anzeigen“ führt zur Seite mit dem Modul „Problemmelder – Verwaltung“ (gefiltert auf „mir zugewiesen“).'];
$GLOBALS['TL_LANG']['tl_module']['pm_limit'] = ['Anzahl Einträge', 'Höchstens so viele Meldungen ausgeben (z. B. 5 für „die neuesten Meldungen“). 0 = alle.'];
$GLOBALS['TL_LANG']['tl_module']['pm_hideFilter'] = ['Filter ausblenden', 'Nur die Liste ohne Filterleiste ausgeben – praktisch für gekürzte Listen.'];
