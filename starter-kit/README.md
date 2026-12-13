# Starter kit — impianto di Sanverano

Questo pacchetto simula il campo. **Non devi modificarlo** (se trovi un bug, segnalacelo: fa piacere).

Contenuto atteso — se manca un file, `docker compose` falla:

```
starter-kit/
  docker-compose.yml
  requirements.txt
  simulator.py
  mosquitto/mosquitto.conf
  assets/plant.csv
```

Non serve nessun `Dockerfile`: le dipendenze vengono installate all'avvio del container.

## Avvio

```bash
docker compose up -d
docker compose logs -f field   # attendi il pip install, poi deve comparire "simulator connected to mqtt://broker:1883"
```

Servizi esposti:

| Servizio | Indirizzo | Note |
|---|---|---|
| Broker MQTT | `mqtt://localhost:1883` | anonimo, nessuna autenticazione |
| Broker MQTT su WebSocket | `ws://localhost:9001` | se vuoi collegarti dal browser |
| API vendor B (NemaCtrl) | `http://localhost:8081/api/v1` | vedi credenziali sotto |

## Credenziali API vendor B

```
client_id     : sanverano-ops
client_secret : nc_5f8ba1d0c4
```

```bash
TOKEN=$(curl -s -X POST http://localhost:8081/api/v1/auth/token \
  -H 'Content-Type: application/json' \
  -d '{"client_id":"sanverano-ops","client_secret":"nc_5f8ba1d0c4"}' | jq -r .access_token)

curl -s "http://localhost:8081/api/v1/devices?page=1&per_page=50" \
  -H "Authorization: Bearer $TOKEN" | jq
```

Il token scade dopo **300 secondi**. Il rate limit è di **1 richiesta al secondo** per IP.

## Ascoltare il campo

```bash
# tutto il traffico
docker compose exec broker mosquitto_sub -t '#' -v

# solo un lotto
docker compose exec broker mosquitto_sub -t 'cp3000/+/data' -v
docker compose exec broker mosquitto_sub -t 'lumina/v2/sanverano/+/telemetry' -v
```

## Inviare un comando a mano

```bash
# Lotto A: comando individuale, risponde con un ack su .../ack
docker compose exec broker mosquitto_pub -t 'lumina/v2/sanverano/LUM-000001/cmd' \
  -m '{"id":"test-1","op":"dim","value":40,"ttl_s":30}'

# Lotto C: fire & forget, nessuna risposta
docker compose exec broker mosquitto_pub -t 'cp3000/0042/cmd' -m 'SET;DIM;0;70'
```

## Generare lo storico (necessario per la Parte 4)

Serve Python 3.11+ in locale. Nessuna dipendenza da installare: se il tuo Python non ha il database dei fusi orari (tipico su Windows) il simulatore usa un fallback interno per `Europe/Rome` e ti avvisa su stderr. I dati generati sono identici nei due casi.

Se preferisci il database reale: `pip install tzdata`.

```bash
python3 simulator.py backfill --days 30 --out assets/history.ndjson
```

Con `--resolution 60` (consigliato per la prova) sono ~370.000 record, ~97 MB. Alternative:

```bash
# compresso, ~40 MB
python3 simulator.py backfill --days 30 --out assets/history.ndjson.gz

# più leggero: campioni ogni 30 minuti sui lotti A e B
python3 simulator.py backfill --days 30 --resolution 30 --out assets/history.ndjson
```

**Non committare il file dello storico** nel tuo repository: aggiungilo a `.gitignore`.

### Formato dello storico

Un record NDJSON per riga, con il payload **grezzo** del vendor incapsulato:

```json
{"lot":"A","transport":"mqtt","topic":"lumina/v2/sanverano/LUM-000001/telemetry",
 "received_at":"2026-07-30T00:00:00Z","payload":{ ...json del vendor A... }}

{"lot":"C","transport":"mqtt","topic":"cp3000/0042/data",
 "received_at":"2026-07-30T00:00:00Z","payload":"CP3000;0042;2026...;AL:"}

{"lot":"B","transport":"rest","endpoint":"/api/v1/measurements",
 "received_at":"2026-07-30T00:00:00Z","payload":{ ...json del vendor B... }}
```

`received_at` è il momento in cui il messaggio è arrivato a noi, `payload` contiene il timestamp del **dispositivo**. Non sono sempre la stessa cosa, e non sempre coincidono con la realtà.

Note utili:
- **I record non sono ordinati per timestamp**: prima i lotti A e B, poi il C.
- Lo storico copre **dal 2 luglio al 1 agosto 2026** (fisso).
- Il Lotto C invia dati **24 ore su 24**, anche di giorno con l'impianto spento. I lotti A e B trasmettono solo a impianto acceso.
- I dati sono **deterministici**: rigenerandoli ottieni esattamente gli stessi valori.

## Anagrafica

`assets/plant.csv` — 2.430 punti luce, colonne descritte nell'Appendice B della traccia.
Rigenerabile con `python3 simulator.py plant`.

## Altri comandi

```bash
# tempo accelerato: 4 volte più veloce del reale
python3 simulator.py serve --speed 4 --mqtt-host localhost

# esecuzione locale senza Docker (serve pip install -r requirements.txt)
python3 simulator.py serve
```
