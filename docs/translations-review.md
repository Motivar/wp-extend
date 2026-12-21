# Translations review

Text domain `extend-wp`, source language English. Locales: el, fr_FR, it_IT, de_DE, nl_NL. All use formal address (εσείς / vous / Lei / Sie / u). Generic admin UI strings live only in this plugin; plugins built on it (e.g. Filox) should not duplicate them.

Regenerate the template with `wp i18n make-pot . languages/extend-wp.pot --domain=extend-wp --exclude=node_modules,lib,vendor,assets/dist,tests,build/modules --skip-audit`, then `msgmerge --previous --update` each `.po`, then `msgfmt -c --check-format`, `wp i18n make-mo|make-php languages` and `wp i18n make-json languages --no-purge --use-map=<map>` (map: `assets/js/modules/ewp-dataviews-list.js` and `.../filter-widget.js` to `build/modules/ewp-dataviews-list.js`).

## Before / after

The template has 1060 messages (1056 at 1.19.6 plus 4 new strings from the 1.20.0 front-end styles setting, translated in 1.20.1). "Before" is the state of the `.po` after `msgmerge --previous` against the new template and before any translation work; the original `extend-wp-el.po` (a 2022 file) had 43 translated / 94 fuzzy / 70 untranslated of 207 messages, with 9 obsolete entries dropped.

| Locale | Translated before | Fuzzy before | Untranslated before | Translated after | Fuzzy after | Untranslated after |
|---|---|---|---|---|---|---|
| el | 36 | 194 | 826 | 1060 | 0 | 0 |
| fr_FR | 0 | 0 | 1056 | 1060 | 0 | 0 |
| it_IT | 0 | 0 | 1056 | 1060 | 0 | 0 |
| de_DE | 0 | 0 | 1056 | 1060 | 0 | 0 |
| nl_NL | 0 | 0 | 1056 | 1060 | 0 | 0 |

Plural-Forms: el, it, de, nl `nplurals=2; plural=(n != 1);`; fr `nplurals=2; plural=(n > 1);`. No `msgctxt` is used in the source.

JS strings (DataViews list) are in the `extend-wp-<locale>-<md5>.json` files. Note: that module is injected by the Dynamic Asset Loader on the client and is not enqueued through `wp_enqueue_script`, so WordPress does not print these JSON translations automatically yet; loading them for the DataViews list is a follow-up.

## Source strings that are not English or have typos (not changed in code)

The English source was left untouched (changing a msgid would orphan existing translations); translators used the intended meaning. Fix these in code in a follow-up.

| msgid | Problem |
|---|---|
| extend WP in various ways with simple UI | lowercase 'extend WP' used as a verb; translated as a verb phrase |
| Enable recenlty seen functionality for | typo: 'recenlty' (recently) |
| Enable recenlty seen functionality for the selected post types. You can access recently se | typo: 'recenlty' (recently) |
| Statuses for the content type, seperated by comma. Leave empty for the defaults (public/pr | typo: 'seperated' (separated) |
| Missing fields  | trailing space kept; looks like a truncated label |
| Not saved  | trailing space kept; looks like a truncated label |
| Edit | translator hint mentions %s but the string has no placeholder |
| New Item | translator comment mentions %s but the string has no placeholder |
| At least one item id is required. | none |
| Post Types | duplicate concept with i=268 'Post types' (case only) |
| Attributes | none; but 223 'like min=0 / onchange=action etc' is a lowercase fragment |
| If you select roles here, the field will be not editable to them | grammar: 'will be not editable' (will not be editable) |
| Seperated with (,) comma | typo: 'Seperated' (Separated) |
| If you want to get all the variables at once you can use the function <b>awm_get_library_v | unclosed <b> tag in English; kept as is |
| You can use the filter 'awm_create_library_filter', with variables:$metas, $awm_field_id w | stray closing </div></div> in English; kept as is |
| Ewp Dynamic block %s | inconsistent capitalization of brand 'Ewp' (EWP) |
| Post type(s) Content | awkward '(s)' pattern, rendered as plural 'tipi di post' |
| Ewp Content | inconsistent capitalization of brand 'Ewp' (EWP) |
| Ewp Content Types | inconsistent capitalisation 'Ewp' vs 'EWP' |
| Block creation | ref path uses 'gutenburg' (typo for Gutenberg) |
| If you leave empty. the id of the field will be used | period instead of comma after 'empty' |
| Import failed — all changes have been rolled back. | translator comment mentions version placeholders but the string has none |
| Javascript trigger event after results  | trailing space kept; wording unclear |
| ?<strong>ewp_</strong>query_key=value&<strong>ewp_</strong>query_key2=value2 | unescaped & in HTML; code sample kept identical |
| How to user the search filter | typo: 'user' should be 'use' |
| Use the shortcode ... does not exists | grammar: 'does not exists' (does not exist) |
| Orientation | none (ok) |
| The meta key to order by (if meta type != none | unbalanced parenthesis in English: '(if meta type != none' |
| Count every registered ewp-* ability. | translator comment mentions %s but the string has no placeholder |
| Deleted %1$d log entr(y/ies) owned by %2$s. | plural built with 'entr(y/ies)' instead of ngettext; rendered as 'voce/i' |
| %d filter(s) | plural built with '(s)' instead of ngettext; rendered 'filtro/i' |
| Deleted %1$d leftover row(s) from %2$s. | plural built with 'row(s)' instead of ngettext; Italian keeps neutral form |
| The item id. | translator hint mentions %s but the string has no placeholder |
| Create a new row of a content type. Meta keys must match the field keys reported by list-c | grammar: 'content type first registered status' missing possessive |
| One page of %s rows for a DataViews view ... | translator hint says %s is a page title but it is the content type name |
| Ids of the items to delete, comma separated. | translator hint mentions %s but the string has no placeholder |
| Create a custom field group. awm_fields lists the fields themselves, each needing a key, a | awkward English ('that position own settings', 'then flush nothing'); meaning translated |
| Create a post type. post_name is the slug, and the registered name becomes prefix_post_nam | grammar: 'args lists the WordPress supports features' |
| Disable gutenburg | typo: 'gutenburg' (Gutenberg) |
| With front (taxonomy_label) | unclear label 'With front (taxonomy_label)'; kept literal |
| Desription | typo: 'Desription' (Description) |
| if you create ewp_{taxonomy_name}.php it will be used. ... | starts lowercase and 'If none' is a fragment; translated as intended |
| Type at least %d character to search. | none; French has nplurals=2 with 0 and 1 both singular, which differs from English for 0 |

## Ambiguous strings

Short, context-free or jargon strings flagged by two or more of the five translation passes (the full per-language lists were reviewed; these are the most ambiguous). Alternatives are those suggested by the translators.

| msgid | file:line | el | fr_FR | it_IT | de_DE | nl_NL | Alternatives / note |
|---|---|---|---|---|---|---|---|
| Modal | includes/classes/ewp-fields/ewp_field_functions.php:361 | Αναδυόμενο παράθυρο | Modale | Modale | Modal | Modal | (el) Παράθυρο διαλόγου / Modal |
| Repeater | includes/classes/ewp-fields/ewp_field_functions.php:355 | Επαναλαμβανόμενο πεδίο | Répéteur | Repeater | Repeater | Repeater | (el) Repeater / Επαναλήπτης |
| Row | includes/classes/ewp-field-engine/types/class-repeater-field.php:197 | Γραμμή | Ligne | Riga | Zeile | Rij | (el) Σειρά |
| Thumb | includes/classes/ewp-gallery/class-ewp-gallery.php:280 | Μικρογραφία | Miniature | Miniatura | Vorschaubild | Miniatuur | (el) Thumbnail |
| Behaviour | includes/classes/ewp-logger/class-ewp-logger-viewer.php:152 | Συμπεριφορά | Comportement | Comportamento | Verhalten | Gedrag | (el) Αποτέλεσμα |
| Level | includes/classes/ewp-logger/class-ewp-logger-viewer.php:166 | Επίπεδο | Niveau | Livello | Stufe | Niveau | (el) Στάθμη |
| Char | includes/classes/ewp-search-filter/class-wp-search.php:803 | Χαρακτήρες | Caractères | Carattere | Zeichen | Tekst | (el) Κείμενο |
| Draw | templates/fields/map.php:31 | Σχεδίαση | Dessiner | Disegna | Zeichnen | Tekenen | (el) Σχεδίαση/Ζωγραφική |
| Add-ons | includes/classes/ewp-tabbed-layout/class-tabbed-layout.php:116 | Πρόσθετα (Add-ons) | Extensions complémentaires | Add-on | Add-ons | Add-ons | (el) Πρόσθετα |
| Radio | includes/classes/ewp-fields/ewp_field_functions.php:872 | Κουμπί επιλογής | Boutons radio | Radio | Radio-Button | Keuzerondje | (el) Radio |
| Render callback | includes/classes/ewp-gutenburg/class-register.php:100 | Συνάρτηση απόδοσης (render callback) | Fonction de rappel de rendu | Callback di rendering | Render-Callback | Render-callback | (el) Callback απόδοσης |
| Namespace | includes/classes/ewp-gutenburg/class-register.php:132 | Χώρος ονομάτων (namespace) | Espace de noms | Namespace | Namespace | Naamruimte | (el) Namespace |
| Option | includes/classes/ewp-logger/class-ewp-logger.php:950 | Επιλογή | Option | Opzione | Option | Optie | (el) Ρύθμιση |
| Clone | templates/fields/repeater-actions.php:25 | Κλωνοποίηση | Cloner | Clona | Klonen | Klonen | (el) Αντιγραφή |
| from | assets/js/modules/ewp-dataviews-list.js:93 | από | de | da | von | van | (el)  |
| All | examples/field-examples.php:153 | Όλα | Tous | Tutti | Alle | Alle | (el) Όλες/Όλοι |
| Parent | includes/classes/awm-content-db-api/custom-content/class-ui.php:128 | Γονικό στοιχείο | Parent | Genitore | Übergeordnet | Bovenliggend | (fr_FR) Parente, Emplacement parent |
| Hash | includes/classes/awm-list-tables/class-list-form.php:654 | Hash | Hash | Hash | Hash | Hash | (fr_FR) Empreinte, Hachage |
| Embeds | includes/classes/ewp-gutenburg/class-register.php:126 | Ενσωματώσεις | Contenus embarqués | Contenuti incorporati | Einbettungen | Insluitingen | (fr_FR) Médias embarqués, Intégrations |
| Owner | includes/classes/ewp-logger/class-ewp-logger-viewer.php:114 | Κάτοχος | Propriétaire | Proprietario | Eigentümer | Eigenaar | (fr_FR) Source, Émetteur |
| Finish | templates/fields/map.php:33 | Ολοκλήρωση | Terminer | Termina | Fertig | Voltooien | (fr_FR) Finir, Fermer le polygone |
| Clear | templates/fields/map.php:34 | Εκκαθάριση | Effacer | Cancella | Leeren | Wissen | (fr_FR) Vider, Supprimer |
| Context | includes/classes/ewp-fields/ewp_field_functions.php:679 | Περιβάλλον | Contexte | Contesto | Kontext | Context | (el) Πλαίσιο, Context |
| Editor | includes/classes/ewp-logger/class-ewp-logger-viewer.php:169 | Συντάκτης | Éditeur | Editor | Redakteur | Redacteur | (el) Επεξεργαστής |
| « prev | templates/frontend/search/results_pagination.php:41 | « προηγ. | « préc. | « prec. | « zurück | « vorige | (el) « Προηγούμενο |
| See all | includes/classes/awm-list-tables/class-list-form.php:550 | Προβολή όλων | Tout voir | Mostra tutti | Alle anzeigen | Alles bekijken | (fr_FR) Voir tout, Afficher tout |
| Update | includes/classes/awm-list-tables/class-list-form.php:634 | Ενημέρωση | Mettre à jour | Aggiorna | Aktualisieren | Bijwerken | (fr_FR) Actualiser |
| field | includes/classes/ewp-field-engine/data/class-field-preparer.php:127 | πεδίο | champ | campo | Feld | veld | (fr_FR) - |
| Select | includes/classes/ewp-fields/ewp_field_functions.php:868 | Επιλογή | Liste déroulante | Select | Auswahl | Keuzelijst | (fr_FR) Sélection, Select |
| title | includes/classes/ewp-wp-content/class-wp-content.php:262 | title | titre | titolo | title | title | (fr_FR) Keep the English WordPress support slugs unchanged |
| view more | templates/frontend/search/result.php:14 | δείτε περισσότερα | voir plus | vedi altro | mehr anzeigen | meer bekijken | (fr_FR) en savoir plus, voir plus |
| Applies to | assets/js/modules/ewp-dataviews-list/filter-widget.js:86 | Ισχύει για | S’applique à | Si applica a | Gilt für | Is van toepassing op | (fr_FR) Concerne |
| Exclusive "All" tab | includes/classes/ewp-search-filter/functions.php:58 | Αποκλειστική καρτέλα «Όλα» | Onglet « Tous » exclusif | Scheda "Tutti" esclusiva | Exklusiver Tab „Alle“ | Exclusieve tab "Alle" | (it_IT) Opzione "Tutti" esclusiva |
| Ability write | includes/classes/ewp-abilities/class-ewp-abilities.php:275 | Εγγραφή δυνατότητας | Capacité d’écriture | Scrittura abilità | Ability-Schreibzugriff | Ability schrijven | (it_IT) Abilità di scrittura |
| Post Types | includes/classes/ewp-field-engine/data/class-object-types.php:109 | Τύποι άρθρων | Types de publication | Tipi di post | Beitragstypen | Berichttypen | (el) Τύποι περιεχομένου |
| Class | includes/classes/ewp-fields/ewp_field_functions.php:302 | Κλάση | Classe | Classe | Klasse | Klasse | (el) Τάξη, Class |
| Side | includes/classes/ewp-fields/ewp_field_functions.php:684 | Πλάι | Latéral | Laterale | Seitenleiste | Zijkant | (el) Πλευρά, Πλαϊνό |
| User cap | includes/classes/ewp-fields/ewp_field_functions.php:721 | Δικαίωμα χρήστη | Capacité utilisateur | Capacità utente | Benutzerberechtigung | Gebruikersbevoegdheid | (el) Capability, Δυνατότητα |
| Select box | includes/classes/ewp-fields/ewp_field_functions.php:893 | Λίστα επιλογής | Boîte de sélection | Casella di selezione | Auswahlfeld | Selectievak | (el) Πλαίσιο επιλογής |
| Async | includes/classes/ewp-search-filter/class-wp-search.php:646 | Ασύγχρονα | Asynchrone | Asincrono | Asynchron | Asynchroon | (el) Async |
| Pagination | includes/classes/ewp-search-filter/class-wp-search.php:730 | Σελιδοποίηση | Pagination | Paginazione | Paginierung | Paginering | (el) Σελίδες |
| Apply | assets/js/modules/ewp-dataviews-list/filter-widget.js:101 | Εφαρμογή | Appliquer | Applica | Anwenden | Toepassen | (el) Εφαρμογή (απόδοση) |
| Ability %1$s executed (%2$s) | includes/classes/ewp-abilities/class-ewp-abilities-audit.php:76 | Η δυνατότητα %1$s εκτελέστηκε (%2$s) | Capacité %1$s exécutée (%2$s) | Abilità %1$s eseguita (%2$s) | Ability %1$s ausgeführt (%2$s) | Ability %1$s uitgevoerd (%2$s) | (el) Ικανότητα |
| Loading... | examples/dynamic-asset-loader-example.php:76 | Φόρτωση... | Chargement... | Caricamento... | Wird geladen... | Bezig met laden... | (fr_FR) En cours de chargement... |
| failed | includes/classes/ewp-abilities/class-ewp-abilities-audit.php:78 | απέτυχε | échec | non riuscita | fehlgeschlagen | mislukt | (fr_FR) échoué, a échoué |
| Submit | includes/classes/ewp-fields/ewp_field_functions.php:1044 | Υποβολή | Envoyer | Invia | Senden | Verzenden | (fr_FR) Valider, Soumettre |
| Compare function | includes/classes/ewp-search-filter/functions.php:116 | Συνάρτηση σύγκρισης | Fonction de comparaison | Funzione di confronto | Vergleichsfunktion | Vergelijkingsfunctie | (fr_FR) Opérateur de comparaison |
| Parent %s | includes/classes/ewp-wp-content/class-wp-content-installer.php:432 | Γονικό %s | %s parent | %s genitore | Übergeordnet %s | Bovenliggend %s | (fr_FR) %s parente |
| Toggle all | includes/classes/ewp-search-filter/functions.php:57 | Εναλλαγή όλων | Tout basculer | Attiva/disattiva tutti | Alle umschalten | Alles omschakelen | (it_IT) Inverti tutti |
| Args | includes/classes/ewp-wp-content/class-wp-content.php:259 | Παράμετροι (Args) | Arguments | Argomenti | Argumente | Args | (it_IT) Args |
| With front (taxonomy_label) | includes/classes/ewp-wp-content/class-wp-content.php:288 | Με front (taxonomy_label) | Avec préfixe (taxonomy_label) | Con front (taxonomy_label) | Mit Front (taxonomy_label) | Met front (taxonomy_label) | (it_IT) Con prefisso front |
| Showing %1$s of %2$s | templates/frontend/search/results_header.php:18 | Εμφάνιση %1$s από %2$s | Affichage de %1$s sur %2$s | Visualizzati %1$s di %2$s | %1$s von %2$s werden angezeigt | %1$s van %2$s weergegeven | (it_IT) Visualizzazione di %1$s di %2$s |
| field group | includes/classes/ewp-surfaces/resources/class-fields-resource.php:59 | ομάδα πεδίων | groupe de champs | gruppo di campi | Feldgruppe | veldgroep | (it_IT) libreria di campi |
| Sidebar for %s | includes/classes/ewp-wp-content/class-wp-content-installer.php:288 | Πλευρική στήλη για %s | Barre latérale pour %s | Barra laterale per %s | Seitenleiste für %s | Zijbalk voor %s | (it_IT) Sidebar per %s |
