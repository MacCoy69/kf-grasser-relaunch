// Filter der Fahrzeugübersicht
(function () {
  var form = document.getElementById("fz-filter");
  if (!form) return;
  var karten = Array.prototype.slice.call(document.querySelectorAll("#fz-raster .fz-karte"));
  var treffer = document.getElementById("fz-treffer");
  var keine = document.getElementById("fz-keine");
  function filtern() {
    var m = form.marke.value, k = form.kraftstoff.value, j = +form.jahr.value || 0, p = +form.preis.value || 0, n = 0;
    karten.forEach(function (c) {
      var d = c.dataset;
      var ok = (!m || d.marke === m) && (!k || d.kraftstoff === k) && (!j || +d.jahr >= j) && (!p || (+d.preis > 0 && +d.preis <= p));
      c.hidden = !ok; if (ok) n++;
    });
    treffer.textContent = n + (n === 1 ? " Fahrzeug" : " Fahrzeuge");
    keine.hidden = n > 0;
  }
  form.addEventListener("change", filtern);
  document.getElementById("fz-zuruecksetzen").addEventListener("click", function () { form.reset(); filtern(); });
})();

// Große Bildansicht auf den Fahrzeugseiten
(function () {
  var links = Array.prototype.slice.call(document.querySelectorAll(".fz-bild"));
  var box = document.getElementById("fz-lightbox");
  if (!links.length || !box || !box.showModal) return;
  var img = document.createElement("img"), i = 0;
  box.insertBefore(img, box.firstChild);
  function zeige(n) { i = (n + links.length) % links.length; var a = links[i], b = a.querySelector("img"); img.src = a.getAttribute("href"); img.alt = b ? b.alt : (a.getAttribute("data-alt") || ""); }
  links.forEach(function (a, n) { a.addEventListener("click", function (e) { e.preventDefault(); zeige(n); box.showModal(); }); });
  box.querySelector(".fz-lb-zu").addEventListener("click", function () { box.close(); });
  box.querySelector(".fz-lb-vor").addEventListener("click", function () { zeige(i + 1); });
  box.querySelector(".fz-lb-zurueck").addEventListener("click", function () { zeige(i - 1); });
  box.addEventListener("keydown", function (e) { if (e.key === "ArrowRight") zeige(i + 1); if (e.key === "ArrowLeft") zeige(i - 1); });
  box.addEventListener("click", function (e) { if (e.target === box) box.close(); });
})();
