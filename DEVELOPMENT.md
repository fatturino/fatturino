# Guida allo sviluppo e al rilascio

[English version](DEVELOPMENT.en.md)

## Toolchain

Usa PHP 8.2 o superiore, Composer 2, Bun 1.3 o superiore e SQLite, PostgreSQL o MySQL. Bun è il package manager frontend supportato; [`bun.lock`](bun.lock) è autorevole. Non creare un lockfile npm.

## Installazione ed esecuzione

```sh
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
bun install --frozen-lockfile
bun run build
```

Per lo sviluppo locale, esegui `composer dev`: avvia contemporaneamente Laravel, un queue listener, Pail e Vite. Non usarlo in produzione. Completa la procedura guidata all'URL locale dell'applicazione.

## Controlli obbligatori

Scorciatoia locale (senza Docker; non include il job Postgres di concurrency della CI):

```sh
./scripts/quality-check.sh
```

Equivalente manuale:

```sh
vendor/bin/pint --test
composer lint-livewire-format
composer test
bun run build
composer audit --locked
bun audit
```

`composer format-livewire` e `vendor/bin/pint` applicano la formattazione. La CI esegue Pint, formattazione Livewire, test, installazione Bun congelata, build frontend e verifica dell'immagine Docker nelle pull request.

### Hook pre-push

Una volta per clone, abilita gli hook del repo:

```sh
git config core.hooksPath .githooks
```

Prima di ogni `git push`, se il range include path app/frontend (o `scripts/`, lockfile, config tool), l'hook esegue `./scripts/quality-check.sh` e blocca il push in caso di fallimento. Push solo docs/hook senza quei path vengono saltati di proposito. Escape hatch: `SKIP_QUALITY_CHECK=1 git push`.

## Configurazione

[`.env.example`](.env.example) è il riferimento completo delle variabili. Non committare mai un file ambiente popolato. In produzione sono importanti `APP_KEY`, `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, credenziali database, `SESSION_SECURE_COOKIE=true` dietro HTTPS, credenziali mail, credenziali OpenAPI SDI, credenziali S3 e password backup.

`*_MANAGED_BY_ENV=true` rende la configurazione corrispondente di mail, SDI o backup di proprietà dell'ambiente e ne impedisce la modifica da UI. I deployment cloud devono usare `DOCUMENTS_DISK=s3`; consulta gli [snapshot dei documenti](docs/decisions/2026-10-01-document-snapshot-storage.md).

## Architettura

Laravel 12 e Livewire 4 implementano l'applicazione. I controller validano l'input HTTP e delegano i flussi documentali a classi action e service. PostgreSQL, sessioni, cache e queue predefiniti supportano la topologia Docker AIO. XML fiscali e PDF di cortesia finali sono snapshot immutabili sul disco documenti configurato. I callback SDI sono autenticati bearer, rate limited, limitati nella dimensione del body, validati JSON e processati tramite record di inbound log.

Directory principali: `app/` codice applicativo, `resources/` asset Blade/Livewire, `routes/` entry point HTTP e console, `database/` schema/impostazioni/seeder, `tests/` test Pest, `docker/` bootstrap container e `docs/decisions/` ADR.

## Release

Usa Semantic Versioning ([Keep a Changelog](CHANGELOG.md)). Ruoli dei riferimenti Git:

| Riferimento | Ruolo |
| ----------- | ----- |
| `main` | Sviluppo continuo (dev). Non è il target di deploy produzione. |
| `release/0.x` | Linea stabile 0.y.z. Branch di deploy produzione (anche tenant Cloud). |
| tag `vX.Y.Z` | Identità esatta della release; avvia il workflow GitHub Release e le note. |

Alcuni percorsi di deploy seguono un branch, non un tag: un unico branch di linea evita di riconfigurare tutti i siti a ogni minor. Quando partirà la linea 1.y.z, si crea `release/1.x` e si aggiorna il branch di deploy produzione una sola volta.

### Come rilasciare

I rilasci si tagliano **in locale** sulla linea di release. Le PR restano per gli avanzamenti verso `main`, non per il taglio versione.

1. Sviluppa su `main` (o feature branch → `main` via PR). Tieni aggiornato `[Unreleased]` in entrambi i changelog.
2. Quando sei pronto: porta su `release/0.x` ciò che deve uscire (merge/ff da `main`) e fai checkout di `release/0.x`.
3. Avvia la skill `.cursor/skills/bump-release` (oppure i passi equivalenti a mano). La skill:
   - esegue `php scripts/bump-version.php <X.Y.Z|patch|minor|major>` (`VERSION`, changelog IT/EN, `APP_VERSION` in `.env.example` / Docker Compose / Dockerfile default, `README.md`; non tocca un `.env` tracciato);
   - committa il bump, crea il tag `vX.Y.Z`, pusha branch di release e tag (GitHub Release + immagine GHCR SemVer / `latest-stable`);
   - fa cherry-pick del solo commit di bump su `main`, pusha `main` e lascia il checkout su `main`.
4. I deploy produzione puntati a `release/0.x` prendono l'HEAD di quel branch (stesso commit del tag).

Hotfix in produzione: branch da `release/0.x` → merge su `release/0.x` (patch) e backport su `main`.

Prima del tag, esegui i controlli obbligatori, verifica `composer audit --locked` e `bun audit`, prova il deployment dell'immagine con una configurazione non produttiva e conferma le procedure di backup/restore. Decisione: [ADR 2026-12-04](docs/decisions/2026-12-04-release-line-branch.md). Per la prima release pubblica che sostituisce la storia Git ereditata, segui il [runbook di sostituzione della history](docs/release-history-replacement.md): è manuale, distruttivo e non viene eseguito dalla CI.

## Risoluzione problemi

- Esegui `php artisan config:clear` dopo aver modificato `.env` in locale.
- Esegui `php artisan view:clear` se view Livewire compilate stale fanno riferimento a un precedente percorso locale.
- Usa `php artisan migrate:status` prima di diagnosticare errori dipendenti dallo schema.
- Usa `docker compose config` per validare l'interpolazione Compose senza avviare servizi.
- Non eseguire `migrate:fresh`, comandi di restore o di reset database in produzione senza backup testato e piano di manutenzione esplicito.
