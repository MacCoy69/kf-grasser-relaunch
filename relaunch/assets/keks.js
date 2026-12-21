// Augenzwinkernder Hinweis: Diese Website setzt keine Cookies.
// Der Hinweis speichert selbst auch nichts. Damit er nicht nervt, erscheint er
// nur auf der Startseite und nicht, wenn man von einer eigenen Seite kommt.
// Er ist keine Einwilligung. Kommen Cookies oder fremde Dienste dazu, muss er
// durch ein echtes Einwilligungsbanner ersetzt werden.
(function () {
  if (document.referrer.indexOf(location.origin + "/") === 0) return;

  var ANTWORT = {
    genial: ["Finden wir auch.", "Weiterhin gute Fahrt."],
    schade: ["Verstehen wir.", "Dafür haben wir Porsche."]
  };

  var kasten = document.createElement("aside");
  kasten.className = "keks";
  kasten.setAttribute("aria-label", "Hinweis zu Cookies");
  kasten.innerHTML =
    '<svg viewBox="0 0 100 100" aria-hidden="true" focusable="false">' +
      '<mask id="keks-biss"><rect x="-10" y="-10" width="120" height="120" fill="#fff"/>' +
        '<circle cx="90" cy="13" r="13" fill="#000"/><circle cx="74" cy="5" r="10" fill="#000"/><circle cx="98" cy="32" r="10" fill="#000"/></mask>' +
      '<g class="scheibe"><g mask="url(#keks-biss)">' +
        '<circle cx="50" cy="50" r="47" fill="#CC9C61"/><circle cx="50" cy="50" r="44" fill="none" stroke="#B5834A" stroke-width="1.5"/>' +
        '<circle cx="50" cy="50" r="22" fill="#B5834A"/>' +
        '<g fill="#4A2C1A"><circle cx="50" cy="13" r="3.4"/><circle cx="59" cy="21" r="2.6"/><circle cx="76" cy="39" r="2.8"/><circle cx="86" cy="50" r="3.4"/><circle cx="77" cy="61" r="2.6"/><circle cx="75" cy="77" r="3.6"/><circle cx="61" cy="77" r="2.6"/><circle cx="50" cy="87" r="3.4"/><circle cx="39" cy="77" r="2.8"/><circle cx="24" cy="76" r="3.4"/><circle cx="23" cy="61" r="2.6"/><circle cx="13" cy="50" r="3.6"/><circle cx="24" cy="39" r="2.6"/><circle cx="24" cy="24" r="3.4"/><circle cx="39" cy="22" r="2.8"/></g>' +
      '</g>' +
      '<circle cx="50" cy="50" r="7.5" fill="#fff"/>' +
      '<g fill="#fff"><circle cx="50" cy="35.5" r="2.4"/><circle cx="63.8" cy="45.5" r="2.4"/><circle cx="58.5" cy="61.7" r="2.4"/><circle cx="41.5" cy="61.7" r="2.4"/><circle cx="36.2" cy="45.5" r="2.4"/></g></g>' +
      '<path d="M7 29 A48 48 0 0 0 7 71 L24 63 A29 29 0 0 1 24 37 Z" fill="#A8332A" stroke="#A8332A" stroke-width="4" stroke-linejoin="round"/>' +
    '</svg>' +
    '<div><span class="eyebrow">Cookie-Hinweis</span>' +
      '<div class="keks-text" role="status"><h2>„Ich habe heute leider kein Cookie für dich.“</h2>' +
      '<p>Diese Website setzt derzeit keine Cookies und baut keine Verbindung zu US‑Servern auf. Zustimmen müssen Sie hier also nichts. <a href="datenschutz.html">Datenschutz</a></p></div>' +
      '<div class="keks-knoepfe"><button class="knopf" type="button" data-antwort="genial">Genial</button>' +
      '<button class="knopf zweit" type="button" data-antwort="schade">Schade</button></div></div>';

  function schliessen() {
    document.removeEventListener("keydown", taste);
    kasten.classList.remove("da");
    setTimeout(function () { kasten.remove(); }, 800);
  }
  function taste(e) { if (e.key === "Escape") schliessen(); }

  kasten.addEventListener("click", function (e) {
    var knopf = e.target.closest("[data-antwort]");
    if (!knopf) return;
    var a = ANTWORT[knopf.getAttribute("data-antwort")];
    kasten.querySelector("h2").textContent = a[0];
    kasten.querySelector("p").textContent = a[1];
    kasten.querySelector(".keks-knoepfe").remove();
    kasten.classList.add("weiter");
    setTimeout(schliessen, 2600);
  });

  setTimeout(function () {
    document.body.appendChild(kasten);
    document.addEventListener("keydown", taste);
    kasten.getBoundingClientRect();
    kasten.classList.add("da");
  }, 1500);
})();
