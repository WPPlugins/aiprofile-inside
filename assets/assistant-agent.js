/*!
 * AiProfile assistant site tool v1, bundled with AiProfile Inside.
 * Built by `pnpm widget:build` from src/widgets/assistant/ in the AiProfile repository.
 * Not minified, so it can be read as it runs. GPL-2.0-or-later, like the plugin.
 */
"use strict";
(() => {
  var __defProp = Object.defineProperty;
  var __defProps = Object.defineProperties;
  var __getOwnPropDescs = Object.getOwnPropertyDescriptors;
  var __getOwnPropSymbols = Object.getOwnPropertySymbols;
  var __hasOwnProp = Object.prototype.hasOwnProperty;
  var __propIsEnum = Object.prototype.propertyIsEnumerable;
  var __defNormalProp = (obj, key, value) => key in obj ? __defProp(obj, key, { enumerable: true, configurable: true, writable: true, value }) : obj[key] = value;
  var __spreadValues = (a, b) => {
    for (var prop in b || (b = {}))
      if (__hasOwnProp.call(b, prop))
        __defNormalProp(a, prop, b[prop]);
    if (__getOwnPropSymbols)
      for (var prop of __getOwnPropSymbols(b)) {
        if (__propIsEnum.call(b, prop))
          __defNormalProp(a, prop, b[prop]);
      }
    return a;
  };
  var __spreadProps = (a, b) => __defProps(a, __getOwnPropDescs(b));

  // src/widgets/assistant/contract.ts
  var EVENT_PATH = "/api/v1/assistant/event";
  var API_PATHS = {
    session: "/api/v1/assistant/session",
    message: "/api/v1/assistant/message",
    lead: "/api/v1/assistant/lead",
    feedback: "/api/v1/assistant/feedback",
    event: EVENT_PATH
  };
  var AssistantApiError = class extends Error {
    constructor(status, code) {
      super(code);
      this.status = status;
      this.code = code;
      this.name = "AssistantApiError";
    }
  };

  // src/widgets/assistant/client.ts
  function requestCredentials(firstParty) {
    return firstParty === true ? "same-origin" : "omit";
  }
  var KNOWN_CODES = [
    "bad_request",
    "invalid_text",
    "no_contact",
    "invalid_phone",
    "invalid_email",
    "invalid_name",
    "invalid_question",
    "no_consent",
    "ticket_expired",
    "ticket_invalid",
    "session_expired",
    "session_invalid",
    "no_pro",
    "not_own_site",
    "origin_mismatch",
    "disabled",
    "lead_not_allowed",
    "not_found",
    "rate_limited",
    "conversation_limit",
    "business_limit",
    "too_many_conversations",
    "lead_limit",
    "server_error"
  ];
  function codeFrom(status, body) {
    const c = body && typeof body === "object" ? body.error : void 0;
    if (typeof c === "string" && KNOWN_CODES.indexOf(c) >= 0) return c;
    if (status === 402) return "no_pro";
    if (status === 403) return "not_own_site";
    if (status === 429) return "rate_limited";
    if (status === 503) return "disabled";
    if (status >= 400 && status < 500) return "bad_request";
    return "server_error";
  }
  function createHttpClient(opts) {
    const doFetch = opts.fetch || ((url, init) => fetch(url, init));
    const timeoutMs = opts.timeoutMs || 2e4;
    const credentials = requestCredentials(opts.firstParty);
    async function request(url, init) {
      const ctrl = typeof AbortController !== "undefined" ? new AbortController() : null;
      const timer = ctrl ? setTimeout(() => ctrl.abort(), timeoutMs) : null;
      let res;
      try {
        res = await doFetch(url, __spreadProps(__spreadValues({}, init), {
          credentials,
          mode: "cors",
          signal: ctrl ? ctrl.signal : void 0
        }));
      } catch (e) {
        throw new AssistantApiError(0, "server_error");
      } finally {
        if (timer) clearTimeout(timer);
      }
      let body = null;
      try {
        body = await res.json();
      } catch (e) {
        body = null;
      }
      if (!res.ok) throw new AssistantApiError(res.status, codeFrom(res.status, body));
      if (!body || typeof body !== "object") throw new AssistantApiError(res.status, "server_error");
      return body;
    }
    function post(path, payload) {
      return request(opts.api + path, {
        method: "POST",
        headers: { "Content-Type": "text/plain;charset=UTF-8" },
        body: JSON.stringify(payload)
      });
    }
    return {
      openSession: (req) => post(API_PATHS.session, req),
      sendMessage: (req) => post(API_PATHS.message, req),
      sendLead: (req) => post(API_PATHS.lead, req),
      sendFeedback: (req) => post(API_PATHS.feedback, req),
      async refreshTicket() {
        if (!opts.ticketUrl) return null;
        try {
          const body = await request(opts.ticketUrl, { method: "GET" });
          return typeof body.ticket === "string" && body.ticket ? body.ticket : null;
        } catch (e) {
          return null;
        }
      }
    };
  }

  // src/widgets/assistant/bridge.ts
  var PANEL_EVENT = "aiprofile-assistant-panel";

  // src/widgets/assistant/agent.ts
  var MAX_QUESTION = 500;
  function modelContextOf(doc, nav) {
    for (const owner of [doc, nav]) {
      const mc = owner && owner.modelContext;
      if (mc && typeof mc.registerTool === "function") return mc;
    }
    return null;
  }
  function toolName(businessName) {
    const slug = (businessName || "").normalize("NFKD").replace(/[\u0300-\u036f]/g, "").toLowerCase().replace(/[^a-z0-9]+/g, "_").slice(0, 60).replace(/^_+|_+$/g, "");
    return slug ? "ask_" + slug : "ask_business";
  }
  function toolDescription(businessName) {
    const who = businessName || "this business";
    return `Ask ${who} a question about its products, services, prices, opening hours or bookings. The business's own AI assistant answers; when it does not know, it says so and never guesses.`;
  }
  function agentAnswer(reply, businessName, profileUrl) {
    const who = businessName || "the business";
    const lines = [reply.text, "", `(Answered by the AI assistant of ${who} on its own website, via AiProfile.`];
    if (profileUrl) lines.push(`Profile with sources: ${profileUrl})`);
    else lines[2] += ")";
    return lines.join("\n");
  }
  function agentRefusal(code, profileUrl) {
    const see = profileUrl ? ` The profile of the business: ${profileUrl}` : "";
    if (code === "rate_limited" || code === "business_limit" || code === "conversation_limit" || code === "too_many_conversations")
      return "Too many questions from AI agents for this business right now. Try again later." + see;
    if (UNAVAILABLE.indexOf(code) >= 0) return "This business's assistant is not available on this site right now." + see;
    if (code === "invalid_text") return "The question could not be read. Send it as plain text, at most 500 characters.";
    return "The assistant could not answer right now. Try again in a minute." + see;
  }
  var UNAVAILABLE = ["no_pro", "not_own_site", "origin_mismatch", "disabled", "ticket_invalid"];
  function readInput(input) {
    if (typeof input === "string") {
      try {
        const v = JSON.parse(input);
        return v && typeof v === "object" ? v : { question: input };
      } catch (e) {
        return { question: input };
      }
    }
    return input && typeof input === "object" ? input : {};
  }
  function registerAgentTool(o) {
    const cfg = o.config;
    const api = o.api || createHttpClient({ api: cfg.api, ticketUrl: cfg.ticketUrl, firstParty: cfg.firstParty });
    const pagePath = o.pagePath || "/";
    const ctrl = typeof AbortController !== "undefined" ? new AbortController() : null;
    const sessions = {};
    let ticket = cfg.ticket;
    let stopped = false;
    let returned;
    let profileUrl;
    function stop() {
      if (stopped) return;
      stopped = true;
      if (ctrl) ctrl.abort();
      const r = returned;
      try {
        if (r && typeof r.unregister === "function") r.unregister();
      } catch (e) {
      }
    }
    async function open(lang) {
      if (!ticket) ticket = await api.refreshTicket() || "";
      const req = () => api.openSession({ ticket, lang, pagePath, channel: "agent" });
      try {
        return await req();
      } catch (e) {
        if (!(e instanceof AssistantApiError) || e.code !== "ticket_expired") throw e;
        const fresh = await api.refreshTicket();
        if (!fresh) throw e;
        ticket = fresh;
        return req();
      }
    }
    function session(lang) {
      let s = sessions[lang];
      if (!s) {
        s = open(lang);
        sessions[lang] = s;
        s.catch(() => {
          if (sessions[lang] === s) delete sessions[lang];
        });
      }
      return s;
    }
    async function execute(input) {
      const args = readInput(input);
      const question = typeof args.question === "string" ? args.question.trim().slice(0, MAX_QUESTION) : "";
      if (!question) return 'Pass the question as text in the field "question".';
      const asked = typeof args.language === "string" ? args.language.trim().toLowerCase().slice(0, 2) : "";
      const lang = /^[a-z]{2}$/.test(asked) ? asked : cfg.lang;
      for (let attempt = 0; ; attempt++) {
        try {
          const s = await session(lang);
          if (s.profileUrl) profileUrl = s.profileUrl;
          const reply = await api.sendMessage({ session: s.session, text: question });
          return agentAnswer(reply, s.business.name || cfg.name, profileUrl);
        } catch (e) {
          const code = e instanceof AssistantApiError ? e.code : "server_error";
          if ((code === "session_expired" || code === "session_invalid" || code === "conversation_limit") && attempt === 0) {
            delete sessions[lang];
            continue;
          }
          if (UNAVAILABLE.indexOf(code) >= 0) stop();
          return agentRefusal(code, profileUrl);
        }
      }
    }
    const name = toolName(cfg.name);
    const tool = {
      name,
      title: cfg.name ? "Ask " + cfg.name : "Ask this business",
      description: toolDescription(cfg.name),
      inputSchema: {
        type: "object",
        properties: {
          question: { type: "string", description: "The question, in any language, as a customer would ask it.", maxLength: MAX_QUESTION },
          language: { type: "string", description: "Two-letter code of the language to answer in, such as en or nl. Optional." }
        },
        required: ["question"]
      },
      annotations: { readOnlyHint: true },
      execute
    };
    try {
      returned = o.modelContext.registerTool(tool, ctrl ? { signal: ctrl.signal } : void 0);
      const p = returned;
      if (p && typeof p.then === "function") p.then(void 0, () => {
      });
    } catch (e) {
    }
    return { name, stop };
  }
  var mountAgent = (o) => {
    const mc = modelContextOf(document, navigator);
    if (mc) registerAgentTool({ config: o.config, modelContext: mc, pagePath: location.pathname });
  };
  var me = typeof document !== "undefined" ? document.currentScript : null;
  if (me) me.dispatchEvent(new CustomEvent(PANEL_EVENT, { detail: mountAgent }));
})();
