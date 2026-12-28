# RMD Job Postings – Projektregeln

WordPress-Plugin von reichelt media.design: Stellenanzeigen mit eigenen Seiten, Stellenliste, Inhalt für „keine offene Stelle“ und JobPosting-JSON-LD. Entstanden aus der Theme-Logik von montanis-physio.de und physiochaase.de. Repo: `github.com/reicheltmediadesign/wordpress-rmd-job-postings`, Lizenz GPL-2.0-or-later, Autor Philipp Reichelt. Aufbau und Release wie `rmd-content-blocks` (ohne npm/Build-Schritt).

## Aufbau

- `rmd-job-postings.php` Bootstrap (muss PHP-7-parsebar bleiben), `includes/` PSR-4 `RMD\JobPostings\`, `includes/functions.php` globale Theme-Funktionen (`rmd_jp_open_jobs()`, `rmd_jp_has_open_jobs()`).
- `includes/Domain/` ist **WordPress-frei** und wird mit plain PHPUnit getestet: `JobData` (einzige Instanz für die Datenform einer Stelle), `Settings` (Datenform der Einstellungen), `Validity` (Gültigkeit, automatische Verlängerung), `JobPostingSchema` (baut den schema.org-Knoten). Keine WP-Funktionen dort.
- CPT `rmd_jp_job` (Block-Editor, Rechte wie Seiten). Alle Zusatzfelder liegen in **einem** Post-Meta `_rmd_jp_job`; jeder Schreibpfad läuft durch `JobData::parse()`.
- **„Offen“ ist die zentrale Frage**: veröffentlicht und nicht abgelaufen. Nur `Jobs` beantwortet sie (`is_open()`, `open()`); Liste, Container-Blöcke, Shortcodes, Einzelansicht und JSON-LD fragen dort. Entwurf = geschlossen.
- **Gültigkeit ohne Cron**: `Validity::effective()` rechnet das Datum bei jedem Aufruf (bei „automatisch verlängern“ monatsweise weiter, sobald es höchstens 7 Tage entfernt ist). Es wird nichts gespeichert oder geplant; die Theme-Vorgänger haben das Datum per Cron fortgeschrieben und liefen deshalb nach Besetzung der Stelle weiter.
- Blöcke in `blocks/<name>/` (`block.json`, `index.js` ohne Build mit `wp.*`-Globals, `index.asset.php`, `render.php`):
  - `rmd/job-list` dynamisch (`Render\JobList`), Vorschau im Editor per ServerSideRender.
  - `rmd/jobs-open` / `rmd/jobs-none` speichern ihre InnerBlocks und geben sie **ohne Wrapper** aus. `Blocks::skip_hidden()` (`pre_render_block`) überspringt den nicht zutreffenden Container, bevor seine inneren Blöcke rendern.
- Shortcodes (`Shortcodes`) spiegeln die Blöcke und nutzen dieselben Renderer.
- `StructuredData` gibt JobPosting nur auf der Einzelseite einer offenen Stelle aus (nie auf Listen-Seiten). Fehlt ein Pflichtwert (Name der Organisation, Ort), liefert `JobPostingSchema::build()` ein leeres Array; `Admin\SettingsPage::incomplete_notice()` weist darauf hin.
- `SingleView` hängt Fakten, Button und den Hinweis „besetzt“ per `the_content` an, damit Themes kein Template brauchen.
- Gestaltung nur über `--rmd-jp-*`-Variablen mit Fallback **im `var()`**, nicht auf `:root`. Neue Variablen im Kopfkommentar von `front.css` und in der README-Tabelle nachziehen.

## Code-Regeln

- PHP 8.1+, WP 6.8+. WordPress-Coding-Standards (`phpcs.xml.dist`), Präfix `rmd_jp_` / `RMD_JP_` / Namespace `RMD\JobPostings`, CSS `rmd-jp-`, Textdomain `rmd-job-postings`, Blocknamen `rmd/<name>`.
- Quellstrings Englisch, Übersetzung in `languages/rmd-job-postings-de_DE.po` (Sie-Form) von Hand nachziehen, inklusive der `block.json`-Texte mit `msgctxt` (`block title`, `block description`, `block keyword`). `de_DE_formal`, MO und die JSON-Dateien für die Editor-Skripte erzeugt `bin/make-i18n.sh` (WP-CLI; lokal nicht installiert, im Release-Workflow vorhanden). Lokal erscheint das Plugin deshalb englisch.
- Textdomain in JS-`__()` immer als Literal `'rmd-job-postings'`.
- Blocknamen, Attributnamen, Meta-Key und die Schlüssel in `JobData`/`Settings` sind gespeicherte Daten: nur mit Migration in `Upgrade` ändern.
- Sicherheit: Schreiben nur mit Nonce + `edit_post` (Stelle) bzw. `manage_options` (Einstellungen); Ausgabe escapen; keine externen Aufrufe außer Update-Check.
- Version an drei Stellen: Plugin-Header, `RMD_JP_VERSION`, `readme.txt` (Stable tag). `bash bin/check-version.sh` prüft das.
- Neue Felder oder Einstellungen: `Domain` + Test, Meta-Box bzw. `Admin\SettingsPage`, README-Tabelle, PO.

## Build und Prüfung

```powershell
composer phpcs         # PHPCS
composer test          # PHPUnit (Domain)
bash bin/check-version.sh
bash bin/build-zip.sh  # dist/rmd-job-postings.zip
```

Composer liegt unter `C:\xampp\php\composer.bat`. Lokal testen nur in der Testseite: `.\bin\link-local.ps1 -WordPressPath "C:\xampp\htdocs\testwordpress"` (Junction, dort ist auch Polylang aktiv). Kundenseiten bekommen nur das Release-Zip.

## Git und Release

- Committen nur auf Anfrage, auf Feature-Branches; nie direkt auf `main`.
- Release: Versionen an allen Stellen erhöhen, `CHANGELOG.md` und `readme.txt` ergänzen, committen, Tag `vX.Y.Z` pushen. Der Workflow lintet, testet, baut Übersetzungen, erzeugt `rmd-job-postings.zip` und `update.json` und legt ein **Draft-Release** an. Beide Assets müssen am Release bleiben.
- Den vom Workflow angelegten Entwurf bearbeiten (Releases → Entwurf → Stift), nicht neu anlegen.
- Bei jedem Release Titel `vX.Y.Z – <Kernänderung>` und Release Notes (Englisch, Markdown in Codeblock) mit ausgeben.
- Topics fürs Repo: `wordpress`, `wordpress-plugin`, `gutenberg-blocks`, `job-postings`, `structured-data`.
- Nach dem ersten veröffentlichten Release in `rmd-wordpress.git` (`new_project.ps1` u. a.) aufnehmen. Ob ein Doku-Block `rmd-docs/blocks/plugins/rmd-job-postings.md` nötig ist (Kunden pflegen Stellen selbst), vorher mit Philipp klären.

## README

Nutzerorientiert. Kein Development-Abschnitt in der README; Build/Release steht hier.
