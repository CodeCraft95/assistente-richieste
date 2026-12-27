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
git clone https://github.com/CodeCraft95/assistente-richieste.git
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

Coprono modulo, antispam, login, permessi, filtri, generazione, modifica e approvazione delle bozze.

## Prossimi passi

- Collegare un'AI vera al posto del generatore di prova
- Inserire l'informativa privacy definitiva
- Configurare gli indirizzi IP dietro Cloudflare e pubblicare la demo

## Autore

Egert Llakaj · [egertllakaj.it](https://egertllakaj.it)
