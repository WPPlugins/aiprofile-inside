<?php
/**
 * AiProfile Inside: the site tool for AI agents (since 1.7.0).
 *
 * An AI agent that browses the site for someone (the browser in the ChatGPT
 * desktop app, and others that follow the WebMCP draft) can ask the business
 * a question through a "site tool" the page offers (document.modelContext),
 * instead of clicking around. Off until the owner ticks "Let AI agents ask
 * your business" (setting `agent_tool`). Then:
 *
 * - With the AI assistant showing (includes/assistant.php): the assistant's
 *   own script registers the tool, from the plugin's assets/assistant-agent.js
 *   (the config block names it as agentUrl). An agent's question goes to the
 *   assistant like a visitor's, with limits of its own, and never gets the
 *   contact form.
 * - Without it: a small inline script on the front page and the answers page
 *   registers the tool, and an agent's question goes from the browser to
 *   AiProfile's public answers API (/api/v1/ask) with this business's id,
 *   which returns the stored answers that match, with their sources. No AI
 *   model answers there.
 *
 * Registering asks the visitor nothing and sends nothing: the browser sends a
 * question only when an agent calls the tool. A browser without site tools
 * runs a few lines and stops.
 *
 * Why off by default: everything in this plugin that makes a visitor's
 * browser or the site talk to AiProfile is the owner's choice (see
 * aiprofile_inside_option()), and a question an agent sends from the
 * visitor's browser is such a request. A site that updates to 1.7.0 changes
 * nothing until the owner ticks the box.
 *
 * @package aiprofile-inside
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/** The script handle of the inline tool (no file: wp_add_inline_script only). */
define( 'AIPROFILE_INSIDE_AGENT_HANDLE', 'aiprofile-inside-agent' );

/**
 * Is the site tool switched on, for a connected profile?
 *
 * @return bool
 */
function aiprofile_inside_agent_tool_on() {
	$settings = aiprofile_inside_settings();
	return ! empty( $settings['key'] ) && (bool) aiprofile_inside_option( 'agent_tool' );
}

/**
 * The connected business's id on AiProfile, which the answers API asks for:
 * from the business facts (/api/v1/embed/business names it since 1.7.0), or
 * the profile key itself when that is an id. '' when unknown (a key that is a
 * handle or a path, before the facts were fetched).
 *
 * @param array|null $business The business facts; null reads them (cached).
 * @return string
 */
function aiprofile_inside_business_id( $business = null ) {
	if ( null === $business ) {
		$business = aiprofile_inside_business();
	}
	$id = is_array( $business ) && isset( $business['id'] ) ? (string) $business['id'] : '';
	if ( '' === $id ) {
		$settings = aiprofile_inside_settings();
		$key      = isset( $settings['key'] ) ? (string) $settings['key'] : '';
		// A business id is a cuid: "c" and 24 lower-case letters and digits.
		$id = preg_match( '/^c[a-z0-9]{20,32}$/', $key ) ? $key : '';
	}
	return preg_match( '/^[A-Za-z0-9_-]{8,64}$/', $id ) ? $id : '';
}

/**
 * The answers API address for this business, with "{question}" where the
 * question goes; for /llms.txt. '' when the id is unknown.
 *
 * @param string $id The business id.
 * @return string
 */
function aiprofile_inside_ask_url( $id ) {
	if ( '' === $id || '' === aiprofile_inside_origin() ) {
		return '';
	}
	return aiprofile_inside_origin() . '/api/v1/ask?id=' . rawurlencode( $id ) . '&q={question}';
}

/**
 * Is this the front page or the answers page? Only there the inline tool is
 * offered: an agent that lands on the site starts there.
 *
 * @return bool
 */
function aiprofile_inside_agent_tool_page() {
	if ( is_front_page() ) {
		return true;
	}
	$settings = aiprofile_inside_settings();
	return ! empty( $settings['page_id'] ) && is_page( (int) $settings['page_id'] );
}

/**
 * Make sure the business id is known while the site tool is on (release
 * review 1.7.0). A page view never fetches it (it reads the kept copy only),
 * and the business facts are otherwise fetched only for the schema and
 * /llms.txt, which may both be off or skipped (Yoast, Rank Math, AIOSEO). A
 * site connected with a pasted link has no cuid key to fall back on. So this
 * runs on Connect, on the settings save and in the twice-daily refresh
 * (WP-Cron): while the tool is on it reads the business facts through
 * aiprofile_inside_business() (cached for an hour, so at most two requests a
 * day), which also renews the copy kept for a week. A kept copy without an id
 * (one from 1.6) has its fresh copy dropped first so the fetch really
 * happens. When the id was unknown before and is known after, the front page
 * and the answers page in page caches are emptied, so they get the tool.
 */
function aiprofile_inside_agent_tool_warm() {
	if ( ! aiprofile_inside_agent_tool_on() ) {
		return;
	}
	$before = aiprofile_inside_business_id( aiprofile_inside_business_kept() );
	if ( '' === $before ) {
		$cache_key = aiprofile_inside_business_cache_key();
		if ( '' !== $cache_key ) {
			delete_transient( $cache_key );
		}
	}
	$after = aiprofile_inside_business_id( aiprofile_inside_business() );
	if ( '' === $before && '' !== $after && function_exists( 'aiprofile_inside_assistant_purge_pages' ) ) {
		aiprofile_inside_assistant_purge_pages();
	}
}
// The refresh event's name (AIPROFILE_INSIDE_REFRESH_EVENT in includes/page-cache.php), as a string: this file may load alone.
add_action( 'aiprofile_inside_refresh', 'aiprofile_inside_agent_tool_warm', 20 );

/**
 * What the inline tool needs: where to ask, the business id, its name, its
 * profile and the page language. An empty array when the id is unknown. From
 * the kept business facts only: a page view never waits for AiProfile (the
 * settings save and the twice-daily refresh keep them, see
 * aiprofile_inside_agent_tool_warm()).
 *
 * @return array
 */
function aiprofile_inside_agent_tool_config() {
	$business = aiprofile_inside_business_kept();
	$id       = aiprofile_inside_business_id( $business );
	$api      = aiprofile_inside_origin();
	if ( '' === $id || '' === $api ) {
		return array();
	}
	$settings = aiprofile_inside_settings();
	$name     = ! empty( $business['name'] ) ? $business['name'] : ( ! empty( $settings['name'] ) ? $settings['name'] : get_bloginfo( 'name' ) );
	return array(
		'api'     => $api,
		'id'      => $id,
		'name'    => trim( wp_strip_all_tags( (string) $name ) ),
		'profile' => ! empty( $business['profileUrl'] ) ? esc_url_raw( (string) $business['profileUrl'], array( 'https' ) ) : '',
		'lang'    => aiprofile_inside_lang( determine_locale(), '' ),
	);
}

/**
 * The inline tool: registers one read-only tool when the browser offers site
 * tools, and asks /api/v1/ask when an agent calls it. Plain ES5, no
 * dependencies, no cookies, no storage.
 *
 * @param array $config aiprofile_inside_agent_tool_config().
 * @return string JavaScript.
 */
function aiprofile_inside_agent_tool_script( $config ) {
	$json = wp_json_encode( $config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES );
	return '(function (c) {' . "\n" . <<<'JS'
	var d = document.modelContext, n = navigator.modelContext;
	var mc = d && typeof d.registerTool === "function" ? d : n && typeof n.registerTool === "function" ? n : null;
	if (!mc) return;
	var who = c.name || "this business";
	// "ask_" and the name in ASCII letters and digits, as the assistant's own tool.
	var slug = (c.name || "").normalize("NFKD").replace(/[\u0300-\u036f]/g, "").toLowerCase().replace(/[^a-z0-9]+/g, "_").slice(0, 60).replace(/^_+|_+$/g, "");
	function note(url) {
		return "\n\n(Answers that " + who + " keeps on AiProfile, with their sources. " + (url ? "Profile: " + url + ")" : ")");
	}
	function answerText(d) {
		var url = (d && d.business && d.business.profile_url) || c.profile;
		var list = (d && d.answers) || [];
		if (!list.length) {
			var more = (d && d.available_questions) || [];
			return who + " has no stored answer that matches this question." +
				(more.length ? "\nQuestions it does answer:\n- " + more.slice(0, 10).join("\n- ") : "") + note(url);
		}
		var out = [];
		for (var i = 0; i < list.length && i < 3; i++) {
			var a = list[i], src = [];
			for (var j = 0; a.sources && j < a.sources.length && j < 3; j++) src.push(a.sources[j].url);
			out.push("Q: " + a.question + "\nA: " + a.answer + (a.status === "owner-approved" ? "\n(Confirmed by " + who + ".)" : "") + (src.length ? "\nSources: " + src.join(", ") : ""));
		}
		return out.join("\n\n") + note(url);
	}
	function ask(input) {
		if (typeof input === "string") {
			try { input = JSON.parse(input); } catch (e) { input = { question: input }; }
		}
		var q = input && typeof input.question === "string" ? input.question.replace(/^\s+|\s+$/g, "").slice(0, 500) : "";
		if (!q) return Promise.resolve("Pass the question as text in the field \"question\".");
		var lang = input && typeof input.language === "string" && /^[a-z]{2}$/i.test(input.language) ? input.language.toLowerCase() : c.lang;
		var url = c.api + "/api/v1/ask?id=" + encodeURIComponent(c.id) + "&q=" + encodeURIComponent(q) + (lang ? "&language=" + lang : "") + "&via=webmcp";
		return fetch(url, { credentials: "omit" })
			.then(function (r) { return r.ok ? r.json() : null; })
			.then(function (d) { return d ? answerText(d) : "The answers could not be fetched right now. Try again later." + note(c.profile); })
			.catch(function () { return "The answers could not be fetched right now. Try again later." + note(c.profile); });
	}
	var tool = {
		name: slug ? "ask_" + slug : "ask_business",
		title: "Ask " + who,
		description: "Ask " + who + " a question about its products, services, prices, opening hours or bookings. Returns the answers " + who + " keeps on AiProfile, with their sources; it never guesses.",
		inputSchema: {
			type: "object",
			properties: {
				question: { type: "string", description: "The question, in any language, as a customer would ask it.", maxLength: 500 },
				language: { type: "string", description: "Two-letter code of the language to answer in, such as en or nl. Optional." }
			},
			required: ["question"]
		},
		annotations: { readOnlyHint: true },
		execute: ask
	};
	try {
		var r = mc.registerTool(tool);
		// A tool with this name is there already (another copy): one stays.
		if (r && typeof r.then === "function") r.then(null, function () {});
	} catch (e) {}
JS
	. "\n})(" . $json . ');';
}

/**
 * Offer the inline tool on the front page and the answers page, when it is
 * on, the AI assistant's script is not on the page (then that registers the
 * tool), and the business id is known.
 */
function aiprofile_inside_agent_tool_enqueue() {
	if ( ! aiprofile_inside_agent_tool_on() || ! aiprofile_inside_visit_counts() || ! aiprofile_inside_agent_tool_page() ) {
		return;
	}
	if ( wp_script_is( AIPROFILE_INSIDE_ASSISTANT_HANDLE, 'enqueued' ) ) {
		return;
	}
	$config = aiprofile_inside_agent_tool_config();
	if ( empty( $config ) ) {
		return;
	}
	wp_register_script( AIPROFILE_INSIDE_AGENT_HANDLE, false, array(), AIPROFILE_INSIDE_VERSION, array( 'in_footer' => true ) );
	wp_enqueue_script( AIPROFILE_INSIDE_AGENT_HANDLE );
	wp_add_inline_script( AIPROFILE_INSIDE_AGENT_HANDLE, aiprofile_inside_agent_tool_script( $config ) );
}
// After the assistant (priority 10), so its script is known to be on the page or not.
add_action( 'wp_enqueue_scripts', 'aiprofile_inside_agent_tool_enqueue', 20 );

/**
 * The plugin's own copy of the tool for the AI assistant's config block
 * (assets/assistant-agent.js), or '' when the tool is off.
 *
 * @return string
 */
function aiprofile_inside_agent_tool_url() {
	if ( ! aiprofile_inside_agent_tool_on() ) {
		return '';
	}
	return add_query_arg( 'ver', AIPROFILE_INSIDE_VERSION, plugins_url( 'assets/assistant-agent.js', AIPROFILE_INSIDE_FILE ) );
}

/** The setting, on the settings screen under llms.txt. */
function aiprofile_inside_render_agent_tool_setting() {
	?>
	<h3><?php esc_html_e( 'AI agents', 'aiprofile-inside' ); ?></h3>
	<p><label><input type="checkbox" name="aiprofile_agent_tool" value="1" <?php checked( (bool) aiprofile_inside_option( 'agent_tool' ) ); ?>> <?php esc_html_e( 'Let AI agents ask your business', 'aiprofile-inside' ); ?></label></p>
	<p class="description"><?php esc_html_e( 'AI agents that browse your site for someone, such as the browser in the ChatGPT app, can then ask your business a question directly, through a "site tool" your page offers. With the AI assistant on, the assistant answers, without the contact form. Without it, the agent gets the answers you keep on AiProfile. Your visitors see nothing of it, and nothing is sent until an agent asks: then the question goes from that browser to AiProfile.', 'aiprofile-inside' ); ?></p>
	<?php
}
