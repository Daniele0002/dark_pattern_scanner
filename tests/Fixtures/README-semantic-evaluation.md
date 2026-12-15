# Valutazione dell'analisi semantica

Questo corpus contiene esempi positivi e negativi da usare per verificare il rilevamento semantico.

- `positive`: il testo è stato scritto per rappresentare il pattern indicato.
- `negative`: il testo non dovrebbe essere classificato come dark pattern.
- `expected_pattern`: pattern atteso per i casi positivi; `null` per i negativi.

Procedura di calibrazione:
1. Eseguire ogni testo con lo stesso modello Ollama configurato in REVEAL.
2. Registrare similarità, pattern restituito e soglia applicata.
3. Calcolare precisione, richiamo e F1 sui casi del corpus.
4. Provare più soglie, ad esempio 0.55, 0.60, 0.65, 0.70 e 0.75.
5. Aggiungere esempi reali e casi ambigui prima di fissare la soglia definitiva.

Il corpus iniziale è un punto di partenza e non una validazione scientifica sufficiente. La soglia 0.65 rimane il valore predefinito finché non viene misurata sui dati di test.
