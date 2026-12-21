# Registro delle modifiche

[English version](CHANGELOG.en.md)

Tutte le modifiche rilevanti al progetto Fatturino sono documentate in questo file.

Il formato si ispira a [Keep a Changelog](https://keepachangelog.com/it-IT/1.1.0/) e il progetto aderisce al [Versionamento Semantico](https://semver.org/lang/it/).

---

## [Unreleased]

### Aggiunto

- Locale tedesca (`de`) per operatori germanofoni (Alto Adige): cataloghi `lang/de/*`, selettore IT/EN/DE nel menu azienda, bandiera DE.
- Selettore lingua (Italiano / English / Deutsch) nel menu azienda in navbar; la preferenza è salvata sul profilo utente.
- Chiavi API Sanctum (Bearer) con prefisso `fatt_`, nome, scadenza e perimetro (abilities), gestibili da Impostazioni → Chiavi API.
- Controllo abilities sugli endpoint `/api/v1`; la sessione first-party resta senza checklist.
- Endpoint REST a parità MCP: cerca/crea contatti (`contacts:read` / `contacts:write`) e lista/dettaglio/crea-bozza autofatture (`self-invoices:read` / `self-invoices:write`), oltre a `ateco:read` e `sales-invoices:write`.
- Al consenso OAuth MCP si scelgono le abilities di dominio (come le chiavi API); i tool sono filtrati di conseguenza.
- Rate limit su `/api/v1` (120 req/min per token/utente; 30/min per IP non autenticato).

### Modificato

- Inventario i18n EN chiuso (flash/controller, Alpine, Livewire documenti/contatti/setup/settings, enum fiscali, notifiche in-app, componenti documento): stringhe utente via `__()` con cataloghi IT+EN+DE.
- Dashboard (pagina Oggi + componenti, incluso modal solleciti Alpine) usa `__()` / cataloghi IT+EN+DE.
- Fondazione i18n: italiano come lingua fonte (`APP_LOCALE=it` in `.env.example`); EN e DE allineati alle chiavi IT; stato in `docs/agent-memory/i18n-foundation.md`.
- I token MCP con solo `mcp:use` non espongono più tool: serve ri-autorizzare scegliendo almeno un permesso.

### Sicurezza

- Aggiornato `phpseclib/phpseclib` (4.0.4 → 4.0.5) per chiudere advisory recenti (SFTP, AES-GCM, ReDoS e altro).

## [0.2.1] - 2026-12-16

### Risolto

- La ricerca dei codici ATECO in Impostazioni azienda non restituisce più 401: usa la sessione web autenticata invece di Sanctum SPA.

## [0.2.0] - 2026-12-16

### Aggiunto

- Registro corrispettivi locale sotto Fisco (registro piatto): una riga per vendita con progressivo Fatturino automatico, n. transazione SaaS, note; form a tutta larghezza; CSV dettaglio per il commercialista (data, progressivo, descrizione, imponibile, aliquota, IVA, totale, transazione, note). RF01 con split IVA automatico, RF19 solo importo. Non invia nulla all’Agenzia delle Entrate.

### Modificato

- Aggiornamento a Laravel 13 (PHP 8.3+): middleware anti-forgery, serializzazione sessione JSON e cache senza unserializzazione di classi arbitrarie. Al deploy le sessioni esistenti richiedono un nuovo login.

## [0.1.2] - 2026-12-04

### Modificato

- In Cloud, con email/OpenAPI/backup gestiti dalla piattaforma, le impostazioni non mostrano più messaggi su variabili d'ambiente o infrastruttura; restano mittente/template, stato SDI e download degli archivi.
- In Cloud, le visite browser a un host sconosciuto reindirizzano a `fatturino.it` invece di generare un errore di tenancy.

## [0.1.1] - 2026-12-04

### Aggiunto

- In backup gestito dalla piattaforma: download separato dei documenti e loghi attuali, oltre allo scarico del backup database.
- Sezione Contributors nel README, con il primo contributo riconosciuto.
- Nel fondo fisso della sidebar: branding Codebits (link al sito) e versione corrente dell’app.

### Modificato

- La versione runtime (`config('app.version')`) viene letta dal file `VERSION`, non più da `APP_VERSION`.

## [0.1.0] - 2026-12-04

### Modificato

- Versione di allineamento del versioning SemVer e dei pin Docker/GHCR rispetto allo stato già rilasciato.

## [0.0.1] - 2026-12-04

Prima baseline pubblica del prodotto. Prima di questa versione non esisteva un versioning reale: tutto lo stato attuale è considerato già rilasciato qui.

### Aggiunto

- Applicazione di fatturazione elettronica italiana: fatture di vendita, autofatture, note di credito, proforma, fatture di acquisto e sezionali configurabili.
- Generazione, validazione locale e download degli XML Fattura Elettronica, con PDF di cortesia per i documenti supportati.
- Invio e ricezione SDI tramite provider OpenAPI integrato.
- Pagamenti su documenti attivi e passivi, con solleciti di pagamento avviati manualmente e validati dal server.
- Anagrafiche clienti/fornitori, dati aziendali, aliquote, impostazioni di fatturazione e template email.
- Catalogo ATECO 2025 con coefficienti di redditività per il regime forfettario.
- Import contatti Fattura24 da CSV e import XML di fatture di vendita, acquisto e autofatture.
- Storno delle autofatture TD17, TD18 e TD19 già inviate tramite bozza collegata a importi negativi, senza invio automatico allo SDI.
- Server MCP con autenticazione OAuth (Laravel Passport) per integrazioni AI.
- Dashboard operativa con andamento dell'anno fiscale e indicatori.
- Backup pianificati su S3 e storage compatibili, con elenco e download degli archivi gestiti.
- Avvio guidato per istanze self-hosted.
- Modalità Cloud opt-in sullo stesso codice AGPL (tenancy, entitlement, avvisi di sistema), senza obbligo di control plane in self-host.
- Linee guida open source per contribuzioni, condotta, sicurezza, issue e pull request.

### Modificato

- Gli storni di autofatture TD17, TD18 e TD19 collegano separatamente numero/data e IdSdI della comunicazione errata; l'IdSdI ufficiale viene salvato dalle notifiche SDI e recuperato dai log storici quando disponibile.
- Installazione frontend standardizzata su Bun; rimosso il lockfile npm.

### Sicurezza

- Limitati i test di connessione SMTP e S3 mediante le capability di ambiente esistenti.
- Evitata la restituzione al browser di dettagli delle eccezioni dei provider durante errori email, solleciti, SMTP e S3.
- Aggiunti audit delle dipendenze lockate all'integrazione continua.
