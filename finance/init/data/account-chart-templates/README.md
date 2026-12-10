# Account chart template catalog

Each JSON file in this directory is a packaged account chart template available for explicit installation.
Files in this nested directory are not imported during package initialization.

The filename must match the stable, case-sensitive `code` followed by `.json`, for example
`FR-PCG.json` for `FR-PCG`.

Available templates:

| File | Country | Profile | Version |
| --- | --- | --- | --- |
| `BE-PCMN_MAR.json` | Belgium | Standard | 1.0.0 |
| `BE-PCMN_MAR_nonprofit.json` | Belgium | Nonprofit | 2019 |
| `FR-PCG.json` | France | Standard | 2026 |
| `FR-PCG_nonprofit.json` | France | Nonprofit | 2025 |
| `generic.json` | Generic | Generic | 1.0.0 |

The Belgian PCMN/MAR definitions and the French PCG definition are based on the structured
official-plan datasets published by `comptasse/PC`. The French nonprofit definition is based on
the maintained Paheko 2025 nonprofit chart.

Required root fields:

- `schema_version`: catalog format version, currently `1`;
- `code`: stable case-sensitive identifier matching the filename;
- `country`: ISO 3166-1 alpha-2 code, or `null` for a generic template;
- `profile`: `standard`, `nonprofit`, or `generic`;
- `name`: display name stored on installation;
- `version`: semantic version of the packaged content;
- `accounts`: non-empty ordered or unordered list of account definitions.

Optional root fields:

- `legacy_names`: exact names that may be adopted during the first explicit installation;

Each account requires `code`, a non-empty translated `description`, and `account_type`. English is
the implicit ORM language: `description.en` is used as the base value when available, otherwise the
first description available in an installed language is used. Only description languages installed
through `core\Lang` are imported; other translations are ignored. At least one description must
remain after filtering. An account may also define `parent_code`, `operation_assignment`,
`is_visible`, and `control_account`. When `parent_code` is omitted, the nearest existing code
prefix is used. Control-account flags are derived from the resulting hierarchy unless
`control_account` is explicitly set to `true` or `false`.

Install a definition explicitly from the project root:

```powershell
php run.php --do=finance_accounting_accountscharttemplate_install --code=FR-PCG.json
```
