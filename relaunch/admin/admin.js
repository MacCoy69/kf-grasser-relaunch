// Rückfrage vor endgültigen Aktionen (Löschen)
document.addEventListener("submit", function (e) {
  var text = e.target.getAttribute("data-bestaetigen");
  if (text && !window.confirm(text)) e.preventDefault();
});
