# Sala + Paga — design approvato

Data: 2026-12-05
Progetto: Studio Immens Quick Order (free + Pro)
Ambito: pannello ordinazione tavolo, operazioni tavolo, pannello pagamento.

## Perché

Il pannello sala in produzione è dominato da tre accordion a tutta larghezza
(Sposta, Unisci, Dividi conto) e da un footer piatto con LIBERA, PAGA, APRI,
AVVIA ORDINE. Lo storico occupa una barra orizzontale. Nel pannello Paga la
colonna destra somma cliente, sconti e incasso: gli strumenti di pagamento
finiscono sotto la piega. L'operatore non ha un posto unico per le operazioni
del tavolo e non può correggere prezzo o righe durante il conto.

## Obiettivi

1. Un solo punto per le operazioni tavolo, senza occupare la schermata ordine.
2. Paga riorganizzato: conto e modifica righe a sinistra, incasso sempre visibile
   a destra, totale e azione nel footer.
3. Dividi conto dentro Paga, non più accordion separato.
4. Modifica prezzo di riga solo per questo ordine, tracciata.
5. Aggiunta/rimozione articoli dal Paga, anche dopo pagamenti parziali, finché
   il conto resta coperto e il tavolo non è chiuso.

## Non-obiettivi

- Nessuna modifica alla fiscalità (area dell'altra sessione).
- Nessuna modifica al listino di catalogo dal Paga.
- Nessun bump/release di versione senza approvazione.
- Nessuna modifica al comportamento del timer Reparti.

## Vincoli

- Modalità pagamento esterna resta il default.
- La chiusura fiscale resta sull'RT del ristorante.
- `manage_tables` obbligatorio su ogni endpoint.
- Nonce dedicato `siqo_pay_edit` per gli endpoint di modifica.
- Nessuna nuova tabella DB: si usano meta di riga ordine e ordini WooCommerce.

## Approcci considerati

### Operazioni tavolo
- A. **Drawer laterale** (scelto): 420 px, backdrop, tavolo visibile, mobile a
  foglio dal basso.
- B. Modale centrale: più focus, meno contesto, più lenta su touch.
- C. Seconda schermata intera: ricrea il problema attuale.

### Paga
- A. **Due colonne con incasso fisso a destra e conto a sinistra** (scelto).
- B. Tre colonne: troppo dense su 1366 px.
- C. Colonna unica con accordion: lenta in servizio.

### Modifica prezzo
- A. **Override di riga, permesso, tracciato** (scelto).
- B. Modifica libera senza traccia: rischio errori.
- C. Solo modifica catalogo: sicura ma inutilizzabile in servizio.

### Modifica righe con pagamenti parziali
- A. **Guardia sul residuo** (scelto): si può aggiungere sempre; si può togliere
  o abbassare il prezzo solo se il totale del conto (e del conto virtuale)
  resta >= di quanto già incassato su quel conto. I conti interamente pagati
  sono bloccati.
- B. Blocco totale dopo il primo pagamento: troppo rigido.
- C. Tracciamento "quale prodotto è pagato": arbitrario, un pagamento parziale
  non identifica righe.

## Decisioni

- Footer ordine: `TAVOLO`, `⚙ Operazioni`, `PAGA`, `AVVIA ORDINE`.
- Operazioni nel drawer: stato/sessione, libera tavolo, sposta, unisci, storico.
- Libera tavolo: conferma esplicita, in fondo, stile distruttivo.
- Paga: tab `Conto unico` / `Dividi`; sezioni cliente/sconti comprimibili;
  incasso e footer sempre visibili.
- Prezzo: matita sulla riga, input prezzo unitario, salvataggio immediato.
- Aggiungi articolo: ricerca catalogo con debounce, quantità 1, aggiunto al
  conto selezionato.
- Rimozione: conferma; il server rivalida le guardie.
- Dopo una modifica il Paga si ri-renderizza dallo stato server. Alla chiusura,
  se ci sono modifiche, il pannello ordine si aggiorna ricaricando la vista.
- I conti virtuali restano quelli attuali (`_siqo_check` + `_siqo_checks`).

## Dati e audit

- `_siqo_price_override` = 1 sulla riga modificata.
- `_siqo_price_original` = prezzo unitario originale.
- `_siqo_meta_index` = indice della riga nei meta `wc_orders_meta`, per tenere
  allineato il riepilogo del pannello ordine.
- Nota ordine: `Prezzo riga <nome> modificato da X a Y`; rimozioni e aggiunte
  con nota ordine.
- `_siqo_check` invariato sulle righe nuove.

## Test richiesti

- Contract PHP: prezzo, rimozione, aggiunta, guardie su pagamento parziale,
  blocco conto chiuso, blocco conto virtuale interamente pagato.
- OpenCLI locale: drawer operazioni (apri/chiudi, libera, sposta, unisci,
  storico), Paga (tab dividi, prezzo, aggiungi, rimuovi, pagamento parziale,
  pagamento totale), viewport mobile.
- Produzione: smoke PHP delle nuove funzioni + verifica markup/JS deployati.
- Regressione: move, merge, split, cashier, payment-mode, source-orders,
  station-timer, report Pro.
