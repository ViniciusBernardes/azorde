(function () {
  var API_BASE = (window.AZORDE_API_BASE || "/api").replace(/\/$/, "");
  var listRoot = document.getElementById("workshops-list");
  var form = document.getElementById("workshop-enroll-form");
  var select = document.getElementById("workshop_slug");
  var statusEl = document.getElementById("workshop-enroll-status");
  var summaryEl = document.getElementById("workshop-enroll-summary");
  var payPanel = document.getElementById("workshop-pay-panel");
  var workshops = [];

  function esc(s) {
    return String(s == null ? "" : s)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;");
  }

  function money(cents) {
    return (Number(cents || 0) / 100).toLocaleString("pt-BR", {
      style: "currency",
      currency: "BRL",
    });
  }

  function spotsHtml(w) {
    var place = w.location ? esc(w.location) : "";
    var spots = "";
    if (w.full) {
      spots = "vagas esgotadas";
    } else if (w.remaining != null) {
      spots =
        w.remaining +
        (Number(w.remaining) === 1 ? " vaga restante" : " vagas restantes");
    } else {
      spots = "vagas limitadas";
    }
    if (!place && !spots) return "";
    return (
      '<p class="workshop-card__place">' +
      (place ? place + " · " : "") +
      spots +
      "</p>"
    );
  }

  function sessionsHtml(sessions) {
    if (!sessions || !sessions.length) return "";
    return (
      '<ol class="workshop-card__timeline">' +
      sessions
        .map(function (s) {
          return (
            "<li>" +
            (s.date ? '<span class="workshop-card__date">' + esc(s.date) + "</span>" : "") +
            "<span>" +
            esc(s.label || "") +
            "</span></li>"
          );
        })
        .join("") +
      "</ol>"
    );
  }

  function includesHtml(items) {
    if (!items || !items.length) return "";
    return (
      '<ul class="workshop-card__includes">' +
      items
        .map(function (item) {
          return "<li>" + esc(item) + "</li>";
        })
        .join("") +
      "</ul>"
    );
  }

  function renderWorkshop(w, index) {
    var cover = esc(w.coverImage || "");
    var detail = esc(w.detailImage || "");
    var reverse = index % 2 === 1 ? " workshop-card--reverse" : "";

    return (
      '<article class="workshop-card' +
      reverse +
      '" id="oficina-' +
      esc(w.slug) +
      '">' +
      '<div class="workshop-card__visual">' +
      (cover
        ? '<img class="workshop-card__cover" src="' +
          cover +
          '" alt="' +
          esc(w.title) +
          '" loading="lazy" />'
        : "") +
      (detail
        ? '<button type="button" class="workshop-card__art-btn" data-art="' +
          detail +
          '" data-art-alt="Programa da oficina ' +
          esc(w.title) +
          '">Ver programa completo</button>'
        : "") +
      "</div>" +
      '<div class="workshop-card__content">' +
      '<p class="workshop-card__category">' +
      esc(w.category || "Oficina de Cerâmica") +
      "</p>" +
      "<h2>" +
      esc(w.title) +
      "</h2>" +
      (w.subtitle ? '<p class="workshop-card__subtitle">' + esc(w.subtitle) + "</p>" : "") +
      (w.instructor
        ? '<p class="workshop-card__instructor">Com ' + esc(w.instructor) + "</p>"
        : "") +
      (w.tagline ? '<p class="workshop-card__tagline">' + esc(w.tagline) + "</p>" : "") +
      '<div class="workshop-card__facts">' +
      "<div><h3>Encontros</h3>" +
      sessionsHtml(w.sessions) +
      (w.scheduleLabel ? '<p class="workshop-card__schedule">' + esc(w.scheduleLabel) + "</p>" : "") +
      "</div>" +
      "<div><h3>Incluso</h3>" +
      includesHtml(w.includes) +
      "</div>" +
      "</div>" +
      '<div class="workshop-card__footer">' +
      '<div class="workshop-card__price-block">' +
      '<p class="workshop-card__price">' +
      money(w.price) +
      "</p>" +
      '<p class="workshop-card__price-note">Pix ou cartão via InfinitePay</p>' +
      spotsHtml(w) +
      "</div>" +
      (w.full
        ? '<span class="btn" aria-disabled="true">Vagas esgotadas</span>'
        : '<a class="btn" href="#inscricao" data-pick-workshop="' +
          esc(w.slug) +
          '">Inscrever-se</a>') +
      "</div>" +
      (w.observation ? '<p class="workshop-card__note">' + esc(w.observation) + "</p>" : "") +
      "</div>" +
      "</article>"
    );
  }

  function updateSummary() {
    if (!summaryEl || !select) return;
    var w = workshops.find(function (item) {
      return item.slug === select.value;
    });
    if (!w) {
      summaryEl.hidden = true;
      summaryEl.innerHTML = "";
      return;
    }
    summaryEl.hidden = false;
    summaryEl.innerHTML =
      "<strong>" +
      esc(w.title) +
      "</strong>" +
      "<span>" +
      esc(w.scheduleLabel || "") +
      "</span>" +
      "<span>" +
      money(w.price) +
      "</span>" +
      (w.full
        ? "<span>Vagas esgotadas</span>"
        : w.remaining != null
          ? "<span>" +
            w.remaining +
            (Number(w.remaining) === 1 ? " vaga restante" : " vagas restantes") +
            "</span>"
          : "");
  }

  function fillSelect(items) {
    if (!select) return;
    select.innerHTML = items
      .map(function (w) {
        return (
          '<option value="' +
          esc(w.slug) +
          '">' +
          esc(w.title) +
          " — " +
          money(w.price) +
          (w.full ? " — esgotada" : "") +
          "</option>"
        );
      })
      .join("");
    var hash = (location.hash || "").replace("#oficina-", "").replace("#", "");
    if (hash && hash !== "inscricao" && items.some(function (w) { return w.slug === hash; })) {
      select.value = hash;
    }
    updateSummary();
  }

  function setStatus(message, ok) {
    if (!statusEl) return;
    statusEl.hidden = !message;
    statusEl.textContent = message || "";
    statusEl.className = "workshop-form__status" + (ok ? " is-ok" : " is-error");
  }

  function showPayPanel(res) {
    var payUrl = res.paymentUrl;
    var statusPage =
      "/oficinas/pagamento.html?enrollment=" + encodeURIComponent(res.enrollmentId);
    if (!payPanel) {
      window.location = payUrl || statusPage;
      return;
    }
    payPanel.hidden = false;
    payPanel.innerHTML =
      "<h3>Redirecionando para a InfinitePay…</h3>" +
      '<p class="workshop-form__fine">Pix e cartão são pagos no checkout seguro. ' +
      (payUrl
        ? 'Se nada acontecer, <a href="' + esc(payUrl) + '">clique aqui</a>.'
        : '<a href="' + esc(statusPage) + '">Abrir status do pagamento</a>.') +
      "</p>";
    if (payUrl) {
      window.location = payUrl;
    }
  }

  function openArt(src, alt) {
    var existing = document.getElementById("workshop-art-dialog");
    if (existing) existing.remove();
    var dialog = document.createElement("dialog");
    dialog.id = "workshop-art-dialog";
    dialog.className = "workshop-art";
    dialog.innerHTML =
      '<form method="dialog"><button class="workshop-art__close" value="close">Fechar</button></form>' +
      '<img src="' +
      esc(src) +
      '" alt="' +
      esc(alt || "") +
      '" />';
    document.body.appendChild(dialog);
    if (typeof dialog.showModal === "function") dialog.showModal();
    dialog.addEventListener("click", function (e) {
      if (e.target === dialog) dialog.close();
    });
    dialog.addEventListener("close", function () {
      dialog.remove();
    });
  }

  if (listRoot) {
    fetch(API_BASE + "/workshops")
      .then(function (r) {
        if (!r.ok) throw new Error("fail");
        return r.json();
      })
      .then(function (data) {
        workshops = data.items || [];
        if (!workshops.length) {
          listRoot.innerHTML =
            '<p class="workshops-loading">Nenhuma oficina aberta no momento.</p>';
          return;
        }
        listRoot.innerHTML = workshops
          .map(function (w, i) {
            return renderWorkshop(w, i);
          })
          .join("");
        fillSelect(workshops);
      })
      .catch(function () {
        listRoot.innerHTML =
          '<p class="workshops-loading">Não foi possível carregar as oficinas. Tente novamente em instantes.</p>';
      });
  }

  document.addEventListener("click", function (e) {
    var art = e.target.closest("[data-art]");
    if (art) {
      openArt(art.getAttribute("data-art"), art.getAttribute("data-art-alt"));
      return;
    }
    var btn = e.target.closest("[data-pick-workshop]");
    if (!btn || !select) return;
    select.value = btn.getAttribute("data-pick-workshop");
    updateSummary();
  });

  if (select) select.addEventListener("change", updateSummary);

  if (form) {
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      setStatus("");
      var slug = select.value;
      if (!slug) {
        setStatus("Escolha uma oficina.", false);
        return;
      }
      var chosen = workshops.find(function (item) {
        return item.slug === slug;
      });
      if (chosen && chosen.full) {
        setStatus("Esta oficina está com as vagas esgotadas.", false);
        return;
      }
      var methodEl = form.querySelector('input[name="payment_method"]:checked');
      var payload = {
        name: form.name.value.trim(),
        email: form.email.value.trim(),
        phone: form.phone.value.trim(),
        cpf: form.cpf.value.trim(),
        notes: form.notes.value.trim() || null,
        payment_method: methodEl ? methodEl.value : "pix",
      };
      if (!payload.name || !payload.email || !payload.phone) {
        setStatus("Preencha nome, e-mail e WhatsApp.", false);
        return;
      }

      var btn = form.querySelector('button[type="submit"]');
      if (btn) {
        btn.disabled = true;
        btn.textContent = "Gerando pagamento…";
      }

      fetch(API_BASE + "/workshops/" + encodeURIComponent(slug) + "/enrollments", {
        method: "POST",
        headers: {
          Accept: "application/json",
          "Content-Type": "application/json",
        },
        body: JSON.stringify(payload),
      })
        .then(function (r) {
          return r.json().then(function (body) {
            return { ok: r.ok, body: body };
          });
        })
        .then(function (res) {
          if (!res.ok) {
            throw new Error(res.body.message || "Não foi possível enviar a inscrição.");
          }
          setStatus(res.body.message || "Inscrição criada.", true);
          showPayPanel(res.body);
          form.reset();
          fillSelect(workshops);
        })
        .catch(function (err) {
          setStatus(err.message || "Erro ao enviar.", false);
        })
        .finally(function () {
          if (btn) {
            btn.disabled = false;
            btn.textContent = "Pagar e confirmar inscrição";
          }
        });
    });
  }
})();
