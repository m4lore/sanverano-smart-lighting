# Sanverano: telecontrollo dell'illuminazione pubblica

Dashboard per il telecontrollo dei lampioni di Sanverano (Laravel 13, Vue 3, MySQL). Legge via MQTT la telemetria del Lotto A (Lumina, un dispositivo per lampione) e del Lotto C (CP-3000, un dispositivo per quadro), la mostra in tempo reale e permette di mandare comandi. Confronta anche l'energia dei quadri del Lotto C con quella attesa, sui 30 giorni di storico.

Le scelte, i tagli e i risultati sono in `NOTES.md`.

## Cosa serve

- Docker con Compose 2.20 o più recente (il `docker-compose.yml` usa `include:`). Docker Desktop va bene. Non serve installare PHP, Node o Python.
- Lo starter kit non va avviato anche per conto suo: i container hanno gli stessi nomi e vanno in conflitto. Se è acceso, prima `cd starter-kit && docker compose down`.
- Queste porte libere:

| Porta | Servizio |
|---|---|
| 5173 | frontend (Vite) |
| 8000 | API Laravel |
| 3306 | MySQL |
| 1883, 9001 | broker MQTT (starter kit) |
| 8081 | API del Lotto B (starter kit, non usata) |

Se una porta è occupata (per esempio da un MySQL già acceso sulla 3306), `docker compose up` si ferma con un errore.

## Avvio

```bash
git clone https://github.com/m4lore/sanverano-smart-lighting.git sanverano
cd sanverano
docker compose up -d
```

Il primo avvio richiede qualche minuto e `docker compose up -d` resta fermo finché il backend non è pronto: si costruisce l'immagine PHP e si installano le dipendenze PHP, npm e Python. A ogni partenza il backend:

1. crea `backend/.env` da `.env.example` e genera la chiave, se manca;
2. lancia le migrazioni;
3. importa l'anagrafica da `starter-kit/assets/plant.csv`: 2.430 punti in 18 quadri. Quelli del Lotto B restano in anagrafica ma non si vedono. Se si rilancia aggiorna, non duplica;
4. crea l'utente `operatore@sanverano.test` (password `sanverano`), che risulta l'autore dei comandi.

Se il primo avvio supera i 5 minuti, `docker compose up -d` può fermarsi con «dependency failed to start»: basta rilanciarlo, quello che è già installato resta.

È tutto pronto quando:
- `docker compose ps` mostra 7 servizi accesi;
- `docker compose logs backend` dice «Server running on [http://0.0.0.0:8000]»;
- `docker compose logs worker` dice «In ascolto su …»;
- `docker compose logs field` dice «simulator connected».

Poi si apre **http://localhost:5173**. Non c'è login.

I dati arrivano subito per il Lotto A. Il Lotto C trasmette ogni 5 minuti: fino al suo primo messaggio i quadri 0042–0052 risultano offline.

L'impianto è acceso da circa il tramonto all'alba. Di giorno la potenza è 0, i punti risultano spenti e il grafico delle ultime 6 ore è piatto; la Home mostra comunque la notte precedente.

## Storico di 30 giorni (serve per il Report)

Il file dello storico non è nella repo: pesa circa 100 MB ed è nel `.gitignore` dello starter kit. Si genera con il simulatore, dentro il suo container, in meno di un minuto:

```bash
docker compose exec field python simulator.py backfill --days 30 --resolution 60 --out assets/history.ndjson
```

Il file finisce in `starter-kit/assets/history.ndjson` (370.385 righe). Va sempre passato `--resolution 60`: senza, il Lotto A ha quattro volte le righe.

L'import funziona solo su un database senza letture, e il worker scrive appena parte: per questo va fermato prima. L'import va lanciato nel container `backend`, l'unico che vede il file:

```bash
docker compose stop worker
docker compose exec backend php artisan migrate:fresh --seed
docker compose exec backend php artisan history:import
docker compose start worker
```

L'import dura circa 14 minuti. Scrive «Importazione dello storico in corso...» e poi niente fino alla fine, quando mostra una tabella: 279.994 letture nuove, 1.111 doppioni scartati, 89.280 righe del Lotto B saltate e 1 errore, cioè l'ultima riga del file, che è vuota.

Senza storico la dashboard in tempo reale funziona lo stesso, ma il Report 30 giorni non ha energia da confrontare e tutti i quadri risultano a −100%. Il periodo del report (dal 2 luglio al 1° agosto 2026, UTC) è in `config/sanverano.php`.

## Cosa gira

| Servizio | Cosa fa |
|---|---|
| `broker` | Mosquitto, dallo starter kit |
| `field` | il simulatore del campo, dallo starter kit |
| `mysql` | il database |
| `backend` | l'API Laravel (`php artisan serve`) |
| `worker` | `php artisan mqtt:listen`: riceve telemetria e ack, salva tutto |
| `scheduler` | `php artisan schedule:work`: ogni minuto segna offline chi non trasmette, ogni 5 secondi chiude i comandi scaduti |
| `frontend` | la SPA Vue con il server di sviluppo di Vite; `/api` passa al backend tramite proxy |

## Le pagine

Si cambia pagina dal menu in basso.

- **Home**: allarmi aperti divisi per quadro, potenza dell'impianto stanotte (misurata e attesa), ultimi comandi.
- **Quadri**: la vista in tempo reale della Parte 2. KPI in alto, elenco dei quadri con lo stato. Un clic su un quadro apre il pannello con gli allarmi, la mappa dei suoi punti, il comando e il grafico della potenza delle ultime 6 ore. Nel Lotto A il comando va a un lampione, scelto sulla mappa o con la ricerca; nel Lotto C va a tutto il quadro.
- **Report 30 giorni**: energia misurata e attesa di ogni quadro del Lotto C, chi è fuori tolleranza e il tipo di scarto (costante, a gradino, in deriva), notte per notte.
- **Utente** (il cerchio con l'iniziale, in fondo al menu): tema chiaro o scuro.

Ogni 5 secondi le pagine aggiornano i dati. Il report si carica una volta, perché lo storico non cambia.

## API

Gli `{id}` sono quelli numerici del database: l'id del quadro è `id` in `/api/cabinets`; l'id del dispositivo è `device_id` in `/api/points` per un lampione del Lotto A, e in `/api/cabinets` per un quadro del Lotto C.

| Metodo e percorso | Cosa restituisce |
|---|---|
| `GET /api/cabinets` | i quadri con punti, online, offline, potenza e allarmi aperti |
| `GET /api/cabinets/{id}/power` | la potenza del quadro nelle ultime 6 ore; con `?since=2026-12-17T01:00:00%2B00:00` solo i punti successivi |
| `GET /api/points` | i punti per la mappa |
| `GET /api/power` | la potenza dell'impianto stanotte, a blocchi di 10 minuti, con gli orari della notte |
| `GET /api/commands` | gli ultimi 5 comandi |
| `GET /api/devices/{id}` | lo stato di un dispositivo e il suo ultimo comando |
| `POST /api/devices/{id}/commands` | manda un comando: `{"action": "on"}`, `{"action": "off"}` o `{"action": "dim", "value": 70}` (dim solo per il Lotto A, valore da 0 a 100) |
| `GET /api/energy-report` | il report dei 30 giorni |

Per esempio, per regolare al 50% il primo lampione:

```bash
curl -s -X POST http://localhost:8000/api/devices/1/commands \
    -H 'Content-Type: application/json' -H 'Accept: application/json' \
    -d '{"action": "dim", "value": 50}'
```

## Cose da sapere quando si prova

- **I comandi non cambiano il campo**: il simulatore non li applica.
  - Nel Lotto A l'ack arriva in pochi secondi, a volte con un errore. Ogni tanto non arriva: dopo 30 secondi il comando è «scaduto».
  - Nel Lotto C non c'è ack: il comando si chiude con il messaggio successivo del quadro, fino a 5 minuti dopo. Siccome la potenza non cambia, un comando che chiede un cambiamento resta «non confermato»: di notte lo «spegni», di giorno l'«accendi».
- **Anomalie del simulatore in tempo reale**: il quadro 0044 ha la fase L3 spenta e l'allarme PF3, lo 0047 consuma molto più degli altri, cinque dispositivi del Lotto A sono guasti (`DRIVER_FAULT`, potenza negativa, che vale 0).
- Per la traccia il Lotto A trasmette solo a impianto acceso. Il simulatore lo fa trasmettere anche di giorno, con potenza 0: i punti risultano spenti, non offline.

## Comandi utili

```bash
docker compose exec broker mosquitto_sub -t '#' -v                          # i messaggi MQTT che passano
docker compose logs -f worker                                               # errori del worker e messaggi scartati
docker compose exec backend vendor/bin/phpstan analyse --memory-limit=1G    # analisi statica (Larastan)
docker compose exec frontend npx eslint .                                   # ESLint
docker compose down                                                         # ferma tutto, i dati restano
docker compose down -v                                                      # ferma tutto e cancella il database
```

## Struttura

```
backend/                     Laravel 13: API, worker, scheduler
  app/Services/Ingestion/    un adapter per fornitore, dietro l'interfaccia VendorAdapter
  app/Actions/               la logica: ingestion, comandi, anagrafica, report
  app/Console/Commands/      mqtt:listen e history:import
  config/sanverano.php       sito, profilo di dim, topic, timeout, periodo e tolleranza del report
  database/migrations/       lo schema, con la descrizione di ogni tabella in testa
frontend/                    Vue 3 + Vite, PrimeVue, Tailwind, Pinia, Leaflet, Chart.js
  src/views/                 le quattro pagine
  src/components/            i componenti, divisi per argomento
  src/stores/, src/api/      lo stato condiviso e le chiamate all'API
docker/                      Dockerfile e script di avvio del backend
starter-kit/                 simulatore e anagrafica forniti con la prova, non modificati
```
