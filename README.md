# BioTech Monitor

Sistema dimostrativo di gestione delle apparecchiature biomedicali per un ospedale fittizio. Il progetto usa dati sintetici e non si collega ad apparecchiature cliniche reali.

## Requisiti

- PHP 8 o successivo con PDO MySQL
- MySQL o MariaDB
- XAMPP oppure un ambiente equivalente

## Avvio locale

1. Copia il repository in `C:\xampp\htdocs\BioTechMonitor`.
2. In phpMyAdmin importa, nell'ordine, `database/schema.sql` e `database/seed.sql`.
3. Configura la connessione locale in `app/config/database.php`. Questo file contiene credenziali e resta escluso da Git.
4. Avvia Apache e MySQL da XAMPP.
5. Apri `http://localhost/BioTechMonitor/`.

## Funzioni disponibili

- Dashboard con KPI calcolati dal database, tabella apparecchiature, ricerca, filtri e manutenzioni recenti.
- Gestione apparecchiature da `http://localhost/BioTechMonitor/equipment.php`: inserimento, modifica, ricerca e filtri per stato, con reparto e produttore.
- Eliminazione protetta da conferma; il database impedisce la rimozione di apparecchiature referenziate da manutenzioni, segnalazioni o log.
- Registro manutenzioni da `http://localhost/BioTechMonitor/maintenance.php`: inserimento e aggiornamento di tipo, descrizione, date, tecnico e stato.
- Gestione segnalazioni da `http://localhost/BioTechMonitor/faults.php`: inserimento e aggiornamento di apparecchiatura, titolo, descrizione, priorità, stato e data di risoluzione.
- Monitoring demo da `http://localhost/BioTechMonitor/monitoring.php`: genera campioni casuali per le apparecchiature e mostra gli ultimi log.
- Analytics da `http://localhost/BioTechMonitor/reports.php`: riepiloga apparecchiature, manutenzioni, segnalazioni e log e permette di scaricare il report CSV.

Manutenzioni e segnalazioni sono conservate come storico e non vengono eliminate dalle rispettive pagine. Le pagine usano PDO e query preparate per le operazioni di scrittura. I valori dinamici mostrati nell'HTML vengono codificati con `htmlspecialchars()`. I token CSRF proteggono i moduli POST.

## Simulatore Python

L'endpoint `app/api/monitoring.php` permette al simulatore di leggere le apparecchiature e inviare log sintetici. Richiede `BTM_SIMULATOR_TOKEN` nell'ambiente del processo Apache/PHP; lo stesso token deve essere impostato nell'ambiente da cui viene avviato Python. Configura la variabile prima di avviare Apache, oppure nella configurazione locale di Apache, e riavvia Apache. Non salvare il token nel repository.

Imposta inoltre `BTM_MONITORING_API_URL` se l'endpoint non è raggiungibile all'indirizzo predefinito e, facoltativamente, `BTM_SIMULATOR_INTERVAL` (secondi, minimo 1). Avvia con:

```powershell
$env:BTM_SIMULATOR_TOKEN = 'il-token-locale'
$env:BTM_SIMULATOR_INTERVAL = '30'
python simulator\simulator.py
```

Il simulatore usa solo la libreria standard Python. Genera valori casuali in unità dimostrative e assegna casualmente `Normal`, `Warning` o `Anomaly`; non applica soglie cliniche né rappresenta il comportamento di un dispositivo reale.

Il report CSV contiene conteggi aggregati e non include credenziali:
`http://localhost/BioTechMonitor/reports.php?export=csv`.

## Test

Installa Node.js, PHP 8, XAMPP con MySQL attivo e Chromium per Playwright. Dalla root del repository:

```powershell
npm ci
npx playwright install chromium
npm test
npm run test:python
npm run build
```

I test browser usano il database locale già configurato in `app/config/database.php`. Le prove su manutenzioni e guasti aggiornano temporaneamente il primo record e lo ripristinano; apparecchiature e log creati dai test hanno identificatori univoci e vengono rimossi al termine. Non eseguire contemporaneamente operazioni manuali sugli stessi record durante il test.

## Struttura dati

Lo schema SQL definisce reparti, produttori, apparecchiature, manutenzioni, segnalazioni guasti e log di monitoraggio. `seed.sql` contiene esclusivamente dati di esempio.

## Stato e limiti

Le pagine e l'API sono pensate per un ambiente demo locale. Non sono presenti autenticazione utenti, autorizzazioni per ruoli, protezioni anti-abuso o supervisione clinica; non esporre l'applicazione su Internet. I campioni generati sono casuali e privi di significato clinico.
