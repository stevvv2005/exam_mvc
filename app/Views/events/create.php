<h1 class="text-3xl font-black mb-6">Créer un événement</h1>
<form id="create-form" method="post" action="index.php?route=/api/events/create" class="bg-white border rounded-xl p-6 grid gap-4 max-w-2xl">
  <input name="title" class="border rounded-lg px-4 py-2" placeholder="Titre" required>
  <textarea name="description" class="border rounded-lg px-4 py-2" placeholder="Description" required></textarea>
  <input name="event_date" type="datetime-local" class="border rounded-lg px-4 py-2" required>
  <input name="location" class="border rounded-lg px-4 py-2" placeholder="Lieu" required>
  <input name="capacity" type="number" min="1" class="border rounded-lg px-4 py-2" placeholder="Capacité" required>
  <select name="category" class="border rounded-lg px-4 py-2" required><option value="tech">Tech</option><option value="design">Design</option><option value="business">Business</option><option value="science">Science</option></select>
  <input name="organizer_email" type="email" value="walid.bouarifi@gmail.com" class="border rounded-lg px-4 py-2" required>
  <button class="bg-blue-600 text-white py-3 rounded-lg font-bold">Créer l'événement</button>
</form>
