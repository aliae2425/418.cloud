// `?theme=sombre|clair`, posé par la modale de l'extension d'après le thème
// de Revit. Chargé en <head>, de façon bloquante : pas de flash du mauvais thème.
// Gardé pour la session : un lien suivi dans la modale garde le thème de Revit.
var theme = new URLSearchParams(location.search).get('theme');
try {
  if (theme) sessionStorage.setItem('theme', theme);
  else theme = sessionStorage.getItem('theme');
} catch (e) {}
if (theme === 'sombre' || theme === 'clair') {
  document.documentElement.setAttribute('data-theme', theme);
}
