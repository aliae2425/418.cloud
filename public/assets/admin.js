// Admin : TinyMCE sur les blocs texte, et un seul champ visible par bloc.
// Chargé par TableauController::configureAssets(), après tinymce.min.js.

const CSRF = () => document.querySelector('meta[name="csrf-medias"]')?.content ?? '';

// L'envoi d'image de TinyMCE, avec le jeton CSRF que images_upload_url
// ne sait pas transmettre.
async function envoyerImage(blobInfo) {
  const corps = new FormData();
  corps.append('file', blobInfo.blob(), blobInfo.filename());
  const reponse = await fetch('/admin/medias', {
    method: 'POST', body: corps, headers: { 'X-CSRF-Token': CSRF() }, credentials: 'same-origin',
  });
  const json = await reponse.json().catch(() => ({}));
  if (!reponse.ok) throw new Error(json.erreur ?? `envoi refusé (${reponse.status})`);
  return json.location;
}

const sombre = () => document.body.classList.contains('ea-dark-scheme');

function editeurs(racine) {
  racine.querySelectorAll('textarea[data-tinymce]:not([data-tinymce-pret])').forEach(zone => {
    // Le prototype d'une collection n'est pas un vrai champ.
    if (zone.name.includes('__name__') || zone.name.includes('__bloc__')) return;
    zone.dataset.tinymcePret = '';
    tinymce.init({
      target: zone,
      license_key: 'gpl',
      base_url: '/assets/vendor/tinymce',
      suffix: '.min',
      menubar: false,
      plugins: 'lists link table image code',
      toolbar: 'blocks | bold italic | bullist numlist | link image table | code',
      block_formats: 'Paragraphe=p; Titre 3=h3; Titre 4=h4',
      // `src` reste tel que renvoyé par l'envoi (/medias/…) : le filtre serveur
      // refuse tout autre chemin.
      relative_urls: false,
      convert_urls: false,
      images_upload_handler: envoyerImage,
      // Le thème d'EasyAdmin (choisi dans le menu de l'admin), pas celui du système.
      skin: sombre() ? 'oxide-dark' : 'oxide',
      content_css: sombre() ? 'dark' : 'default',
      min_height: 320,
      toolbar_mode: 'wrap',
    });
  });
}

// Un bloc montre son éditeur texte OU sa zone de code, selon son type.
// La ligne entière (.form-group : étiquette + champ), avec style.display :
// l'attribut hidden ne gagne pas contre le display des lignes Bootstrap.
function basculer(choix) {
  const bloc = choix.closest('.form-widget-compound');
  const code = choix.value === 'code';
  bloc.querySelectorAll('[data-tinymce]').forEach(z => z.closest('.form-group').style.display = code ? 'none' : '');
  bloc.querySelectorAll('[data-bloc-code]').forEach(z => z.closest('.form-group').style.display = code ? '' : 'none');
}

function preparer(racine) {
  editeurs(racine);
  racine.querySelectorAll('select[data-bloc-type]').forEach(basculer);
}

document.addEventListener('DOMContentLoaded', () => preparer(document));
document.addEventListener('ea.collection.item-added', e => preparer(e.detail?.newElement ?? document));
document.addEventListener('change', e => {
  if (e.target.matches('select[data-bloc-type]')) basculer(e.target);
});
