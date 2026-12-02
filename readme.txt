=== AiProfile Inside ===
Contributors: aiprofile
Tags: faq, questions and answers, structured data, llms.txt, ai
Requires at least: 6.5
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.7.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Your AiProfile questions and answers on a page of your own site, in your theme's style, readable by search engines and AI assistants.

== Description ==

Your AiProfile holds the questions customers ask about your business, with your answers and their sources. AiProfile Inside puts them on a page of your own website, in your theme's style. The content stays live: what you change on AiProfile appears on your page within ten minutes, or at once if you switch that on.

The answers are rendered on your server, into the page's own HTML. Search engines and AI assistants that read your page, also the ones that do not run JavaScript, see every question, answer and source link, with FAQPage structured data. The plugin sets no cookies. If AiProfile cannot be reached, the page shows the last copy it had (kept for 7 days).

New in 1.5.0, for businesses with AiProfile Pro, and off until you switch it on: an AI assistant on your own site. A chat button in a corner of every page answers your visitors from the answers you confirmed on AiProfile, from your own website and from your Google listing (what you confirmed always comes first), and passes on what it does not know. It is the one part of the plugin that runs in your visitors' browsers and talks to AiProfile from there. Its script comes with the plugin; nothing is loaded from AiProfile.

An AiProfile account is needed: the plugin shows the profile you connect. You can find yours, or make one, on https://www.aiprofile.com.

= Setup in one minute =

1. Install and activate the plugin. It opens Settings, AiProfile.
2. The plugin finds the AiProfile that has your site's address as its website and shows your business and its number of questions. When several businesses share your address, you pick yours. When none has it, "Make my AiProfile" makes one for free from your website (in a new tab, in about a minute); then click "I made it, look again". Or paste your AiProfile link (aiprofile.com/your-name, your profile URL or your business id) and click Check.
3. Click Connect. The plugin makes a page "AiProfile of" your business, with its type and place, in the language of your answers, and puts a small AiProfile logo linking to that page in your site's footer (see the FAQ). A page that already holds the shortcode is reused.

= Settings =

You switch each one on or off yourself, on the settings screen.

* **See how often ChatGPT and other AI read your page** (off by default, also after an update). Each view of your answers page, by a person or an AI crawler such as GPTBot or ClaudeBot, is reported to AiProfile, so it can show you how often AI reads your page. No IP address, no cookies. See "External services" (7).
* **Update automatically** (ticked by default on the Connect screen since 1.4.2). A change on AiProfile shows on your page straight away instead of within ten minutes. See "External services" (3).
* **Questions from visitors** (off by default). A small form "Is your question not here?" under the answers; the question reaches you on AiProfile. An email address is sent only if the visitor adds it and ticks the consent box.
* **Link to your AiProfile** (off by default). A small "Powered by AiProfile" link in the badge above your answers, so search engines and AI assistants see that your site and your verified profile belong together.
* **Business details for search engines** (on the answers page by default; also on every page, or off). schema.org LocalBusiness data with your business name, address, phone number, opening hours, website and profiles. Left out when Yoast SEO, Rank Math or All in One SEO already describes your business.
* **llms.txt** (off by default). Serves /llms.txt with your business and a link to your answers page, only when your site has no llms.txt file of its own.
* **AI assistant on your site** (off by default, also after an update; since 1.5.1 also on the Connect screen, unticked). Shows only when your business has AiProfile Pro (14 days free to try) and this site is the website on your AiProfile. When it does not know, it says so and asks for a name and a phone number or email address, which AiProfile mails to you. To answer, AiProfile reads your website about once a week (as AiProfileAssistantBot, following your robots.txt) and your Google listing about once a month, only for the chat, never shown on your AiProfile. In the settings you choose the corner, the distance from the bottom, the privacy page the chat links to and whether "Powered by AiProfile" shows under it (off by default). Since 1.6.0 you can also put call, email, WhatsApp and Instagram buttons next to the chat button (each off until you tick it and fill it in). See "External services" (8).
* **Let AI agents ask your business** (since 1.7.0, off by default). AI agents that browse your site for someone, such as the browser in the ChatGPT desktop app, can ask your business a question through a "site tool" your pages offer, instead of clicking around. Your visitors see nothing of it. See "External services" (9).
* **Page layout** (switched on by the plugin when needed). For themes that leave out the page content, your answers page gets the plugin's own layout between your theme's header and footer. See the FAQ.

= Can AI assistants read your site? =

The settings screen checks your robots.txt for GPTBot, OAI-SearchBot, ChatGPT-User, ClaudeBot, Claude-SearchBot, PerplexityBot, Google-Extended, Googlebot and Bingbot, and warns when one of them may not read your home page or your answers page. When WordPress makes your robots.txt, one click lets them in (and one click undoes it). A robots.txt file on your server is never changed. This check sends nothing anywhere.

== External services ==

This plugin connects to AiProfile (https://www.aiprofile.com), the service that hosts your profile. Terms of service: https://www.aiprofile.com/terms. Privacy policy: https://www.aiprofile.com/privacy.

All requests go from your web server, except those of the AI assistant (8) and of the site tool for AI agents (9), which go from your visitors' browsers. Requests from your server carry the plugin version and your site's address in their User-Agent header, and most also send your site's address as Referer. No cookies are set. Nothing about your visitors is sent, except in 4, 7, 8 and 9.

1. **Your questions and answers** (always, once a profile is connected). Fetched from `https://www.aiprofile.com/api/v1/embed` at most once every ten minutes per profile and language when a page with the answers is viewed, when you click Check, and twice a day in the background (WP-Cron) to see whether they changed. Sent: the profile key, the language, whether "Link to your AiProfile" is on (so AiProfile can count the sites that link back), and, for the profile you connected only, the address of your answers page (so your AiProfile can link to it; "none" when it is not published).
2. **Your business details** (when "Business details for search engines", "llms.txt" or, since 1.7.0, "Let AI agents ask your business" is on). Fetched from `https://www.aiprofile.com/api/v1/embed/business` at most once an hour. With "Let AI agents ask your business" on, also when you connect or save the settings and twice a day in the background (WP-Cron), so the site tool knows your business id. Sent: the profile key and the language.
3. **Update automatically** (when it is on). Registers your site once at `https://www.aiprofile.com/api/v1/embed/site`. Sent: the profile key, your site's address, the address of the plugin's ping route, a random secret key the plugin makes, your site's language and the plugin version. When you change an answer, AiProfile sends a signed message to that route and the plugin refreshes its copy. When 3, 4, 7 and 8 are all off, or you delete the plugin, AiProfile is asked to forget the registration.
4. **Questions from visitors** (when it is on). Uses the registration of 3. A visitor's question goes to `https://www.aiprofile.com/api/v1/embed/question` with the language and the page address; the visitor's email address only when filled in and the consent box is ticked. The IP address is not sent; the plugin keeps a hash of it on your site for ten minutes, to limit how many questions one visitor can send.
5. **Finding your profile** (on the settings screen, until a profile is connected). Asks `https://www.aiprofile.com/api/v1/embed/find` which AiProfile has your site's address as its website, at most once every ten minutes and when you click "I made it, look again". Sent: your site's address and language. AiProfile answers with the business name, the number of questions and the profile link.
6. **Making your profile** (only when you click "Make my AiProfile"). A link that opens `https://www.aiprofile.com/build` in a new tab, with your site's address and `src=wp-plugin`, where AiProfile makes a profile from the public pages of your website. The plugin itself sends nothing.
7. **Visits to your answers page** (since 1.4.0, only when you tick "See how often ChatGPT and other AI read your page"; off by default). Uses the registration of 3; each report carries its secret key, so no one else can report visits for your site. Each time your answers page is shown on the public site (not in the admin, a preview, a page builder's editor, the REST API or a feed), your server reports to `https://www.aiprofile.com/api/v1/wp-visit`: the visitor's user agent, the page address without query string, the site the visitor came from (only its address, or the page when it is on your own site; never query strings), the request method, whether the visitor is logged in, the time, the plugin version and the profile key. The IP address is not sent or stored; no cookie is read or set. Your page never waits: the report goes after the page is sent, or from a small queue (at most 50) that WP-Cron sends in batches. A page served from a page cache is not counted. Untick the box to stop at once; the queue is emptied.
8. **The AI assistant on your site** (since 1.5.0, only when you tick "Show the AI assistant on my site" on the Connect screen or in the settings; off by default). Uses the registration of 3.
    * Status: your server asks `https://www.aiprofile.com/api/v1/embed/assistant` whether your site can have the assistant, hourly (WP-Cron) while it is on, when you connect or save the settings, and in the background after you open the settings screen and the last answer is over an hour old (with the registration of 3 in place, also with the assistant off). Sent: the registration's secret key, whether the assistant is on, the plugin version and (since 1.6.0) the names of the contact buttons you ticked, such as "phone,whatsapp", never the number or address. AiProfile answers whether it may show, the masked address the visitors' details are mailed to, and a short fingerprint of your site's public key.
    * Key: the plugin makes a key pair on your site and sends only the public key to the same address, once (again after you switch the assistant off or deactivate the plugin, after a failed send, or when AiProfile reports another key). The private key never leaves your site; it signs a ticket in your pages that proves the chat runs on your site. When a cached page carries a ticket older than a week, the button asks your own site for a new one (`/wp-json/aiprofile-inside/v1/assistant-ticket`, which keeps nothing about the visitor).
    * In the browser: the plugin adds `assets/assistant.js` and `assets/assistant-panel.js` from its own folder, not minified. Since 1.7.0 the second loads once the page has loaded and the browser is idle (on a slow or data-saving connection only when a visitor reaches for the button), so the chat opens at once; loading it sends nothing. Once per page view the browser sends `https://www.aiprofile.com/api/v1/assistant/event` the ticket, the page language and the first part of the page path. When the chat is opened, it sends to `/api/v1/assistant/session`, `/message`, `/feedback` and `/event`: the ticket, the page language and path (never its query string), the visitor's messages, a thumb up or down, how long the chat was open and (since 1.7.0) whether the visitor clicked the button to leave their details. Only when the visitor leaves a name and a phone number or email address and ticks the consent box, `/lead` receives them with the question. Like any browser request these carry the visitor's IP address and user agent; AiProfile keeps only a salted hash of the IP address, to limit abuse. No cookies are read or set and nothing is stored in the browser.
    * Contact buttons (since 1.6.0, only the ones you tick and fill in under the assistant; off by default): plain links (`tel:`, `mailto:`, `https://wa.me/` and `https://ig.me/m/`) next to the chat button and at the top of the chat window, whose script `assets/assistant-contacts.js` comes with the plugin. They call no service until a visitor clicks one. A click opens the visitor's own phone or mail app, or WhatsApp (wa.me) or Instagram (ig.me) in a new tab, like any link on your site, and the browser sends `https://www.aiprofile.com/api/v1/assistant/event` the ticket and which button was clicked (with the IP address and user agent, as above), so AiProfile can count the clicks. Your numbers and addresses are in your pages only; they are never sent to AiProfile.
    * Behind it: AiProfile answers with an AI model through OpenRouter (https://openrouter.ai, terms: https://openrouter.ai/terms, privacy: https://openrouter.ai/privacy), with data collection denied, and mails the visitor's details and question to you through Loops (https://loops.so, terms: https://loops.so/terms, privacy: https://loops.so/privacy). Chat text is deleted after 30 days (7 for a health practice), names and contact details after 90 days. Your business decides why these details are collected; AiProfile processes them on your behalf. Settings, Privacy has a suggested text for your privacy policy.
    * To stop: untick the box or deactivate the plugin. Tickets in cached pages stop working, and the plugin empties the cache of the page cache plugins it knows (see the FAQ); with another cache the button can show until that cache expires. With a Content Security Policy, allow `connect-src https://www.aiprofile.com`.

9. **AI agents asking your business** (since 1.7.0, only when you tick "Let AI agents ask your business" in the settings; off by default). Some browsers let an AI agent use "site tools" that a page offers (WebMCP), such as the browser in the ChatGPT desktop app. With the box ticked, your pages offer one such tool, which an agent can call to ask your business a question. Offering it sends nothing and asks the visitor nothing; in a browser without site tools nothing happens at all. Only when an agent calls the tool, the browser it runs in sends the question and the page language:
    * With the AI assistant of 8 showing: to `https://www.aiprofile.com/api/v1/assistant/session` and `/message`, as in 8, together with the ticket of 8 and the page path (never its query string), from the script `assets/assistant-agent.js` that comes with the plugin (loaded only in a browser with site tools). The agent gets the assistant's answer and a link to your AiProfile, never the contact form; agents have limits of their own, so they never use up your visitors' questions.
    * Without it: on your front page and your answers page only, a small script in the page sends the question with your business id to `https://www.aiprofile.com/api/v1/ask`, AiProfile's public answers API, which returns your answers on AiProfile that match, with their sources. No AI model answers there.
    * Like any browser request these carry the IP address and user agent of the browser the agent runs in. With the assistant, AiProfile keeps only a salted hash of the IP address, as in 8. The answers API logs each call with a shortened IP address (its last part removed), your business id and the question (the first 200 characters), to count how it is used; the full address is used only to limit abuse and is not kept. No cookies are read or set and nothing is stored in the browser.
    * /llms.txt (when "llms.txt" is on) then also names the answers API address for your business. That is text in a file; it sends nothing.
    * To stop: untick the box. The plugin empties the cache of the page cache plugins it knows, as in 8.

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

Yes. A page cache serves a stored copy of your page, so the plugin clears that copy itself: at once when "Update automatically" is on, and otherwise within half a day, when its twice-daily check sees that your answers changed. This works with WP-Optimize, LiteSpeed Cache, WP Rocket, W3 Total Cache, WP Super Cache, WP Fastest Cache, SiteGround Optimizer and Breeze, and with Batcache on WordPress.com.

The AI assistant and its contact buttons are on every page, so when you switch the assistant on or off, or change a contact button that shows (a number, an address or a box), the plugin clears every cached page, not only your answers page. Batcache has no "clear everything", so there the plugin clears your home page and your 200 most recently changed pages and posts; any other page follows within a few minutes, when its cached copy expires.

= Do I have to type the country code in a phone or WhatsApp number? =

No. A number written as you dial it at home, such as 06 12345678 or 0475 12 34 56, gets the country code of your business (from your AiProfile), or else of your site's language and time zone when they point to the same country; the settings show which code that is. When the plugin cannot tell your country, it asks you to add the country code. A number that still cannot be used stays in its field with a red line under it saying why, and the button keeps its old number until you fix it.

= Does it slow down my page? =

No. The answers are kept on your site and asked again at most once every ten minutes; the request to AiProfile times out after 5 seconds, and then the last copy is shown.

= Does the plugin track my visitors? =

Not unless you ask it to. It sets no cookies. Only when you switch on "See how often ChatGPT and other AI read your page" does it send AiProfile a short report for each view of your answers page: the user agent, the page address, the site the visitor came from, the time and whether the visitor is logged in, never an IP address or a query string. A question a visitor sends himself through the optional form is the second exception. The third is the AI assistant, only when you switch it on: its script comes with the plugin, but it runs in your visitors' browsers and sends their chat to AiProfile (see "External services", 8). The fourth is "Let AI agents ask your business" (since 1.7.0, also off by default): when an AI agent in a visitor's browser asks your business a question, that question goes to AiProfile (see "External services", 9). Settings, Privacy has a suggested text for your privacy policy.

= Does the AI assistant make my site slower? =

No. Its script is small, loads after your page (deferred, in the footer) and only draws a button; the chat itself loads when a visitor reaches for the button. The button floats in a corner, so nothing on your page moves.

= My SEO plugin already adds structured data. Will there be duplicates? =

The FAQPage data belongs to the answers; leave it out with `jsonld="0"` in the shortcode if your SEO plugin adds its own. The LocalBusiness data is left out automatically when Yoast SEO, Rank Math or All in One SEO already describes your business.

= The AI check says my robots.txt blocks crawlers. What now? =

When WordPress makes your robots.txt, click "Let them read my site". When it is a file on your server, ask your web host or developer to remove the "Disallow" lines for those crawlers. A firewall or CDN (for example a "block AI bots" setting) can also block crawlers; the plugin cannot see those.

= My answers page shows my theme's placeholders and no answers. What now? =

Your theme builds its pages from fields of its own and leaves out the page content. The plugin notices this on the first views of your answers page and then shows that page in its own layout, with your theme's header and footer. You can also switch it on at once: Settings, AiProfile, "Use the plugin's page layout for your answers page". You can switch it off again; it is never used on a block theme.

= Where does the footer link go, and how do I remove it? =

Connecting puts a small link in your footer: the AiProfile logo on a small white label, so it reads on light and dark footers. It leads to your answers page on your own site. The logo comes with the plugin, nothing is loaded from elsewhere, and its text for search engines and screen readers is "Questions and answers about" your business. In your menu the link is stored as the text "AiProfile", so with the plugin switched off the menu shows the text; a link you rename keeps your text. It goes into the menu of your footer (classic themes), the Navigation block of your footer when that shows a menu of its own (block themes), or otherwise a small line at the bottom of every page. The settings screen says which one is used, and "Remove the link from my footer" takes out only the item the plugin added. Sites that connected with version 1.2 or older keep the page in their main menu until they click "Move to my footer".

= Can the plugin update itself? =

Yes, if you want. After you connect, and on later visits, the settings screen shows a card "Turn on automatic updates" until you click it or "No thanks". Only your click turns them on; it is WordPress's own setting, which you can switch off again on the Plugins screen. The card does not show when automatic updates are already on, when your site or host manages them, or on a multisite network.

= Can I show the answers on another page? =

Yes, with the shortcode `[aiprofile]` (in the block editor: a Shortcode block). Options: `profiel` (or `profile`) for another profile (a short link, a profile URL or a business id); `taal` (or `lang`) for the language, by default your site's language when your profile has it, else your profile's home language; `titel="ja"` (or `title="yes"`) for a heading "Frequently asked questions about ..." above the answers; `jsonld="0"` to leave out the FAQPage structured data. If there is nothing to show, the block prints nothing visible.

= How do the answers look? =

Plain headings, paragraphs and links, so your theme decides. Above them is a small badge: "Verified by" your business with the date of your latest change (once you claimed your profile), "Optimized for AI agents" with the ChatGPT, Google and Claude marks (images that come with the plugin, each with its name as alt text), and "Powered by AiProfile" when you switched that link on. A small stylesheet loads only on pages with the answers; the `aiprofile-*` classes are there for custom CSS.

= What is removed when I delete the plugin? =

All cached answers, the plugin's settings and the "AiProfile" link in your footer, the AI assistant's key and status, and AiProfile is asked to forget the registration of "Update automatically" (and with it the assistant's public key). The page with your answers stays; delete it yourself if you no longer want it.

== Screenshots ==

1. Connect your AiProfile: paste one link, or the plugin finds your business by your site's address.
2. The plugin found your business and asks which options to switch on, such as updating your site automatically.
3. Connected: your page, the footer link, and the settings.
4. The answers page in your theme, with the question form.
5. The AI access check warns when your robots.txt blocks AI crawlers.

== Changelog ==

= 1.7.0 =
* New, off until you tick it: "Let AI agents ask your business". AI agents that browse your site for someone (such as the browser in the ChatGPT desktop app) can then ask your business a question through a site tool your page offers, instead of clicking around. With the AI assistant on, the assistant answers them, without the contact form; without it, they get your answers on AiProfile, with their sources. Your visitors see nothing of it. See "External services" (9).
* With the box ticked, /llms.txt (when on) has a section "For AI agents" with the address where an agent can ask your business a question, once AiProfile has sent the plugin your business id.
* A site that leaves the box unticked works exactly as before.
* Contact buttons: a phone or WhatsApp number without the country code (such as 06 12345678) is no longer refused. It gets the country code of your business, or else of your site's language and time zone when they agree (nl_NL and the Netherlands give +31, nl_BE and fr_BE give +32). Italian numbers keep their 0 after +39; Spanish, Portuguese, Danish, Norwegian and Luxembourg numbers have none to drop.
* Contact buttons: a value that is still refused stays in its field after saving, with a red line under it that says why and gives an example. The notice at the top stays too.
* Contact buttons: changing a button that shows, or switching the AI assistant on or off, now clears every page in your page cache, not only the answers page, since the buttons are on every page. Nothing is cleared when nothing visitors see changed. Batcache on WordPress.com is now cleared too.
* AI assistant: a click on the chat button opens the window at once, also while the page is still loading; it shows a waiting screen until the assistant is ready. The assistant now loads quietly in the background once the page is idle, except on a slow or data-saving connection.
* AI assistant: when the assistant offers to pass a question on to you, the visitor first sees a "Yes, get in touch with me" button, and the answer stays in view instead of jumping down to the form.
* AI assistant: a visitor who starts many conversations in a short time gets a clear message to try again in a few minutes.

= 1.6.0 =
* New, off until you tick it: contact buttons next to the AI assistant. Call, email, WhatsApp and Instagram, each with its own box and field under the assistant in the settings. On a computer they fold out when the mouse is on the chat button, which then says it is the AI chat; on a phone a tap opens the chat at once, with the buttons in a row at its top (also on a computer). They show only while the assistant shows.
* The buttons are plain links (tel:, mailto:, wa.me and ig.me) that call no service until a visitor clicks one. A click tells AiProfile which button was clicked, so the clicks can be counted; your numbers and addresses stay in your pages. Their script comes with the plugin (assets/assistant-contacts.js); nothing is loaded from AiProfile. See "External services" (8).
* Before you first save them, the fields suggest the phone number and the Instagram and WhatsApp links of your AiProfile. Nothing shows until you tick a box.
* A site without buttons works exactly as before.

= 1.5.1 =
* "Show the AI assistant on my site" is now also on the Connect screen, unticked. Ticking it there does the same as ticking it in the settings. The corner, the distance from the bottom, the privacy page and "Powered by AiProfile" stay in the settings. A site that connects again keeps the choice it made before.
* The explanation under that box now also says what your visitors' browsers send to AiProfile on each page view.

= 1.5.0 =
* New, off unless you tick it: an AI assistant on your own site, for businesses with AiProfile Pro (14 days free to try). A chat button in a corner of every page answers your visitors from the answers you confirmed on AiProfile, from your own website and from your Google listing. When it does not know, it says so and asks for a name and a phone number or email address, which AiProfile mails to you. It shows only on the website of your AiProfile, and only while AiProfile says your site can have it.
* You choose the corner, the distance from the bottom, the privacy page the chat links to, and whether "Powered by AiProfile" shows under it (off by default).
* The chat's script comes with the plugin and is not minified; nothing is loaded from AiProfile. It is the one part of the plugin that runs in your visitors' browsers: see "External services" (8) for what it sends.
* The suggested text for your privacy policy (Settings, Privacy) covers the assistant.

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

= 1.7.0 =
Optional site tool for AI agents (off until you tick it), phone and WhatsApp numbers without the country code are accepted, and the AI assistant window opens at once.

= 1.6.0 =
Optional call, email, WhatsApp and Instagram buttons next to the AI assistant. Off until you tick them; nothing changes on your site after the update.

= 1.5.1 =
The AI assistant can now also be switched on when you connect. It stays off until you tick it.

= 1.5.0 =
An optional AI assistant on your own site for AiProfile Pro businesses. Off until you switch it on; nothing changes on your site after the update.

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
