// `?theme=sombre|clair`, posé par la modale de l'extension d'après le thème
// de Revit. Chargé en <head>, de façon bloquante : pas de flash du mauvais thème.
var theme = new URLSearchParams(location.search).get('theme');
if (theme === 'sombre' || theme === 'clair') {
  document.documentElement.setAttribute('data-theme', theme);
}
