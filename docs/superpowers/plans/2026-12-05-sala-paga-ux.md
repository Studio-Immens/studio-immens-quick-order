# Sala + Paga Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Sostituire gli accordion del pannello sala con un drawer operazioni e riorganizzare Paga con modifica righe/prezzi e dividi conto integrato.

**Architecture:** Nuovo servizio `SIQO_Pay_Editor` per leggere e modificare le righe degli ordini attivi con guardie sul residuo; endpoint AJAX in `station-orders.php`; Paga renderizzato dallo stato server e non più clonato dal DOM; drawer operazioni nella shell del pannello ordine.

**Tech Stack:** PHP 8 + WordPress/WooCommerce, jQuery, CSS custom properties, PHP contract tests.

**Spec:** `docs/superpowers/specs/2026-12-05-sala-paga-ux-design.md`

## Global Constraints

- Nessun bump versione (free `1.2.45`, Pro `1.3.21`).
- Nessuna modifica all'area fiscale.
- Nonce `siqo_pay_edit`; capability `manage_tables`.
- Modalità pagamento esterna invariata.
- Prezzo personalizzato solo sulla riga dell'ordine.
- Modifiche consentite finché il tavolo non è interamente pagato e il totale
  del conto (e del conto virtuale) resta >= dell'incassato.

## Review Focus

- Pagamento parziale su un conto virtuale e rimozione di una riga che lascerebbe
  il conto sotto l'incassato: deve essere rifiutata con messaggio chiaro.
- Conto interamente pagato: prezzo e rimozione devono essere disabilitati e
  rifiutati anche lato server.
- Doppio clic su "Registra incasso" o su "Incassa": nessun doppio pagamento.
- Aggiunta articolo con ricerca lenta o termine vuoto: nessun risultato rotto.
- Tavolo unito/spostato mentre il Paga è aperto: il server deve rifiutare con
  messaggio e non corrompere il ledger.

---

### Task 1: Servizio `SIQO_Pay_Editor`

**Files:**
- Create: `includes/class-siqo-pay-editor.php`
- Modify: `includes/class-studio-immens-quick-order.php`
- Test: `tests/pay-editor-contract.php`

**Interfaces:**
- `SIQO_Pay_Editor::state( int $table_id ): array` → `items`, `checks`, `total`,
  `paid`, `remaining`, `closed`, `can_edit`.
- `SIQO_Pay_Editor::set_price( int $table_id, int $order_id, int $item_id, string $price ): array|WP_Error`
- `SIQO_Pay_Editor::remove_item( int $table_id, int $order_id, int $item_id ): array|WP_Error`
- `SIQO_Pay_Editor::add_item( int $table_id, int $product_id, int $qty, int $check_id ): array|WP_Error`
- `SIQO_Pay_Editor::search_products( string $term, int $limit = 20 ): array`

- [ ] Step 1: scrivere il test contratto con gli scenari di guardia.
- [ ] Step 2: eseguirlo e vederlo fallire (classe assente).
- [ ] Step 3: implementare `state()` leggendo gli ordini attivi e le fee.
- [ ] Step 4: implementare `set_price()` con meta override e nota ordine.
- [ ] Step 5: implementare `remove_item()` e `add_item()` con guardie.
- [ ] Step 6: implementare `search_products()`.
- [ ] Step 7: eseguire il test e i test esistenti.
- [ ] Step 8: commit.

### Task 2: Endpoint AJAX

**Files:**
- Modify: `public/station-orders.php`

**Interfaces:**
- `wp_ajax_siqo_pay_state` → `SIQO_Pay_Editor::state`
- `wp_ajax_siqo_pay_price` → `set_price`
- `wp_ajax_siqo_pay_remove` → `remove_item`
- `wp_ajax_siqo_pay_add` → `add_item`
- `wp_ajax_siqo_pay_search` → `search_products`

- [ ] Step 1: aggiungere helper nonce/capability.
- [ ] Step 2: endpoint state.
- [ ] Step 3: endpoint price/remove/add con risposta `state`.
- [ ] Step 4: endpoint search.
- [ ] Step 5: test PHP via `wp eval-file` locale.
- [ ] Step 6: commit.

### Task 3: Footer ordine e drawer operazioni

**Files:**
- Modify: `public/studio-immens-quick-order-public.php`
- Modify: `public/js/studio-immens-quick-order-public.js`
- Modify: `public/css/siqo-operator.css`

- [ ] Step 1: rimuovere gli accordion Sposta/Unisci/Dividi dal pannello ordine.
- [ ] Step 2: footer con TAVOLO, Operazioni, PAGA, AVVIA ORDINE.
- [ ] Step 3: markup drawer con stato, libera, sposta, unisci, storico.
- [ ] Step 4: JS apertura/chiusura, ESC, backdrop, focus, lista storico.
- [ ] Step 5: CSS drawer e footer.
- [ ] Step 6: test OpenCLI locale.
- [ ] Step 7: commit.

### Task 4: Paga riorganizzato e dividi integrato

**Files:**
- Modify: `public/studio-immens-quick-order-public.php`
- Modify: `public/js/studio-immens-quick-order-public.js`
- Modify: `public/css/siqo-operator.css`

- [ ] Step 1: spostare il markup Dividi dentro la colonna sinistra del Paga.
- [ ] Step 2: tab Conto unico / Dividi.
- [ ] Step 3: sezioni Cliente e Sconti comprimibili.
- [ ] Step 4: footer con totale, residuo, Preconto, Registra incasso.
- [ ] Step 5: CSS due colonne, mobile, footer sticky.
- [ ] Step 6: test OpenCLI locale.
- [ ] Step 7: commit.

### Task 5: Modifica righe nel Paga

**Files:**
- Modify: `public/js/studio-immens-quick-order-public.js`
- Modify: `public/studio-immens-quick-order-public.php`
- Modify: `public/css/siqo-operator.css`

- [ ] Step 1: render righe dallo stato server con hidden input aggiornati.
- [ ] Step 2: matita prezzo con salvataggio AJAX.
- [ ] Step 3: rimozione riga con conferma.
- [ ] Step 4: barra ricerca e aggiunta articolo.
- [ ] Step 5: refresh totale, conti virtuali, tenders.
- [ ] Step 6: test OpenCLI locale completo.
- [ ] Step 7: commit.

### Task 6: Verifica e produzione

**Files:**
- Deploy: file modificati via `scp` + `docker cp`.
- Smoke: `wp eval-file` + OpenCLI produzione.

- [ ] Step 1: suite contract completa.
- [ ] Step 2: OpenCLI locale: drawer, move, merge, libera, apri, storico.
- [ ] Step 3: OpenCLI locale: paga, dividi, prezzo, aggiungi, rimuovi, parziale, totale, mobile.
- [ ] Step 4: smokes PHP produzione.
- [ ] Step 5: deploy file + cache flush.
- [ ] Step 6: verifica produzione read-only.
- [ ] Step 7: commit finale e report.
