DARK AUDIT - PROGETTO COMPLETO RICOSTRUITO

Questa cartella ricompone il progetto dal più recente archivio progetto disponibile in conversazione
(dark_pattern_scanner(4).zip) e integra le patch applicate durante il lavoro:

- upload di file singoli e ZIP per analisi progetto locale
- detector semantico con expressions curate, condition come fallback e soglia 0.65
- comando app:test-semantic aggiornato

Dipendenze generate escluse per ridurre il peso:
- vendor/ (ricreare con: composer install)
- node_modules/ (ricreare con: npm install, se il progetto usa npm)
- .env locali e file con segreti esclusi; configurare .env.local sul proprio Mac
- cache e log esclusi

Dopo aver estratto:
  cd dark_pattern_scanner
  composer install
  php bin/console cache:clear

Per controllare:
  php -l src/Service/Scanner/SemanticPatternDetector.php
  php bin/console app:test-semantic

Nota: il pacchetto è ricostruito dal file progetto caricato e dalle patch disponibili in questa conversazione.
Non può contenere modifiche locali successive che non erano presenti nell'archivio caricato.
