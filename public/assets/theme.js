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

// `/extension?version=…` : la version installée, gardée pour la session ; le
// logo de la fenêtre Revit ([data-extension]) y ramène avec elle.
var version = location.pathname === '/extension' ? new URLSearchParams(location.search).get('version') : null;
try {
  if (version) sessionStorage.setItem('version', version);
  else version = sessionStorage.getItem('version');
} catch (e) {}
addEventListener('DOMContentLoaded', function () {
  if (!version) return;
  document.querySelectorAll('[data-extension]').forEach(function (a) {
    a.href = '/extension?version=' + encodeURIComponent(version);
  });
});

// La barre du site (base.html.twig) se cache dès que la page défile
// (html.defile). Sa hauteur est mesurée : elle change quand les liens
// passent à la ligne.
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
