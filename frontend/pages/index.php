<?php
require __DIR__ . '/../../backend/includes/bootstrap.php';
$pdo = db();
$o = get_int('origin'); $d = get_int('dest');
$results = null; $error = null;
if ($o && $d) {
    if ($o === $d) $error = 'Origin and destination must be different.';
    else $results = search_routes($pdo, $o, $d);
}
// Names for the text boxes after a search (the search itself still uses the stop ids)
$fromStop = $o ? get_stop($pdo, $o) : null;
$toStop   = $d ? get_stop($pdo, $d) : null;
$title = 'Search';
include __DIR__ . '/../partials/header.php';
?>
<section class="hero">
  <picture class="hero-bg" aria-hidden="true">
    <source media="(max-width:640px)" srcset="<?= url('frontend/assets/img/hero-720.webp') ?>" type="image/webp">
    <source media="(max-width:640px)" srcset="<?= url('frontend/assets/img/hero-720.jpg') ?>">
    <source media="(max-width:1100px)" srcset="<?= url('frontend/assets/img/hero-1280.webp') ?>" type="image/webp">
    <source media="(max-width:1100px)" srcset="<?= url('frontend/assets/img/hero-1280.jpg') ?>">
    <source srcset="<?= url('frontend/assets/img/hero-1920.webp') ?>" type="image/webp">
    <img src="<?= url('frontend/assets/img/hero-1920.jpg') ?>" alt="" width="1920" height="720" decoding="async" fetchpriority="high">
  </picture>
  <div class="hero-in">
    <h1>Find your bus in <span>two taps</span></h1>
    <p>CTB and private routes, stops and approximate timetables, kept fresh by commuters and approved by an admin.</p>
    <div class="now" id="now"></div>
  </div>
</section>

<form method="get" class="search-card" id="searchForm" autocomplete="off" data-api="<?= e(url('backend/api/stops.php')) ?>">
  <div class="sf">
    <label for="fromText">From</label>
    <input id="fromText" type="text" class="form-control form-control-lg" placeholder="e.g. Colombo Fort" value="<?= e($fromStop['name'] ?? '') ?>" data-stop-input data-target="origin" data-list="fromList" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="fromList" required>
    <input type="hidden" name="origin" id="origin" value="<?= $o ? (int)$o : '' ?>">
    <ul class="ac-list" id="fromList" role="listbox" hidden></ul>
  </div>
  <button type="button" class="btn swap" id="swapBtn" title="Swap From and To" aria-label="Swap From and To">&#8644;</button>
  <div class="sf">
    <label for="toText">To</label>
    <input id="toText" type="text" class="form-control form-control-lg" placeholder="e.g. Kandy" value="<?= e($toStop['name'] ?? '') ?>" data-stop-input data-target="dest" data-list="toList" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="toList" required>
    <input type="hidden" name="dest" id="dest" value="<?= $d ? (int)$d : '' ?>">
    <ul class="ac-list" id="toList" role="listbox" hidden></ul>
  </div>
  <button class="btn btn-primary btn-lg go">Search</button>
  <p class="form-msg" id="formMsg" role="alert" hidden></p>
</form>
<noscript><div class="alert alert-warning mt-3">Please turn on JavaScript to use the stop search.</div></noscript>

<?php if ($error): ?><div class="alert alert-danger mt-3"><?= e($error) ?></div><?php endif; ?>
<?php if ($results !== null): ?>
  <?php if (!$results): ?>
    <div class="alert alert-info mt-3">No direct bus found in this direction. (Transfers are not supported yet.)</div>
  <?php else: ?>
  <h2 class="h5 section-title"><?= count($results) ?> direct route<?= count($results) > 1 ? 's' : '' ?>: <?= e($fromStop['name'] ?? '') ?> &rarr; <?= e($toStop['name'] ?? '') ?></h2>
  <?php foreach ($results as $r): $isCtb = stripos((string)$r['operator'], 'ctb') !== false; ?>
    <article class="res-card">
      <div class="res-no"><?= e($r['route_no']) ?></div>
      <div class="res-mid">
        <a class="res-name" href="<?= url('frontend/pages/route.php?id=' . (int)$r['route_id']) ?>"><?= e($r['name']) ?></a>
        <span class="op <?= $isCtb ? 'op-ctb' : 'op-private' ?>"><?= e($r['operator']) ?></span>
        <div class="res-sub">About <?= (int)$r['est_minutes'] ?> min &middot; Verified: <?= $r['last_verified'] ? e($r['last_verified']) : 'not yet' ?></div>
        <div class="res-deps">Next:
          <?php if ($r['next_departures']): foreach ($r['next_departures'] as $t): ?><span class="dep"><?= e($t) ?></span><?php endforeach;
          else: ?><span class="text-muted">none left today</span><?php endif; ?></div>
      </div>
      <a class="btn btn-outline-primary btn-sm" href="<?= url('frontend/pages/route.php?id=' . (int)$r['route_id']) ?>">View stops</a>
    </article>
  <?php endforeach; ?>
  <?php endif; ?>
<?php endif; ?>
<?php include __DIR__ . '/../partials/footer.php'; ?>
