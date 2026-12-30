# Assistente richieste

App Laravel che raccoglie le richieste dei clienti, le organizza in un pannello privato e prepara bozze di risposta. **Nessuna risposta è pronta da usare finché una persona non la approva.**

> Progetto dimostrativo. Le bozze sono create da un **generatore di prova** con testi predefiniti: non è ancora collegata un'AI vera. L'app non invia email.

![Dettaglio di una richiesta con la bozza di risposta](docs/bozza.png)

## Cosa fa

1. Il cliente compila il modulo su `/richiesta`
2. La richiesta compare nel pannello privato
3. L'assistente prepara riassunto, tipo di lavoro, domande e bozza di risposta
4. Una persona legge, corregge e approva
5. Il testo approvato si può copiare

| Modulo pubblico | Pannello |
|---|---|
| ![Modulo per le richieste](docs/modulo.png) | ![Elenco delle richieste](docs/pannello.png) |

## Scelte tecniche

- **Generatore sostituibile**: l'app usa l'interfaccia `DraftGenerator`. Per collegare un'AI vera si scrive una nuova classe, senza cambiare il resto.
- **Pochi dati al generatore**: riceve solo tipo di lavoro e messaggio, non nome o email.
- **Risultati controllati**: una bozza vuota, troppo lunga o con un tipo di lavoro sconosciuto viene scartata prima del salvataggio.
- **Approvazione legata al testo letto**: se la bozza cambia in un'altra scheda, l'approvazione viene rifiutata.
- **Accesso protetto sul server**: nessuna registrazione pubblica e limiti ai tentativi di accesso.
- **Antispam senza servizi esterni**: campo nascosto e massimo 5 invii al minuto per indirizzo IP.

## Come ho lavorato con i coding agent

Il codice è stato scritto con **Codex**, usando le regole in [`AGENTS.md`](AGENTS.md), le skill e il server MCP di Laravel Boost. Per istruzioni e revisione del codice mi ha aiutato **Claude**.

Per ogni funzione:

1. scrivo cosa deve fare e cosa **non** deve fare
2. l'agente propone un piano e aspetta il mio ok
3. lavora su un branch separato
4. eseguo i test e provo l'app a mano
5. il codice viene rivisto e poi unito con una pull request

Alcune correzioni nate da piani e revisioni:

- il doppio clic poteva creare due richieste uguali
- gli errori di generazione non venivano registrati nei log
- l'approvazione doveva valere solo per la versione letta
- sono stati tolti file non richiesti

## Avvio in locale

Servono PHP 8.4.1 o superiore, Composer e Node.js.

```bash
git clone https://github.com/egertllakaj/assistente-richieste.git
cd assistente-richieste
composer run setup
php artisan admin:create
php artisan db:seed
composer run dev
```

`admin:create` crea l'accesso al pannello. `db:seed` aggiunge 30 richieste inventate e funziona solo in locale.

- Modulo: `http://localhost:8000/richiesta`
- Pannello: `http://localhost:8000/pannello`

## Test

```bash
php artisan test
```

Coprono modulo, antispam, login, permessi, filtri, proxy fidati, eliminazione delle richieste, generazione, modifica e approvazione delle bozze. GitHub Actions li esegue a ogni pull request e a ogni modifica su `main`.

## Pubblicazione

1. Parti da `.env.production.example`, non da `.env.example`: tiene spento il debug e usa i cookie solo in HTTPS

   ```bash
   cp .env.production.example .env
   php artisan key:generate
   ```

2. Imposta `APP_URL` con l'indirizzo vero
3. Imposta `TRUSTED_PROXIES` con l'indirizzo da cui il proxy raggiunge l'app:
   - **Cloudflare Tunnel** sullo stesso server: di solito `127.0.0.1,::1`; con Docker, l'indirizzo del container
   - **Cloudflare senza tunnel**: gli [intervalli IP di Cloudflare](https://www.cloudflare.com/ips/), separati da virgole

   Se resta vuoto, i limiti ai tentativi contano tutti i visitatori come uno solo. Non usare `*`: se l'app è raggiungibile direttamente, chiunque può fingere un altro indirizzo.

## Prossimi passi

- Collegare un'AI vera al posto del generatore di prova
- Inserire l'informativa privacy definitiva
- Pubblicare la demo

## Autore

Egert Llakaj · [egertllakaj.it](https://egertllakaj.it)
