# al-falaq/cli

[![CI](https://github.com/Al-Falaq/cli/actions/workflows/ci.yml/badge.svg)](https://github.com/Al-Falaq/cli/actions/workflows/ci.yml)
[![Latest Version](https://img.shields.io/packagist/v/al-falaq/cli.svg)](https://packagist.org/packages/al-falaq/cli)
[![Total Downloads](https://img.shields.io/packagist/dt/al-falaq/cli.svg)](https://packagist.org/packages/al-falaq/cli)
[![PHP Version](https://img.shields.io/packagist/php-v/al-falaq/cli.svg)](https://www.php.net/)
[![License](https://img.shields.io/github/license/Al-Falaq/cli.svg)](LICENSE)

Deterministic command-line interface for
[al-falaq/al-falaq](https://github.com/Al-Falaq/al-falaq), with a complete
reproducibility bundle.

Every run is driven by a saved JSON **bundle** containing all inputs that can
affect a result. Replaying the same bundle is byte-identical, which makes it
the record a bug report should carry. Machine-readable JSON comes first;
human text is secondary.

## Installation

```sh
composer require al-falaq/cli
```

Requires PHP 8.2+ and `al-falaq/al-falaq` on the `^0.7.0` line. The CLI uses
the convenience facade and `prayerTimesWithMetadata()`, which ship in core
`0.7.0` (not `0.6.0`). While that tag is being prepared, the manifest also
accepts core `dev-main` so the package can be developed and tested against the
merged facade; end users on the tagged release resolve `^0.7.0` normally.

`al-falaq/locale` (human-readable labels) and `al-falaq/hijri-data-saudi`
(explicit official Saudi dataset id in a bundle) are optional, suggested
first-party packages. Neither is edited by this package.

## Usage

```sh
php bin/alfalaq calculate tests/fixtures/bundle.json
php bin/alfalaq timetable tests/fixtures/bundle.json
php bin/alfalaq explain tests/fixtures/bundle.json
```

Use `-` instead of a path to read the bundle from standard input. The process
exits with the documented code below; machine output goes to stdout and the
optional human summary to stderr.

### Commands

- `calculate` — one day's P1.6 outcome envelope (`result` + full `metadata`).
- `timetable` — a JSON list of `alfalaq.prayer.outcome` envelopes, one per day
  of the bundle's month.
- `explain` — the same machine envelope as `calculate`, plus a secondary human
  line read from the metadata; it never recomputes a status.

## Bundle

```json
{
    "coordinates": [3.139, 101.6869],
    "date": "2026-12-14",
    "profile_id": "prayer.profile.legacy.jakim",
    "dataset_ids": ["hijri.dataset.umm_al_qura.none.v1"],
    "library_version": "0.7.0",
    "schema_ids": ["alfalaq.prayer.outcome"],
    "zone": "Asia/Kuala_Lumpur"
}
```

`coordinates`, `date`, `profile_id`, `dataset_ids`, `library_version` and
`schema_ids` are required; `zone` and `rollover` are optional. The zone and
rollover are display-only civil facts — the CLI never infers a zone from
coordinates or PHP's default timezone, and nothing is filled from a clock
inside the domain. Profile and dataset ids are resolved through the shipped
registries: an unknown id throws the registry's exception rather than being
silently replaced by a default. `Cli::with()` accepts registries that carry
external profiles or datasets (for example the official Saudi dataset).

## Exit codes and errors

| Code | Meaning |
|---:|---|
| `0` | Success. |
| `2` | Validation/input failure (malformed bundle, unknown command/profile/dataset). |
| `3` | Calculation failure (an `AlFalaqException` from the calculation itself). |
| `4` | Bundle JSON or bundle read failure. |

Errors are emitted on stdout as `{"error":"..."}` before any human text.

## Ownership

`al-falaq/cli` is maintained by the **Al-Falaq maintainers** (MIT, same license
as the package). It is an optional first-party package in **external scope**:
its `AlFalaq\Cli\*` namespace stays `reserved`/`external` in the core API
inventory, it has no core SemVer impact, and it owns its own release tag and
CI. Core PR 10 documents the external identity later; the core repository is
not modified by this package.

## Development

```sh
composer install
composer ci
```

`composer ci` runs strict manifest validation, PHP lint, PER style check,
PHPStan max + strict rules and the PHPUnit suite. `composer.lock` is not
committed (this is a library). CI runs the suite on PHP 8.2, 8.3 and 8.4.
