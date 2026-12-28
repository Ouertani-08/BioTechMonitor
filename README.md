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

Le pagine usano PDO e query preparate per le operazioni di scrittura. I valori dinamici mostrati nell'HTML vengono codificati con `htmlspecialchars()`. Il token CSRF protegge i moduli POST.

## Struttura dati

Lo schema SQL definisce reparti, produttori, apparecchiature, manutenzioni, segnalazioni guasti e log di monitoraggio. `seed.sql` contiene esclusivamente dati di esempio.

## Sviluppi pianificati

- Gestione manutenzioni e guasti
- Monitoring simulato e simulatore Python
- Analytics e report
- Test automatizzati e documentazione estesa
