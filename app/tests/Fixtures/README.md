# Test fixtures (spike S0-5, plan A-8)

Anonymised sample files used by the parser and import tests. Counts below were measured with
PhpSpreadsheet 5.12 (`setReadDataOnly(true)`, read filter, chunked reading) on 2026-11-27.

| File | Reader | Real content |
|---|---|---|
| `datosAlumnos-motza.xlsm` | Xlsx (zip; no `vbaProject.bin`, no macros) | Sheet `ALUMNOS`, 53 columns (`A`…`BA`), header in row 1. **5 students** (rows 2–6), row 7 empty, `</Fin>` in column A of row 8. The sheet **declares 65 457 rows** (`listWorksheetInfo`), all empty after row 8. |
| `listado_informePracticasEspecSinObs-Motza.xls` | Xls (BIFF8) | Sheet `listadosCabecera`, 59 rows, columns `A`…`T`. Report year `Ikasturtea: 2026` in `T3`. **8 blocks** (`Espezialitatea: … - Loe`), **3 of them empty** (Fabrikazio Mekanikoko Diseinua, Instalazio Elektriko Eta Automatikoak, Web Aplikazioen Garapena). **5 students, 14 period rows** (2 + 3 + 3 + 3 + 3): 9 rows inherit the student from the row above. 4 rows have `Txan. = X`. |
| `IE_Ziklo_WAG.xlsx` | Xlsx | Sheet `Hoja 1`, 73 rows, columns `A`…`L` (B–L = competences, ignored). **9 modules, 63 IE** (7, 7, 9, 5, 7, 7, 9, 6, 6). Spelling variants: `MOD 1_…` and `MOD5_…`; `IE5.XML…` / `IE3.Programen…` without a space; double spaces inside texts. |

## Students in the two personal-data files

| `.xlsm` row | Name (`.xls` form) | `ESPECIALIDAD` (es) | `Espezialitatea` (eu) | Company | Periods in `.xls` |
|---|---|---|---|---|---|
| 2 | Sara sua, Asier | Programación De La Producción En Fabricac. Mecánic | Fabrikazio Mekanikoko Produkzioko Programazioa | ULMA PACKAGING, S.COOP. | 3 |
| 3 | Arena Iri, Ara | Mecatrónica Industrial | Mekatronika Industriala | ULMA PACKAGING, S.COOP. | 3 |
| 4 | Cas Mo, Ju | Automatización Y Robótica Industrial | Automatizazioa Eta Robotika Industriala | MAYLOR ESTUDIOS Y PROGRAMACION, S.L. | 3 |
| 5 | Zi, Moh (no `APELLIDO_2`, CFGM) | Mecanizado | Mekanizazioa | ELAY-LAN, S.L.U. | 3 |
| 6 | Du Ma, Air | Administración Y Finanzas | Administrazioa Eta Finantzak | SARETEKNIKA SERVICIOS GLOBALES DE POSVENTA, S.COOP | 2 |

All 5 calendar students match their `.xlsm` placement on name + company + cycle (company names are identical in both files).
Row 3 has no previous company placement (`*_FORMEMPRESA` = `0`). No row is a withdrawal.

## Known problem: invalid DNI control letters

The anonymised DNIs (`11111111Y`, `22222222Y`, `33333333N`, `44444444J`, `55555555Y`) **do not pass the
control-letter check**; the real letters would be H, J, P, A, K. With the strict check (always on in production) the 5 rows
are import errors. `config('dual.imports.strict_dni')` (`DUAL_IMPORT_STRICT_DNI=false`, ignored in production)
turns the letter check into a warning so that the fixture can be imported end to end in local and in tests.
`Tests\Support\SpreadsheetFactory::placementsFixture()` writes a copy with valid letters.

All CIFs in the fixture are valid.

## Memory and time (PHP 8.5, `memory_limit=128M`, whole Laravel app booted)

| Case | Peak memory | Time |
|---|---|---|
| `.xlsm` fixture (65 457 declared rows, read in chunks of 500 until the first empty chunk / `</Fin>`) | 58.5 MB | 0.26 s |
| `.xls` fixture | 32 MB | 0.02 s |
| IE fixture (column A only) | 32 MB | 0.02 s |
| Synthetic `.xlsx`, **5 000 rows × 53 columns** (the SEC-19 maximum, 0.5 MB) | 71.4 MB | 5.5 s |

Loading the 5 000-row file in one go (no chunking) **exceeds 128 MB**, so `SpreadsheetReader::rows()` loads
500-row chunks. The read filter keeps the 65 000 declared empty rows from costing anything. Limits: 5 MB per file,
5 000 data rows (`config('dual.imports')`).
