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
| Problemmelder – Liste | öffentliche/Mitglieder-Liste | angezeigte Status, Zuständigkeit zeigen, Weiterleitung zur Detailseite |
| Problemmelder – Detailansicht | eine Meldung mit Verlauf, Bearbeitung | Admin-/Bearbeiter-/zuweisbare Gruppen, Rückfragen des Melders |
| Problemmelder – Verwaltung | Arbeitsliste, Zuweisen | Admin-/Bearbeiter-/zuweisbare Gruppen, Weiterleitung zur Detailseite |
| Problemmelder – Meine Meldungen | eigene Meldungen | Weiterleitung zur Detailseite |

Die **Rollen-Gruppen in Detailansicht und Verwaltung gleich einstellen.**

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
src/Controller/FrontendModule/    5 Frontend-Module
src/Controller/ImageController    geschützte Bildauslieferung
src/Service/                      ImageProcessor, ReportWorkflow, ReportEditHandler, ReportPresenter
src/Security/                     AccessChecker (Rollen), SpamGuard
src/EventListener/DataContainer/  Backend: Verlauf protokollieren, Bilder beim Löschen entfernen
src/Cron/CleanupCron              Datenschutz-Aufräumen
```

## Offen / nächste Schritte

- [ ] Benachrichtigungen (Notification Center v2): neue Meldung, Zuweisung, Statuswechsel, Kommentar (`TODO` im Code)
- [ ] GPS aus Foto-EXIF als Fallback (exifr), optionale Karte (Leaflet, Zwei-Klick)
- [ ] QR-Codes mit signierten Orts-Links
- [ ] Duplikate zusammenführen (`EntryType::Merge` ist vorbereitet)
- [ ] Import der Altdaten (Console-Befehl)
- [ ] Basis-CSS
- [ ] Englische Sprachdateien
