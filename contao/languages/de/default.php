<?php

declare(strict_types=1);

/*
 * Alle Frontend-Texte des Problemmelders. In Twig: {{ 'PM.xyz'|trans({}, 'contao_default') }}
 * Anpassbar über contao/languages/de/default.php in der Installation.
 */

$GLOBALS['TL_LANG']['PM']['status'] = [
    'unconfirmed' => 'unbestätigt',
    'new' => 'neu',
    'assigned' => 'zugewiesen',
    'in_progress' => 'in Bearbeitung',
    'waiting' => 'wartend',
    'done' => 'erledigt',
    'rejected' => 'abgelehnt',
];

$GLOBALS['TL_LANG']['PM']['visibility'] = [
    'public' => 'öffentlich',
    'members' => 'nur für Mitglieder',
    'internal' => 'intern',
];

$GLOBALS['TL_LANG']['PM']['geoSource'] = [
    'browser' => 'Standort des Geräts',
    'photo' => 'aus dem Foto',
    'map' => 'auf der Karte gewählt',
];

$GLOBALS['TL_LANG']['PM']['entryType'] = [
    'created' => 'Gemeldet',
    'comment' => 'Kommentar',
    'status' => 'Status geändert',
    'assign' => 'Zuständigkeit geändert',
    'visibility' => 'Sichtbarkeit geändert',
    'merge' => 'Zusammengeführt',
];

// Formular
$GLOBALS['TL_LANG']['PM']['title'] = 'Was ist das Problem?';
$GLOBALS['TL_LANG']['PM']['titlePlaceholder'] = 'z. B. Toilette verstopft';
$GLOBALS['TL_LANG']['PM']['description'] = 'Beschreibung';
$GLOBALS['TL_LANG']['PM']['category'] = 'Kategorie';
$GLOBALS['TL_LANG']['PM']['pleaseSelect'] = 'Bitte wählen …';
$GLOBALS['TL_LANG']['PM']['location'] = 'Wo genau?';
$GLOBALS['TL_LANG']['PM']['locationPlaceholder'] = 'z. B. 3. OG, Toilette links / Wanderweg hinter der Hütte';
$GLOBALS['TL_LANG']['PM']['useLocation'] = 'Meinen Standort verwenden';
$GLOBALS['TL_LANG']['PM']['locating'] = 'Standort wird ermittelt …';
$GLOBALS['TL_LANG']['PM']['located'] = 'Standort übernommen (Genauigkeit ca. %s m)';
$GLOBALS['TL_LANG']['PM']['locationFailed'] = 'Standort konnte nicht ermittelt werden.';
$GLOBALS['TL_LANG']['PM']['removeLocation'] = 'Standort entfernen';
$GLOBALS['TL_LANG']['PM']['images'] = 'Fotos (max. %s)';
$GLOBALS['TL_LANG']['PM']['imagesHint'] = 'Mit dem Smartphone direkt fotografieren oder aus der Galerie wählen. Fotos werden vor dem Hochladen verkleinert.';
$GLOBALS['TL_LANG']['PM']['imagesProcessing'] = 'Fotos werden vorbereitet …';
$GLOBALS['TL_LANG']['PM']['yourName'] = 'Ihr Name';
$GLOBALS['TL_LANG']['PM']['yourEmail'] = 'Ihre E-Mail-Adresse';
$GLOBALS['TL_LANG']['PM']['emailHint'] = 'Sie erhalten einen Bestätigungslink. Erst danach wird die Meldung bearbeitet.';
$GLOBALS['TL_LANG']['PM']['privacy'] = 'Ich habe die Datenschutzerklärung gelesen und bin mit der Verarbeitung meiner Angaben einverstanden.';
$GLOBALS['TL_LANG']['PM']['privacyLink'] = 'Datenschutzerklärung';
$GLOBALS['TL_LANG']['PM']['honeypot'] = 'Bitte dieses Feld leer lassen';
$GLOBALS['TL_LANG']['PM']['submit'] = 'Problem melden';

// Zustände
$GLOBALS['TL_LANG']['PM']['loginRequired'] = 'Bitte melden Sie sich an, um ein Problem zu melden.';
$GLOBALS['TL_LANG']['PM']['sent'] = 'Vielen Dank! Ihre Meldung ist eingegangen.';
$GLOBALS['TL_LANG']['PM']['sentGuest'] = 'Vielen Dank! Bitte bestätigen Sie Ihre Meldung über den Link, den wir Ihnen per E-Mail geschickt haben.';
$GLOBALS['TL_LANG']['PM']['confirmed'] = 'Danke, Ihre Meldung wurde bestätigt und wird jetzt bearbeitet.';
$GLOBALS['TL_LANG']['PM']['confirmInvalid'] = 'Der Bestätigungslink ist ungültig oder abgelaufen.';

// Opt-in-Mail: %1$s Name, %2$s Titel, %3$s Link
$GLOBALS['TL_LANG']['PM']['optInSubject'] = 'Bitte bestätigen Sie Ihre Meldung auf %s';
$GLOBALS['TL_LANG']['PM']['optInText'] = "Hallo %1\$s,\n\nvielen Dank für Ihre Meldung „%2\$s“.\n\nBitte bestätigen Sie sie innerhalb von 24 Stunden über diesen Link:\n%3\$s\n\nWenn Sie nichts gemeldet haben, können Sie diese E-Mail ignorieren.";

// Fehler
$GLOBALS['TL_LANG']['PM']['error'] = [
    'mandatory' => 'Bitte füllen Sie dieses Feld aus.',
    'email' => 'Bitte geben Sie eine gültige E-Mail-Adresse ein.',
    'privacy' => 'Bitte bestätigen Sie die Datenschutzerklärung.',
    'locationMissing' => 'Bitte beschreiben Sie den Ort oder verwenden Sie Ihren Standort.',
    'tooManyImages' => 'Es sind zu viele Fotos ausgewählt.',
    'imageType' => 'Bitte nur Fotos im Format JPG, PNG oder WebP hochladen.',
    'imageTooLarge' => 'Ein Foto ist zu groß.',
    'uploadFailed' => 'Das Hochladen ist fehlgeschlagen. Bitte erneut versuchen.',
    'spam' => 'Die Meldung konnte nicht gesendet werden. Bitte laden Sie die Seite neu und versuchen Sie es erneut.',
    'rateLimit' => 'Sie haben in kurzer Zeit sehr viele Meldungen abgeschickt. Bitte versuchen Sie es später erneut.',
    'altcha' => 'Die Sicherheitsprüfung ist fehlgeschlagen. Bitte erneut versuchen.',
];

// Listen / Detail / Admin
$GLOBALS['TL_LANG']['PM']['allStatuses'] = 'Alle offenen';
$GLOBALS['TL_LANG']['PM']['allStatusesIncl'] = 'Alle';
$GLOBALS['TL_LANG']['PM']['allCategories'] = 'Alle Kategorien';
$GLOBALS['TL_LANG']['PM']['filter'] = 'Filtern';
$GLOBALS['TL_LANG']['PM']['empty'] = 'Keine Meldungen vorhanden.';
$GLOBALS['TL_LANG']['PM']['reportedAt'] = 'gemeldet am';
$GLOBALS['TL_LANG']['PM']['assignee'] = 'Zuständig';
$GLOBALS['TL_LANG']['PM']['nobody'] = 'niemand';
$GLOBALS['TL_LANG']['PM']['reporter'] = 'Gemeldet von';
$GLOBALS['TL_LANG']['PM']['details'] = 'Details';
$GLOBALS['TL_LANG']['PM']['showOnMap'] = 'Auf Karte anzeigen';
$GLOBALS['TL_LANG']['PM']['history'] = 'Verlauf';
$GLOBALS['TL_LANG']['PM']['mine'] = 'Mir zugewiesen';
$GLOBALS['TL_LANG']['PM']['unassigned'] = 'Nicht zugewiesen';
$GLOBALS['TL_LANG']['PM']['everyone'] = 'Alle Zuständigen';
$GLOBALS['TL_LANG']['PM']['statusLabel'] = 'Status';
$GLOBALS['TL_LANG']['PM']['visibilityLabel'] = 'Sichtbarkeit';
$GLOBALS['TL_LANG']['PM']['comment'] = 'Kommentar (optional)';
$GLOBALS['TL_LANG']['PM']['internal'] = 'nur intern sichtbar';
$GLOBALS['TL_LANG']['PM']['save'] = 'Speichern';
$GLOBALS['TL_LANG']['PM']['edit'] = 'Bearbeiten';
$GLOBALS['TL_LANG']['PM']['reply'] = 'Rückfrage oder Ergänzung';
$GLOBALS['TL_LANG']['PM']['send'] = 'Senden';
$GLOBALS['TL_LANG']['PM']['prev'] = 'Zurück';
$GLOBALS['TL_LANG']['PM']['next'] = 'Weiter';

// Dashboard „Mir zugewiesen“
$GLOBALS['TL_LANG']['PM']['assignedNone'] = 'Dir sind aktuell keine offenen Meldungen zugewiesen.';
$GLOBALS['TL_LANG']['PM']['assignedOne'] = 'Dir ist 1 offene Meldung zugewiesen.';
$GLOBALS['TL_LANG']['PM']['assignedMany'] = 'Dir sind %s offene Meldungen zugewiesen.';
$GLOBALS['TL_LANG']['PM']['assignedMore'] = 'und %s weitere anzeigen';
$GLOBALS['TL_LANG']['PM']['assignedAll'] = 'Alle anzeigen';

// Fotos
$GLOBALS['TL_LANG']['PM']['removeImage'] = 'Foto entfernen';
$GLOBALS['TL_LANG']['PM']['addImage'] = 'Foto hinzufügen';
$GLOBALS['TL_LANG']['PM']['loading'] = 'Wird geladen …';
