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

// Menu du wiki et des nouveautés : [data-menu] le replie ou le rouvre. Le menu
// replié sort du parcours clavier (inert).
document.addEventListener('click', function (e) {
  var b = e.target.closest('[data-menu]');
  if (!b) return;
  var m = b.closest('.wiki-mise'), ferme = m.classList.toggle('ferme');
  m.querySelector('.wiki-gauche').inert = ferme;
  b.setAttribute('aria-expanded', String(!ferme));
  b.setAttribute('aria-label', ferme ? 'Afficher le menu' : 'Masquer le menu');
});

// La barre du site se cache dès que la page défile (html.defile) ; le bouton
// du menu et le menu montent à sa place. Sa hauteur est mesurée : elle
// change quand les liens passent à la ligne.
function defiler() {
  var barre = document.querySelector('.barre');
  if (!barre) return;
  document.documentElement.style.setProperty('--hbarre', barre.offsetHeight + 'px');
  document.documentElement.classList.toggle('defile', scrollY > 0);
}
addEventListener('scroll', defiler, {passive: true});
addEventListener('resize', defiler);
addEventListener('DOMContentLoaded', defiler);

// Bloc de code (composant BlocCode, [data-copier]) : un bouton Copier.
addEventListener('DOMContentLoaded', function () {
  document.querySelectorAll('[data-copier]').forEach(function (bloc) {
    var b = document.createElement('button');
    b.className = 'copier'; b.type = 'button'; b.textContent = 'Copier';
    b.onclick = function () {
      navigator.clipboard.writeText(bloc.querySelector('code').textContent).then(function () {
        b.textContent = 'Copié';
        setTimeout(function () { b.textContent = 'Copier'; }, 1500);
      });
    };
    bloc.append(b);
  });
});
