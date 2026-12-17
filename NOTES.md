## 1. Cosa ho fatto e cosa ho tagliato

Un mini gestionale con 4 tab diversi: Home, Quadri, Report, Profilo. Ho gestito come richiesto dalla traccia il lotto A e C, mentre il lotto B ho dovuto saltarlo per mancanza di tempo. Avevo progettato il login e l'autenticazione (al momento le API sono aperte, comandi compresi) e i test ma ho dovuto tagliare (avrei potuto farli generare all'AI ma ho preferito utilizzarla il meno possibile per questo progetto).

## 2. Fornitori

Ogni fornitore ha un adapter (`VendorAdapter`) che fa il parse del messaggio in un oggetto uguale per tutti, quindi con: orari in UTC, potenza in W, energia in Wh e allarmi nell'enum `AlarmCode`. Lo stesso adapter lo uso nel worker e nell'import dello storico. Per un nuovo fornitore basta una classe nuova che implementa l'interfaccia (più `AcknowledgesCommands` se il fornitore manda gli ack), il caso in `Vendor` e in `Lot` e una riga di configurazione in `config/sanverano.php`, senza toccare il worker.

## 3. Doppioni e stato senza ack

Ho organizzato la tabella delle letture per avere indice unico su dispositivo + ora del dispositivo e le salvo con un insert or ignore, dunque se c'era già mi fermo. Dal contatore salvo la differenza con la lettura precedente, ora per ora sommata; se è negativa il contatore è stato azzerato e la conto come 0.

Il comando lo salvo con il suo id prima di mandarlo, e nella pagina si vede subito lo stato chiesto con «in attesa». Sul lotto A è confermato solo con ack `ok` e codice 0 e dopo 30 secondi senza risposta va in scaduto. Mentre sul lotto C guardo la potenza nel messaggio successivo del quadro: se torna con quello che ho chiesto è confermato, sennò non confermato.

L'offline è gestito con un tempo di 5 minuti per il lotto A e 15 per il lotto C.

## 4. Il browser

Ho preso la decisione di non ricevere i messaggi MQTT direttamente nel browser e ho optato per un polling ogni 5 secondi che chiede alle API una riga per quadro e i KPI li calcola da lì, in modo tale da gestire sempre pochi dati anche quando i messaggi aumentano. Un websocket o un SSE mi sembravano esagerati dato che la telemetria viene inviata ogni 1/5 minuti.

## 5. Parte 3

Non conoscendo gli impianti ho scelto una regola semplice, molto probabilmente sbagliata. Per ogni notte calcolo quanta energia il quadro avrebbe dovuto consumare ovvero sommo la potenza dei suoi lampioni (la colonna `rated_power_w` di `plant.csv`) e la moltiplico per le ore in cui stanno accesi, contando quelle dalle 23 alle 5 al 70% come dice il profilo standard della traccia. Poi guardo quanta ne ha consumata davvero, cioè di quanto è salito il contatore del quadro da mezzogiorno a mezzogiorno del giorno dopo. Se sul mese lo scarto supera il 15% il quadro è fuori. Il 15% l'ho preso dai quadri che seguono il profilo (0042, 0045, 0046), che stanno già tra +7% e +15%. Per il tipo, confronto la prima e l'ultima settimana: se lo scarto cambia poco è costante, sennò è a gradino se c'è un salto grosso tra due notti o in deriva se sale piano piano.

## 6. 200.000 punti

Dato che sarebbero circa 3.300 messaggi al secondo, prima di tutto implementerei più worker, ognuno con i suoi quadri così le letture di un lampione restano in ordine, che danno la conferma al broker solo dopo aver salvato (adesso la danno appena arriva il messaggio), totali per quadro tenuti dal worker e in cache e punti raggruppati sulla mappa.

## 7. AI e ore

35 ore (studio + analisi + sviluppo). L'AI l'ho usata soprattutto per capire l'argomento, perché era la prima volta che lavoravo con dispositivi IoT e con l'illuminazione pubblica (es: come funziona MQTT, leggere il simulatore, informazioni legate a potenza ed energia, contatori cumulativi, le fasi di un quadro, dim ecc.). Lato configurazione l'ho usata per la costruzione del docker compose e per il README, mentre per quanto riguarda il codice l'ho utilizzata per creare le migrations (post analisi e schema ER), per fare i mockup del frontend usando Claude Design e per rendere l'applicativo responsive. Per questo progetto ho preferito evitare l'uso di strumenti agentici per la scrittura del codice. Infine ho creato una skill che mi guidasse nello sviluppo del frontend, in quanto non abituato a lavorare con la Composition API ma con la Options API.
