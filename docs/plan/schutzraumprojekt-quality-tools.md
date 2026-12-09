# Titel der Idee

**cpsit/quality-tools: TYPO3-v14-Faehigkeit, Stabilisierung, maschinenlesbare Reports und EditorConfig-Integration**

Eingereicht am `dd.mm.yyyy` von `Person(en)`

> Hinweis zum Entwurf: Alle Umlaute sind als ae/oe/ue/ss geschrieben (ASCII-Vorgabe des Repositories). Beim Uebertragen ins Wiki ggf. zurueckwandeln.

---

## Zielsetzung

`cpsit/quality-tools` buendelt vorkonfigurierte Qualitaetswerkzeuge (Rector, Fractor, PHPStan, PHP CS Fixer, TypoScript Lint, Composer Normalize) fuer TYPO3-Projekte hinter einer einheitlichen CLI (`vendor/bin/qt`). Das MVP ist abgeschlossen und wird in Projekten eingesetzt.

Das Schutzraumprojekt soll das Paket in vier Bereichen weiterentwickeln (GitLab-Meilensteine "Epic 1, 2, 3, 7", jeweils alle Tickets ohne Label `nice-to-have`):

1. **TYPO3 v14 unterstuetzen (Epic 1).** TYPO3 v14.3 LTS ist seit 21.04.2026 verfuegbar. Das Paket liefert derzeit nur Regelwerke fuer v13. Ziel sind versionierte Rector- und Fractor-Konfigurationen (v13/v14), eine veroeffentlichte Versions-Supportmatrix und eine Branch-Strategie fuer LTS/ELTS-Bugfixes analog zum TYPO3 Core (siehe ADR-0006).
2. **Plattform stabilisieren (Epic 2).** Bekannte Fehler beheben (DI-Konfiguration, Ueberschreiben der `typoscript-lint.yml`), offene Issues sichten und das Paket selbst mit seinen eigenen Werkzeugen pruefen (Composer-Linting im Bundle). Diese Arbeiten sind Voraussetzung fuer die Folge-Epics.
3. **Maschinenlesbare Reports erzeugen (Epic 3).** Statt Rohausgaben der einzelnen Tools sollen alle `lint:*`-Befehle strukturierte, versionierte JSON-Reports mit einheitlichen Finding-Objekten liefern. Damit werden Ergebnisse in CI-Pipelines und projektuebergreifend auswertbar, ohne die Ausgabe jedes Tools einzeln parsen zu muessen.
4. **EditorConfig integrieren (Epic 7).** Neue Befehle `qt lint:editorconfig` und `qt fix:editorconfig`, automatische Bereitstellung einer TYPO3-tauglichen `.editorconfig` bei `qt config:init` sowie Linting von XLF-Dateien.

Adressiertes Problem: Jedes TYPO3-Projekt pflegt heute Werkzeugkonfigurationen, Upgrade-Regeln und CI-Auswertungen mehr oder weniger individuell. Das kostet Zeit bei Einrichtung und Upgrades und macht die Codequalitaet zwischen Projekten nicht vergleichbar.

## Zielgruppe/Betroffene

- **Entwicklungsteams in TYPO3-Projekten:** einheitliche Befehle, weniger Konfigurationsaufwand, v14-Upgrade-Unterstuetzung, Formatierungspruefung inkl. XLF.
- **Tech Leads / Projektverantwortliche:** strukturierte Reports als Grundlage fuer Quality Gates und spaetere projektuebergreifende Auswertungen.
- **DevOps / CI-Verantwortliche:** stabiles, maschinenlesbares Ausgabeformat fuer Pipelines.
- **Kunden (indirekt):** geringeres Risiko und planbarere Aufwaende bei TYPO3-Upgrades; nachvollziehbare Codequalitaet.
- **TYPO3-Community (indirekt):** das Paket ist auf GitHub (`CPS-IT/quality-tools`) oeffentlich verfuegbar.

## Nutzen fuer die Organisation

**Weiterentwicklung und Effizienz**

- v14-Regelwerke werden einmal zentral gepflegt statt in jedem Upgrade-Projekt neu zusammengestellt. Deprecations werden vor dem Upgrade sichtbar.
- Eine definierte LTS/ELTS-Branch-Strategie ermoeglicht, v13-Projekte weiter zu bedienen, waehrend neue Projekte auf v14 gehen.
- Stabilisierung (Epic 2) senkt den Supportaufwand und ist Voraussetzung fuer die weiteren Ausbaustufen.
- EditorConfig- und XLF-Pruefung ersetzen manuelle oder projektspezifische Loesungen.

**Innovation / Grundlage fuer Folgeprojekte**

- Das JSON-Reportformat (Epic 3) ist die technische Grundlage fuer die bereits geplanten, aber nicht beantragten Ausbaustufen: menschenlesbare Reports (Epic 4), konfigurierbare CI-Quality-Gates (Epic 5) und ein projektuebergreifendes Qualitaets-Dashboard (Epic 9).
- Eine Abstimmung des Reportschemas mit dem `upgrade-analyser` ist vorgesehen (Story 3.2, derzeit als `nice-to-have` nicht im Umfang).

**Refinanzierung und Verkaufspotenzial**

- Upgrade-Projekte auf TYPO3 v14: schnellere Analyse und Aufwandsschaetzung durch standardisierte Rector-/Fractor-Laeufe; Einsatz als Bestandteil von Upgrade-Angeboten bzw. Code-Audits.
- Qualitaetsberichte aus den JSON-Reports koennen in Wartungsvertraegen als Leistungsnachweis dienen.
- Reduzierter interner Aufwand pro Projekt (Einrichtung, Pflege von Konfigurationen, CI-Anbindung).
- Sichtbarkeit in der TYPO3-Community durch das oeffentliche Paket.

> TODO Einreichende: Verkaufspotenziale ggf. mit Vertrieb/Projektleitung konkretisieren (z. B. Anzahl anstehender v14-Upgrades).

## Erfolgskriterien

**Quantitativ**

- Alle Tickets im Umfang (siehe Tabelle unten) sind abgeschlossen und in einem Release enthalten.
- Rector- und Fractor-Konfigurationen fuer TYPO3 v13 und v14 sind verfuegbar und in mindestens `TODO: n` internen Projekten erprobt.
- Alle `lint:*`-Befehle (PHPStan, Rector, PHP CS Fixer, Fractor, TypoScript Lint) koennen einen JSON-Report nach dokumentiertem Schema schreiben.
- `qt lint:editorconfig` / `qt fix:editorconfig` sind verfuegbar; XLF-Dateien werden geprueft.
- Testabdeckung bleibt mindestens auf dem aktuellen Niveau (96,91 %); alle Linting- und Static-Analysis-Pruefungen (`composer lint`, `composer sca`) laufen fehlerfrei.
- Anzahl offener Bug-Tickets in Epic 2: 0.

**Qualitativ**

- Supportmatrix und Branch-Strategie sind dokumentiert und fuer Entwickler nachvollziehbar.
- JSON-Schema ist dokumentiert und fuer externe Konsumenten (CI, spaetere Aggregation) nutzbar.
- Rueckmeldung aus mindestens einem v14-Upgrade-Projekt zur Nuetzlichkeit der Regelwerke.

## Erste Schaetzung

> **Hinweis:** Die Spalte "Alt" enthaelt die urspruenglichen Werte aus dem GitLab-Zeiterfassungsfeld (Stand der Planung Mai/Juni 2026). Die Spalte "Neu" enthaelt die aktuelle Neuschaetzung aller Tickets im Umfang; sie ist die Grundlage dieses Antrags.

### Epic 1: TYPO3 v14 Compatibility

| Ticket | Titel                                                     | Alt | Neu | Bemerkung                         |
|--------|-----------------------------------------------------------|----:|----:|-----------------------------------|
| GL#14  | Story 1.1: Versionierte Rector-Konfigurationen (v13/v14)  |  3h |  2h |                                   |
| GL#15  | Story 1.2: Versionierte Fractor-Konfigurationen (v13/v14) |  4h |  2h |                                   |
| GL#16  | Story 1.3: TYPO3-Versions-Supportmatrix veroeffentlichen  |  2h |  1h |                                   |
| GL#17  | Story 1.4: LTS/ELTS-Bugfix-Branch-Strategie               |  2h |  4h | ADR-0006 und Recherche liegen vor |

### Epic 2: Platform Stability and Defect Resolution

| Ticket | Titel                                             |    Alt |    Neu | Bemerkung                                                         |
|--------|---------------------------------------------------|-------:|-------:|-------------------------------------------------------------------|
| GL#18  | Story 2.1: Alle offenen GitLab-Issues sichten     |     2h |     2h | inkl. neuer Issues GL#41, #42, #43 ohne Epic                      |
| GL#19  | Story 2.3: DI-Konfigurationsinkonsistenz beheben  | 2h 30m | 2h 30m |                                                                   |
| GL#7   | Story 2.5: Ueberschreiben der typoscript-lint.yml |     4h | 1h 30m | Bugfix-Branch bereits gemerged; Ticket noch offen, Status pruefen |
| GL#3   | Composer-Linting im Bundle selbst                 |     2h |     2h |                                                                   |

Nicht im Umfang: GL#13 (Story 2.4, Security-Testsuite, `nice-to-have`), GL#9 (Story 2.2, bereits erledigt).

### Epic 3: Machine-Readable Report Generation

| Ticket | Titel                                                                 | Alt | Neu | Bemerkung |
|--------|-----------------------------------------------------------------------|----:|----:|-----------|
| GL#20  | Story 3.1: ToolRunResult um typisierte Findings erweitern             |  6h |  4h |           |
| GL#22  | Story 3.4: Dual-Output und Finding-DTOs fuer PHPStan                  |  2h |  2h |           |
| GL#23  | Story 3.5: Dual-Output und Finding-DTOs fuer Rector                   |  2h |  2h |           |
| GL#24  | Story 3.6: Dual-Output und Finding-DTOs fuer CS Fixer/Fractor/TS Lint |  4h |  2h |           |
| GL#25  | Story 3.7: ReportWriter und JSON-Reportausgabe                        |  4h |  4h |           |
| GL#26  | Story 3.8: Dokumentation des JSON-Reportschemas                       |  1h |  1h |           |

Nicht im Umfang (`nice-to-have`): GL#21 (Story 3.2, Abstimmung Contracts-Paket mit upgrade-analyser), GL#8 (Pass-through tool-spezifischer Parameter; laut Meilenstein auch Story 3.3 `--report-format`/`--report-file`).

### Epic 7: EditorConfig Integration

| Ticket | Titel                                                                 |     Alt | Neu | Bemerkung |
|--------|-----------------------------------------------------------------------|--------:|----:|-----------|
| GL#12  | EditorConfig-CLI-Integration (`lint:editorconfig`/`fix:editorconfig`) | 1d (8h) |  3h |           |
| GL#32  | Story 7.2: `.editorconfig` bei `qt config:init` bereitstellen         |      3h |  2h |           |
| GL#4   | XLF-Dateien linten                                                    |      4h |  2h |           |

### Zusammenfassung

| Epic      | Tickets | Alt (GitLab, Mai/Juni 2026) |     Neu |
|-----------|--------:|----------------------------:|--------:|
| Epic 1    |       4 |                         11h |      9h |
| Epic 2    |       4 |                       10,5h |      8h |
| Epic 3    |       6 |                         19h |     15h |
| Epic 7    |       3 |                         15h |      7h |
| **Summe** |  **17** |                   **55,5h** | **39h** |

Zusaetzlich einzuplanen (nicht in den Ticketschaetzungen enthalten):

- Review und Abnahme der Merge Requests: `TODO`
- Release, Changelog, Kommunikation (GitHub/GitLab-Sync): `TODO`
- Puffer fuer Risiken (siehe unten): `TODO`

**Personal:** `TODO` (z. B. 1 Entwickler/in, Review durch 1 weitere Person)

**Budget:** keine externen Kosten erwartet; ausschliesslich interne Arbeitszeit.

## Optional: Weitere Ueberlegungen der Einreichenden

**Abhaengigkeiten und Reihenfolge**

- Epic 1 hat keine Abhaengigkeiten und ist wegen der bereits erschienenen TYPO3 v14.3 LTS am dringendsten (Prioritaet 0 im Meilenstein).
- Epic 2 ist laut Planung Voraussetzung fuer Epic 3 und Epic 7.
- Empfohlene Reihenfolge: Epic 1 und Epic 2 parallel, danach Epic 3 und Epic 7.

**Risiken**

- **Umfang Epic 3 ohne Story 3.3:** Die CLI-Optionen `--report-format`/`--report-file` sind laut Meilensteinbeschreibung an GL#8 gekoppelt, das als `nice-to-have` markiert ist. Bei der Neuschaetzung klaeren, ob die Optionen in Story 3.7 (ReportWriter) enthalten sind oder GL#8 teilweise in den Umfang muss.
- **Schema-Stabilitaet:** Ohne Abstimmung mit dem upgrade-analyser (GL#21) kann eine spaetere Schema-Anpassung noetig werden. Ein versioniertes Schema begrenzt dieses Risiko.
- **Neue, nicht zugeordnete Issues:** GL#41 (Abbruch nach 60 s durch Symfony-Process-Timeout), GL#42 (Tools aus der qt-Installation statt aus `vendor/bin` des Projekts starten) und GL#43 (Abhaengigkeit `phpunit/php-code-coverage` entfernen) sind keinem Epic zugeordnet. Die Sichtung in Story 2.1 entscheidet, ob sie in den Umfang von Epic 2 gehoeren; insbesondere GL#41 betrifft die Stabilitaet direkt.
- **Externe Regelwerke:** Rector/Fractor-Regelsaetze fuer v14 werden extern gepflegt und koennen sich noch aendern.

**Ausblick (nicht beantragt)**

Epic 4 (HTML/Markdown-Reports), Epic 5 (CI-Quality-Gates), Epic 6 (erweiterte Konfigurationsvalidierung), Epic 8 (einheitliche `qt lint`/`qt fix`-Befehle) und Epic 9 (projektuebergreifendes Dashboard) bauen auf den hier beantragten Ergebnissen auf und koennten in einem Folgeprojekt beantragt werden.

**Referenzen**

- GitLab-Issues: https://gitlab.321.works/DevOps/testing/quality-tools/-/issues
- Meilensteine Epic 1, 2, 3, 7: https://gitlab.321.works/DevOps/testing/quality-tools/-/milestones
- Planungsuebersicht: `docs/plan/index.md`
- ADR-0006 (TYPO3-orientierte Versionierung/Branching): `docs/architecture/0006-typo3-aligned-trunk-based-versioning.md`
