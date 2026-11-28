(() => {
  "use strict";

  const initialMessages = [
    { role: "assistant", text: "Hola, Nashla. Soy SecureAI, el asistente de seguridad de SecureBusiness. Puedo ayudarte a revisar señales, resumir riesgos y proponer próximos pasos con la información disponible en esta demostración.", time: "Ahora" },
    { role: "assistant", text: "¿Qué aspecto de seguridad quieres analizar?", time: "Ahora", kind: "welcome" }
  ];
  const demoHistory = [
    { id: "Q-104", query: "¿Qué debo revisar ante un intento de acceso inusual?", category: "Incidentes", time: "Hoy · 09:42", result: "Señal de acceso inusual · prioridad alta" },
    { id: "Q-103", query: "Resume las vulnerabilidades críticas abiertas", category: "Vulnerabilidades", time: "Ayer · 16:18", result: "2 hallazgos requieren atención" },
    { id: "Q-102", query: "¿Cómo puedo reducir el riesgo de continuidad?", category: "Riesgos", time: "Ayer · 11:05", result: "3 medidas preventivas sugeridas" },
    { id: "Q-101", query: "Prepara una lista para revisar el firewall", category: "Activos", time: "24 nov. · 14:30", result: "Lista de revisión generada" }
  ];
  const session = { messages: [...initialMessages], history: [...demoHistory], counter: 105 };
  const esc = value => String(value ?? "").replace(/[&<>"']/g, char => ({"&":"&amp;","<":"&lt;",">":"&gt;",'"':"&quot;","'":"&#39;"}[char]));
  const icon = name => '<svg class="icon" aria-hidden="true"><use href="#i-' + name + '"></use></svg>';

  function pageHeader() {
    return '<section class="page-heading secureai-heading"><div><p class="eyebrow">SECUREBUSINESS · INTELIGENCIA DE SEGURIDAD</p><h1>SecureAI</h1><p class="page-subtitle">Asistencia para analizar señales y priorizar acciones de seguridad.</p></div><span class="secureai-demo-chip"><i></i> Modo demostración</span></section>';
  }

  function messageMarkup(message) {
    const assistant = message.role === "assistant";
    return '<article class="secureai-message ' + (assistant ? "message-assistant" : "message-user") + '"><span class="secureai-message-avatar">' + (assistant ? icon("spark") : "NF") + '</span><div class="secureai-message-body"><div class="secureai-message-meta"><strong>' + (assistant ? "SecureAI" : "Nashla Fernandez") + '</strong><time>' + esc(message.time) + '</time></div><div class="secureai-message-copy">' + (message.html || '<p>' + esc(message.text) + '</p>') + '</div></div></article>';
  }

  function historyMarkup(item) {
    return '<button class="secureai-history-item" type="button" data-secureai-history="' + esc(item.id) + '"><span class="history-item-icon">' + icon("clock") + '</span><span class="history-item-copy"><strong>' + esc(item.query) + '</strong><small>' + esc(item.category) + ' · ' + esc(item.time) + '</small></span><span class="history-item-arrow">›</span></button>';
  }

  function render() {
    return pageHeader() +
      '<section class="secureai-workspace" aria-label="Asistente SecureAI">' +
        '<article class="surface-card secureai-chat-card"><header class="secureai-chat-header"><div class="secureai-chat-brand"><span class="secureai-brand-icon">' + icon("spark") + '</span><div><h2>Asistente de seguridad</h2><p><i></i> Disponible · respuesta simulada</p></div></div><button class="secureai-icon-button" type="button" data-secureai-action="new-chat" aria-label="Nueva conversación" title="Nueva conversación">＋</button></header>' +
          '<div class="secureai-chat-scroll"><div class="secureai-messages" id="secureai-messages" aria-live="polite" aria-label="Conversación">' + session.messages.map(messageMarkup).join("") + '</div></div>' +
          '<div class="secureai-composer-area"><div class="secureai-suggestions" aria-label="Consultas sugeridas"><button type="button" data-secureai-prompt="Analiza el intento de acceso inusual" >Analizar un incidente</button><button type="button" data-secureai-prompt="Resume las vulnerabilidades críticas abiertas">Revisar vulnerabilidades</button><button type="button" data-secureai-prompt="¿Cómo reduzco el riesgo de continuidad?">Reducir un riesgo</button></div><form class="secureai-composer" id="secureai-form"><label class="visually-hidden" for="secureai-input">Escribe una consulta de seguridad</label><textarea id="secureai-input" name="query" rows="1" maxlength="600" placeholder="Pregunta sobre un incidente, activo o riesgo…" required></textarea><button class="secureai-send-button" type="submit" aria-label="Enviar consulta">' + icon("arrow") + '</button></form><div class="secureai-privacy-note">' + icon("shield") + '<span>No incluyas contraseñas, claves ni información sensible. Esta conversación es temporal y de demostración.</span></div></div>' +
        '</article>' +
        '<aside class="secureai-side-column"><article class="surface-card secureai-context-card"><div class="secureai-section-title"><span class="secureai-section-icon tone-violet">' + icon("shield") + '</span><div><h2>Contexto de seguridad</h2><p>Señales ficticias de la organización</p></div></div><div class="secureai-context-score"><div><span>Estado de revisión</span><strong>Atención prioritaria</strong></div><span class="secureai-pulse"></span></div><ul class="secureai-context-list"><li><span class="context-dot dot-red"></span><span><strong>2</strong> vulnerabilidades críticas abiertas</span></li><li><span class="context-dot dot-amber"></span><span><strong>3</strong> alertas pendientes de revisión</span></li><li><span class="context-dot dot-blue"></span><span><strong>5</strong> riesgos registrados en la demo</span></li></ul><p class="secureai-context-footnote">El asistente no consulta datos reales ni el backend.</p></article>' +
          '<article class="surface-card secureai-recommendation-card"><div class="secureai-section-title"><span class="secureai-section-icon tone-teal">' + icon("check") + '</span><div><h2>Recomendaciones</h2><p>Guía visual · no ejecuta cambios</p></div></div><ol class="secureai-recommendations"><li><span>01</span><div><strong>Verifica el evento</strong><p>Confirma hora, origen y cuenta afectada.</p></div></li><li><span>02</span><div><strong>Prioriza el activo</strong><p>Comprueba criticidad y exposición.</p></div></li><li><span>03</span><div><strong>Documenta el seguimiento</strong><p>Registra responsable y próxima revisión.</p></div></li></ol></article></aside>' +
      '</section>' +
      '<section class="row g-3 secureai-lower-row"><div class="col-12 col-xl-7"><article class="surface-card secureai-results-card"><div class="secureai-section-title"><span class="secureai-section-icon tone-amber">' + icon("alert") + '</span><div><h2>Resultados y alertas de IA</h2><p>Hallazgos generados en esta sesión de demostración</p></div><span class="secureai-result-count" id="secureai-result-count">2</span></div><div class="secureai-result-list" id="secureai-result-list"><article class="secureai-result-item result-high"><span class="result-severity-mark"></span><div><div class="result-item-top"><strong>Intento de acceso inusual</strong><span>Prioridad alta</span></div><p>Validar el origen y contrastar con la actividad reciente de la cuenta.</p><small>Propuesta por SecureAI · sin acción automática</small></div></article><article class="secureai-result-item result-medium"><span class="result-severity-mark"></span><div><div class="result-item-top"><strong>Revisión de vulnerabilidades</strong><span>Prioridad media</span></div><p>Confirmar el activo afectado y la ventana de mantenimiento disponible.</p><small>Recomendación de demostración · no crea una alerta real</small></div></article></div></article></div>' +
        '<div class="col-12 col-xl-5"><article class="surface-card secureai-history-card"><div class="secureai-section-title"><span class="secureai-section-icon tone-blue">' + icon("clock") + '</span><div><h2>Historial de consultas</h2><p><span id="secureai-history-count">' + session.history.length + '</span> consultas · datos ficticios</p></div></div><label class="secureai-history-search"><span>⌕</span><input type="search" id="secureai-history-search" placeholder="Buscar en el historial…" aria-label="Buscar consultas"></label><div class="secureai-history-list" id="secureai-history-list">' + session.history.map(historyMarkup).join("") + '<p class="secureai-empty-state" id="secureai-history-empty" hidden>No hay consultas que coincidan.</p></div></article></div></section>' +
      '<p class="secureai-integration-note">Integración pendiente: Jen definirá el contrato REST. SecureAI todavía no realiza solicitudes de red.</p>';
  }

  function replyFor(query) {
    const q = query.toLocaleLowerCase("es");
    let title = "Revisión inicial de seguridad";
    let severity = "Prioridad media";
    let category = "Seguridad";
    let finding = "La consulta requiere validar el contexto, el activo relacionado y la evidencia disponible antes de concluir.";
    let recommendations = ["Identifica el activo y el responsable", "Reúne evidencia verificable", "Registra el resultado en el módulo correspondiente"];
    let alertTitle = "Verificación recomendada";

    if (/incidente|acceso|phishing|cuenta/.test(q)) {
      title = "Evaluación del evento de acceso"; severity = "Prioridad alta"; category = "Incidentes";
      finding = "Un acceso desde un origen inusual merece validación. Con los datos de esta demo no se puede confirmar una intrusión.";
      recommendations = ["Confirma la hora, el origen y la cuenta", "Revisa los intentos cercanos y el estado de la cuenta", "Escala al responsable si la actividad no se reconoce"];
      alertTitle = "Revisar acceso inusual";
    } else if (/vulnerabilidad|cve|parche|openssl/.test(q)) {
      title = "Priorización de vulnerabilidades"; severity = "Prioridad alta"; category = "Vulnerabilidades";
      finding = "Conviene revisar primero los hallazgos críticos en activos expuestos. La lista de esta respuesta es orientativa y no consulta el inventario real.";
      recommendations = ["Confirma versión y activo afectado", "Valida disponibilidad de parche con el equipo técnico", "Documenta la remediación y su fecha"];
      alertTitle = "Validar vulnerabilidad crítica";
    } else if (/riesgo|continuidad|impacto/.test(q)) {
      title = "Revisión de riesgo operativo"; severity = "Prioridad media"; category = "Riesgos";
      finding = "La continuidad depende de identificar servicios críticos, responsables y medidas de recuperación probadas.";
      recommendations = ["Identifica el servicio y sus dependencias", "Verifica respaldos y tiempos de recuperación", "Asigna responsable y fecha de revisión"];
      alertTitle = "Seguimiento de continuidad";
    }

    return { title: alertTitle, severity, category, finding, recommendations };
  }

  function formatReply(payload) {
    const data = payload && typeof payload === "object" ? payload : {};
    const category = String(data.category || "Seguridad");
    const title = String(data.title || "Revisión inicial de seguridad");
    const finding = String(data.finding || "Valida el contexto y la evidencia disponible antes de tomar una decisión.");
    const severity = String(data.severity || "Prioridad media");
    const recommendations = Array.isArray(data.recommendations) ? data.recommendations.slice(0, 5).map(String) : [];
    const recs = (recommendations.length ? recommendations : ["Identifica el activo y el responsable", "Reúne evidencia verificable", "Registra el resultado en el módulo correspondiente"]).map((text, index) => '<li><span>' + String(index + 1).padStart(2, "0") + '</span>' + esc(text) + '</li>').join("");
    const html = '<div class="secureai-answer-intro"><span class="secureai-answer-label">Análisis simulado · ' + esc(category) + '</span><h3>' + esc(title) + '</h3><p>' + esc(finding) + '</p></div><div class="secureai-answer-recommendations"><strong>Próximos pasos sugeridos</strong><ol>' + recs + '</ol></div><div class="secureai-answer-disclaimer">Recomendación automatizada de demostración. Verifica los hallazgos antes de tomar decisiones.</div>';
    return { html, title, severity, category, finding };
  }

  // Punto de integración deliberadamente independiente de rutas: Jen definirá el contrato REST.
  // Un adaptador futuro puede exponer analyze({ query }) y devolver campos estructurados.
  async function analyzeQuery(query) {
    const adapter = window.SBSecureAIAdapter;
    if (adapter && typeof adapter.analyze === "function") {
      try { return formatReply(await adapter.analyze({ query })); }
      catch { return formatReply({ title: "No se pudo completar el análisis", severity: "Revisión requerida", category: "Estado del servicio", finding: "El adaptador de SecureAI no respondió. Revisa el estado del servicio y vuelve a intentarlo.", recommendations: ["Intenta nuevamente más tarde", "Consulta al responsable del servicio"] }); }
    }
    return formatReply(replyFor(query));
  }

  function scrollChat() {
    const scroller = document.querySelector(".secureai-chat-scroll");
    if (scroller) scroller.scrollTop = scroller.scrollHeight;
  }

  async function sendQuery(raw) {
    const query = String(raw || "").trim();
    if (!query || location.hash.slice(1) !== "secureai") return;
    const now = new Intl.DateTimeFormat("es-DO", { hour: "2-digit", minute: "2-digit" }).format(new Date());
    const reply = await analyzeQuery(query);
    session.messages.push({ role: "user", text: query, time: now });
    session.messages.push({ role: "assistant", html: reply.html, time: now });
    const category = reply.category;
    session.history.unshift({ id: "Q-" + session.counter, query, category, time: "Ahora · " + now, result: reply.title });
    session.counter += 1;
    const messages = document.getElementById("secureai-messages");
    if (messages) messages.innerHTML = session.messages.map(messageMarkup).join("");
    addResult(reply);
    renderHistory();
    scrollChat();
  }

  function addResult(reply) {
    const list = document.getElementById("secureai-result-list");
    if (!list) return;
    const item = document.createElement("article");
    item.className = "secureai-result-item " + (reply.severity === "Prioridad alta" ? "result-high" : "result-medium");
    item.innerHTML = '<span class="result-severity-mark"></span><div><div class="result-item-top"><strong>' + esc(reply.title) + '</strong><span>' + esc(reply.severity) + '</span></div><p>' + esc(reply.finding) + '</p><small>Propuesta por SecureAI · sin acción automática</small></div>';
    list.prepend(item);
    const count = document.getElementById("secureai-result-count");
    if (count) count.textContent = String(list.querySelectorAll(".secureai-result-item").length);
  }

  function renderHistory() {
    const list = document.getElementById("secureai-history-list");
    if (!list) return;
    const q = (document.getElementById("secureai-history-search")?.value || "").toLocaleLowerCase("es");
    const matches = session.history.filter(item => (item.query + item.category + item.result).toLocaleLowerCase("es").includes(q));
    list.innerHTML = matches.map(historyMarkup).join("") + '<p class="secureai-empty-state" id="secureai-history-empty" ' + (matches.length ? "hidden" : "") + '>No hay consultas que coincidan.</p>';
    const count = document.getElementById("secureai-history-count");
    if (count) count.textContent = String(session.history.length);
  }

  function loadHistory(id) {
    const item = session.history.find(entry => entry.id === id);
    if (!item) return;
    const response = formatReply(replyFor(item.query));
    session.messages = [initialMessages[0], initialMessages[1], { role: "user", text: item.query, time: item.time }, { role: "assistant", html: response.html, time: item.time }];
    const messages = document.getElementById("secureai-messages");
    if (messages) messages.innerHTML = session.messages.map(messageMarkup).join("");
    scrollChat();
  }

  function activate() {
    const input = document.getElementById("secureai-input");
    const form = document.getElementById("secureai-form");
    form?.addEventListener("submit", event => {
      event.preventDefault();
      sendQuery(input?.value);
      if (input) { input.value = ""; input.style.height = "auto"; }
    });
    input?.addEventListener("input", () => {
      input.style.height = "auto";
      input.style.height = Math.min(input.scrollHeight, 120) + "px";
    });
    document.getElementById("secureai-history-search")?.addEventListener("input", renderHistory);
  }

  document.addEventListener("click", event => {
    if (location.hash.slice(1) !== "secureai") return;
    const prompt = event.target.closest("[data-secureai-prompt]");
    if (prompt) { sendQuery(prompt.dataset.secureaiPrompt); return; }
    const history = event.target.closest("[data-secureai-history]");
    if (history) { loadHistory(history.dataset.secureaiHistory); return; }
    const action = event.target.closest("[data-secureai-action]");
    if (action?.dataset.secureaiAction === "new-chat") {
      session.messages = [...initialMessages];
      const container = document.getElementById("secureai-messages");
      if (container) container.innerHTML = session.messages.map(messageMarkup).join("");
      const input = document.getElementById("secureai-input");
      input?.focus(); scrollChat();
    }
  });

  window.SBSecureAI = { render, activate };
  if (location.hash === "#secureai") window.dispatchEvent(new Event("hashchange"));
})();
