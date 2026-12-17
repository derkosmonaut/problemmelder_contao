# Problemmelder für Contao 5.7

Frontend-Nutzer melden Probleme (mit Foto vom Smartphone und optional Standort),
Admins weisen sie Mitgliedern zu, Bearbeiter dokumentieren den Verlauf.

**Stand: Grundgerüst 0.1.0** – lauffähige Struktur, noch nicht auf einer echten Installation getestet.

## Installation ohne SSH (Contao Manager)

**Variante A – ZIP hochladen**
1. Ordner `problemmelder_contao` als ZIP packen (composer.json muss im ZIP liegen).
2. Contao Manager → Pakete → „Pakete hochladen“ → ZIP auswählen → installieren.
3. Contao Manager → Systemwartung → **Datenbank aktualisieren** (bzw. Install-Tool).

Für den ZIP-Upload vorher `"version": "0.1.0"` in die composer.json eintragen (im Repo bewusst nicht enthalten, Versionen kommen aus Git-Tags).

**Variante B – privates Git-Repository**, z. B. `derkosmonaut/problemmelder_contao`, in der
`composer.json` der Installation als `vcs`-Repository eintragen (per FTP) und im Manager installieren.

## Einrichtung

1. **Mitgliedergruppen anlegen**, z. B. „Problemmelder-Admins“, „Hausmeister“, „Ranger“.
2. Optional **Kategorien** anlegen (Inhalte → Problem-Kategorien) mit Standard-Zuständigem.
3. **Frontend-Module** anlegen und auf Seiten einbinden:

| Modul | Zweck | Wichtige Einstellungen |
|---|---|---|
| Problemmelder – Formular | Melden | Ortsangabe, GPS, Kategorien, Anzahl Fotos, Gäste erlauben, ALTCHA, Datenschutzseite |
| Problemmelder – Liste | öffentliche/Mitglieder-Liste | angezeigte Status, Zuständigkeit zeigen, Anzahl Einträge, Filter ausblenden, Bildgröße, Weiterleitung zur Detailseite |
| Problemmelder – Detailansicht | eine Meldung mit Verlauf, Bearbeitung | Admin-/Bearbeiter-/zuweisbare Gruppen, Rückfragen des Melders |
| Problemmelder – Verwaltung | Arbeitsliste, Zuweisen | Admin-/Bearbeiter-/zuweisbare Gruppen, Weiterleitung zur Detailseite |
| Problemmelder – Meine Meldungen | eigene Meldungen | Weiterleitung zur Detailseite |
| Problemmelder – Mir zugewiesen | Hinweis-Box fürs Dashboard | Anzahl, ausblenden wenn leer, Detailseite, Seite der Verwaltung |

Die **Rollen-Gruppen in Detailansicht und Verwaltung gleich einstellen.**

Filter in Liste und Verwaltung laden per AJAX sofort beim Ändern (ohne JavaScript per Button).
Fotos sehen: Admins, Zuständige und der Melder selbst – alle anderen nur bei „Fotos öffentlich zeigen“.
Liste, Detailansicht, Verwaltung und „Meine Meldungen“ haben das Contao-Feld **Bildgröße** (auch Theme-Bildgrößen).
Die Fotos werden darauf umgerechnet, aber weiterhin nur über die signierte Route ausgeliefert. In der Detailansicht
verlinkt jedes Foto auf das Original.

## Benachrichtigungen (Notification Center)

Das Notification Center (terminal42) wird automatisch mitinstalliert. Beim **„Datenbank aktualisieren“**
legt die Erweiterung vier fertige Benachrichtigungen mit deutschen Texten an:

| Benachrichtigung | Empfänger | Wann |
|---|---|---|
| Problemmelder: neue Meldung | `##admin_email##` | neue Meldung (Gäste: erst nach Bestätigung) |
| Problemmelder: Zuweisung | `##assignee_email##` | Zuweisung, auch automatisch über die Kategorie |
| Problemmelder: Statusänderung an Melder | `##reporter_email##` | Team ändert den Status |
| Problemmelder: neuer Kommentar | `##recipient_email##` | öffentlicher Kommentar → jeweils die andere Seite |

- **Werden bei Updates nie überschrieben oder neu angelegt** – jede Benachrichtigung wird genau einmal erzeugt
  (gemerkt in `tl_problem_meta`). Auch eine gelöschte kommt nicht zurück.
- **Abschalten:** im Notification Center die Nachricht deaktivieren. Es werden immer *alle* Benachrichtigungen
  eines Typs verschickt – man kann also z. B. eine zweite „neue Meldung“ an eine weitere Adresse anlegen.
- Interne Kommentare lösen keine Mail aus; niemand bekommt Mails über eigene Aktionen.
- Für `##report_link##`: **System → Einstellungen → Problemmelder → Seite der Detailansicht** festlegen.
- Absender: wie im Notification Center eingestellt, sonst die Admin-E-Mail der Website.

## Konzept in Kürze

- **Status (fest):** unbestätigt → neu → zugewiesen → in Bearbeitung / wartend → erledigt / abgelehnt
- **Sichtbarkeit:** öffentlich / nur Mitglieder / intern. Gast-Meldungen starten immer intern.
- **Ort:** Freitext + optional GPS (Koordinaten + Genauigkeit). Keine Orte vorab anlegen nötig.
- **Kategorie:** WAS ist kaputt → bestimmt automatisch den Zuständigen.
- **Verlauf:** jede Änderung erzeugt einen Eintrag in `tl_problem_report_entry`, Kommentare optional intern.
- **Gäste:** Honeypot, Mindestzeit, Rate-Limit (5/h pro IP, nur gehasht), ALTCHA, Double-Opt-in per E-Mail.
- **Fotos:** im Browser verkleinert (JPEG, max. 1600 px, ohne EXIF), serverseitig erneut geprüft und neu gespeichert,
  liegen geschützt in `files/problemmelder/JJJJ/MM/`, Auslieferung nur über signierte, ablaufende URLs.
- **Datenschutz-Cron (täglich):** unbestätigte Meldungen nach 24 h löschen; bei erledigten/abgelehnten
  Meldungen nach 180 Tagen Fotos und Gast-E-Mail entfernen.

## Styles

Jedes Modul hat die Option **„Standard-CSS einbinden“** (aktiv). Sie lädt `bundles/problemmelder/problemmelder.css`.
Alle Selektoren stehen in `:where()` (Spezifität 0) – Regeln im eigenen Theme gewinnen immer.

**Nur Farben/Abstände anpassen (ohne SCSS):** im Theme-CSS die Custom Properties setzen:

```css
:root {
    --pm-color-accent: #8b1e3f;
    --pm-radius: 0;
    --pm-status-done: #2e7d32;
}
```

Standardmäßig wird `--color-accent`, `--color-text` und `--font-primary` des Themes übernommen, falls vorhanden.

**Im eigenen SCSS-Theme mitkompilieren:** Option „Standard-CSS einbinden“ abschalten und

```scss
@use '../../vendor/derkosmonaut/problemmelder-contao/scss/problemmelder' with (
    $pm-color-accent: #8b1e3f,
    $pm-radius: 0,
    $pm-status-colors: (new: #8b1e3f, assigned: #0e7490, in_progress: #b54708, waiting: #8a6d00, done: #1a7f37, rejected: #6b7280)
);
```

Alle Variablen stehen in `scss/_variables.scss`. Nach Änderungen am Bundle-SCSS das CSS neu bauen:
`npx sass --no-source-map --style=compressed scss/problemmelder.scss public/problemmelder.css`

## Konfiguration (optional, `config/config.yaml`)

```yaml
parameters:
    problemmelder.retention_days: 365
```

## Struktur

```
config/services.yaml              Services + Parameter
contao/config/config.php          Backend-Module, Models
contao/dca/                       tl_problem_report, _entry, _category, tl_module
contao/languages/de/              alle Texte (Frontend: default.php → PM.*)
contao/templates/                 Twig-Templates (überschreibbar im Theme)
public/problemmelder.js           Foto-Verkleinerung + Geolocation
public/problemmelder.css          fertiges Standard-CSS (aus scss/ gebaut)
scss/                             SCSS mit überschreibbaren Variablen
src/Controller/FrontendModule/    5 Frontend-Module
src/Controller/ImageController    geschützte Bildauslieferung
src/Service/                      ImageProcessor, ReportWorkflow, ReportEditHandler, ReportPresenter
src/Security/                     AccessChecker (Rollen), SpamGuard
src/EventListener/DataContainer/  Backend: Verlauf protokollieren, Bilder beim Löschen entfernen
src/Cron/CleanupCron              Datenschutz-Aufräumen
```

## Offen / nächste Schritte

- [ ] GPS aus Foto-EXIF als Fallback (exifr), optionale Karte (Leaflet, Zwei-Klick)
- [ ] QR-Codes mit signierten Orts-Links
- [ ] Duplikate zusammenführen (`EntryType::Merge` ist vorbereitet)
- [ ] Import der Altdaten (Console-Befehl)
- [ ] Englische Sprachdateien
- [ ] Kontaktaufnahme/Mail an Zuständige aus dem Dashboard
