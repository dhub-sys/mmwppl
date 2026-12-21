=== Elegant Menus for YOOtheme ===
Contributors: dazzlink
Tags: menu, burger, off-canvas, yootheme, animation
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 1.13.2
License: GPLv2 or later

Burger, fullscreen and drawer menus with multi-level submenus, elegant animation presets and full colour control. YOOtheme Pro element, widget and shortcode.

== Description ==

* Layouts: full modal (fullscreen), centred modal window, off-canvas left/right (flush or floating)
* 10 opening animations, 7 item entrances, 8 hover effects, 7 burger morphs
* Background image, call-to-action button, 14 quick styles including 4 for aviation / flight schools
* Unlimited submenu levels: drill-down panels or accordion
* Colours, gradients, glass blur, typography, alignment, numbering
* Six one-click quick styles and a live preview in the editor
* YOOtheme Pro builder element, widget for header/navbar positions, [elegant_menu id="…"] shortcode
* Accessible: focus trap, Esc, aria attributes, reduced-motion support

== Changelog ==

= 1.13.2 =
* New navbar settings: corner radius of the item hover background in the dropdown columns, and the text case of the column headings (uppercase, as written, capitalised).

= 1.13.1 =
* Fix: with a dark YOOtheme navbar, the first dropdown column took the theme's light link colour and showed only on hover.

= 1.13.0 =
* Dropdown width setting: Follow YOOtheme (full width when the YOOtheme navbar uses a dropbar, with the list under its item; otherwise under the item), always full width, always under the item, or as the dropdown style. Columns and mega also work under the item.
* New architectural looks: Atelier, Vellum, Plan Noir, Section Line; the existing ones are lighter.
* New opening animation "Drafting": a hairline sweeps across and draws the panel.
* Finer dimension-line ticks.
* Joomla: architectural edition without the aviation looks, the plane hover and its settings; "Flight" becomes the dimension line.

= 1.12.1 =
* Joomla: the "Menu layout" setting is stored as yem_layout, since Joomla's own module Layout field (Advanced tab) used the same name and overwrote it on save.
* Joomla: with no menu chosen, the module shows the site's main menu (the one holding the Home page). If nothing can be shown, people who can edit modules see a short notice saying why.

= 1.12.0 =
* Architecture & engineering looks: Drafting Table, Graphite Studio, Blueprint, Raw Concrete.
* "Dimension" hover (a dimension line with end ticks) for menus, the navbar module and YOOtheme's own navbar (Settings: Line style), plus the yem-dim-link class for links and buttons.
* Drafting frame: construction lines past the corners with dots, drawn in when the panel or a dropdown opens.
* Background pattern: grid, blueprint, dot grid or hatch, with strength.

= 1.11.9 =
* Joomla: the module and plugin register their own namespace, so they no longer fail with "Class ... not found" when the autoload cache is not updated after install.

= 1.11.8 =
* Navbar menu: while a dropdown is open, the header's stacking context is raised to the dropdown z-index, so dropdowns cover sticky page sections. It is restored when the dropdown closes.

= 1.11.7 =
* Navbar menu: new setting "Dropdown z-index" for the submenus.

= 1.11.6 =
* Navbar menu: the extra left / right space is now added to the item's own padding. YOOtheme styles that draw item dividers with an inset shadow keep the divider on the edge of the hover / active background.

= 1.11.5 =
* Navbar menu: "Extra left / right space of top-level items" no longer moves the menu. The words stay where YOOtheme places them and only the item backgrounds grow outwards.

= 1.11.4 =
* Navbar menu: new setting "Extra left / right space of top-level items", which also widens tile-style item backgrounds.
* Navbar menu: new setting "Top-level flight: where the plane lands". "At the end of the word" keeps the plane inside the item. Plane distances now ignore item borders.

= 1.11.3 =
* Flight plan columns: from the 2nd submenu on, long lists are laid out in several balanced columns. New setting "Items per column" (default 6, 0 = one column).

= 1.11.2 =
* Navbar dropdowns: the whole item row (not only its text) plays the hover effect and opens the link.
* Flight plan columns: removed the small plane at the arrow of the open item; the arrow stays, in the hover colour.

= 1.11.1 =
* Navbar menu: the position in the header follows the YOOtheme customizer header layout (Horizontal Left / Center / Right / Justify, Stacked…).
* Split layouts (Horizontal Center Logo, Stacked Center Split) share the items on both sides of the logo.
* New "Position in the header" setting to choose the position by hand.

= 1.11.0 =
* Visibility with YOOtheme's breakpoints (Visible from / Hidden from Small, Medium, Large, X-Large, or a custom width). The old px setting is migrated.
* New menu type "Navbar menu with dropdowns" for the desktop header, with 4+ levels in four dropdown styles: Flight plan columns, Drill-down, Cascade and Mega menu.
  * Dropdown animations: Glide, Fade, Slide and Curtain.
  * Hover or click, and touch friendly.
  * Can replace YOOtheme's desktop menu.
  * Top level follows the YOOtheme navbar style, with the Flight nav line.
  * Item descriptions and a featured card.
  * Keyboard navigation and RTL support.

= 1.10.0 =
* New Elegant Menus > Settings page with "Navbar flight hover": the Flight hover as the nav line of the theme's desktop navbar (YOOtheme / UIkit .uk-navbar-nav). It has an optional colour, space under the text, and a parked plane on the current item.
* RTL support (e.g. Arabic via Weglot):
  * The plane flies right to left, mirrored, in the menu, on yem-flight-link and in the navbar. Underline, strike and contrail follow.
  * Text aligns to the start and submenu icons sit at the far end. Drill-down and slide / shift hovers are mirrored.
  * An off-canvas opens on the side of its burger.

= 1.9.0 =
* New "yem-flight-link" class: the menu's Flight hover (plane drawing the underline) for any link or button on the site, e.g. a YOOtheme Button element (Advanced > Class). Active/current links keep the plane parked. CSS only, no script.

= 1.8.5 =
* Flight, active item: the parked plane and its line now follow the panel. They stay hidden while it opens, fly in right after the item's text has arrived (same stagger as the items), and roll up / fade out together with the items when it closes.

= 1.8.4 =
* Flight hover: the current page's item (and its parent) shows the underline with the plane parked at its end; hovering it replays the flight.

= 1.8.3 =
* Hovering a submenu icon now plays the item's hover effect too (Flight, Roll, Underline, Contrail, Shift, Dim, colour), still drawn under the text only.

= 1.8.2 =
* New "Blur applies to" setting (Colours): blur behind the off-canvas / modal panel and the rest of the page, or only behind the menu panel.

= 1.8.1 =
* "Open below the navbar": the browser scrollbar stays in place while the menu is open, so the panel lines up with the header instead of covering the scrollbar area. The page is still locked (wheel, touch and keyboard); the menu itself scrolls when it is taller than the screen.

= 1.8.0 =
* New "Open below the navbar" option: the menu opens under the header, which stays visible, and the burger itself morphs into the close X in the same spot (its label swaps to the close text). Works with sticky headers, on mobile and in the live preview.

= 1.7.0 =
* Admin redesign: clearer pill tabs in a sticky bar, Quick styles as the first tab, and the live preview opens on top of the page from the burger "Preview" button (top right). Esc closes the menu, then the preview.
* Fields no longer overlap at any screen width.
* Separate font weight for submenu items.
* Separate space between items for menu and submenu (up to 60px); items with a submenu icon are no longer taller than the others.

= 1.6.0 =
* New "Left / right padding" setting for the menu panel (0 = automatic, capped on phones).
* New "Indicator position": submenu icons sit at the far edge in one aligned column (default), or next to the text as before.

= 1.5.0 =
* Flight hover: the plane flies just ahead of the line, which trails behind it like an exhaust.
* Off-canvas / modal width in pixels or in % of the screen width.
* New "Vertical alignment" (Top, Middle, Bottom) for the menu inside the panel.
* Fix: with Card glide the close button was placed off-screen.

= 1.4.2 =
* Glass background: "Background opacity" (now 0–100%) and "Background blur (glass)" sit together in the Colours tab.
* With opacity below 100% the coloured accent layers fade out once the panel is open, so only the translucent, blurred background stays (off-canvas, modal and full screen).
* Split animation: a single blur and no seam in glass mode.

= 1.4.1 =
* Flight hover: smaller plane, flying a little above the underline.
* Flight hover: hovering again before the line has rolled back now restarts plane and line together (the plane no longer drops onto the line).

= 1.4.0 =
* New opening animation "Card glide": the whole panel glides in as a card with a light sheen. Ideal for floating off-canvas with rounded corners and for the centred modal.
* Circle reveal uses a single circle in floating off-canvas and modal panels (no more two growing circles at rounded corners).
* Flight hover: new default plane icon, plus your own SVG plane (paste the code or pick a .svg file), with rotation, size and tint/original colours. Uploaded SVGs are sanitized (scripts, event handlers and external references removed).

= 1.3.0 =
* New burger position "Inside the YOOtheme navbar": vertically centred, scrolls and sticks with the navbar, follows the desktop/mobile header.
* Burger can follow the YOOtheme navbar style (toggle colours, hover, height, transparent and sticky header).
* Option to hide YOOtheme's own menu burger.
* Site-wide display uses the navbar automatically when YOOtheme is active.

= 1.2.0 =
* New: "Show on every page automatically" – no widget or shortcode needed.
* Translation plugins (Weglot, WPML…): roll hover and screen-reader labels are now real text, menu items pass through wp_nav_menu_objects, shortcodes such as [weglot_switcher] work in the menu footer.

= 1.1.0 =
* New: layout choice – fullscreen, centred modal, off-canvas left/right, floating off-canvas.
* New: Horizon and Slide animations, Climb entrance, Flight and Contrail hover effects.
* New: background image with slow zoom and blending, call-to-action button.
* New: eight quick styles, four of them for pilot academies (Captain's Gold, Flight Deck, Clear Skies, Night Radar).
* Smoother motion: GPU-only circle and diagonal reveals, Silk/Glide easings, softer item entrances and lighter exits.
* Drawer animations from 1.0 are migrated to the off-canvas layout automatically.

= 1.0.0 =
* First release.
