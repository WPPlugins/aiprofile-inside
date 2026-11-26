=== AiProfile Inside ===
Contributors: aiprofile
Tags: faq, questions and answers, structured data, llms.txt, ai
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.4.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Your AiProfile questions and answers on a page of your own site, in your theme's style, readable by search engines and AI assistants.

== Description ==

Your AiProfile holds the questions customers ask about your business, with your answers and their sources. AiProfile Inside puts them on a page of your own website. The content stays live: what you change on AiProfile appears on your page within ten minutes, or at once if you switch that on.

The answers are rendered on your server, into the page's own HTML. Search engines and AI assistants that read your page, also the ones that do not run JavaScript, see every question, answer and source link, with FAQPage structured data. No script from AiProfile runs in your visitors' browsers, and the plugin sets no cookies. Only if you switch on "See how often ChatGPT and other AI read your page" does it report views of your answers page to AiProfile (see "External services").

An AiProfile account is needed: the plugin shows the profile you connect. You can find yours, or make one, on https://www.aiprofile.com.

= Setup in one minute =

1. Install and activate the plugin. It opens Settings, AiProfile.
2. The plugin looks up the AiProfile that has your site's address as its website and shows the name of your business and the number of questions. When several businesses share your site's address, you pick yours from a short list. When none has it, "Make my AiProfile" makes one for free from your website on aiprofile.com (in a new tab, in about a minute); then click "I made it, look again". Already have one under another address? Paste your AiProfile link (aiprofile.com/your-name, your profile URL, or your business id) and click Check.
3. Click Connect. The plugin makes a page "AiProfile of" your business, with its type and place ("AiProfile van De Gouden Korst, bakkerij in Amsterdam" on a Dutch site, in the language of your answers) with your answers and puts a small AiProfile logo, linking to that page, in your site's footer. A page that already holds the shortcode is reused instead.

= Automatic updates =

The settings screen shows a card with a button "Turn on automatic updates", right after you connect and on every later visit, until you click that button or "No thanks". Only your click turns them on; the plugin never does it by itself. It is WordPress's own setting, the same one as on the Plugins screen, where you can switch it off again. The card does not show when automatic updates are already on, when your site or host manages them, or on a multisite network, where they are set in the network admin.

= The link in your footer =

Connecting puts a small link in the footer of your site: the AiProfile logo (the AiProfile mark and name on a small white label, so it reads on light and dark footers). It leads to your own answers page on your own site, not to another website. The logo is an image that comes with the plugin, nothing is loaded from elsewhere, and its text for search engines and screen readers is "Questions and answers about" your business, in the language of your answers. In your menu the link is stored as the text "AiProfile": the plugin shows the logo in its place, so with the plugin switched off the menu shows the text. If you rename the link, your text stays. Where it goes:

* Classic themes: as an item in the menu of your footer (a footer menu location with a menu assigned to it).
* Block themes: as a link in the Navigation block of your footer, when that block shows a menu of its own.
* Otherwise: as a small line at the bottom of every page, printed by the plugin.

The settings screen says which one is used, and "Remove the link from my footer" takes it out again (only the item the plugin added). Deleting the plugin removes it too.

Sites that connected with version 1.2 or older keep the page in their main menu. Nothing changes for them unless they click "Move to my footer" on the settings screen: that takes out only the menu item the plugin added itself and puts the footer link in its place.

= Settings =

Each one you switch on or off yourself, on the same screen.

* **See how often ChatGPT and other AI read your page** (off by default, also after an update). Each time your answers page is opened, by a person or by an AI crawler such as GPTBot or ClaudeBot, the plugin tells AiProfile, so AiProfile can show you how often AI reads your page. What is sent is listed under "External services" (7). No IP address, no cookies. Uses the one-time registration of "Update automatically".
* **Update automatically** (ticked by default on the Connect screen since 1.4.2; untick it there or here). When you change an answer on AiProfile, your page shows it straight away instead of within ten minutes. Uses a one-time registration with AiProfile; see "External services" below.
* **Questions from visitors** (off by default). A small form "Is your question not here?" under the answers. The question reaches you on AiProfile as a question to answer. A visitor's email address is sent only if he adds it and ticks the consent box.
* **Link to your AiProfile** (off by default; since 1.4.1 asked on the Connect screen, unticked). A small "Powered by AiProfile" link, with the AiProfile mark, in the badge above your answers. It shows search engines and AI assistants that your site and your verified profile belong together.
* **Business details for search engines** (on the answers page by default). schema.org LocalBusiness structured data with your business name, address, phone number, opening hours, website and profiles. Also possible on every page, or off. Left out automatically when Yoast SEO, Rank Math or All in One SEO already describes your business.
* **llms.txt** (off by default). Serves /llms.txt with your business and a link to your answers page, for AI tools that read that file. Only when your site has no llms.txt file of its own.
* **Page layout** (switched on by the plugin when needed). Some themes build their pages from fields of their own and leave out the page content, so the answers do not show. The plugin then shows your answers page in its own layout: your theme's header and footer, with the page title and your answers between them. It switches this on by itself when your answers did not show on two views of the page; you can switch it on or off yourself. Only your answers page uses it, and never on a block theme.

= Can AI assistants read your site? =

The settings screen checks your robots.txt for GPTBot, OAI-SearchBot, ChatGPT-User, ClaudeBot, Claude-SearchBot, PerplexityBot, Google-Extended, Googlebot and Bingbot, and warns when one of them may not read your home page or your answers page. When your robots.txt is made by WordPress, one click lets them in (and one click undoes it). A robots.txt file on your server is never changed; the screen says what to ask your host. This check happens on your own site; nothing is sent anywhere.

= Shortcode (advanced) =

`[aiprofile]` shows the connected profile on any page (in the block editor: a Shortcode block). Options:

* `profiel` (or `profile`): another profile: a short link, a profile URL, or a business id.
* `taal` (or `lang`): the language, for example `nl` or `en`. By default: your site's language when your profile has it, else your profile's home language.
* `titel="ja"` (or `title="yes"`): adds a heading "Frequently asked questions about ..." above the answers. Off by default, because the page's own title is the heading.
* `jsonld="0"`: leaves out the FAQPage structured data, for example when your SEO plugin already adds it.

The block uses plain headings, paragraphs and links, so your theme decides how it looks. Above the answers is a small badge: "Verified by" your business with the date of your latest change (once you claimed your profile), "Optimized for AI agents" with the ChatGPT, Google and Claude marks (each with its name as alt text; the images come with the plugin, nothing is loaded from elsewhere), and "Powered by AiProfile" when you switched that link on. It gets its look from a small stylesheet that the plugin loads only on pages with the answers. The `aiprofile-*` classes are there for custom CSS.

If AiProfile cannot be reached, the page shows the last copy it had (kept for 7 days). If there is nothing to show, the block prints nothing visible.

== External services ==

This plugin connects to AiProfile (https://www.aiprofile.com), the service that hosts your profile. All requests go from your web server to AiProfile; none come from your visitors' browsers. No cookies are set and nothing about your visitors is sent, except a question a visitor chooses to send (see 4) and, only when you switch it on, a report of each view of your answers page (see 7).

1. **Your questions and answers** (always, once a profile is connected). To show your answers, the plugin fetches them from `https://www.aiprofile.com/api/v1/embed`, at most once every ten minutes per profile and language, when a page with the answers is viewed, once when you click Check, and twice a day in the background (WP-Cron) to see whether your answers changed. Sent: the profile key you connected, the language, your site's address (in the User-Agent and Referer headers), whether "Link to your AiProfile" is switched on (since 1.3.5, so AiProfile can count the sites that link to their profile), and the address of your answers page (since 1.3.9, so your AiProfile can link to it; only for the profile you connected, and "none" when that page is not published).
2. **Your business details** (when "Business details for search engines" or "llms.txt" is on; the first is on by default). The plugin fetches them from `https://www.aiprofile.com/api/v1/embed/business`, at most once an hour. Sent: the same as in 1.
3. **Update automatically** (only when it is on: since 1.4.2 its box on the Connect screen starts ticked, and you can untick it there or in the settings). The plugin registers your site once at `https://www.aiprofile.com/api/v1/embed/site`. Sent: the profile key, your site's address, the address of the plugin's ping route on your site, a random secret key the plugin makes, your site's language and the plugin version. AiProfile then sends a signed message to that route when you change an answer, and the plugin refreshes its copy. When you switch this, the question form and the visit count (7) off, or delete the plugin, the plugin asks AiProfile to forget the registration.
4. **Questions from visitors** (only when you switch it on). Uses the registration of 3. When a visitor sends a question, the plugin sends it to `https://www.aiprofile.com/api/v1/embed/question` with the language and the address of the page. The visitor's email address is sent only when he fills it in and ticks the consent box. The visitor's IP address is not sent; the plugin keeps a hash of it on your site for ten minutes, to limit how many questions one visitor can send.

5. **Finding your profile** (on the settings screen, until a profile is connected). The plugin asks `https://www.aiprofile.com/api/v1/embed/find` which AiProfile has your site's address as its website, at most once every ten minutes, and again when you click "I made it, look again". Sent: your site's address and language (and your site's address in the User-Agent and Referer headers, as in 1). AiProfile answers with the name of the business, the number of questions and the link to its profile, nothing else.
6. **Making your profile** (only when you click "Make my AiProfile"). When no AiProfile has your site's address, the settings screen shows a button "Make my AiProfile". It is a link: your browser opens `https://www.aiprofile.com/build` in a new tab, with your site's address and `src=wp-plugin` in the link, and AiProfile makes a profile from the public pages of your website. The plugin itself sends nothing for this, and nothing happens until you click.

7. **Visits to your answers page** (since 1.4.0, only when you tick "See how often ChatGPT and other AI read your page", at Connect or on the settings screen; off by default, also on a site that updates from an older version). Ticking it registers your site with AiProfile once, exactly as in 3 (the same registration also lets your page show your changes at once), and every report carries the secret key of that registration, so no one else can report visits for your site. Each time your answers page is shown to a visitor or a crawler (on the public site only: not in the admin, a preview, a page builder's editor, the REST API or a feed), the plugin reports it to `https://www.aiprofile.com/api/v1/wp-visit` from your web server. Sent: the visitor's full user agent (the name of the browser or bot), the address of the page without its query string, the site the visitor came from (only its address, or the page on your own site, never search terms or other query strings), the request method, whether the visitor is logged in to your site, the time, the plugin version and the profile key you connected, plus your site's address in the User-Agent and Referer headers, as in 1. The visitor's IP address is not sent and not stored, and no cookie is read or set. Your page never waits for it: where your server can hand the page to the visitor first, the report goes right after that; on other servers the plugin keeps the reports in a small queue (at most the last 50) and WP-Cron sends them in batches in a request of its own. AiProfile uses the reports to count how often your page is read, and by which AI services. A page served from a page cache is not counted, because the plugin does not run for it. Untick the box to stop it at once; the queue is then emptied.

* Terms of service: https://www.aiprofile.com/terms
* Privacy policy: https://www.aiprofile.com/privacy

The address of the service can be changed with `define( 'AIPROFILE_INSIDE_ORIGIN', 'https://...' );` in wp-config.php or the `aiprofile_inside_origin` filter.

== Installation ==

1. In your WordPress admin, go to Plugins, Add New Plugin, and search for "AiProfile Inside". Or upload the ZIP under Plugins, Add New Plugin, Upload Plugin.
2. Activate the plugin. It opens Settings, AiProfile.
3. Click Connect when the plugin shows your business, or paste your AiProfile link, click Check, then Connect.

== Frequently Asked Questions ==

= Do I need an AiProfile? =

Yes. The plugin shows the questions and answers of the AiProfile you connect. You find yours, or make one, on https://www.aiprofile.com. When the plugin finds no AiProfile for your site, "Make my AiProfile" on the settings screen makes one for free from your website.

= Where do I change my answers? =

On AiProfile. The page on your site follows within ten minutes, or at once with "Update automatically" switched on.

= I use a page cache plugin. Do my changes still show? =

Yes. A page cache serves a stored copy of your page, so the plugin clears that copy itself: at once when "Update automatically" is on, and otherwise within half a day, when its twice-daily check sees that your answers changed. This works with WP-Optimize, LiteSpeed Cache, WP Rocket, W3 Total Cache, WP Super Cache, WP Fastest Cache, SiteGround Optimizer and Breeze.

= Does it slow down my page? =

No. The answers are kept on your site and asked again at most once every ten minutes; the request to AiProfile times out after 5 seconds, and then the last copy is shown.

= Does the plugin track my visitors? =

Not unless you ask it to. It sets no cookies and loads no script from AiProfile. Only when you switch on "See how often ChatGPT and other AI read your page" does it send AiProfile a short report for each view of your answers page: the user agent, the page address, the site the visitor came from, the time and whether the visitor is logged in, never an IP address or a query string. The other exception is a question a visitor sends himself through the optional form. Settings, Privacy has a suggested text for your privacy policy.

= My SEO plugin already adds structured data. Will there be duplicates? =

The FAQPage data belongs to the answers; leave it out with `jsonld="0"` in the shortcode if your SEO plugin adds its own. The LocalBusiness data is left out automatically when Yoast SEO, Rank Math or All in One SEO already describes your business.

= The AI check says my robots.txt blocks crawlers. What now? =

When WordPress makes your robots.txt, click "Let them read my site". When it is a file on your server, ask your web host or developer to remove the "Disallow" lines for those crawlers. A firewall or CDN (for example a "block AI bots" setting) can also block crawlers; the plugin cannot see those.

= My answers page shows my theme's placeholders and no answers. What now? =

Your theme builds its pages from fields of its own and leaves out the page content. The plugin notices this on the first views of your answers page and then shows that page in its own layout, with your theme's header and footer. You can also switch it on at once: Settings, AiProfile, "Use the plugin's page layout for your answers page".

= What is removed when I delete the plugin? =

All cached answers, the plugin's settings and the "AiProfile" link in your footer, and AiProfile is asked to forget the registration of "Update automatically". The page with your answers stays; delete it yourself if you no longer want it.

== Screenshots ==

1. Connect your AiProfile: paste one link, or the plugin finds your business by your site's address.
2. The plugin found your business and asks whether to update your site automatically.
3. Connected: your page, the footer link, and the settings.
4. The answers page in your theme, with the question form.
5. The AI access check warns when your robots.txt blocks AI crawlers.

== Changelog ==

= 1.4.2 =
* "Update this site automatically" now starts ticked on the Connect screen, so your changes on AiProfile show on your page at once. You can untick it there or in the settings. A site that connects again keeps the choice it made before. The other two boxes stay unticked until you tick them.
* New: a button "Turn on automatic updates" on the settings screen, also right after you connect. One click turns on WordPress's own automatic updates for AiProfile Inside, so new versions arrive by themselves. The plugin never turns them on by itself, and "No thanks" hides the question.

= 1.4.1 =
* The question "Link to my AiProfile" is now on the Connect screen, as a third checkbox next to the other two. It stays unticked until you tick it. Connect saves your answer, so the separate question after connecting no longer appears. You can still change it in the settings. Sites that connected before and were never asked still get the question after Connect.
* Your answers page and the logo in your footer now name the type of your business and its place: "AiProfile of De Gouden Korst, bakery in Amsterdam". AiProfile supplies these texts with your answers, in the language of your answers, so they can improve without a new plugin version. An answers page the plugin made gets the new title, only while its title is still one the plugin gave it; a title you changed stays, and the page's address never changes.
* A short first sentence above your answers says what your business is and where ("De Gouden Korst is een bakkerij in Amsterdam.").

= 1.4.0 =
* The link in your footer is now the AiProfile logo, an image that comes with the plugin, on a small white label so it reads on light and dark footers. Search engines and screen readers read it as "Questions and answers about" your business, in the language of your answers. In your menu it stays the text "AiProfile", so with the plugin switched off nothing odd is left.
* New answers pages are titled "AiProfile of" your business ("AiProfile van ..." on a Dutch site). An answers page the plugin made gets the new title once after the update, only when you never changed its title. Its address stays the same.
* New, off unless you tick it: "See how often ChatGPT and other AI read your page". With it on, the plugin tells AiProfile each time your answers page is opened, by a person or an AI crawler: the user agent, the page address, the site the visitor came from, the time and whether the visitor is logged in. Never an IP address, a query string or a cookie, and your page does not wait for it. It uses the same one-time registration as "Update automatically". See "External services".
* A suggested text for your privacy policy under Settings, Privacy.

= 1.3.9 =
* Your AiProfile can link to your answers page: the request for your answers now also sends the address of that page, so your profile on aiprofile.com shows a link "Frequently asked questions on own site" next to your address and website.
* "Powered by AiProfile" and the AiProfile link in your footer get a short description that shows when visitors hover over them: "Questions answered by the owner of" your business, "via AiProfile".

= 1.3.8 =
* The badge above your answers keeps its look on every site, also where the plugin's stylesheet does not load, such as a site that shows your WordPress pages through another front end. Its style now comes with the badge itself.
* Long questions and answers always wrap to the next line instead of running off the edge of the page.

= 1.3.7 =
* No AiProfile yet? When the plugin finds no AiProfile with your site's address, the settings screen offers "Make my AiProfile": it makes one for free from your website on aiprofile.com, in a new tab. Then "I made it, look again" finds it straight away. Pasting a link still works below it.

= 1.3.6 =
* Your answers now also show on themes that build their pages from fields of their own and leave out the page content. When the plugin sees that your theme did not show the answers on your answers page, it shows that page in its own layout: your theme's header and footer, with the page title and your answers between them. Only that page changes, never on a block theme, and not by itself when that page is your home page.
* A new setting "Page layout" switches the plugin's layout on or off yourself. The settings screen says when the plugin switched it on.

= 1.3.5 =
* The badge above your answers shows the ChatGPT, Google and Claude marks instead of their names. The images come with the plugin; each has its name as alt text.
* The answers page gets its title in the language of your answers ("Veelgestelde vragen" on a Dutch site), also when no language pack is installed. A page the plugin made with the English title on a site in another language gets the right title once after the update; its address stays the same, and a title you changed yourself is never touched.
* After connecting, and once after this update, the plugin clears the sitemap caches of Yoast SEO and Rank Math and the cached sitemap of your page cache, so your answers page shows up in your sitemap.
* The request for your answers also says whether "Link to your AiProfile" is on. It stays off until you switch it on.

= 1.3.4 =
* The switch for instant updates is now called "Update this site automatically" (on the settings screen: "Update automatically"). It works as before.

= 1.3.3 =
* The plugin finds your AiProfile by your site's address: the settings screen shows "Found: your business" with the Connect button straight away, so there is no link to paste. When several businesses share your address you pick yours from a list, and "Use another link" still lets you paste a link.

= 1.3.2 =
* Your questions keep their own capitals under themes that write every word with a capital (such as Astra).
* More room between the groups of questions, and even spacing between the questions, whatever margins your theme gives its headings.
* With a page cache plugin, a change on AiProfile now reaches your page: "Show changes at once" also clears the page cache, and a twice-daily check does the same when your answers changed.

= 1.3.1 =
* The AI access check takes your site's admin paths from WordPress instead of assuming /wp-admin/.
* Translations now come from translate.wordpress.org.

= 1.3.0 =
* Connecting puts a small link "AiProfile" with the AiProfile mark in your footer (footer menu, footer navigation, or a line of its own), instead of putting the page in your main menu. You can remove it on the settings screen.
* Sites connected with an older version keep their menu item; "Move to my footer" moves it when you want.
* A badge above your answers: "Verified by" your business, "Optimized for AI agents", and "Powered by AiProfile" when you switched that link on. Its small stylesheet loads only on pages with the answers.
* Deleting the plugin also removes the footer link.
* Dutch translation updated.

= 1.2.1 =
* The question form looks at home in any theme: a light card, a smaller heading, full-width fields in your theme's font, the checkbox on the first line of its label, and your theme's button style (block themes) or a matching solid button (classic themes). Works with dark themes.
* The form's small stylesheet loads only on pages with the answers.

= 1.2.0 =
* Show changes at once: AiProfile sends a signed message when you change an answer, and the page refreshes straight away (opt-in).
* Questions from visitors: an optional form "Is your question not here?" under the answers (opt-in).
* AI access check: warns when robots.txt blocks AI crawlers or search engines, with a one-click fix for the robots.txt WordPress makes.
* llms.txt for your business (opt-in).
* LocalBusiness structured data from your AiProfile, on the answers page or every page, skipped when an SEO plugin already describes your business.
* The "Answers via AiProfile" link is now off by default; switched on, it is a normal link.
* Dutch translation updated.

= 1.1.1 =
* Connecting reuses a page that already held the shortcode and makes it show the connected profile: a profile named in that shortcode is removed (taal, titel and jsonld stay).
* Connecting clears the cached answers and the page cache, so the page shows the new profile at once.

= 1.1.0 =
* The answers are rendered on the server, into the page's HTML, with the FAQPage JSON-LD. No JavaScript from AiProfile.
* Cached 10 minutes; the last good copy (7 days) is shown when AiProfile cannot be reached.
* No own heading by default; theme groups are h2 under the page title. `titel="ja"` brings the heading back.
* `taal` attribute; the default language follows the site.
* Setup screen: paste your AiProfile link, the plugin makes the page and puts it in your menu.
* Dutch translation included.

= 0.1.0 =
* First version: shortcode that loads the answers with JavaScript.

== Upgrade Notice ==

= 1.4.2 =
Instant updates are ticked by default when you connect, and one click turns on automatic updates for the plugin.

= 1.4.1 =
The question about linking to your AiProfile is now on the Connect screen, unticked until you choose it. Your answers page and footer logo name your type of business and place.

= 1.4.0 =
Our logo in your footer, the answers page titled "AiProfile of" your business, and an optional count of how often AI reads your page (off unless you switch it on).

= 1.3.9 =
Your AiProfile links back to your answers page, and the AiProfile links get a short description.

= 1.3.8 =
The badge keeps its look on every site, and long questions wrap instead of running off the page.

= 1.3.7 =
No AiProfile yet? Make one for free from your website, right from the settings screen.

= 1.3.5 =
The AI marks in your badge, the answers page title in your own language, and your answers page in your sitemap.

= 1.3.2 =
Sentence case and calmer spacing for your questions, and your changes now also reach pages served from a page cache.

= 1.3.1 =
A small fix in the AI access check; translations now come from translate.wordpress.org.

= 1.3.0 =
A badge above your answers, and a small footer link instead of a main menu item for new connections. Your current menu item stays until you move it.

= 1.2.1 =
A cleaner question form that follows your theme.

= 1.2.0 =
New, each optional: instant updates, a question form, an AI access check, llms.txt and business structured data. The "Answers via AiProfile" link is now off unless you switch it on.
