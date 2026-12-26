# Crescendo APS — tema e plugin WordPress

Il sito dell'associazione **Crescendo APS** di Messina, fatto interamente con i
blocchi di WordPress (Full Site Editing): un tema a blocchi e un plugin con i
blocchi nativi del progetto.

- Sito: <https://www.crescendoincubatore.com>
- Tema: **Crescendo Gutenberg** `0.8.12`
- Plugin: **Crescendo Core** `0.9.10`
- WordPress 6.6+ · PHP 8.2+

Questo repository contiene **solo codice**: nessun database, nessun contenuto,
nessuna immagine caricata. Testi, foto e loghi si inseriscono da WordPress.

---

## Come è fatto

### Tema — solo presentazione

Il tema non contiene quasi CSS. Il design sta in `theme.json` come **design
token**: colori, famiglie tipografiche, spaziature, raggi, ombre, larghezze.
Template e parti sono file HTML con dentro markup a blocchi.

- `theme.json` — palette, font, scala tipografica, spazi, raggi, stili dei blocchi.
- `templates/` — i template FSE: `front-page`, `page`, `single-evento`,
  `single-partnership`, `single-modulo`, archivi, 404, ricerca.
- `parts/` — header e footer.
- `patterns/` — pattern PHP per le pagine ricorrenti.
- `assets/css/crescendo.css` — solo ciò che i blocchi non sanno fare
  (navbar in vetro, scroll-snap, focus, `prefers-reduced-motion`).
- `assets/fonts/` — Poppins, Anton, EB Garamond in `woff2` (self-hosted).

### Plugin — contenuti strutturati e blocchi

Il plugin **Crescendo Core** tiene la logica: tipi di contenuto personalizzati
(**eventi**, **partnership**, **membri**, **moduli**, **iscrizioni**,
**donazioni**), tassonomie, campi guidati nei pannelli laterali, SEO, moduli e
integrazioni. La grafica resta nel tema: il plugin non stampa CSS di layout.

### Blocchi nativi, senza build

I 34 blocchi del progetto sono registrati con `block.json` e resi dal server con
`render.php`. Niente React, niente `node_modules`, niente passo di compilazione:
si modificano i file, si ricarica la pagina. Nell'editor il blocco mostra la
sua anteprima reale (`ServerSideRender`), quindi quello che vedi è quello che
esce.

Sono nella categoria **Crescendo** dell'inseritore blocchi.

### Contenuti zero hardcoded

Nessun testo, foto o logo è scritto nel tema o nel plugin. I volontari
compilano i campi in bacheca; se un dato manca, la pagina mostra uno **stato
vuoto curato**, mai un segnaposto o un Lorem ipsum.

### Accessibilità e prestazioni

- WCAG 2.2 AA: contrasto 4.5:1 sul testo e 3:1 sui componenti, aree di tocco da
  almeno 24 px, focus sempre visibile, HTML semantico.
- La navbar sticky non copre l'elemento che riceve il focus
  (`scroll-padding-top`).
- Nessuna ombra esterna, nessun `text-shadow`, nessun `filter`: l'ombra esterna
  rende lo scroll scattoso. La navbar usa `backdrop-filter` e luci `inset`.
- Movimento al massimo in un punto per pagina, solo CSS, spento con
  `prefers-reduced-motion` e con un fallback identico ma fermo.
- Niente foto stock: meglio una foto vera mossa o uno stato vuoto curato.

---

## Struttura del repository

```
.
├── theme/                      → wp-content/themes/crescendo-gutenberg
│   ├── theme.json              design token
│   ├── templates/              template FSE (HTML)
│   ├── parts/                  header, footer
│   ├── patterns/               pattern delle pagine
│   ├── styles/                 varianti di stile
│   ├── assets/css/             il poco CSS che serve
│   ├── assets/fonts/           font self-hosted
│   ├── functions.php
│   └── style.css               intestazione del tema, nessuna regola
└── plugin/                     → wp-content/plugins/crescendo-plugin
    ├── crescendo-plugin.php
    ├── inc/                    eventi, team, moduli, SEO, privacy, mail…
    ├── blocks/                 34 blocchi nativi (block.json + render.php)
    └── assets/                 JS e CSS dei pannelli di amministrazione
```

---

## I blocchi

Tutti nella categoria **Crescendo**.

| Blocco | Cosa fa |
| --- | --- |
| Aree d'intervento | Elenco di aree con emoji, numero, nome e descrizione, separate da filetti. |
| Attività | Griglia di attività con nome, descrizione e orario/luogo. |
| Biglietto 5×1000 | La card del 5×1000: tagliando, titolo, codice fiscale con copia e nota. |
| Calendario eventi | Calendario mensile degli eventi, con elenco del mese e navigazione tra i mesi. |
| Chiusura con invito | Riquadro finale con titolo, promemoria e pulsante. |
| Citazione | Una frase con il suo autore, su fondo chiaro. |
| Codice fiscale con copia | Mostra il codice fiscale dell'associazione e un pulsante per copiarlo. |
| Countdown | Conto alla rovescia verso una data e ora. |
| Dettagli evento | Data, ora, luogo, ingresso e pulsante di iscrizione dell'evento corrente. |
| Dona il tuo 5×1000 | Hero per il 5×1000: logo, invito alla donazione, intestatario e codice fiscale. |
| Donazione | Modulo di donazione con importi, dati del donatore e pagamento. |
| Edizioni precedenti | Elenco delle edizioni passate con foto, anno e dati. |
| Eventi principali | Griglia di eventi scelti a mano: ogni card porta alla pagina madre. |
| Famiglia — descrizione fissa | La descrizione della famiglia dell'evento corrente. |
| Domande frequenti | Elenco di domande e risposte, gestito dal pannello. Le risposte accettano `*grassetto*` e `_corsivo_`. |
| Piè di pagina | Footer navy con marchio, menu, contatti e dati dell'associazione. |
| Foto in fila (da 3) | Le foto dell'evento o della partnership in una fila uniforme di tre card 4:3. |
| Galleria a dissolvenza | Slider a tutta larghezza con dissolvenza tra le foto. |
| Hero | Prima schermata con video o immagine a tutta pagina e contenuto centrale. |
| Incubatore | Testo di presentazione e mosaico di foto. |
| Indice eventi | Elenco di eventi con immagine, data, titolo e luogo; può scorrere come carosello. |
| Indice partnership | Elenco delle partnership con immagine, titolo e descrizione. |
| Partnership in evidenza | Barra con data, titolo e freccia per la partnership corrente o scelta. |
| Altre partnership | Righe con anno, data e titolo delle partnership precedenti. |
| Indice podcast | Elenco automatico delle puntate, letto dal canale YouTube. |
| Info evento + countdown | Data, luogo, quota e conto alla rovescia in due card affiancate. |
| Link partnership | Pulsante verso il sito del partner. |
| Modulo iscrizione | Mostra un modulo creato in **Moduli**, con i campi configurati. |
| Banner numeri | Banda con un titolo e fino a quattro numeri con etichetta. |
| OnBoard | Sezione podcast: titolo, descrizione e l'ultima puntata. |
| Recapiti | Scheda con email, indirizzo e social presi dalle impostazioni del sito. |
| Sidebar evento | Info pratiche, countdown, iscrizione e risorse dell'evento. |
| Team | Le schede dei membri: foto o iniziali, nome e ruolo. Nella pagina Team un pulsante apre bio e social. |
| Testata pagina | Banda colorata con il titolo della pagina o dell'archivio. |
| Testo (Crescendo) | Testo con colore, misura, allineamento, interlinea, rientro e larghezza visibili nell'editor. |
| Video (Crescendo) | Griglia di video con card, numero, titolo e pulsante play. |

---

## Design system

I token sono in `theme/theme.json`: nel CSS si usano solo come
`var(--wp--preset--...)`, mai valori scritti a mano.

| Token | Valore | Uso |
| --- | --- | --- |
| `ink-black` | `#1E1E24` | testi e fondi scuri |
| `midnight-navy` | `#111D4A` | nav, footer |
| `crimson-red` | `#92140C` | accento, pulsanti |
| `off-white` | `#FFF8F0` | fondo chiaro |
| `soft-peach` | `#FFCF99` | banda delle testate |
| `event-canvas` · `event-sand` | `#F8F4EC` · `#EFE8DA` | schede evento |
| `event-navy` · `event-crimson` · `event-muted` | `#0D1B4C` · `#A61C1C` · `#4A5568` | testi delle schede evento |

Font: **Anton** per i titoli, **Poppins** per il testo, **EB Garamond** per le
citazioni. Larghezza massima **1100 px** per testo, sezioni e navbar (`contentSize`,
`wideSize` e `nav-width` in `theme.json`); in `crescendo.css` una sola
regola condivisa su token `--crescendo-site-width`, `--crescendo-gutter`,
`--crescendo-column` e `--crescendo-side` allinea ogni sezione senza
doppie spaziature. Header editoriale unico 45/55 con foto 16:9 (583×328 px) all'altezza
dell'eyebrow e sporgenza di 46 px su tutte le pagine con
`img.crescendo-galleria__img` (sotto 60rem si torna al banner impilato
storico), e stessa griglia su eventi, partnership e podcast: solo gli
eventi aggiungono la sidebar.

---

## Installazione

1. Copia `theme/` in `wp-content/themes/crescendo-gutenberg/`.
2. Copia `plugin/` in `wp-content/plugins/crescendo-plugin/`.
3. Attiva il tema **Crescendo Gutenberg** e il plugin **Crescendo Core**.
4. Compila **Crescendo → Dati associazione**: nome, codice fiscale, contatti,
   SMTP, privacy, team.

### Impostazioni utili

- **Privacy** — la spunta *Usa Iubenda per privacy, cookie e banner* accende o
  spegne banner e redirect Iubenda; spenta, il footer usa le pagine Privacy e
  Cookie locali.
- **Moduli** — si creano i moduli e si scelgono i campi; il blocco *Modulo
  iscrizione* li mostra. Nella lista dei moduli l'azione **Duplica** crea una
  bozza con gli stessi campi e impostazioni. Ogni modulo può essere collegato
  a un evento dall'editor del modulo o dal pannello evento: al primo
  collegamento prende titolo «Evento - Occhiello» e indirizzo
  `/modulo/nome-evento-AAAA-MM-GG`.
- **Team** — ruolo predefinito per chi non ha un ruolo scritto, e inserimento
  multiplo dei membri.
- **Eventi** — il pulsante **Rialinea ora** dà il nome pulito all'edizione
  corrente e un suffisso con anno (o anno-mese-giorno) alle passate.

---

## Note per chi mette le mani nel codice

- **I template si modificano nei file, non nel Site Editor.** Se un template
  viene salvato nel database come post `wp_template`, il database vince sul file
  e le modifiche sembrano non funzionare. Prima di cercare altrove:
  ```sql
  SELECT ID, post_type, post_name FROM wp_posts
  WHERE post_type IN ('wp_template','wp_template_part','wp_global_styles','wp_navigation');
  ```
  Se un template compare lì e non dovrebbe, va eliminato.
- **Controlla i blocchi dopo ogni modifica a un template**: una chiusura
  `<!-- /wp:... -->` mancante fa renderizzare la pagina più volte. Il
  round-trip `parse_blocks()` → `serialize_blocks()` deve restituire lo stesso
  markup, con un solo `<main>` e un solo footer.
- **Link interni con `home_url()`**, mai percorsi assoluti alla radice: in
  locale il sito può vivere in una sottocartella.
- **Una cosa per volta**: si cambia un elemento, si guarda il risultato a 390,
  768 e 1280 px, poi si continua.
- **Slug delle edizioni**: il nome pulito è sempre della corrente; le passate
  prendono anno, mese e giorno finché il nome è unico. I suffissi numerici
  (-2, -3) non si usano.
- **Filtri in bacheca**: Iscrizioni si filtra per modulo con `crescendo_modulo`
  (il parametro `modulo` è una query var del tipo di contenuto e non funziona);
  Moduli si filtra per evento con `crescendo_evento`.
- **Podcast**: se imposti l'immagine in evidenza della pagina Podcast,
  questa diventa il banner a innesto sulla fascia blu al posto della galleria
  manuale; senza immagine in evidenza resta la galleria inserita a mano.
- **Moduli ed eventi**: il collegamento è a due vie (`_crescendo_modulo_id`
  sull'evento, `_crescendo_modulo_evento_id` sul modulo). Nome e slug del
  modulo vengono impostati una volta sola, poi restano modificabili a mano.

---

## Licenza

Codice rilasciato sotto **GPL-2.0-or-later**, come WordPress e i suoi derivati.

I font inclusi in `theme/assets/fonts/` sono distribuiti con **SIL Open Font
License 1.1**: Poppins (Indian Type Foundry), Anton (Vernon Adams), EB Garamond
(Georg Duffner, Octavio Pardo).
