# Timer Reparti — design breve

**Data:** 2026-12-05
**Ambito:** plugin free `studio-immens-quick-order`
**Stato:** approvato a voce ("procedi") dopo la review del 2026-12-04

## Intent

Nella pagina **Ordini Reparti** chi lavora deve capire a colpo d'occhio da quanto
tempo un ordine attende o è in preparazione. Il timer non è utile a tutti i
locali: deve poter essere spento e le soglie devono essere configurabili.

## Goals

- Timer **opzionale**, spento di default.
- Due soglie configurabili: "attenzione" e "in ritardo".
- Timer **per reparto**, non per ordine: ogni riga reparto ha il suo tempo.
- Il tempo parte dall'ora di creazione dell'ordine.
- Si ferma quando il reparto passa a **Pronto** o **Servito**; da fermo
  mantiene la fascia raggiunta (ambra o rossa).
- Se il reparto viene riaperto, il timer riparte dal tempo dell'ordine (non azzera).
- Non compare nella stampa.
- Nessun nuovo pulsante e **nessuna modifica al controllo di stato nelle card**.

## Non-goals

- Non è un timer manuale avviato dall'operatore.
- Non aggiunge notifiche, suoni o report sui tempi.
- Non tocca il plugin Pro, la fiscalità o le versioni/release.
- Non cambia il comportamento dei pulsanti Inizia/Pronto/Riapri.

## Design

### Impostazioni

Option WordPress, tutte globali:

| Option | Valori | Default |
|---|---|---|
| `siqo_station_timer_enabled` | `yes` / `no` | `no` |
| `siqo_station_timer_warn` | minuti 1–240 | `10` |
| `siqo_station_timer_late` | minuti 1–480, ≥ warn | `20` |

UI: sezione **Quick Order → Impostazioni → Catalogo**, blocco "Timer reparti",
sotto "Reparti di preparazione". Il form usa lo stesso nonce e la stessa action
del salvataggio impostazioni (`siqo_management_settings` /
`siqo_management_action=save`), con `siqo_management_section=catalog`.

Il salvataggio del timer gira su `admin_init` a priorità 5, prima del handler
generale (`SIQO_Management::handle_settings_save`, priorità 10) che fa il
redirect. Il timer non fa redirect propri.

### Dati

Meta ordine `_siqo_station_times`:

```php
array(
    'bar' => array(
        'preparing' => 1764940000,
        'ready'     => 1764940600,
    ),
)
```

Ogni cambio di stato del reparto registra `time()` per quello stato. Il meta
viene salvato insieme a `_siqo_station_status` dal handler esistente.

### Calcolo

- `start` = timestamp di creazione ordine.
- `end` = 0 mentre lo stato è `pending` o `preparing`.
- `end` = timestamp `ready` quando lo stato è `ready`.
- `end` = timestamp `served` (fallback `ready`) quando lo stato è `served`.
- Se lo stato è `ready`/`served` ma non esiste un timestamp, il timer non viene
  mostrato (ordini vecchi, senza dati).
- Etichetta: `12′` sotto l'ora; da 60 minuti in su `1h 05′`.
- Classi: `is-warn` da `warn` minuti, `is-late` da `late` minuti.

### Rendering

Il timer è uno `<span>` dentro `.siqo-order-station`, dopo il pill dello stato e
prima delle azioni. Attributi:

```html
<span class="siqo-order-station-timer"
      data-station-timer
      data-timer-start="1764939280"
      data-timer-end="0"
      data-timer-warn="10"
      data-timer-late="20"
      aria-live="off"
      aria-label="12 minuti trascorsi">12′</span>
```

`aria-live="off"` evita che il live region della lista annunci il timer ogni 30
secondi. Il testo visibile resta leggibile; `aria-label` e `title` danno la
versione estesa.

### JavaScript

- `updateStationTimers()` legge tutti i `[data-station-timer]` e aggiorna testo,
  classi, `title` e `aria-label`.
- Gira al caricamento, dopo ogni refresh AJAX della lista e ogni 30 secondi.
- Usa l'offset server/browser calcolato da `data-server-now` sul root, così un
  tablet con l'orologio sbagliato non falsa il timer.
- Se la scheda è nascosta, il tick salta; al ritorno visibile aggiorna subito.

### CSS

- Pill neutro, ambra per `is-warn`, rosso terracotta per `is-late`.
- `font-variant-numeric: tabular-nums` per non far ballare la larghezza.
- Nascosto in `@media print`.

## Edge cases

- Timer disattivato: nessun markup e nessun lavoro JS.
- Ordine con più reparti: ogni riga calcola il proprio `end`.
- Riapri: il timer riparte dal tempo ordine, non da zero.
- `ready`/`served` senza timestamp: nessun timer.
- Oltre 60 minuti: `1h 05′`.
- Fuso orario: solo timestamp Unix, niente date formattate nel calcolo.
- Stampa: il timer non compare.

## Deploy

Solo file del timer. Nessun bump di versione, nessuna release, nessuna modifica
a `studio-immens-quick-order.php`, `readme.txt` o ai file fiscali. Cache asset
già gestita dalla mtime di CSS/JS; dopo il deploy si svuotano le cache del sito.
