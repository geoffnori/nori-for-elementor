=== Nori for Elementor ===
Contributors: medlgeoff
Donate link: https://ko-fi.com/E6H3280AYK
Tags: elementor, atomic, global classes, animations, design system
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 0.33.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Editable Atomic global classes and variables, plus lightweight animation and interaction modules, for Elementor 4.

== Description ==

Nori gives Elementor 4's Atomic editor a ready-made design system and a set of small, well-behaved interaction modules.

See every class, module and page template, with live demos, at [noriforelement.com](https://noriforelement.com/).

**Classes and variables you can edit**

* 92 global classes: container widths, section spacing, padding and gap scales, borders, buttons (a look, an optional size and shape, plus effects), hover effects, a type scale and text helpers. Widths, padding, gaps, section spacing and type sizes also have their own tablet and mobile values.
* A type scale: display, H1 to H6, subtitle, lead, body, small print, caption, overline and label, all from one body size and ratio you set. Headings shrink on tablet and mobile; the font family stays with your Elementor site settings.
* 34 starter variables: eleven colors, seven border radii and 16 spacing sizes (size variables need Elementor Pro). Classes use them on desktop, so changing a variable updates every class that uses it; tablet and mobile keep their own values.
* Brand presets: set all your colors (and their dark mode values) in one step from six ready-made palettes or from your own brand color. Every preset keeps text and button labels readable.
* Import a group, a single class, or everything. Classes appear in Elementor's class picker like any class you made yourself.
* Edit them in the Elementor editor. Nori notices which classes you changed, never overwrites your edits when importing again, and lets you reset any class to its default.
* Every class name ends in `-np` (for example `gap-s-np`) so it never clashes with classes a site already has.

**Page templates**

* Ten styles to pick from: Studio (quiet and editorial, with large type, lots of white space and hairline rules), Bento (friendly and bold, with rounded tiles in mixed sizes and whole tiles in your accent color), Billboard (poster-sized type and full-width video, with your name across the page and the video playing inside the letters), Lens (refined and full width, with headlines that rise in word by word and a video that opens to the full screen as you scroll), Punch (bold and playful, with thick outlines, a tilted sticker and a ticker of your services), Bloom (soft and warm, with an arch-topped photo, rounded panels and pill buttons), Ledger (tidy and businesslike, with a contact strip, a left rail that labels each section and ruled rows), Field (rugged and outdoorsy, with a dark hero, a pennant badge and a signpost note), Pinboard (handmade and personal, with taped photos, pinned index cards and sticky notes) and Window (modern and app-like, with app windows, quick links and your services as tabs).
* Seventy ready-made pages, seven in each style: Home, Services, About, Our work, Pricing, Book and Contact, shown as a grid of screenshots. One click makes a draft page with sample text.
* Pages are built from twenty sections (hero, services, about, steps, pricing, booking, numbers, logos, reviews, team, profile, gallery, video, questions, call to action, contact, contact form, text, header and footer), made of ordinary Atomic elements and Nori classes, so you can change anything in Elementor. Colors and type follow your brand preset and type scale, in light and dark mode.
* A site header and footer for the whole site, in any style: in Elementor Pro's Theme Builder when you have Pro, or as Elementor templates Nori shows on every page with the Hello Elementor theme. Edit them once and every page changes. When Dark Mode is on, a header you make has a light/dark button.
* Three sections to add over MCP, in every style: Profile (one person's portrait, biography, credentials and license line), Video (a YouTube or Vimeo video, or an MP4, that visitors watch with sound) and Text (a privacy policy, terms or a disclosure, with headings, lists and links).
* A contact form section (name, email, phone, message and up to four questions of your own) made of Elementor Pro's own form fields, which emails the address you give it. Without Elementor Pro the section shows an email button instead.

**Built for MCP**

* Nori is built to be driven over MCP (the Model Context Protocol). On WordPress 6.9 or later it adds twelve abilities that MCP clients, such as AI assistants, can call: check which versions of Elementor, Elementor Pro, Yoast SEO, Hello Elementor and Nori the site runs (read only), list the templates and modules, add the logo, photos, videos and PDFs to the media library, set up the site (starter design system, title, logo, header and footer, home page), apply a brand, set the fonts and type scale, make pages from the templates with your own text, change existing pages in place (one section or the whole page), set each page's SEO title, description and sharing image in Yoast SEO, and switch modules on.
* Only administrators can use them, with an application password. Nori never calls an AI service itself.
* The same abilities are available to any code through WordPress's Abilities API.

**Modules**

Switch on only what you need. Every module has a live preview and settings in WP Admin that set the starting point; colors (and, with Elementor Pro, sizes and timings) become Elementor variables you can fine-tune in the editor. Modules stay idle inside the Elementor editor and respect visitors who prefer reduced motion. When a module uses classes, switching it on adds them to Elementor right away. Switching it off keeps the classes on your elements (they just do nothing), and one button deletes them everywhere.

* Smooth Scroll (Lenis, bundled locally): glide duration presets, wheel speed, touch, anchor offset
* Smart Header: hides on scroll down, returns on scroll up or keyboard focus
* Mobile Menu: a menu button on phones (and optionally tablets) that opens the menu below the header (a rounded card under a rounded header, a full-width sheet under a square one), with keyboard and screen reader support
* Marquee: seamless loop with speed, direction and a pause button; copies are hidden from screen readers and search engines
* Scroll animation, pick one for sections: Slide-Fade-Blur (staggered entrance) or Exit-Fade-Up (scroll-linked fade). Split Reveal, for headlines, works alongside either
* Lightbox for images, MP4, YouTube and Vimeo
* Background Video: makes Elementor's own Background Video element ready for real pages: a tint so text stays readable, tidy play and pause buttons, pausing off screen, a still frame for visitors who prefer less motion, an option to skip video on phones (and for data saver), and video playing inside big letters
* Fit Text: poster-sized headlines that fill their container's width on one line at any screen size, stacking their words on phones when a name is long
* Split Reveal: headlines rise into place word by word as they scroll into view; inside a section Slide-Fade-Blur or Exit-Fade-Up is animating, the words wait for the section to arrive
* Scroll Expand: a framed, rounded panel (a video or a big photo) that opens to the full width of the screen as it scrolls up
* Faded Carousel: an endless carousel from any flexbox, with the center slides in full and faded ones peeking in at the sides. Autoplay, drag, swipe and arrow keys. Use it on every screen size, or only on tablet and mobile so desktop keeps your layout
* Video Carousel: an endless carousel of self-hosted, YouTube or Vimeo videos with arrows and a play button; only the center video plays. Arrow and play button styles, sizes and colors are yours to set, and the colors are Elementor variables too
* Button: Ripple Fill, Button: Border Glow, Button: Sliding Underline, Button: Gradient Shift (a sliding five-color gradient, filled or as an outline) and Button: Text Roll (text and icon roll up on hover)
* Dark Mode: a light/dark switch for visitors (built into the headers Nori makes while it's on, or theme-toggle-np on any button). Everything that uses Nori's color variables follows, it remembers the choice without cookies, never flashes the light page, and the Elementor editor always stays light. Your own Elementor colors can get a dark version too
* Accessibility enhancements (two-tone focus ring, labels for icon-only links)
* Form Spam Protection: stops spam without a CAPTCHA, on Elementor Pro forms and Atomic forms: an invisible honeypot, a signed one-time pass checked by your server, a too-fast-to-be-human check, optional rate and link limits, a test mode, and a log of what was blocked. When someone sends a form, the pass is also kept in a cookie of your own site (nori_ft) for ten minutes; it says nothing about the visitor
* HubSpot Bridge: send Atomic form entries straight to a HubSpot form. Paste the HubSpot embed code; Nori reads the form's fields, gives you a class for your Atomic form and tells you which fields it needs
* Font preconnect for Google Fonts and Adobe Fonts

== Installation ==

1. Install and activate Elementor 4, with the Atomic editor on. Modules work with Elementor 4.0 or later, classes and variables with 4.1.2 or later, and page templates, the header and the footer with 4.3 or later.
2. Upload and activate Nori for Elementor.
3. Go to **Nori** in the WordPress admin menu. On a new site, **Home** offers the whole starter design system in one click: press **Add the starter design system**, then **Save**. Or pick classes and variables one at a time on **Classes** and **Variables**. Under **Motion & effects** and **Forms & site**, switch on the modules you want; their classes are added for you when you save.

== Frequently Asked Questions ==

= What happens to my edits when I import again or update the plugin? =

They are kept. Importing only adds classes that are missing. A plugin update can improve the defaults of classes you never edited; a class you changed stays as you made it. Use **Reset** on a class to go back to its default.

= What happens if I uninstall Nori? =

Nori's settings are removed. The classes and variables stay in Elementor, because your pages use them.

= Why are some variables marked "Needs Elementor Pro"? =

Elementor only offers size variables (used for the border radius set) with Elementor Pro.

= How does the HubSpot Bridge work? =

Paste a HubSpot form's embed code under **Forms & HubSpot** (open the HubSpot Bridge card). Nori reads the form's fields from HubSpot and creates a class such as `hs-bridge-a1b2c-np`. Add it to an Atomic form. Your form's fields must match the HubSpot form: for each HubSpot field, add an input of the right kind and set its ID (Settings > ID) to the HubSpot field name, for example `email`. Every required HubSpot field needs its input, or HubSpot rejects the entry. On submit the entry goes to HubSpot first, with the visitor's HubSpot tracking cookie; when HubSpot accepts it, Elementor sends its email and shows the success message. No HubSpot API key is needed, and WordPress never stores what visitors type. The Atomic form needs Elementor Pro.

= Does Nori work with MCP and AI assistants? =

Yes, on WordPress 6.9 or later. Nori's MCP server is at `/wp-json/nori/mcp`. It needs an MCP server in WordPress: switch on Elementor's MCP in Elementor's settings (Elementor 4.4 and later), or install the WordPress MCP Adapter plugin. Then create an application password for an administrator (Users > Profile > Application passwords; the site needs HTTPS) and add the server to your AI client with that username and password. The client can then check which versions of Elementor, Elementor Pro, Yoast SEO, Hello Elementor and Nori the site runs (read only), set up the design system, make and change pages from the templates and set SEO. Pages are made as drafts unless it's asked to publish.

== External services ==

Nori itself sends nothing to Nori or anyone else, with one exception for MCP clients (below). A few optional modules connect to outside services, only when you switch them on and use them:

* **HubSpot (HubSpot Bridge module).** Used to send your Elementor form entries to your HubSpot form.
  * When you set up a bridge in WP Admin, your server and your browser read the form's public definition (field names, labels, required fields and privacy settings) from forms.hsforms.com (or your region's forms-<region>.hsforms.com). The request your server makes includes your site's address. You can also send one test entry to api.hsforms.com (or api-<region>.hsforms.com).
  * When a visitor submits a bridged form, their browser sends the entry to api.hsforms.com (or api-<region>.hsforms.com): the fields on the form (for example name and email), the page URL and title, the HubSpot tracking cookie (hubspotutk) if the visitor has one, and any utm_*/gclid values in the page URL. With the module's Respect privacy choices setting on (the default), the cookie is left out when the visitor has opted out: Global Privacy Control, declining HubSpot's cookie banner, or no marketing consent in a consent plugin that uses the WP Consent API.
  * HubSpot terms: https://legal.hubspot.com/terms-of-service · Privacy policy: https://legal.hubspot.com/privacy-policy
* **Files you ask for (MCP abilities).** nori/add-image downloads an image, a video or a PDF from the https address the administrator's MCP client gives it, into your media library. Nothing about your site is sent beyond a normal web request.
* **Google Fonts and Adobe Fonts (Font Preconnect module).** Adds preconnect hints so visitors' browsers open a connection to fonts.googleapis.com / fonts.gstatic.com or use.typekit.net / p.typekit.net a little earlier. Nori loads no fonts itself; your theme or Elementor decides which fonts load. The browser's normal request data (IP address, user agent) goes to those hosts.
  * Google: https://policies.google.com/terms · https://policies.google.com/privacy
  * Adobe: https://www.adobe.com/legal/terms.html · https://www.adobe.com/privacy/policy.html
* **YouTube and Vimeo (Lightbox and Video Carousel modules, and the Video section, which uses Lightbox).** Only for videos you add to your pages. The player loads from www.youtube-nocookie.com or player.vimeo.com when a visitor presses play. In the Video Carousel, YouTube poster images load with the page from i.ytimg.com.
  * YouTube: https://www.youtube.com/t/terms · https://policies.google.com/privacy
  * Vimeo: https://vimeo.com/terms · https://vimeo.com/privacy
* **Google Calendar, Calendly and Mindbody (Booking section).** Only when you add a Booking section and give it your own booking page or Mindbody widget id. The page then shows that booking calendar: visitors' browsers load it from calendar.google.com, calendly.com or brandedweb.mindbodyonline.com (Mindbody's widget script) when they open the page, and what they enter to book goes to that service. Nothing is sent when you build the section.
  * Google: https://policies.google.com/terms · https://policies.google.com/privacy
  * Calendly: https://calendly.com/legal/customer-terms-conditions · https://calendly.com/legal/privacy-notice
  * Mindbody: https://www.mindbodyonline.com/company/legal/terms-of-service · https://www.mindbodyonline.com/company/legal/privacy-policy

== Source Code ==

Nori for Elementor is open source. The development repository and full source code are publicly hosted and maintained at:
https://github.com/geoffnori/nori-for-elementor

Nori's own JavaScript (assets/admin/app.js and the module scripts) is handwritten, human-readable vanilla JavaScript, shipped exactly as written: no build step, bundler or minification. The one minified file is the bundled Lenis library (assets/vendor/lenis/lenis.min.js); its source is linked under Third-party code.

== Third-party code ==

* Lenis Smooth Scroll (v1.1.14) by darkroom.engineering, MIT License: https://github.com/darkroomengineering/lenis
  Bundled locally for privacy and offline reliability in assets/vendor/lenis.

== Screenshots ==

1. Home: your design system at a glance, with a shortcut into each part.
2. Page templates in ten styles, made as drafts you edit in Elementor.
3. Colors and dark mode: pick the kind of site and start from a brand preset.
4. The type scale: 14 type classes from one body size and one ratio.
5. Every class Nori adds to Elementor, where it's used, and whether you've edited it.
6. Button effects, each its own module with a live preview.

== Changelog ==

= 0.33.0 =
* New: Over MCP, a Profile section for one person, like a doctor, an agent or an owner: a portrait shown whole, a short biography, credentials and a license line.
* New: Over MCP, a Video section for a YouTube or Vimeo video, or an MP4, that visitors watch with sound. Nothing loads from YouTube or Vimeo until someone presses play.
* New: Over MCP, a Text section for a privacy policy, terms or a disclosure, with headings, lists and links.
* New: Over MCP, contact sections take a fax number, PDFs can be added to the media library, and the business details for search have types for medical practices, like a clinic, a physician or a pharmacy.
* Improved: In Bloom, the round badge on the home page hangs from the bottom of the photo, so it no longer covers a face. This and the template changes below are for sections you make from now on.
* Fixed: In every style, long numbers like 9,000+ or $1,450 stay inside their cards on tablets and small laptops. In Billboard, such a number could make the page scroll sideways.
* Fixed: In every style, the price cards in a section are all the same width.
* Fixed: In Bloom, the services and reviews keep a margin inside their panels, and the arch on the home page is centered on phones.
* Fixed: In Bento, Bloom, Punch and Studio, the round initials beside a review are no longer squashed, and icons sit in the middle of their round marks.
* Fixed: Line breaks in a section's text show on the page, and an empty item in a list no longer leaves an empty card or a lone icon.

= 0.32.0 =
* New: Over MCP, contact sections and footers take links to your profiles, like Instagram, Facebook or Google reviews.
* New: Over MCP, the Contact form section takes up to four questions of your own, like a zip code or the service someone needs: a field to type in, or a list to pick from.
* Improved: Gallery sections show each photo's caption, and photos have their own heights on tablets, so less of each one is cut off. This and the other template changes below are for sections, headers and footers you make from now on.
* Improved: When you make a header and Mobile Menu is off, Nori switches it on for phones and tablets, so the header keeps to one row on tablets. If you already use Mobile Menu, your setting stays as it is.
* Fixed: In galleries, the last photo no longer stretches into a thin strip across the page, whether you have 3 photos or 12.
* Fixed: In footers, a long email address no longer overlaps the opening hours on tablets, and the hours stay on one line on phones.
* Fixed: In Field and Lens, the hero buttons sit on the left on phones, under the text.
* Fixed: In a Contact form section, a field could now and then arrive in the email with a number instead of its name, or without the address to reply to. If you see that in a form you already have, add the section again.

= 0.31.0 =
* Improved: Lightbox, carousels, Marquee, Mobile Menu and Smart Header work better from the keyboard, with a screen reader, on touch screens and on right-to-left sites. Their labels can be translated.
* Improved: Video Carousel loads far fewer videos, so pages with it are lighter.
* Improved: In templates, "Call us", the form labels and the other words Nori adds itself follow your site's language.
* Improved: Text and icons on accent-colored tiles are easier to read in Bento, Billboard, Punch, Bloom, Pinboard and Window, and footer links are easier to tap on phones. This is for sections, headers and footers you make from now on.
* Improved: When a style doesn't show something you give it over MCP, like a photo or a second button, the answer now says so.
* Improved: On an Elementor version too old for classes (before 4.1.2) or templates (before 4.3), Nori says which version you need.
* Fixed: The ring around Button: Gradient Shift outline buttons shows again.
* Fixed: With the scroll animations on, very tall sections and the last lines of a page no longer stay invisible or dimmed, and long Split Reveal paragraphs no longer take several seconds.
* Fixed: Form Spam Protection no longer leaves a form hanging when a firewall or cache blocks its security pass. The entry is sent and your site decides.
* Fixed: Smooth Scroll leaves long menus, popups and boxes with their own scrollbar alone, and in-page links work with the Back button.
* Fixed: Mobile Menu opens below a fixed Smart Header instead of over its close button.
* Fixed: A Marquee with a few small logos fills a wide screen without a gap.
* Fixed: Dragging a carousel no longer opens the Lightbox, and Cmd-click or Ctrl-click on a link opens a new tab again.
* Fixed: If saving a new page, header or footer fails, Nori keeps the one you had and leaves nothing half-made behind.
* Fixed: An update never changes a module setting back because you had chosen one of Nori's older defaults.
* Fixed: Changing one section of a page over MCP no longer switches the site's scroll animations on.
* Fixed: In the Nori screen, changes you make while a save is running are kept, and a save that is blocked says why.
* Fixed: Ledger's opening hours are readable in dark mode. On a page you already have, add the Contact section again to get this.
* Fixed: Exports include the consent settings of your HubSpot bridges. An imported bridge used to lose them, so check yours if you moved a site with Import & export.
* Fixed: The nori-set-seo MCP tool only changes the business details you give it.
* Fixed: Uninstalling on a multisite network removes Nori's settings from every site.

= 0.30.0 =
* New: In Studio's Services list and the short features sections, a service with its own link is clickable as a whole and shows an arrow. Studio services without a link no longer show one.
* New: The nori-apply-brand MCP tool takes second_colors, so you can choose the dark mode colors yourself, like a deep navy instead of near-black.
* New: Heading weight 400 in the type scale, for display fonts that come in one weight.
* Improved: In new headers, a wide logo is kept to 330px (190px on phones), so it no longer pushes the phone number and buttons onto a second row on most screens. It keeps its proportions, and headers you already have aren't changed.
* Fixed: Reviews sections in Studio, Billboard and Lens show all six reviews. They left out any after the fourth.
* Fixed: After deleting and reinstalling Nori, changing the type scale updates your type classes again. Classes you edited in Elementor are still left alone.

= 0.29.0 =
* New: Headers in all ten styles have a light/dark button when they're made with the Dark Mode module on. Headers you already have aren't changed: make the header again to add it, or put theme-toggle-np on any button.
* New: A Contact form section in all ten styles, made of Elementor Pro's own form fields (name, email, phone and message), which emails the address you give it. Without Elementor Pro it shows an email button instead.
* New: The Contact section's "Call us" button and "Hours" title can have your own words.
* Fixed: In a header Nori made with a logo for dark mode, both logos showed after Dark Mode was switched off. Now only the right one shows, and the light/dark button is hidden until Dark Mode is on again.
* Fixed: In new Pinboard pages, the hero's sticky note no longer covers the photo's caption.

Older versions: https://noriforelement.com/changelog.html
