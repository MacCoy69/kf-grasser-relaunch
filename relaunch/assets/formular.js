// Sendet Formulare mit data-formular an anfrage.php und zeigt das Ergebnis im
// Formular an. Ist kein PHP verfügbar (z. B. Vorschau ohne Server), öffnet sich
// stattdessen das E-Mail-Programm mit vorbereiteter Nachricht.
(function () {
  var PFLICHT = ["name", "email", "nachricht", "datenschutz"];

  function meldung(form, text, fehler) {
    var p = form.querySelector(".formular-fehler");
    if (!p) {
      p = document.createElement("p");
      p.className = "formular-fehler";
      p.setAttribute("role", "alert");
      form.querySelector("button[type=submit]").insertAdjacentElement("beforebegin", p);
    }
    p.textContent = text;
    p.hidden = false;
    p.classList.toggle("formular-ok", !fehler);
  }

  function markiere(form, felder) {
    form.querySelectorAll("[aria-invalid]").forEach(function (el) { el.removeAttribute("aria-invalid"); });
    felder.forEach(function (n) { if (form.elements[n]) form.elements[n].setAttribute("aria-invalid", "true"); });
    var erstes = form.querySelector("[aria-invalid]");
    if (erstes) erstes.focus();
  }

  function mailto(form) {
    var f = form.elements;
    var wert = function (n) { return f[n] && f[n].value ? f[n].value.trim() : ""; };
    var betreff = "Anfrage: " + (wert("anliegen") || "Website") + (wert("fahrzeug") ? " – " + wert("fahrzeug") : "");
    var text = "Name: " + wert("name") + "\nE-Mail: " + wert("email") + "\n" +
      (wert("telefon") ? "Telefon: " + wert("telefon") + "\n" : "") +
      (wert("fahrzeug") ? "Fahrzeug: " + wert("fahrzeug") + "\n" : "") + "\n" + wert("nachricht") + "\n";
    window.location.href = "mailto:mail@kfz-grasser.de?subject=" + encodeURIComponent(betreff) + "&body=" + encodeURIComponent(text);
  }

  document.querySelectorAll("form[data-formular]").forEach(function (form) {
    form.setAttribute("novalidate", "");
    form.addEventListener("submit", function (e) {
      e.preventDefault();
      var fehlt = PFLICHT.filter(function (n) {
        var el = form.elements[n];
        if (!el) return false;
        if (el.type === "checkbox") return !el.checked;
        return !el.value.trim() || (n === "email" && !el.checkValidity());
      });
      if (fehlt.length) {
        markiere(form, fehlt);
        meldung(form, "Bitte füllen Sie die markierten Felder aus.", true);
        return;
      }
      var knopf = form.querySelector("button[type=submit]");
      knopf.disabled = true;
      fetch(form.getAttribute("action"), { method: "POST", body: new FormData(form), headers: { Accept: "application/json" } })
        .then(function (r) {
          var ct = r.headers.get("Content-Type") || "";
          if (ct.indexOf("application/json") === -1) throw new Error("kein PHP");
          return r.json();
        })
        .then(function (d) {
          if (d.ok) {
            form.reset();
            markiere(form, []);
            meldung(form, d.meldung, false);
          } else {
            markiere(form, d.felder || []);
            meldung(form, d.meldung, true);
          }
        })
        .catch(function () { mailto(form); })
        .then(function () { knopf.disabled = false; });
    });
  });
})();
