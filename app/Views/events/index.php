<section class="mb-8">
  <h1 class="text-5xl font-black tracking-tight text-gray-200">Gérez vos <span class="text-amber-500">événements</span></h1>
  <p class="mt-3 text-gray-600">Inscriptions, tickets PDF, emails et statistiques temps réel.</p>
</section>
<section class="bg-white border border-gray-200 rounded-xl p-4 mb-6 flex flex-wrap gap-3">
  <input id="search-input" class="border rounded-lg px-4 py-2 flex-1 min-w-64" placeholder="Rechercher un événement">
  <select id="filter-category" class="border rounded-lg px-4 py-2"><option value="">Toutes catégories</option><option value="tech">Tech</option><option value="design">Design</option><option value="business">Business</option><option value="science">Science</option></select>
  <select id="filter-places" class="border rounded-lg px-4 py-2"><option value="">Toutes places</option><option value="1">Avec places</option></select>
</section>
<div class="mb-6 flex gap-2"><button class="tab-btn bg-gray-900 text-white px-4 py-2 rounded-lg" data-tab="all">TOUS</button><button class="tab-btn px-4 py-2 rounded-lg bg-white border" data-tab="upcoming">À VENIR</button><button class="tab-btn px-4 py-2 rounded-lg bg-white border" data-tab="full">COMPLETS</button></div>
<section id="events-grid" class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5"></section>
<dialog id="reg-dialog" class="rounded-xl p-0 w-full max-w-md"><form method="dialog" class="p-6 grid gap-4"><h2 id="reg-title" class="font-black text-xl"></h2><input id="reg-name" class="border rounded-lg px-4 py-2" placeholder="Nom complet"><input id="reg-email" class="border rounded-lg px-4 py-2" placeholder="Email"><button id="reg-submit" class="bg-blue-600 text-white rounded-lg py-3 font-bold">S'inscrire</button><button>Annuler</button><button type="button" id="copy-unsub" class="hidden border rounded-lg py-2">Copier mon lien de désinscription</button></form></dialog>
