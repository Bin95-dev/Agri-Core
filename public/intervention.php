<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/im_lib.php';
// require __DIR__ . '../../includes/auth.php';

im_require_login();

$pdo     = im_db();
$status  = in_array($_GET['status'] ?? '', ['received', 'pending', 'orphan'], true) ? $_GET['status'] : 'all';
$q       = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 100);
$page    = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 50;
$orphan  = $status === 'orphan';

/* ---------- Summary ---------- */
$stats = $pdo->query(
    "SELECT
       (SELECT COUNT(*) FROM im_registered) AS registered,
       (SELECT COUNT(*) FROM im_registered r
         WHERE EXISTS (SELECT 1 FROM im_interventions i WHERE i.rsbsa_key = r.rsbsa_key)) AS received,
       (SELECT COUNT(DISTINCT i.rsbsa_key) FROM im_interventions i
         WHERE NOT EXISTS (SELECT 1 FROM im_registered r WHERE r.rsbsa_key = i.rsbsa_key)) AS orphans"
)->fetch();
$registered = (int) $stats['registered'];
$received   = (int) $stats['received'];
$orphans    = (int) $stats['orphans'];
$pending    = $registered - $received;
$coverage   = $registered > 0 ? round($received / $registered * 100, 1) : 0;

/* ---------- List ---------- */
$parts = im_list_parts($status, $q);

$countStmt = $pdo->prepare($parts['count'] . $parts['from'] . $parts['where']);
$countStmt->execute($parts['params']);
$total      = (int) $countStmt->fetchColumn();
$totalPages = max(1, (int) ceil($total / $perPage));
$page       = min($page, $totalPages);
$offset     = ($page - 1) * $perPage;

$listStmt = $pdo->prepare(
    "{$parts['select']} {$parts['from']}{$parts['where']}{$parts['group']} ORDER BY 1 LIMIT $perPage OFFSET $offset"
);
$listStmt->execute($parts['params']);
$rows = $listStmt->fetchAll();

// Extra information for "Not in registry" rows.
$keys    = array_column($rows, 'rsbsa_key');
$diag    = $orphan ? im_diagnose($pdo, $keys) : [];
$remarks = $orphan ? im_remarks_for($pdo, $keys) : [];

// Show up to 5 columns of the uploaded file next to the RSBSA number.
$hidden = array_merge(IM_REGISTERED_HEADERS, IM_BENEFICIARY_HEADERS);
$cols   = [];
if ($rows) {
    $first = json_decode($rows[0]['row_json'], true) ?: [];
    $cols  = array_slice(array_values(array_filter(
        array_keys($first),
        fn($k) => !in_array(im_norm($k), $hidden, true)
    )), 0, 5);
}

// Admin panel: beneficiary files that can be deleted one by one.
$sources = im_is_admin()
    ? $pdo->query('SELECT source_file, COUNT(*) AS n FROM im_interventions GROUP BY source_file ORDER BY MAX(id) DESC LIMIT 100')->fetchAll()
    : [];

function im_url(array $override = []): string
{
    global $status, $q, $page;
    $query = array_merge(['status' => $status, 'q' => $q, 'page' => $page], $override);
    return 'intervention.php?' . http_build_query(array_filter($query, fn($v) => $v !== '' && $v !== 1));
}

$flash = im_take_flash();
$tabs  = [
    'all'      => ['All registered', $registered],
    'received' => ['Received', $received],
    'pending'  => ['No intervention yet', $pending],
    'orphan'   => ['Not in registry', $orphans],
];

require_once __DIR__ . '/../includes/header.php';
?>
<style>
  @import url('https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700&display=swap');
  .im,#im-dlg{--im-bg:#f4f6f3;--im-surface:#fff;--im-ink:#1c2a22;--im-muted:#5d6b62;--im-line:#dbe2dc;--im-accent:#1f6b4a;--im-accent-ink:#fff;--im-ok-bg:#dff1e6;--im-ok-ink:#14543a;--im-warn-bg:#fcefd2;--im-warn-ink:#7a5200;--im-bad-bg:#fbe3df;--im-bad-ink:#8a2a1c;
    font-family:"Public Sans",system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;font-size:15px;line-height:1.5;color:var(--im-ink)}
  [data-theme="dark"] .im,[data-theme="dark"] #im-dlg,.dark .im,.dark #im-dlg,.dark-mode .im,.dark-mode #im-dlg{--im-bg:#121a15;--im-surface:#1a241d;--im-ink:#e6efe8;--im-muted:#9bab9f;--im-line:#2c3a31;--im-accent:#5bbd8c;--im-accent-ink:#0c1a12;--im-ok-bg:#1d3a2b;--im-ok-ink:#a8e3c4;--im-warn-bg:#3d3216;--im-warn-ink:#f0cf86;--im-bad-bg:#40201b;--im-bad-ink:#f2b5ab}
  .im{max-width:1100px;margin:0 auto;padding:4px 0 40px}
  .im *,.im *::before,.im *::after,#im-dlg *{box-sizing:border-box}
  .im h1{font-size:1.6rem;margin:0 0 4px}
  .im-sub{color:var(--im-muted);margin:0 0 20px;max-width:65ch}
  .im-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:14px}
  .im-card,.im-stat{background:var(--im-surface);border:1px solid var(--im-line);border-radius:10px;padding:16px}
  .im-card h2{font-size:1rem;margin:0 0 2px}
  .im-card p{margin:0 0 12px;color:var(--im-muted);font-size:.9rem}
  .im-drop{display:block;position:relative;border:2px dashed var(--im-line);border-radius:8px;padding:18px;text-align:center;cursor:pointer;color:var(--im-muted)}
  .im-drop:hover,.im-drop:focus-within{border-color:var(--im-accent);color:var(--im-ink)}
  .im-drop input{position:absolute;inset:0;width:100%;height:100%;opacity:0;cursor:pointer}
  .im-fname{margin-top:10px;font-weight:600;word-break:break-all}
  .im-card .im-btn{margin-top:12px}
  .im-btn{display:inline-block;padding:8px 14px;border:0;border-radius:6px;background:var(--im-accent);color:var(--im-accent-ink);font:inherit;font-size:.9rem;font-weight:600;cursor:pointer;text-decoration:none}
  .im-btn.sm{padding:5px 10px;font-size:.8rem}
  .im-btn.ghost{background:var(--im-surface);color:var(--im-accent);border:1px solid var(--im-accent)}
  .im-btn.danger{background:#b3341f;color:#fff}
  .im-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin:20px 0}
  .im-stat{padding:12px 14px}
  .im-stat b{display:block;font-size:1.6rem;line-height:1.2}
  .im-stat span{color:var(--im-muted);font-size:.85rem}
  .im-bar{height:8px;border-radius:4px;background:var(--im-warn-bg);overflow:hidden;margin-top:8px}
  .im-bar i{display:block;height:100%;background:var(--im-accent)}
  .im-flash{padding:10px 12px;border-radius:8px;margin:14px 0}
  .im-flash.ok{background:var(--im-ok-bg);color:var(--im-ok-ink)}.im-flash.error{background:var(--im-bad-bg);color:var(--im-bad-ink)}
  .im-tools{display:flex;flex-wrap:wrap;gap:10px;align-items:center;margin-bottom:12px}
  .im-tab{display:inline-block;padding:7px 12px;border:1px solid var(--im-line);border-radius:999px;background:var(--im-surface);color:var(--im-ink);font:inherit;text-decoration:none;cursor:pointer}
  .im-tab.active{background:var(--im-accent);color:var(--im-accent-ink);border-color:var(--im-accent)}
  .im-tab.off{opacity:.4;cursor:default}
  .im-tools form{flex:1;min-width:260px;display:flex;gap:8px;margin:0}
  .im-tools input[type=search]{flex:1;min-width:0;padding:8px 10px;border:1px solid var(--im-line);border-radius:6px;background:var(--im-surface);color:var(--im-ink);font:inherit}
  .im-wrap{overflow-x:auto;background:var(--im-surface);border:1px solid var(--im-line);border-radius:10px}
  .im-table{border-collapse:collapse;width:100%;font-size:.9rem}
  .im-table th,.im-table td{padding:9px 12px;text-align:left;border-bottom:1px solid var(--im-line);white-space:nowrap;vertical-align:top}
  .im-table th{background:var(--im-bg);font-weight:600;position:sticky;top:0}
  .im-table tr:last-child td{border-bottom:0}
  .im-table td.wrap{white-space:normal;min-width:240px}
  .im-pill{display:inline-block;padding:2px 10px;border-radius:999px;font-size:.8rem;font-weight:600}
  .im-pill.ok{background:var(--im-ok-bg);color:var(--im-ok-ink)}.im-pill.pend{background:var(--im-warn-bg);color:var(--im-warn-ink)}.im-pill.bad{background:var(--im-bad-bg);color:var(--im-bad-ink)}
  .im-link{margin-left:8px;padding:2px 8px;border:1px solid var(--im-accent);border-radius:999px;font-size:.78rem;font-weight:600;color:var(--im-accent);text-decoration:none}
  .im-link:hover{background:var(--im-accent);color:var(--im-accent-ink)}
  .im-view{background:none;border:0;color:var(--im-accent);font:inherit;font-weight:600;text-decoration:underline;cursor:pointer;padding:0}
  .im-remark{display:flex;flex-direction:column;gap:6px;min-width:260px;margin:0}
  .im-remark select,.im-remark input,.im-admin select,.im-admin input{padding:7px 9px;border:1px solid var(--im-line);border-radius:6px;background:var(--im-surface);color:var(--im-ink);font:inherit;max-width:100%}
  .im-admin{margin-top:22px;background:var(--im-surface);border:1px solid var(--im-line);border-radius:10px;padding:10px 16px}
  .im-admin summary{cursor:pointer;font-weight:600;color:var(--im-bad-ink)}
  .im-admin form{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin:12px 0 4px}
  .im-pager{display:flex;justify-content:space-between;align-items:center;margin-top:12px;color:var(--im-muted);font-size:.9rem}
  .im-pages{display:flex;gap:8px}
  .im-empty{padding:28px;text-align:center;color:var(--im-muted)}
  .im-meta{margin:0 0 8px;color:var(--im-muted);font-size:.85rem}
  #im-dlg{max-width:min(900px,94vw);width:100%;border:1px solid var(--im-line);border-radius:10px;background:var(--im-surface);padding:16px}
  #im-dlg::backdrop{background:rgba(0,0,0,.45)}
  #im-dlg h2{font-size:1.1rem;margin:0 0 8px}
  .im :focus-visible,#im-dlg :focus-visible{outline:2px solid var(--im-accent);outline-offset:2px}
</style>

<div class="im">
  <h1>Intervention Monitoring</h1>
  <p class="im-sub">Matches registered RSBSA farmers to the beneficiary list to show who already received an intervention.</p>

  <?php if ($flash): ?>
    <div class="im-flash <?= $flash['type'] === 'ok' ? 'ok' : 'error' ?>" role="status"><?= im_e($flash['message']) ?></div>
  <?php endif; ?>

  <?php if (im_can_upload()): ?>
    <div class="im-grid">
      <?php foreach (['registered' => ['1. Registered farmers', 'needs an rsbsa_no column'],
                      'beneficiary' => ['2. Beneficiaries', 'needs an RSBSA Control No column']] as $type => [$title, $hint]): ?>
        <form class="im-card" method="post" action="intervention_upload.php" enctype="multipart/form-data">
          <h2><?= im_e($title) ?></h2>
          <p>CSV or Excel, <?= im_e($hint) ?>.</p>
          <input type="hidden" name="csrf_token" value="<?= im_e(im_csrf_token()) ?>">
          <input type="hidden" name="type" value="<?= im_e($type) ?>">
          <label class="im-drop"><input type="file" name="file" accept=".csv,.xlsx,.xls" required><span>Choose file (CSV or Excel)</span></label>
          <div class="im-fname" aria-live="polite"></div>
          <button class="im-btn" type="submit">Upload</button>
        </form>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="im-stats">
    <div class="im-stat"><b><?= number_format($registered) ?></b><span>Registered farmers</span></div>
    <div class="im-stat"><b><?= number_format($received) ?></b><span>Received an intervention</span><div class="im-bar"><i style="width:<?= (float) $coverage ?>%"></i></div></div>
    <div class="im-stat"><b><?= number_format($pending) ?></b><span>No intervention yet</span></div>
    <div class="im-stat"><b><?= $coverage ?>%</b><span>Coverage</span></div>
    <div class="im-stat"><b><?= number_format($orphans) ?></b><span>Beneficiaries not in registry</span></div>
  </div>

  <div class="im-tools">
    <?php foreach ($tabs as $key => [$label, $count]): ?>
      <a class="im-tab<?= $status === $key ? ' active' : '' ?>"
         href="<?= im_e(im_url(['status' => $key, 'page' => 1])) ?>"><?= im_e($label) ?> (<?= number_format($count) ?>)</a>
    <?php endforeach; ?>
    <form method="get" action="intervention.php">
      <input type="hidden" name="status" value="<?= im_e($status) ?>">
      <input type="search" name="q" value="<?= im_e($q) ?>" placeholder="Search name or RSBSA number" aria-label="Search">
      <button class="im-btn" type="submit">Search</button>
      <a class="im-btn ghost" href="intervention_export.php?<?= im_e(http_build_query(['status' => $status, 'q' => $q])) ?>">Export CSV</a>
    </form>
  </div>

  <div class="im-wrap">
    <table class="im-table">
      <thead>
        <tr>
          <th>RSBSA No.</th>
          <?php foreach ($cols as $c): ?><th><?= im_e($c) ?></th><?php endforeach; ?>
          <th>Status</th><th>Records</th>
          <?php if ($orphan): ?><th>What happened</th><th>Remark</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php if (!$rows): ?>
          <tr><td class="im-empty" colspan="12">No rows to show. Upload the files or change the filter.</td></tr>
        <?php endif; ?>
        <?php foreach ($rows as $row):
            $data = json_decode($row['row_json'], true) ?: [];
            $cnt  = (int) $row['cnt'];
            $rm   = $remarks[$row['rsbsa_key']] ?? null;
        ?>
          <tr>
            <td>
              <?= im_e($row['rsbsa_no']) ?>
              <?php if (!$orphan): ?>
                <a class="im-link" href="<?= im_e(IM_VALIDATE_URL . rawurlencode(trim($row['rsbsa_no']))) ?>"
                   target="_blank" rel="noopener noreferrer">Validate &#8599;</a>
              <?php endif; ?>
            </td>
            <?php foreach ($cols as $c): ?><td><?= im_e($data[$c] ?? '') ?></td><?php endforeach; ?>
            <td>
              <?php if ($orphan): ?><span class="im-pill bad">Not in registry</span>
              <?php elseif ($cnt > 0): ?><span class="im-pill ok">Received</span>
              <?php else: ?><span class="im-pill pend">No intervention yet</span><?php endif; ?>
            </td>
            <td>
              <?php if ($cnt > 0): ?>
                <button class="im-view" type="button" data-view="<?= im_e($row['rsbsa_key']) ?>">View <?= $cnt ?></button>
              <?php else: ?>0<?php endif; ?>
            </td>
            <?php if ($orphan): ?>
              <td class="wrap"><?= im_e($diag[$row['rsbsa_key']] ?? '') ?></td>
              <td>
                <?php if (im_can_remark()): ?>
                  <form class="im-remark" method="post" action="intervention_remark.php">
                    <input type="hidden" name="csrf_token" value="<?= im_e(im_csrf_token()) ?>">
                    <input type="hidden" name="key" value="<?= im_e($row['rsbsa_key']) ?>">
                    <input type="hidden" name="q" value="<?= im_e($q) ?>">
                    <input type="hidden" name="page" value="<?= $page ?>">
                    <select name="reason" aria-label="Reason">
                      <option value="">Choose a reason</option>
                      <?php foreach (IM_REMARK_REASONS as $value => $label): ?>
                        <option value="<?= im_e($value) ?>"<?= ($rm['reason'] ?? '') === $value ? ' selected' : '' ?>><?= im_e($label) ?></option>
                      <?php endforeach; ?>
                    </select>
                    <input type="text" name="note" maxlength="500" value="<?= im_e($rm['note'] ?? '') ?>" placeholder="Remark: what happened?" aria-label="Remark">
                    <button class="im-btn sm" type="submit">Save</button>
                  </form>
                <?php elseif ($rm): ?>
                  <?= im_e(IM_REMARK_REASONS[$rm['reason']] ?? '') ?><?= $rm['note'] !== '' ? ': ' . im_e($rm['note']) : '' ?>
                <?php endif; ?>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="im-pager">
    <span>Showing <?= number_format($total ? $offset + 1 : 0) ?>&ndash;<?= number_format(min($total, $offset + $perPage)) ?> of <?= number_format($total) ?></span>
    <span class="im-pages">
      <?php if ($page > 1): ?><a class="im-tab" href="<?= im_e(im_url(['page' => $page - 1])) ?>">Previous</a><?php else: ?><span class="im-tab off">Previous</span><?php endif; ?>
      <?php if ($page < $totalPages): ?><a class="im-tab" href="<?= im_e(im_url(['page' => $page + 1])) ?>">Next</a><?php else: ?><span class="im-tab off">Next</span><?php endif; ?>
    </span>
  </div>

  <?php if (im_is_admin()): ?>
    <details class="im-admin">
      <summary>Manage data (administrators only)</summary>
      <form method="post" action="intervention_delete.php"
            onsubmit="return confirm('This cannot be undone. Delete the selected data?');">
        <input type="hidden" name="csrf_token" value="<?= im_e(im_csrf_token()) ?>">
        <select name="action" aria-label="What to delete">
          <option value="source">Delete records of one beneficiary file</option>
          <option value="interventions">Clear ALL beneficiary records and remarks</option>
          <option value="registered">Clear ALL registered farmers</option>
        </select>
        <select name="source_file" aria-label="Beneficiary file">
          <option value="">Beneficiary file (for the first option)</option>
          <?php foreach ($sources as $s): ?>
            <option value="<?= im_e($s['source_file']) ?>"><?= im_e($s['source_file']) ?> (<?= number_format((int) $s['n']) ?>)</option>
          <?php endforeach; ?>
        </select>
        <input type="text" name="confirm" placeholder="Type DELETE" autocomplete="off" aria-label="Type DELETE to confirm">
        <button class="im-btn danger" type="submit">Delete</button>
      </form>
    </details>
  <?php endif; ?>
</div>

<dialog id="im-dlg">
  <h2>Interventions received</h2>
  <div id="im-dlg-body"></div>
  <p><button class="im-btn" type="button" id="im-dlg-close">Close</button></p>
</dialog>

<script>
(() => {
  const dlg = document.getElementById('im-dlg');
  const body = document.getElementById('im-dlg-body');
  document.getElementById('im-dlg-close').addEventListener('click', () => dlg.close());
  document.querySelectorAll('.im-drop input').forEach(input => input.addEventListener('change', () => {
    const f = input.files[0];
    input.closest('form').querySelector('.im-fname').textContent = f ? f.name + ' (' + Math.max(1, Math.round(f.size / 1024)).toLocaleString() + ' KB)' : '';
  }));
  document.querySelectorAll('[data-view]').forEach(btn => btn.addEventListener('click', async () => {
    body.textContent = 'Loading…';
    dlg.showModal();
    try {
      const res = await fetch('intervention_view.php?key=' + encodeURIComponent(btn.dataset.view), { credentials: 'same-origin' });
      if (res.ok) { body.innerHTML = await res.text(); } else { body.textContent = 'Could not load the records.'; }
    } catch (e) {
      body.textContent = 'Could not load the records.';
    }
  }));
})();
</script>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>