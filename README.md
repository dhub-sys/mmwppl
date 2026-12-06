# Elegant Menus for YOOtheme

Ένα WordPress plugin που προσθέτει μενού με burger icon, πολλά επίπεδα υπομενού και κομψά animations σε sites με **YOOtheme Pro**. Δουλεύει και με οποιοδήποτε άλλο theme μέσω widget ή shortcode.

## Δυνατότητες

- **Πολλά διαφορετικά μενού (styles).** Κάθε style είναι ξεχωριστή εγγραφή στο *Elegant Menus* του admin, με δικά του χρώματα, animation και WordPress μενού. Υπάρχει και Duplicate.
- **4 layouts:** Full modal (όλη η οθόνη), κεντραρισμένο modal παράθυρο, Off-canvas δεξιά και Off-canvas αριστερά. Το off-canvas μπορεί να είναι κολλητό στην άκρη ή «floating» (αιωρούμενη κάρτα με στρογγυλεμένες γωνίες). Ρυθμίζονται πλάτος και ακτίνα γωνιών.
- **10 animations ανοίγματος, που δουλεύουν σε κάθε layout:** Circle reveal (ξεκινά από το burger), Horizon (μια γραμμή ορίζοντα ισιώνει και ανοίγει), Curtain, Slide, Layers, Split, Diagonal, Iris, Frosted glass, 3D flip.
- **7 τρόποι εισόδου των items:** Mask, Climb (ανεβαίνουν με κλίση και ισιώνουν), Fade up, Slide, 3D rotate, Blur, Scale.
- **8 hover effects:** Text roll, Flight (ένα αεροπλανάκι σχεδιάζει την υπογράμμιση), Contrail, Underline, Strike, Shift, Dim others, Colour.
- **Εικόνα φόντου** με αργό zoom και blending (π.χ. tinted στο χρώμα του φόντου), καθώς και **κουμπί CTA** (filled, outline ή link).
- **Ομαλή κίνηση:** οι μεγάλες επιφάνειες κινούνται μόνο με transform και opacity (GPU), με easings Silk και Glide. Τα items μπαίνουν αργά και φεύγουν γρήγορα.
- **7 μορφές burger → X:** Classic, Squeeze, Spin, Elastic, Twist, Minimal, Asymmetric, με προαιρετικό σχήμα (κύκλος, rounded, square) και label (π.χ. «Menu» / «Close»).
- **Απεριόριστα επίπεδα υπομενού** σε δύο τρόπους:
  - **Drill-down:** κάθε επίπεδο γλιστράει σαν ξεχωριστό panel, με Back και τίτλο του γονέα.
  - **Accordion:** τα επίπεδα ανοίγουν στη θέση τους.
- **Χρώματα:** φόντο, δεύτερο φόντο / gradient (linear ή radial), opacity, accent layer, κείμενο, hover, τρέχουσα σελίδα, υπομενού, muted, burger κλειστό/ανοιχτό, overlay για drawers. Επίσης backdrop blur για glass εφέ.
- **Τυπογραφία:** font family, μέγεθος για desktop και mobile (κλιμακώνεται ομαλά), μέγεθος υπομενού, weight, letter-spacing, line-height, text-transform, στοίχιση και αρίθμηση 01/02 σε editorial στυλ.
- **14 έτοιμα Quick styles** με ένα κλικ:
  - *Aviation:* Captain's Gold, Flight Deck, Clear Skies, Night Radar.
  - *General:* Noir & Gold, Ivory Editorial, Midnight Glass, Blush Off-canvas, Electric Layers, Emerald Split, Monochrome Modal, Aurora, Terracotta, Sorbet.
- **Live preview στο admin** που ανανεώνεται με κάθε αλλαγή, με προβολή desktop, tablet και mobile.
- **Προσβασιμότητα:** `aria-expanded`, dialog με focus trap, Esc (γυρίζει ένα επίπεδο πίσω και μετά κλείνει), επιστροφή του focus στο burger, `inert` όταν είναι κλειστό, υποστήριξη `prefers-reduced-motion`.
- **Καμία εξάρτηση:** vanilla JS (~13 KB, χωρίς minify) και CSS που βασίζεται σε custom properties.

## Εγκατάσταση

1. Στο GitHub πάτα *Code → Download ZIP* και ανέβασε το αρχείο από *Plugins → Add New → Upload Plugin* (ή αντίγραψε τον φάκελο στο `wp-content/plugins/`).
2. Ενεργοποίησε το **Elegant Menus for YOOtheme**.
3. Φτιάξε (ή χρησιμοποίησε) ένα μενού στο *Appearance → Menus*. Τα εμφωλευμένα items γίνονται υπομενού.
4. Πήγαινε στο *Elegant Menus → Add menu style*, διάλεξε το μενού και ένα Quick style, ρύθμισε όσα θέλεις και πάτα **Publish**.

## Ιδέα: website ακαδημίας πιλότων

| Style | Χαρακτήρας | Πού ταιριάζει |
|---|---|---|
| **Captain's Gold** | Navy και χρυσό σιρίτι, όπως η στολή κυβερνήτη. Ανοίγει με Horizon, τα items μπαίνουν με Climb, και στο hover ένα αεροπλανάκι σχεδιάζει τη γραμμή. Κεφαλαία με αραιό letter-spacing και αρίθμηση. | Κεντρικό μενού, premium αίσθηση |
| **Flight Deck** | Πορτοκαλί του πιλοτηρίου (amber) σε νυχτερινό μπλε, floating off-canvas. | Site με πολλές σελίδες σπουδών (PPL, CPL, ATPL) |
| **Clear Skies** | Φωτεινός ουρανός, circle reveal. | Φιλικό site για discovery flights |
| **Night Radar** | Πράσινο radar και monospace γραμματοσειρά, off-canvas αριστερά, accordion. | Τεχνικό ή νυχτερινό ύφος, simulators |

Προτάσεις:
- Βάλε φωτογραφία πιλοτηρίου ή διαδρόμου στο σούρουπο ως **Background image** με *Tinted* blending και ένταση 25–35%.
- Πρόσθεσε κουμπί **CTA** «Κλείσε πτήση γνωριμίας» ή «Book a discovery flight».
- Στο **Footer** βάλε το αεροδρόμιο βάσης (π.χ. LGAV), τηλέφωνο και email.
- Οργάνωσε το μενού σε επίπεδα, π.χ. *Εκπαίδευση → PPL / CPL / ATPL / Type rating*, *Στόλος*, *Εκπαιδευτές*, *Admissions*, *Επικοινωνία*. Με drill-down κάθε επίπεδο γλιστράει σαν ξεχωριστή οθόνη.

## Τοποθέτηση στο YOOtheme

| Τρόπος | Πώς |
|---|---|
| **Builder element** | Στον YOOtheme page builder πρόσθεσε το element **Elegant Menu** (ομάδα *Elegant Menus*) και βάλε το ID του style. |
| **Header / Navbar** | *Appearance → Widgets* (ή *YOOtheme → Layout → Widgets*): πρόσθεσε το widget **Elegant Menu** σε θέση όπως `header`, `navbar` ή `toolbar-right`. |
| **Shortcode** | `[elegant_menu id="12"]`. Με `menu="slug"` χρησιμοποιείς άλλο WordPress μενού με το ίδιο style. |
| **PHP** | `echo do_shortcode('[elegant_menu id="12"]');` |

**Tip:** Αν θέλεις στο desktop το κανονικό navbar του YOOtheme και το burger μόνο σε μικρές οθόνες, βάλε στο *Hide burger from width* την τιμή `960`.

Το panel μεταφέρεται αυτόματα στο `<body>`, οπότε δεν κόβεται από sticky headers ή transforms του YOOtheme.

## JavaScript API

```js
ElegantMenus.open('yem-12-1');   // ID του wrapper .yem
ElegantMenus.close('yem-12-1');
document.addEventListener('yem:open', e => console.log(e.detail.menu));
```

## Δομή αρχείων

```
elegant-menus.php                 κύριο αρχείο plugin
includes/class-yem-settings.php   σχήμα ρυθμίσεων, defaults, sanitize, CSS variables, quick styles
includes/class-yem-renderer.php   HTML από WordPress μενού (απεριόριστο βάθος)
includes/class-yem-plugin.php     post type, assets, shortcode, φόρτωση YOOtheme module
includes/class-yem-admin.php      meta boxes, live preview (AJAX), duplicate, στήλες λίστας
includes/class-yem-widget.php     widget για τις θέσεις του YOOtheme
includes/yootheme/                YOOtheme Pro module + builder element
assets/css|js/                    front-end και admin
```

Για νέο animation: πρόσθεσε μια επιλογή στο `animation` στο `class-yem-settings.php` και τους κανόνες `.yem-anim--<όνομα>` στο `elegant-menus.css`. Υπάρχουν διαθέσιμα τρία layers (`.yem-layer--1/2/3`) μέσα στο `.yem-bg`, που παίρνει αυτόματα το σχήμα του layout (fullscreen, modal ή off-canvas), με καταστάσεις `.is-open` και `.is-closing`. Για ομαλή κίνηση, χρησιμοποίησε μόνο `transform` και `opacity`.

## Απαιτήσεις

WordPress 6.0+, PHP 7.4+, YOOtheme Pro 4.x για το builder element. Το widget και το shortcode δουλεύουν με οποιοδήποτε theme.
