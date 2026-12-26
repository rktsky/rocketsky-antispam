# Verification history

Current coverage, remaining checker exceptions and the assessment of 16.11.2026
are in [Coverage and checker exceptions](coverage-and-exceptions.md). The records
below describe their stated historical versions, rather than today's open gaps.
The [0.5.8 name-link filter verification](name-link-filter.md) records the
29.11.2026 update, including exact native Gravity Forms and package checks.

## WordPress 7.2 (Rocketsky Antispam 0.5.9)

WordPress 7.2's default KSES parser removes the `<noscript>` element from the
shared form fragment. The renderer now filters the protection fields with
`wp_kses()` and outputs the fixed `<noscript>` wrapper with escaped translated
text. [WordPress 7.2 source](https://github.com/WordPress/WordPress/blob/7.2/wp-includes/kses.php#L1617-L1624)

An isolated PHP 8.3.36 and MariaDB 10.11.19 installation ran the official Core
update from 7.1.5 to 7.2 with 0.5.8 active, followed by a ZIP update to 0.5.9.
Readback confirmed existing settings, counters and test records. On 7.2 the
comment form rendered one notice and accepted an ordinary comment. The dashboard,
settings tabs, shared output hooks, Gravity Forms 3.2.3.1 and Contact Form 7
6.2.4.1 with Flamingo 2.7.0 passed their relevant tests. Separate native checks
covered rendering and valid submission with Formidable Forms 7.3, Fluent Forms
7.0.1 and WS Form 1.12.27. Some synthetic paths logged PHP warnings in Gravity
Forms itself. Their assertions passed.

Plugin Check 2.2.0 completed with its runtime runner and zero findings in both
the default run and the run with low-severity and experimental checks enabled.
WPCS, the exception inventory and all five bundled
locale catalogues passed. The checked WordPress.org-channel ZIP contains 77 files
from `7e23ebbc5d22cea03017574fb178e13c7d7895cb`. Rebuilding after the test-only
commit `0332c720b207c98aabb6654f2ca11bd2f309d0bf` yielded the same SHA-256
`cf4547537b12600286916d9a94b1e17261b542310c1961707f427efa662c7c10`.

The WooCommerce Store API batch test was already failing on [WordPress 7.1.5](https://github.com/rktsky/rocketsky-antispam/actions/runs/45214240813)
and [WordPress 7.2](https://github.com/rktsky/rocketsky-antispam/actions/runs/50809669078/job/156804269987).
The [compatibility workflow](https://github.com/rktsky/rocketsky-antispam/actions/runs/51922911002)
tracks the complete matrix for the 0.5.9 update.

## Original and extended integration verification

Prüfdatum: 7. November 2026. Dieses Dokument enthält getrennte Nachweise für die ursprüngliche Abschlussrunde 0.2.0, die Erweiterung 0.3.0 und die lokalen Divi-Originaltests für 0.3.1. Die Baseline 0.2.0 wurde im Commit `2fe1955` geprüft; ihr sequentieller Gesamtlauf startete auf `114ec9a`, dessen einziger Unterschied die CI-Konfiguration ist. Die weiter unten verlinkten GitHub-Läufe belegen jeweils ihren angegebenen Commit. Die anschliessende lokale Divi-Abnahme wird als eigener Nachweis ausgewiesen.

## Native WordPress-Prüfungen

Die lokale, ausdrücklich markierte Testinstallation läuft mit WordPress 7.1.4, PHP 8.3.26 und dem unveränderten offiziellen SQLite Database Integration Drop-in. Die tatsächliche Datenbank ist SQLite. Die vom Adapter ausgegebene MySQL-Kompatibilitätsversion 8.0.38 ist kein Nachweis eines lokalen MySQL-Servers. WordPress, Formularanbieter und deren Vendor-Dateien wurden nicht angepasst. Die PHP-Testlaufzeit wurde getrennt unter `/tmp` aus dem Originalquellpaket gebaut. E-Mail und externe WordPress-HTTP-Aufrufe sind in diesem isolierten Fixture gesperrt.

| Programm | Tatsächlich geprüft |
| --- | --- |
| `tests/native.php` | 39 bestandene Assertions: signierte Token, kanonische Kodierung, Anbieter-/Formulargrenzen, manipulierte/abgelaufene/zukünftige Token, fehlende und als Array eingereichte Kontrollen, dynamischer Honeypot, erneutes Einlösen im selben und in getrennten Requests, optionale Mindestzeit, begrenzte Einstellungen, signierter REST-Scope und `no-store`, datensparsame Tabellenschemata, feste Statistikdimensionen, Löschen der Statistik mit erhaltenem Replay-Schutz, Ablaufbereinigung. Auch eine tatsächlich fehlende eigene Token-Tabelle wird geprüft: Die Einsendung scheitert mit dem internen Zustand `storage`, danach wird ausschliesslich die eigene Tabelle wiederhergestellt. |
| `tests/claim-worker.php`, durch `native.php` gestartet | Vier getrennte PHP-Prozesse mit unabhängigen Datenbankverbindungen versuchen denselben Digest einzulösen. Genau ein Prozess erhält die Freigabe. |
| `tests/quarantine.php` | 59 bestandene native Assertions: erzwungener Privacy-Modus, getrennte öffentliche Capture-/privilegierte Leserechte, authentifizierte Verschlüsselung, unterschiedliche Nonces, keine Klartextspalten, UTF-8-/Feldgrenzen, Metadatenallowlist, Saltrotation und Manipulation, Retentionsverkürzung, sofortige Ablaufprüfung und physische Bereinigung, 52 passende E-Mail-Datensätze über feste Export-/Eraserbereiche, voller Speicher und vier Prozesse am letzten freien Slot, beschränkte Listen, endgültige Löschung und tolerierter Ausfall der optionalen Ablage. |
| `tests/policies.php` | 54 bestandene native Assertions: Settings-Serverregeln und Tab-Erhalt, Sprachschätzung, IPv4/IPv6/CIDR und gefälschte Header, unbekannte Quellen, keine WordPress-HTTP-Aufrufe durch die lokale Policy, selektive Spamkommentarlöschung, Dashboard-Berechtigung und UTC-Reihe, abgeleitete Rate, dauerhafter Kommentarzähler und Reset, aggregierte Tagesmail, fehlgeschlagener Versand ohne automatische Wiederholung sowie vier parallele Worker mit exakt einem Mailversuch. Der native Mailer wird durch Testfilter abgefangen. |
| `tests/feedback.php` | 52 bestandene native Assertions: tatsächliche TP-/FP-/FN-/TN-Zuordnung, Pending-Abstention und korrekte Nenner, idempotente und korrigierte Labels, manuelle Referenzen ohne Klartext, Rechte, Quarantäne-/Kommentar-Löschereignisse, Datenschutzstatus einschliesslich Spam und Papierkorb, Eraser vor Core-Anonymisierung, rückrollbare fremde Transaktion, parallele Reviews und Review/Forget-Race, native Disallowed-Key-Entscheidung und Moderator-Korrektur, Ablauf. |
| `tests/gravity-feedback.php` | 130 bestandene Assertions mit originalem Gravity Forms 3.2.2: tatsächlich empfangene WEBFORM-Eingänge, finale Spam-/Aktiventscheidung ohne doppelte Q-Kopie oder automatische menschliche Labels, native Statuskorrekturen, Feld- und vollständige Entry-Edits, keine Vorhersagen für historische Importe, paginierter Datenschutzexport/-eraser von 54 verknüpften Fällen inklusive Spam/Papierkorb, native `created_by`-Identifizierung und Löschereignisse. In der öffentlichen CI wird dieser Test ohne lizenziertes Paket ausdrücklich als übersprungen gemeldet. |
| `tests/pattern-limits.php` | Pathologisches verschachteltes PCRE-Muster mit 14001 Bytes Eingabe: technische Ablehnung als `pattern_limit` in lokal gemessenen 0.000383 Sekunden. Ungültige und zu lange Regeln werden verworfen. Das ist ein einzelner lokaler Grenzfall, kein allgemeiner Performancewert. |
| `tests/native-providers.php` | 16 bestandene Fälle mit originalen Anbietern, unten aufgeführt. |
| `tests/uninstall.php` | Sechs bestandene Assertions: Daten behalten, Daten löschen, eigene Optionen löschen, Cron entfernen und unverändertes Inventar aller WordPress-/Anbietertabellen. Alle fünf eigenen Tabellen einschliesslich Quarantäne, Lebenszeitzähler und Feedback bestanden den abschliessenden Retain-/Delete-Inventarvergleich. |
| `tests/integrations.php` | 68 bestandene Adapter-Assertions mit ausdrücklich benannten Stubs. Diese Tests ergänzen die nativen Läufe und ersetzen sie nicht. |
| `tests/content-rules.php` | 20 bestandene isolierte Policy-Assertions mit ausdrücklich benannten Randbedingungen. |
| `tests/lint.php` | 42 eigene PHP-Dateien ohne Syntaxfehler nach der finalen WordPress-Formatierung. |
| WordPress Coding Standards | PHPCS 3.13.6 / WPCS 3.4.1: keine Fehler und keine Warnungen im geprüften Produktionscode. |

Die 16 nativen Anbieterfälle verwenden Contact Form 7 6.2.4.1, Gravity Forms 3.2.2 und WPForms Lite 2.0.4:

- Contact Form 7: gültige Einsendung, fehlender Nachweis und ausgefüllter Honeypot. Technische Schutzfelder fehlen anschliessend in den verarbeiteten CF7-Formulardaten.
- Gravity Forms: gültige Einsendung, fehlender Nachweis im expliziten `WEBFORM`- und im `API`-Kontext, Save & Continue ohne und mit gültigem Nachweis, zwei Einsendungen im selben PHP-Request, API-Validierung gefolgt vom Versuch, denselben Token einzulösen, gültiger Wechsel zur zweiten Formularseite und abgewiesener Seitenwechsel ohne Nachweis. Die Tests übernehmen die original gerenderten Kontrollen und den öffentlich an das native JavaScript ausgegebenen Versionswert. Die eingebauten GF-Prüfungen bleiben aktiv.
- WPForms Lite: gültige Einsendung, fehlender Nachweis und ausgefüllter Honeypot über den originalen Verarbeitungsablauf mit erhaltenen nativen Schutzkontrollen. Zusätzlich wird ein echter früher Abbruch des modernen nativen Honeypots bei noch leeren normalisierten Feldern geprüft. Der originale `listen()`-/`wpforms_process_after`-Ablauf erzeugt einen verschlüsselten Quarantäneeintrag mit erlaubtem Namen, Text und E-Mail; deklarierte Hidden-/Passwort-/Zahlungs-/Uploadfelder sowie unbekannte Honeypot-Werte fehlen darin. Die synthetische Definition und Einstellungen werden anschliessend wiederhergestellt.

Gravity Forms kann bei mehreren GFAPI-Aufrufen für dasselbe Formular innerhalb eines PHP-Requests die frühere Antwort in eigenen statischen Eigenschaften behalten. Deshalb prüft der Replay-Test die tatsächliche Persistenz und den erneuten Guard-Aufruf: kein zweiter Eintrag und genau eine zusätzliche Replay-Ablehnung. Es wird kein GF-Zustand gepatcht, um einen günstigeren Rückgabewert zu erzeugen.

## Browser und Bedienung

Geprüft wurde mit Firefox 153.0 Headless auf macOS 14.8.3 ARM64. Es handelt sich um einen echten Browser mit Desktop-Viewport-Emulation, nicht um einen Test auf einem iPhone oder Android-Gerät.

- Native Verwaltungsseite bei 320, 390, 768 und 1440 CSS-Pixeln, mit `en_US` und `de_CH`. Kein horizontaler Überlauf im geprüften Ausgangsstand. Einstellungen speichern und zurücksetzen, Checkbox mit Leertaste bedienen und sichtbaren Tastaturfokus prüfen. Statistiklöschung: GET liefert 405, POST mit ungültigem Nonce 403 und berechtigter POST mit gültigem Nonce wird ausgeführt.
- Contact Form 7: gültige Browser-Einsendung und abgewiesener Honeypot mit verständlicher Rückmeldung. Der synthetische Versand wurde mit der originalen CF7-Einstellung übersprungen.
- Gravity Forms: Single-Formular über nativen AJAX-Weg sowie Mehrseitenformular mit Seitenwechsel, neuem Token und erfolgreicher letzter Einsendung.
- WPForms Lite: gültige Einsendung und sichtbare Ablehnung eines ausgefüllten Honeypots.
- WPForms-AJAX-Wiederholungsmatrix: Mindestzeit 0 beziehungsweise 2 Sekunden, jeweils kombiniert mit Honeypot-Fehler, serverseitigem Pflichtfeldfehler, Challenge-HTTP-503 oder unterbrochenem Challenge-Netzwerkabruf. Alle acht Fälle konnten danach im selben Formular erfolgreich erneut eingereicht werden. Die Wiederholung löste jeweils genau eine neue Challenge und eine Einsendung aus; keine JavaScript-Fehler wurden beobachtet. Die Testkonfiguration wurde danach wiederhergestellt.

Die erweiterte Oberfläche wurde ebenfalls nativ geprüft: Settings über mehrere Register bleiben erhalten; der Privacy-Modus erzwingt die deaktivierten optionalen Prozesse auch bei manipulierten Formularwerten. Die Quarantäneliste enthält nur Metadaten, die Detailseite zeigt eingereichtes Markup als Text. Lesen, Löschen, Nonce-Fehler, fehlender Eintrag nach Löschung und alle vier Viewports wurden geprüft. Auch das Dashboard bleibt in diesen Ansichten innerhalb der verfügbaren Breite.

Die nachträgliche Qualitätsansicht wurde mit echten Quarantäne- und manuellen Fallreferenzen geprüft: Spam/legitim umklassifizieren, Duplikate, abgeleitete Raten und die beiden Nonce-/HTTP-Methodengrenzen. Gezieltes Entfernen einer manuellen Referenz und nicht zurückbleibende Pending-Zeilen wurden geprüft. Ein authentischer WordPress-Kommentar-Reply über die native UI funktioniert ohne Frontend-Proof. Ein ungültiger Reply-Nonce erhält 403, ein ausgeloggter Ajax-Aufruf 400. Ein öffentlicher Kommentar-POST als eingeloggter Administrator bleibt ohne Proof abgewiesen, auch bei gefälschtem `action=replyto-comment` und gültigem Ajax-Nonce. Der Reply-Kontext gibt keine pauschale Admin-Ausnahme frei. Die eigenen Testkommentare wurden gelöscht.

Die lokalen Bildschirmaufnahmen und der maschinenlesbare Wiederholungsnachweis liegen im Arbeitsbereich unter `outputs/wp-antispam/` (`admin-desktop.png`, `admin-mobile.png`, `browser-retry-results.json`, `feedback-browser-results.json`, `core-reply-browser-results.json`).

## Offizielles Plugin Check

Plugin Check 2.2.0 wurde mit `cli.php` vor dem WordPress-Start und damit einschliesslich Laufzeitprüfungen auf dem tatsächlichen Distribution-Verzeichnis ausgeführt. Entwicklungsprogramme, Tests, Composer-Abhängigkeiten und interne Dokumentation wurden über `.distignore` ausgeschlossen.

Ergebnis auf dem frisch aufgebauten finalen Distributionstand `2fe1955` einschliesslich Feedback und Quarantäne: keine Fehler, vier Warnungen. Der offizielle Check wurde nach dem bestandenen nativen Gesamtlauf erneut mit seiner Laufzeitinitialisierung ausgeführt. Drei betreffen den gewünschten Namen und vorläufigen Slug mit `wp`. Die originale Prüfliste kennzeichnet `wp` ausdrücklich als erlaubt, gibt aber eine Warnung aus; ihre generische Formulierung ist kein belegtes Namensverbot. Eine Warnung betrifft `load_plugin_textdomain`, das die mitgelieferten Übersetzungen bei GitHub-Installationen verfügbar macht. Die Warnungen bleiben sichtbar. Details und der erforderliche Verzeichnisentscheid stehen in [releasing.md](releasing.md).

Die während eines Aufrufs gegen einen zweiten Distribution-Pfad bei gleichzeitig aktivem Quellcheckout sichtbare Übersetzungs-Frühstartmeldung ist gesondert zu prüfen. Sie wird nicht als bewiesener Fehler des gewöhnlichen Browserstarts dargestellt und nicht durch Änderung von WordPress unterdrückt.

## Wiederholbare Prüfungen

Die nativen Tests starten nur als CLI-Programm mit `RKTSKY_ANTISPAM_ALLOW_TESTS=1`, einem `RKTSKY_ANTISPAM_WP_ROOT`, dem exakten Marker `.rktsky-antispam-fixture` mit Inhalt `rktsky-antispam-disposable`, der Konstante `RKTSKY_ANTISPAM_TEST_FIXTURE=true` und `WP_ENVIRONMENT_TYPE=local`. Sie schreiben und löschen bewusst synthetische Daten und dürfen nicht auf einer produktiven Installation ausgeführt werden.

Die GitHub-Workflowdatei wurde als YAML gelesen; die siebzehn enthaltenen Shellskripte bestehen die Syntaxprüfung und alle referenzierten PHP-Testdateien existieren. Die CI verwendet PHP 8.2, 8.3, 8.4 und 8.5 mit aktuellem WordPress und echtem MySQL 8.0. Das aktuelle Contact Form 7 setzt PHP 8.3 voraus und wird deshalb nur in den 8.3-/8.4-/8.5-Jobs installiert; WPForms Lite wird auch mit PHP 8.2 geprüft. WordPress 6.6 wird getrennt für die Plugin-/Coreverträge geprüft, ohne aktuelle Formularanbieter mit möglicherweise höheren Mindestversionen zu aktivieren. Gravity Forms ist keine öffentlich herunterladbare CI-Abhängigkeit und wird ohne separat verfügbares lizenziertes Originalpaket nicht als in GitHub getestet ausgewiesen.

Der Workflow läuft bei Push, Pull Request, manuell und montags um 05:23 UTC. Er lädt die aktuellen originalen CF7- und WPForms-Lite-Pakete. WPCS und offizielles Plugin Check prüfen zusätzlich den Quell- beziehungsweise Distributionstand. Warnungen bleiben beim Plugin Check als Annotationen sichtbar; Fehler lassen den Schritt scheitern. Ein zeitgesteuerter Test ist kein automatisches Update einer Website.

## Ausgeführter GitHub-Abschlusslauf

[GitHub Actions, Lauf 42387775511](https://github.com/rktsky/rocketsky-antispam/actions/runs/42387775511) prüfte Commit `6fb2ebec167256f3f0936aa44811d692f6c7188c`. Alle sieben Jobs bestanden: WordPress Coding Standards und JavaScript-Syntax, offizielles Plugin Check sowie fünf native MySQL-Jobs. Getestet wurden PHP 8.2, 8.3, 8.4 und 8.5 mit WordPress 7.1.4 und zusätzlich PHP 8.2 mit WordPress 6.6. Der 8.5-Job bestätigt PHP 8.5.12 und echten MySQL 8.0.46 ohne SQLite-Drop-in.

Die verfügbaren nativen Programme für Token, Quarantäne, Maintenance, Feedback, Datenschutz, Parallelität und Deinstallation bestanden auf der Matrix. Contact Form 7 wurde mit PHP 8.3–8.5, WPForms Lite auch mit PHP 8.2 nativ geprüft. Der lizenzpflichtige Gravity-Forms-Test meldet in der öffentlichen CI ausdrücklich SKIP; seine 130 nativen Assertions wurden separat lokal mit dem unveränderten Originalpaket bestanden. Plugin Check bestand mit den vier oben dokumentierten Hinweisen. Eine Bestätigung durch das WordPress-Pluginteam wird daraus nicht abgeleitet.

Der frühere Lauf auf dem Baseline-Commit scheiterte nur beim Versuch, das aktuelle CF7 unter PHP 8.2 zu installieren. Der getrennte aktuelle Lauf bestätigt die korrigierte Provider-Matrix und sämtliche Erweiterungen. Nachfolgende reine Dokumentationsänderungen wiederholen die Prüfungen nicht; Produkt- und Laufzeitdateien bleiben identisch zum bestandenen Commit.

## Offene Abnahmen des ursprünglichen Stands 0.2.0

- WPForms Pro, weitere Provider-Versionen und Add-ons sind nicht geprüft. Die Integrationen müssen nach relevanten Anbieterupdates erneut ausgeführt werden.
- Safari/iOS, Chrome/Android, Windows/Edge, echte Touchgeräte und assistive Technologien wurden nicht praktisch geprüft. Eine Desktop-Emulation ist kein entsprechender Gerätenachweis.
- Verfügbarkeit des endgültigen Verzeichnis-Slugs und den gewöhnlichen Verzeichnisreview vor Einreichung abschliessen. Die WP-Warnung ist kein festgestelltes Namensverbot. Ein fehlerfreier automatisierter Check ist keine zugesagte Annahme im WordPress-Verzeichnis.
- Es wurde kein externer Penetrationstest und keine rechtliche Zertifizierung durchgeführt. Das dokumentierte technische Datenmodell ermöglicht keine pauschale Zusage zur gesamten Website.

Quellen für die Prüfmethode: [WordPress Plugin Check](https://wordpress.org/plugins/plugin-check/), [offizielle Plugin-Check-Action](https://github.com/WordPress/plugin-check-action), [WordPress Coding Standards](https://github.com/WordPress/WordPress-Coding-Standards), [GFAPI-Formulareinsendung](https://docs.gravityforms.com/submitting-forms-with-the-gfapi/).


## Erweiterung 0.3.0


Der abschliessende [GitHub-Lauf 42407222571](https://github.com/rktsky/rocketsky-antispam/actions/runs/42407222571) prüfte Commit `1938c38185cc5d18d8f4f2087b7737ac22f91a7a` am 7. November 2026. Alle 14 Jobs bestanden: Standards, fünf native Basisjobs, zwei WooCommerce-Jobs, zwei zusätzliche Formularanbieter-Jobs, zwei Multisite-Jobs, Browserprotokoll und offizielles Plugin Check. Die Datenbankjobs verwendeten echten MySQL 8.0.46. Die Matrix umfasst PHP 8.2–8.5 mit aktueller WordPress-Version und zusätzlich WordPress 6.6; Multisite wurde gesondert mit WordPress 6.6/PHP 8.2 und WordPress 7.1.4/PHP 8.5 geprüft.

Plugin Check 2.2.0: keine Fehler und vier bekannte Hinweise. Drei Hinweise betreffen den gewünschten `WP`-Namen/Slug, einer die lokale Sprachdatei-Ladung für GitHub-Installationen. Die originalen Gravity-Forms-Lizenzpakete stehen der öffentlichen CI nicht zur Verfügung; diese Fälle werden dort ausdrücklich übersprungen und bleiben durch die tatsächliche lokale Prüfung mit Gravity Forms 3.2.2 belegt.


Die Anbieter sind jetzt intern getrennte Module. Die Auslieferung enthält keinen kommerziellen Anbieter und keine Testlaufzeit. Neue Integrationen sind nach einem Update zunächst ausgeschaltet. WordPress, Originalplugins und deren Abhängigkeiten bleiben unverändert.

Zusätzliche isolierte Prüfungen gegen WordPress 7.1.4/PHP 8.3.26:

| Prüfung | Nachweis |
| --- | --- |
| WordPress-Registrierung | 38 Assertions gegen `register_new_user`, native Fehler, Honeypot, Scopewechsel, Replay, technische Prüfungen ohne Kontofeldaufbewahrung, API-Abgrenzung und Anbietergrenzen. |
| Formidable 7.0, Fluent Forms 6.2.17, WS Form Lite 1.12.19 | 30 Fälle über die echten Originalengines: Persistenzgrenzen, Ablehnung, Replay/frischer Retry, native Fehler und ausgewählte verschlüsselte Felder. Zusätzlich 25 Adapterverträge. |
| Elementor Free 4.3.2/Pro 4.3.0 | 23 native Assertions, sieben echte Browserabläufe und gezielte Ausfall-/Retry-Prüfungen nach der gemeinsamen Scriptkorrektur. Warmcache und entfernte Schutzfelder sind enthalten. |
| Divi Theme und Standalone Builder 4.27.9 | Je 28 native Assertions und 18 echte Browserfälle gegen die unveränderten Originalpakete. Die nachträgliche Abnahme für 0.3.1 ist unten beschrieben. |
| Divi Theme 5.19.0 | 41 native HTTP-Fälle und 32 echte Browserfälle mit nativen D5-, Legacy- und original konvertierten Formularen; Einzelheiten unten. |
| WooCommerce 11.2.2 | 33 native Fälle, 16 echte Browser-Retryfälle, zusätzlich Order-Pay und My-Account-Registrierung. Konten, Bestellungen und Gatewayaufrufe bleiben bei eigener Ablehnung aus. Native Fehler nach bestandener Prüfung können dem WooCommerce-Lebenszyklus entsprechend bereits angelegte Entwürfe/Konten betreffen. |
| Gemeinsames Browserprotokoll | Zehn Firefox-Prüfungen mit vollständig abgefangenem synthetischem Transport: erste Einsendung, frischer Retry, unveränderte Trapwerte, Host-Rebuild, unsichere Origin, Ausfall und gezielte Wiederholung ohne automatische Endlosschleife. |
| Pingbacks/Trackbacks | 22 echte Core-Protokollfälle: frühe Sperre ohne Quellabruf, ausdrückliche Freigabe, Moderation, native Umgebungsgrenzen, Query-URLs, Methodenwechsel, einmalige Quell-/Zielbindung und Schutz gegen Typ-Spoofing. |
| Multisite | 94 native Assertions über 28 tatsächlich erzeugte Websites: Netzwerkaktivierung, begrenzte Wartung, neue/gelöschte Sites, anonyme Schema-Migration, getrennte Daten/Schlüssel/Einstellungen/Berechtigungen sowie Deaktivierung und Aufbewahrungs-/Löschpfade. Site-Auswahl und Fortschritt verwenden ausschliesslich `get_sites`, Site-Metadaten und dokumentierte Core-APIs. |
| Verspätet geladene Themes | Vier native Hookprüfungen: kein Modul bei fehlendem Theme, spätere Erkennung und genau eine Registrierung trotz mehrfacher Lifecycle-Hooks. |

WS Form wurde mit echtem `form_reload()` geprüft: der native Canvas ersetzt die Formularinhalte, danach stehen genau ein Schutzcontainer und ein frischer Token bereit. Eine native Fehlermeldung und anschliessende erfolgreiche Wiederholung wurden tatsächlich übermittelt. `form_hide` muss ein boolesches `false` sein; der String `off` versteckt im Originalclient das Formular. Fluent Forms besitzt eine native Submitdrossel, deren Ablauf beim Wiederholungstest abgewartet wurde.

Für WooCommerce wurden Browserabläufe mit Mindestzeit 0 und 2 Sekunden, ausgefülltem/entferntem Honeypot sowie Challenge-503/Netzabbruch geprüft. Die Wiederholung verwendete jeweils einen neuen Nachweis. Externe proprietäre Wallet-/Gatewaytransporte bleiben gesonderte Abnahmefälle. Die lokale Datenbank war SQLite mit originalem Integration-Drop-in; MySQL-Kompatibilitätsangaben des Drop-ins sind kein MySQL-Nachweis.

Die Oberfläche wurde nach der Erweiterung gesamthaft geprüft: fünf Sprachen, Übersicht/Regeln/Quarantäne, jeweils 320/390/768/1440 CSS-Pixel, Tastaturfokus, reduzierte Bewegung, erzwungene Farben und beschriftete Felder. Rocketsky- und Speo-Ziele, neue Tabs und `rel`-Werte sind geprüft; sämtliche Grafiken laden lokal. Diese Desktop-Browseremulation ersetzt keine physische Geräte-/Safari-Abnahme.

Weitere Details: [Formularverträge](integrations-extra-forms.md), [Elementor-/Divi-Nachweis](../tests/provider-elementor-divi.md) und [Sicherheitsmodell](security.md). Die CI enthält separate Originalanbieter-/WooCommerce-/Multisite-Jobs mit MySQL sowie das isolierte Browserprotokoll. Der oben verlinkte vollständige Workflowlauf belegt den genannten 0.3.0-Stand. Die nachfolgenden Divi-Produktänderungen haben einen eigenen lokalen Nachweis.


## Divi-Originaltests für 0.3.1

Die lokale 0.3.1-Abschlussrunde bestand zusätzlich zu den Divi-Originaltests: 54 Core-/Token-/Settings-Assertions, 38 Registrierungs-, 59 Quarantäne-, 54 Policy-, 52 Feedback-, 130 native Gravity-Forms- und 16 native Anbieterprüfungen. Der Pattern-Grenzfall bestand ebenfalls. Hinzu kommen 69 stubbasierte Integrations- und 20 Inhaltsregelprüfungen, vier Theme-Lifecycle-Prüfungen und 22 echte Pingback-/Trackback-Protokollfälle. Die getrennten Browser-Bridge-Verträge bestanden zwölf Fälle. Diese Zahlen sind lokale Nachweise und werden nicht dem älteren GitHub-Lauf zugerechnet.

Plugin Check 2.2.0 wurde gegen die 0.3.1-Distribution mit Laufzeitinitialisierung erneut ausgeführt: keine Fehler und die vier bereits dokumentierten Hinweise zu `WP` im Namen/Slug beziehungsweise lokaler Sprachdatei-Ladung. Daraus wird keine Annahme durch das WordPress-Pluginteam abgeleitet.

Die unveränderten Originalpakete wurden in getrennten, markierten lokalen WordPress-7.1.4-Installationen mit PHP 8.3.26 und SQLite Database Integration 3.1.3 ausgeführt. Vor der Abnahme wurden die erkannten Umgehungen über REST-Inhaltsausgabe und ungewöhnliche native Ziel-IDs geschlossen. Die finale Schutzgrenze liegt an `wp_loaded` Priorität 100 und prüft den rohen POST vor nativer Frontend-, REST- oder AJAX-Verarbeitung. Ein `_method=GET` umgeht sie nicht. Die jetzigen Tests ersetzen die frühere Einschränkung auf Adapterverträge und abgefangene Frontend-Transporte.

| Originalpaket | Native Verarbeitung | Echter Browser |
| --- | --- | --- |
| Divi Theme 4.27.9 | 28 bestandene Assertions über 21 HTTP-Szenarien | 18 bestandene Szenarien in Firefox 153.0 Headless, 1280×900 CSS-Pixel |
| Divi Builder 4.27.9 als eigenständiges Plugin | 28 bestandene Assertions über 21 HTTP-Szenarien | 18 bestandene Szenarien in Firefox 153.0 Headless, 1280×900 CSS-Pixel |
| Divi Theme 5.19.0 | 41 bestandene HTTP-Fälle mit nativen D5-Blöcken, Original-Legacyrenderer und originaler D4-zu-D5-Konvertierung | 32 bestandene Szenarien in Firefox 157.0 Headless auf macOS ARM64 |

Die D4-Abnahmen umfassen gültige und fehlende Nachweise, Honeypot, Scope-/Typfehler, Replay und frischen Retry, native Pflichtfeld-/E-Mail-/Nonce-Fehler, mehrere Formulare und Ziele, vollständige POSTs, unabhängige POSTs, REST-Methodenwechsel, Custom-CSS-ID, ungültige Suffixe, Mindestzeit und ausgeschlossene Inhaltsaufbewahrung. Browserfälle ergänzen warm gecachte Ausgabe, nativen Honeypot, Challenge-503/Netzabbruch, nativen AJAX-Ausfall, Doppelklick und deaktiviertes JavaScript. Ein ungültiger nativer D4-Nonce wurde nach der von Divi verlangten vollständigen Seitenaktualisierung erfolgreich erneut eingereicht. Nach dem nativen Formularersatz waren neue Nonce und Proof bereits vorhanden, aber die originale direkte Submit-Bindung wurde erst beim Reload wieder initialisiert. Dasselbe Verhalten wurde mit deaktiviertem Adapter beobachtet. Bei einem nativen AJAX-Netzausfall blieb Divis Nachrichtenbereich leer; geprüft sind null Mailversuche und die anschliessende Wiederholung nach manuellem Reload.

D5 wurde für native, Legacy- und original migrierte Formulare mit fehlendem/gefülltem/gültigem Nachweis, Replay, frischem Retry, nativen Pflichtfeldern und REST-Ausgabe geprüft. Weitere Fälle betreffen den originalen Rechencaptcha, mehrere unabhängige Formulare, geteilte Ziele, originale Koordination bei doppelter UUID, ungültigen nativen Nonce und Mindestzeit. Ungewöhnliche sowie überlange Ziel-IDs werden über Frontend und REST abgewiesen, auch mit ansonsten gültigem Proof. Eine echte private WordPress-Seite wurde als manipulierte Reload-Metadatenreferenz eingesetzt: ihr Permalink und Slug bleiben verborgen, während der öffentliche Seitenbezug den korrekten Reload-Link erzeugt.

Die D5-Browsermatrix prüfte Mindestzeit null beziehungsweise zwei Sekunden für alle drei Formulartypen, jeweils mit Honeypot, Pflichtfeldfehler, Challenge-503 und Challenge-Netzabbruch. Die korrigierte Wiederholung erhielt jeweils genau eine neue Challenge und führte genau eine native Einsendung aus. Ergänzend bestanden Custom-CSS-ID, identische gecachte Originalausgabe in unabhängigen Browserkontexten mit unterschiedlichen frischen Tokens, zwei unabhängig eingereichte Formulare, der lokale Rechencaptcha, ein erfolgreicher vollständiger POST und die sichere Ablehnung ohne JavaScript. In sämtlichen drei Browserabnahmen wurden keine JavaScriptfehler beobachtet. Andere Browser und physische Geräte sind damit nicht geprüft.

Private Testbeobachter zählten die originale Kontakt-Submit-Aktion und `wp_mail`-Aufrufe. Vom Guard abgewiesene Übermittlungen erzeugten keinen dieser Aufrufe; erfolgreiche synthetische Übermittlungen genau einen originalen Mailversuch. Der tatsächliche Versand blieb gesperrt. Alle externen WordPress-HTTP-Aufrufe und alle Browseranfragen ausserhalb der jeweiligen lokalen Origin waren blockiert. Weder Zustellung noch externe Captcha-Dienste oder zusätzliche Drittanbieteraktionen werden daraus als geprüft abgeleitet.

Die bereitgestellten ZIPs und entpackten Originale wurden über Dateilängen und CRCs verglichen: 1575 unveränderte Dateien für das D4-Theme, 1498 für den D4-Builder und 3443 für D5. Keine Originaldatei wurde angepasst. Die kommerziellen Pakete bleiben private Testeingaben und werden nicht im Repository oder der öffentlichen CI verteilt.

Die reproduzierbaren Programme sind `tests/native-divi4.php`, `tests/native-divi5.php`, `tests/browser-divi4.mjs` und `tests/browser-divi5.mjs`. Die eigenen versionierten Beobachter liegen unter `tests/fixtures/`; die jeweiligen `prepare-divi*.php observer`-Aufrufe installieren sie ausschliesslich im markierten lokalen Fixture. Der D5-Nachweis wurde nach dem Wechsel auf diesen versionierten Beobachter erneut nativ ausgeführt. Die private Logdatei wird über `RKTSKY_DIVI5_FIXTURE_LOG` konfiguriert und von beiden Runnern gelesen. Die lokalen JSON-Artefakte liegen im Arbeitsbereich und privaten Fixture-Verzeichnis; die D5-Ergebnisse sind unter `outputs/wp-antispam/` als `native-divi5-results.json`, `browser-divi5-results.json`, `browser-divi5-extended-results.json` und `divi5-original-integrity.json` abgelegt. Zusätzlich bestehen 61 ausdrücklich stubbasierte Divi-Adapterassertions; diese bleiben von den Originaltests getrennt. Ausführliche Quellen und Vertragsgrenzen: [Elementor-/Divi-Nachweis](../tests/provider-elementor-divi.md).

## GitHub-Abschluss 0.3.1

Der [vollständige Workflowlauf 42412221642](https://github.com/rktsky/rocketsky-antispam/actions/runs/42412221642) auf Commit `e5e3417d63be0503e703f2146158a68b4512f00f` bestand im ersten Versuch alle 14 Jobs. Der geprüfte Stand enthält die Divi-Korrekturen, die überarbeiteten Integrationszustände und die Backendgestaltung mit den vollständigen Sprachkatalogen. Logik, reine Testformatierung und Optik sind getrennt committet.

Die fünf nativen Basisjobs verwenden PHP 8.2.35, 8.3.36, 8.4.27 und 8.5.12 mit WordPress 7.1.4 sowie WordPress 6.6 mit PHP 8.2.35. Beide WooCommerce-Jobs bestehen je 33 Originalfälle, beide zusätzlichen Formularanbieter-Jobs je 30 und beide Multisite-Jobs je 94 Assertions. Der Browser-Bridge-Job besteht 12 Prüfungen. Alle elf Datenbankjobs verwenden nach den tatsächlichen Containerlogs MySQL 8.0.46. Die 61 Divi-Adapterverträge laufen in der nativen Matrix; die oben dokumentierten kommerziellen Originaltests bleiben getrennte lokale Nachweise. Der lizenzabhängige Gravity-Forms-Test ist in der öffentlichen CI ausdrücklich übersprungen.

Die Syntaxprüfung besteht für 75 eigene PHP-Dateien; WordPress Coding Standards melden keine Befunde im produktiven Quellcode. Plugin Check 2.2.0 mit Laufzeitinitialisierung meldet keine Fehler und vier bekannte sichtbare Warnungen: drei zum gewünschten Namen beziehungsweise Slug mit `wp`, eine zur lokalen Sprachdateiladung. Die Verzeichnisfreigabe wird daraus nicht abgeleitet.

Das separat erstellte Installationspaket `rocketsky-antispam-0.3.1.zip` enthält 60 Produktionsdateien und stimmt dateiweise mit diesem Quellstand überein. SHA-256: `b02ecaa44f6f78fcd23e147ac7994dccaf953de21b8544bee801ed9620813ff8`. Originalanbieter, Tests und Entwicklungsabhängigkeiten sind nicht Teil der Auslieferung. Die anschliessende Aktualisierung dieses Prüfnachweises ändert keinen produktiven Code.


## Verwaltungsstruktur 0.4.0

Die Verwaltung ist nach Übersicht, Integrationen, Filterregeln, Spam prüfen und
Einstellungen aufgeteilt. Die globale Datenschutzwahl erscheint nur in den
Einstellungen. Andere Ansichten verlinken den aktuellen Status. Die Prüfwarteschlange
enthält keine vorgelagerte Konfiguration mehr; nachträgliche Bewertungen und die
Entfernung einer Referenz sind getrennte Aktionen. Bestehende Quarantäne-Detail-URLs
bleiben gültig.

`tests/native-admin.php` prüft die tatsächliche Ausgabe des Controllers, die
Formgrenzen und Feldzuständigkeiten, Rechte, Nonces, Aktionsrückwege und das
Zusammenführen von Teilspeicherungen durch die native Settings API. Konfigurationsseiten
laden keine Aktivitäts-, Bewertungs- oder Quarantänedaten. Der lokale Lauf besteht 227 native Assertions. `tests/browser-admin.mjs` ergänzt
neun echte Firefox-Abläufe mit fünf authentifizierten Speichervorgängen über
`options.php`, sichtbaren Settings-Notices, Datenschutzsperren ohne JavaScript und
vier erwarteten Warnungen vor dem Verlassen ungespeicherter Änderungen. Das
Zurücknehmen einer Änderung und ein gewöhnliches Speichern erzeugen keine Warnung.
Die Originaloptionen wurden exakt wiederhergestellt. Die Gestaltung wurde in Firefox 153.0 auf macOS gegen WordPress 7.1.4 geprüft:
fünf Sprachen, alle fünf Ansichten bei 320, 390, 768 und 1440 CSS-Pixeln. Diese
100 Ausgangszustände zeigen keinen horizontalen Überlauf, keine eigenen Texte
unter 14 Pixeln und keine JavaScriptfehler. Geöffnete Bereiche, Tastaturfokus,
erzwungene Kontrastfarben und reduzierte Bewegung sind eingeschlossen. Weitere
60 Zustände mit bewerteten Ergebnissen, gefüllter Quarantäne und Datensatzdetails
wurden in einer getrennten privaten Kopie mit synthetischen Plugin-API-Daten
geprüft. Lange Inhalte und als Text dargestelltes Markup blieben bedienbar.
Die ursprünglichen Einstellungen und Profilwerte wurden wiederhergestellt.
Desktop-Browseremulation ersetzt keine physischen Geräte oder Screenreader.


### Abgeschlossener CI- und Distributionsnachweis

Der [Workflowlauf 42416956097](https://github.com/rktsky/rocketsky-antispam/actions/runs/42416956097)
auf Commit `acd0fa84d6f7eb87a457e2577800767bfbedb415` besteht im ersten Versuch
alle 14 Jobs. Die neuen 227 Verwaltungsprüfungen bestehen in allen fünf nativen
Basisjobs: PHP 8.2.35, 8.3.36, 8.4.27 und 8.5.12 mit WordPress 7.1.4 sowie
PHP 8.2.35 mit WordPress 6.6. Alle elf Datenbankjobs verwenden nach den tatsächlichen
Containerlogs MySQL 8.0.46. WooCommerce besteht in beiden Jobs je 33 Originalfälle,
die zusätzlichen Formularanbieter je 30 und Multisite je 94. Der separate
Browser-Bridge-Job besteht 12 Prüfungen. Die kommerziellen Originalanbieterfälle
bleiben die zuvor dokumentierten lokalen Nachweise; Gravity-Lizenzfälle werden
in der öffentlichen CI ausdrücklich übersprungen.

Die Syntaxprüfung umfasst 82 eigene PHP-Dateien. WordPress Coding Standards
melden keine Befunde im produktiven Quellcode. Plugin Check 2.2.0 mit
Laufzeitinitialisierung besteht auf der Distribution ohne Fehler und mit den vier
bekannten sichtbaren Hinweisen zum Namen/Slug und zur lokalen Sprachdateiladung.
Die 286 verwendeten Nachrichten sind vollständig in den mitgelieferten
Sprachkatalogen enthalten und mit GNU msgfmt sowie vollständigem MO-Readback geprüft.

Das Installationspaket `rocketsky-antispam-0.4.0.zip` enthält 65 Produktionsdateien,
stimmt dateiweise mit diesem Quellstand überein und enthält keine Tests oder
Originalanbieterpakete. SHA-256:
`8e109dbff0e867fa6275fd1a5cfcc9261572e1e4efc19c920b22e8d003b02a30`.
Die nachfolgende Aktualisierung dieses Prüfnachweises ändert keinen produktiven Code.

## Native Spamablage und kontextuelle Bedienung 0.5.0

Die Ablage ist je Integration zentral beschrieben und unter «Spam prüfen» direkt
verlinkt. Die gleichen Hinweise erscheinen auf passenden nativen
Verwaltungsseiten. Kommentar- und Formularbetreuer erhalten nur Links, für die sie
berechtigt sind. Ausgeschaltete Anbieter und fremde Ansichten zeigen keinen
Schutzhinweis. Formulare ohne geeignete native Ablage verweisen auf die eigene
Quarantäne oder ausdrücklich auf ausgeschaltete Aufbewahrung.

Neue native Regressionen:

- `native-spam-routing.php`: 28 echte klassische/REST-Kommentarfälle und 36
  Gravity-Forms-Fälle. Inhaltstreffer speichern native Spamdatensätze;
  fehlende, manipulierte, fremde oder verbrauchte Nachweise, Speicherfehler und
  Regex-Ressourcenlimits erzeugen keine nativen Einträge. Die Gravity-Fälle
  prüfen Benachrichtigungen und das tatsächliche Feed-Framework, Mehrseiten,
  Entwürfe, API-Validierung und Resume-E-Mails. Die native Aktion «Kein Spam»
  korrigiert die bewertete Vorhersage; anschliessende native Folgeaktionen
  bleiben unter der Kontrolle des Anbieters.
- `native-cf7-spam.php`: zwölf echte Ablage-/Moderationsabläufe mit Contact Form 7
  6.2.4.1 und Flamingo 2.6.4. Dazu gehören normale Nachrichten, Inhaltstreffer,
  fehlende und wiederverwendete Nachweise auch bei vorheriger nativer
  Spamentscheidung, explizites Speicherverbot, deaktivierte Flamingo-Spamablage,
  Quarantänefallback sowie Datenschutzexport/-löschung und Quellenänderung.
  Native Spamablage und Quarantäne werden nicht doppelt angelegt.
- `native-provider-spam.php`: 27 frische Engine-Fälle mit Formidable 7.0, Fluent
  Forms 6.2.17 und WS Form Lite 1.12.19. Sie prüfen native Spamablage,
  Keyword/BBCode/Regex, technische Vorabfehler, Replay, sichtbare Ablehnung,
  ausgeschaltete native Speicherung und Quarantäne. Fluent-Spam löst keine
  Zahlungs-, Benachrichtigungs- oder nachgelagerten Eintragsaktionen aus.
- `context-notices.php`: 41 native Menü-, Rollen- und Routingprüfungen ohne
  persistente Änderungen. Registrierte native Menürechte und tatsächliche
  Screenhooks bestimmen den Hinweis, einschliesslich der unterschiedlichen
  Gravity-Forms-Eltern für eingeschränkte Rollen.

Die Browserprüfung der Verwaltung umfasst 72 Zustände mit den tatsächlich
installierten Versionen WordPress 7.1.4, Gravity Forms 3.2.2, WPForms Lite 2.0.4
und Contact Form 7 6.2.4.1. Nach der Kürzung wiederholter Beschreibungen und dem
mobilen Umbruch wurden die betroffenen Integrations-/Prüfansichten gezielt in
allen fünf Sprachen bei 320 und 1440 CSS-Pixeln erneut geprüft, einschliesslich
zweier negativer Hinweisfälle. Kein horizontaler Überlauf, eigene Texte unter
14 Pixeln oder JavaScriptfehler wurden dabei gemessen. Native Hinweise verwenden
die tatsächlichen Einhängepunkte von Gravity Forms und WPForms.

Die Gravity-Browserabläufe prüfen iframe und modernes AJAX jeweils mit
Inhaltstreffern, normalem Versand, Save-and-Continue sowie fehlgeschlagener
Resume-Prüfung und frischem Wiederholungsnachweis. Ein dabei gefundener
iframe-Fehler durch fehlende native Bestätigungsanker wurde mit dem nativen
Nachrichten-Serializer behoben. Die gezielte Nachprüfung besteht drei betroffene
Abläufe ohne JavaScriptausnahme: einmaliger nativer Spam ohne Mail/Feed,
Entwurf ohne Mail/Feed und abgewiesener Resumeversuch mit anschliessend genau
einer erlaubten Resume-E-Mail. Das vollständige vorherige Funktionsprotokoll
enthält acht erfolgreiche Transportabläufe; sein damaliger Ankerfehler gilt
nicht als fehlerfreier Browserlauf. Optionen, eigene Tabellen und synthetische
Formulare/Seiten wurden nach den Prüfungen wiederhergestellt beziehungsweise
entfernt.

Die lokalen Läufe verwenden PHP 8.3.26 und die SQLite Database Integration 1.8.0.
Das ist kein MySQL-Nachweis; die öffentliche CI prüft die nativen Datenbankfälle
separat mit MySQL. Ein fokussierter Guard-Lauf mit aktivem Datenschutzmodus und
ohne Inhaltsregeln misst 1000 Tokenausgaben und 1000 Verifikationen jeweils ohne
SQL-Abfrage. Je 50 gültige und fehlende Nachweise benötigen unverändert zwei
beziehungsweise eine eigene Abfrage. Die gemessenen Mediane lagen lokal bei
617 beziehungsweise 389 Mikrosekunden für die Guard-Prüfung; WordPress-Bootstrap
und native Anbieterabläufe sind darin nicht enthalten. Eigene Testzähler und
Tokenclaims wurden exakt zurückgesetzt. Daraus wird kein allgemeiner
Geschwindigkeitswert einer Website abgeleitet.

Die WPForms-Pro-Prüfung verwendet Version 1.9.7.3. Der vollständige Lauf besteht
28 native Abläufe mit 327 Assertions. Nach der letzten Ergänzung zur
Hintergrund-Anonymisierung wurde die betroffene Rückkopplungsrunde erneut mit
83 Assertions erfolgreich geprüft. Keyword-, BBCode- und Regex-Treffer erzeugen
einen nativen Spamdatensatz mit sichtbarer Ablehnung. Benachrichtigung,
Zahlungsspeicherung, normale Folgeaktionen und die allgemeinen
Eintrag-gespeichert-Aktionen bleiben dabei aus. Der gezielte native
Spam-Metadatenaufruf erhält keine rohen Einsendungsdaten.

Geprüft sind native Moderation, Berechtigungsfehler, Inhaltsänderungen über den
Editor und die API, Statusänderungen, Eintrags-/Formularlöschung und
Datenschutzexport/-löschung. Eine fremde E-Mail nur in einem Textfeld wird nicht
als betroffene Person behandelt. 51 solche Suchkandidaten vor dem tatsächlichen
Absender prüfen die Fortsetzung der Datenschutzsuche auf einer weiteren Seite.
Die Anonymisierung über einen nativ erlaubten Hintergrundaufruf entfernt den
alten Bezug ebenfalls. Ausgeschaltete Integrationseinstellungen verhindern die
Bereinigung zuvor angelegter Referenzen nicht. Native Speicherverbote verhindern
auch eine eigene Quarantänekopie; ein Speicher-Policy-Veto führt vor dem
nativen Schreibaufruf zum Abbruch.

Die ergänzenden freien Anbieterprüfungen für Rückkopplung und Datenschutz
bestehen 239 native Assertions, einschliesslich einer eigenständigen
Core-Installation ohne aktivierte Formularanbieter. Sie decken die native
Formidable-Seitengrenze mit 201 beobachteten Einträgen ab, WS-Spam im Papierkorb,
automatische Bereinigung, den tatsächlichen WS-REST-Editor und dessen
Berechtigungsfehler sowie Änderungen der E-Mail-Feldzuordnung in Fluent Forms.
WS-Referenzen verwenden den stabilen nativen Eintragshash, damit native
Datenschutzexporte auch nach Statusänderungen eindeutig bleiben. Der bestehende
WS-Exporter wird ergänzt; es wird keine zweite unpaginierte Suche ausgeführt.

Separate Upload-AJAX-Routen vor einer endgültigen Formularübermittlung sind kein
Nachweisbestandteil des finalen Formularschutzes. Kommerzielle Zusatzmodule und
weitere als die aufgeführten Versionen benötigen weiterhin ihre eigene Abnahme.

### Abschliessender CI- und Paketnachweis 0.5.0

Der [Workflowlauf 42425665645](https://github.com/rktsky/rocketsky-antispam/actions/runs/42425665645)
auf Commit `536788c23e53dfce2bbf91073f01553b466fef7a` besteht alle 14 Jobs.
Die Matrix umfasst PHP 8.2 bis 8.5, aktuelles WordPress und WordPress 6.6 sowie
separate WooCommerce-, Formular-, Multisite-, Browser- und Standardsprüfungen.
Die nativen Datenbankjobs verwenden MySQL 8.0. Die ursprüngliche Testkopplung
über denselben künstlichen Fluent-Besucher ist behoben; der native Floodschutz
bleibt unverändert aktiv. Die öffentlichen Läufe enthalten keine kommerziellen
Anbieterpakete. Deren oben aufgeführte Prüfungen sind lokale Nachweise.

94 eigene PHP-Dateien bestehen die Syntaxprüfung. WordPress Coding Standards
melden im produktiven Code keine Fehler oder Warnungen. Alle 314 Nachrichten
sind vollständig in den mitgelieferten Sprachkatalogen vorhanden und durch GNU
msgfmt sowie vollständigen MO-Readback geprüft. Die GitHub-README ist Englisch.

Plugin Check 2.2.0 mit Laufzeitinitialisierung meldet in der getrennten
Verzeichnis-Prüfkopie ohne GitHub-Update-Header keine Fehler und die vier
bekannten Hinweise zu Name/Slug und lokaler Sprachdateiladung. Das tatsächliche
GitHub-Paket behält seine eigene Update-Identität zum Schutz vor fremden
Verzeichnisupdates. Sein vollständiger Report enthält deshalb zusätzlich den
für eine WordPress.org-Einreichung erwarteten Befund `plugin_updater_detected`.
Dieser Header gehört vor einer Verzeichnisveröffentlichung entfernt; die
Prüfungen ersetzen weder die Namensfestlegung noch den Verzeichnisreview.

`wp-antispam-0.5.0.zip` enthält 71 Produktionsdateien, stimmt dateiweise mit dem
geprüften Quellstand überein und enthält keine Tests, Entwicklungsabhängigkeiten
oder Formularanbieterpakete. SHA-256:
`5191e69c513f652a59d460327ce108d0e80874276545f67e99fda7ca00879977`.
Die echte Installation und Aktivierung des Archivs bestehen die 227 nativen
Verwaltungsprüfungen. Deaktivierung und Deinstallation über die WordPress-API
entfernen anschliessend alle sechs eigenen Tabellen, Einstellungen und den
Bereinigungstermin. Die Aktualisierung dieses Nachweises ändert keine
Produktionsdatei.

## Namenswechsel und Datenbewahrung 0.5.1

Name, Installationsordner, Haupteinstieg, Textdomain, Sprachdateinamen,
Composer-Paket und GitHub-Repository verwenden jetzt Rocketsky Antispam /
`rocketsky-antispam`. Der [Übergangsvertrag](renaming.md) beschreibt den Wechsel
ohne Deinstallation der bisherigen Kopie. Speicherkennungen, kryptografische
Zwecke und das bestehende Protokoll bleiben erhalten. Historische Nachweise
behalten ihre ursprünglichen Dateinamen.

Der [Workflowlauf 42463761084](https://github.com/rktsky/rocketsky-antispam/actions/runs/42463761084)
prüft Commit `d6155376a6664e9cba28569551ef85ebb39d417e` mit **18 erfolgreichen Jobs**.
Vier neue Jobs prüfen den tatsächlichen Wechsel aus dem eigenen alten
0.5.0-Commit `674f4c55713e5f14377ece3f49bfe72f4feefd82`: PHP 8.2 / WordPress 6.6
und PHP 8.5 / aktuelles WordPress, jeweils als Einzelinstallation und Multisite
mit MySQL 8.0. Die alte Version wird aus diesem Commit wiederhergestellt, nicht
aus umbenanntem aktuellem Code nachgebildet. Die neuen CI-Prüfungen bestehen
mit 55/72 Assertions auf WordPress 6.6 und 56/73 auf aktuellem WordPress.

`tests/native-rename.php` besteht lokal auf WordPress 7.1.4, PHP 8.3.26 und
SQLite Database Integration 3.1.3 mit 56 Assertions in der Einzelinstallation
und 73 in Multisite. Beide normalen Deaktivierungs-/Aktivierungspfade verwenden
frische PHP-Prozesse und bestehen ohne PHP-Diagnostik. Die zusätzlich getrennt
geprüften stillen Upgrader-Pfade bestehen ebenfalls. Nachgewiesen sind:

- Vollständiger Erhalt individueller Einstellungen, Schema und aller sechs
  eigenen Tabellen einschliesslich identischem Quarantäne-Ciphertext.
- Entschlüsselung alter Inhalte, Zuordnung bestehender HMAC-Bewertungen,
  fortbestehende Replay-Sperren und einmalige Verwendung unbenutzter alter
  Tokens. Alte Formularbezüge funktionieren am unveränderten REST-Endpunkt.
- Getrennte Daten und Schlüssel zweier Sites, korrekte Netzwerkaktivierung und
  weiterhin ungültige sitefremde Tokens.
- Sichtbare Ablehnung beider Aktivierungsrichtungen und beider versehentlichen
  Deinstallationsrichtungen vor Datenänderungen. Native Aktivierungsrechte
  gelten auch auf WordPress 6.6; der zusätzliche direkte Requirements-Filter
  wird nur dort erwartet, wo Core ihn ab 6.9 anbietet.
- Schutz bei einem auf einer anderen Site noch aktiven identischen Basename,
  erneuerte Assetpfade und unveränderte Cron-Hooks, Argumente und Intervalle
  ohne zusätzliche Termine. Der stille Übergang bewahrt darüber hinaus die
  ursprünglichen Fälligkeiten.

Die lokalen bestehenden Prüfungen bestehen erneut: 227 Verwaltungsassertions,
54 Kernprüfungen, 52 Feedback-, 59 Quarantäne-, 54 Policy- und
38 Registrierungsassertions, 22 native Pingback-/Trackbackfälle, 33 kontextuelle
Menü-/Rollenprüfungen sowie die 20 Inhalts- und 69/25 Adapterassertions.
96 eigene PHP-Dateien bestehen die Syntaxprüfung; die 52 produktiven PHP-Dateien
bestehen WordPress Coding Standards ohne Fehler oder Warnungen.

Alle fünf mitgelieferten Sprachkataloge enthalten 316 vollständige Nachrichten.
Quelltextsatz, Platzhalter, GNU msgfmt/msgcmp und jeder kompilierte MO-Eintrag
wurden geprüft. Die bisherigen Übersetzungen bleiben bis auf die Namensänderung
erhalten. Die echte WordPress-Ladung der neuen Schweizer Sprachdatei ist Teil
der nativen Übergangsprüfung.

Die Browserprüfung mit Firefox unter macOS umfasst 50 Ansichten: fünf Aufgaben,
fünf Sprachen und 390/1440 CSS-Pixel. Titel, Navigation, aufgeklappte Bereiche,
Schriftuntergrenzen und kanonische Assetantworten bestehen. Der zusätzliche
deutsche Titel-/Navigationslauf bei 320 Pixeln passt ebenfalls. Ein unspezifisches
Object-Ereignis beim ersten zusätzlichen Login-/Navigationslauf war im
instrumentierten Wiederholungslauf nicht reproduzierbar. Die 50 Hauptansichten
und der wiederholte schmale Lauf enthalten keine JavaScript-Fehler. Alle externen
Browseranfragen blieben blockiert; Testkonto, URLs und temporärer Server wurden
bereinigt. Lokale Belege: `outputs/rocketsky-antispam/rename-0.5.1/`.
Dies ist keine erneute reale Safari-, Windows- oder Mobilgeräteabnahme.

Plugin Check 2.2.0 meldet lokal und in CI für die getrennte
WordPress.org-Prüfkopie **keine Fehler und drei Warnungen** zu
`load_plugin_textdomain`. Diese Aufrufe registrieren die gebündelten
GitHub-Sprachen im normalen Start sowie bei Aktivierungs-/Konflikthinweisen;
die früheren Namens-/Slugwarnungen sind entfallen. Die GitHub-Distribution
behält ihre Update URI und zeigt im vollständigen lokalen Verzeichnisreport
zusätzlich den erwarteten `plugin_updater_detected`-Befund. Kein Befund wird
ausgeblendet. Eine WordPress.org-Einreichung oder Veröffentlichung wurde nicht
vorgenommen.

## Einreichungskandidat 0.5.2

Der [abschliessende Nachweis für 0.5.2](submission-0.5.2.md) bezieht sich auf den
geprüften Produktionscommit `c1107d63ff7767460fcbd198ee1efc6957aea37f` vom
8. November 2026. Alle 18 CI-Jobs bestehen. Plugin Check 2.2.0 meldet für das
exakte installierbare ZIP einschliesslich Laufzeitprüfung keine Fehler und
keine Warnungen. Die früheren Reports oben bleiben historische Nachweise.
Die Einreichungsdateien, Sprachprüfung, 361 nativen Paketprüfungen und sechs
Verzeichnisbilder sind im aktuellen Nachweis beschrieben.

## Zeitzonen und Updatepfad 0.5.3

Der [abschliessende Nachweis für 0.5.3](submission-0.5.3.md) dokumentiert den
Produktionscommit `59be913873c313bb847235acad6717ca4b887894`. Alle 18 Jobs des
finalen CI-Laufs bestehen. Das identische installierbare ZIP besteht Plugin
Check 2.2.0 einschliesslich Laufzeitprüfung ohne Fehler und Warnungen sowie
515 native Paketassertions in sechs frischen Fixtures. Darin enthalten sind
die tatsächlichen ZIP-Updates von 0.5.2 auf Einzelinstallation und Netzwerk.
80 neue native Zeitzonenassertions prüfen die lokalen Tagesgrenzen, Migration,
Fehlerzustände und Sommerzeit. Der reproduzierte Assetcachefehler, die geöffneten
Oberflächenzustände und die aktualisierten Directory-Bilder sind dort mit ihrem
konkreten Prüfumfang beschrieben. Die älteren Abschnitte bleiben historische
Nachweise; ihre damaligen UTC-Tageswerte werden nicht nachträglich umgedeutet.
