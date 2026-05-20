<?php $pageTitle = $title ?? 'EventHub Pro'; ?>
<!doctype html>
<html lang="fr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= htmlspecialchars($pageTitle) ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
  <style>
    body{background:#F8F8FA;color:#111827;font-family:Inter,Arial,sans-serif}.cat-tech{--c:#2563EB}.cat-design{--c:#7C3AED}.cat-business{--c:#EA580C}.cat-science{--c:#16A34A}
    .event-card{border-top:2px solid var(--c,#2563EB)}.progress-bar{height:100%;background:var(--c,#2563EB);transition:width .35s}.toast{padding:12px 16px;border-radius:8px;color:white;background:#111827}.toast.error{background:#dc2626}.toast.success{background:#16a34a}
  </style>
</head>
<body>
<nav class="sticky top-0 z-40 bg-white border-b border-gray-200">
  <div class="max-w-6xl mx-auto px-5 py-4 flex items-center justify-between">
    <a href="?route=/" class="font-black text-xl flex items-center gap-2"><span class="bg-amber-500 text-white w-9 h-9 grid place-items-center rounded-lg">E</span>EventHub <span class="text-amber-500">Pro</span></a>
    <div class="flex gap-2 text-sm font-bold">
      <a class="px-3 py-2" href="?route=/">TOUS</a><a class="px-3 py-2" href="?route=/dashboard">DASHBOARD</a><a class="px-3 py-2" href="?route=/events/create">CRÉER</a>
      <button class="bg-amber-500 text-white font-bold px-6 py-2 rounded-lg">CONNEXION</button>
    </div>
  </div>
</nav>
<main class="max-w-6xl mx-auto px-5 py-8">
<?php if (!empty($notice)): ?><div class="mb-4 p-3 rounded bg-amber-100 text-amber-900"><?= htmlspecialchars($notice) ?></div><?php endif; ?>
