<?php
session_start();
require __DIR__ . '/../config/database.php';
require __DIR__ . '/../includes/auth.php';

// Redirect if not logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Role helpers (compare lowercase on both sides)
$role    = strtolower($_SESSION['role'] ?? '');
$isAdmin = in_array($role, ['admin', 'fca_admin'], true);

// Load cooperatives for filter
$cooperatives = $pdo->query("SELECT id, cooperative_name FROM cooperatives ORDER BY cooperative_name")->fetchAll(PDO::FETCH_ASSOC);

include __DIR__ . '/../includes/header.php';
?>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
    .docs-page {
        --ink: #0f172a;
        --ink-soft: #475569;
        --ink-mute: #94a3b8;
        --line: #e2e8f0;
        --surface: #ffffff;
        --canvas: #f6f8fb;
        --brand: #0f766e;
        --brand-strong: #115e59;
        --brand-tint: #ccfbf1;
        --ok: #15803d;
        --ok-tint: #dcfce7;
        --warn: #b45309;
        --warn-tint: #fef3c7;
        --bad: #b91c1c;
        --bad-tint: #fee2e2;
        --radius: 12px;
        font-family: 'DM Sans', system-ui, -apple-system, 'Segoe UI', sans-serif;
        color: var(--ink);
        padding-bottom: 3rem;
    }

    /* ---------- Page header ---------- */
    .docs-page .page-head {
        display: flex;
        flex-wrap: wrap;
        gap: 1rem;
        align-items: flex-end;
        justify-content: space-between;
        padding: 1.5rem 0 1.25rem;
    }
    .docs-page .page-title {
        font-size: 1.75rem;
        font-weight: 700;
        letter-spacing: -0.02em;
        margin: 0;
    }
    .docs-page .page-sub {
        margin: .25rem 0 0;
        color: var(--ink-soft);
        font-size: .95rem;
    }
    .docs-page .head-actions { display: flex; gap: .5rem; flex-wrap: wrap; }

    /* ---------- Buttons ---------- */
    .docs-page .btn {
        font-weight: 600;
        font-size: .9rem;
        border-radius: 10px;
        padding: .55rem .95rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .45rem;
        transition: background-color .15s, border-color .15s, box-shadow .15s;
    }
    .docs-page .btn:focus-visible,
    .docs-page .form-select:focus-visible,
    .docs-page .form-control:focus-visible {
        outline: 3px solid rgba(15, 118, 110, .35);
        outline-offset: 1px;
    }
    .docs-page .btn-brand {
        background: var(--brand);
        border: 1px solid var(--brand);
        color: #fff;
    }
    .docs-page .btn-brand:hover { background: var(--brand-strong); border-color: var(--brand-strong); color: #fff; }
    .docs-page .btn-ghost {
        background: var(--surface);
        border: 1px solid var(--line);
        color: var(--ink);
    }
    .docs-page .btn-ghost:hover { background: var(--canvas); border-color: #cbd5e1; }

    /* ---------- Filter bar ---------- */
    .docs-page .panel {
        background: var(--surface);
        border: 1px solid var(--line);
        border-radius: var(--radius);
        box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
    }
    .docs-page .filter-bar { padding: 1rem 1.25rem; margin-bottom: 1rem; }
    .docs-page .form-label {
        font-size: .8rem;
        font-weight: 600;
        color: var(--ink-soft);
        margin-bottom: .35rem;
    }
    .docs-page .form-select,
    .docs-page .form-control {
        border-radius: 10px;
        border: 1px solid var(--line);
        padding: .55rem .75rem;
        font-size: .92rem;
        color: var(--ink);
    }
    .docs-page .form-select:focus,
    .docs-page .form-control:focus {
        border-color: var(--brand);
        box-shadow: 0 0 0 3px rgba(15, 118, 110, .15);
    }
    .docs-page .filter-meta {
        display: flex;
        align-items: center;
        gap: .5rem;
        min-height: 1.5rem;
        margin-top: .75rem;
        font-size: .82rem;
        color: var(--ink-soft);
    }
    .docs-page .chip {
        display: inline-flex;
        align-items: center;
        gap: .35rem;
        padding: .15rem .6rem;
        border-radius: 999px;
        background: var(--brand-tint);
        color: var(--brand-strong);
        font-weight: 600;
        font-size: .78rem;
    }

    /* ---------- Results (table returned by ajax) ---------- */
    .docs-page #documentsContainer { transition: opacity .15s; }
    .docs-page .results-panel { overflow: hidden; }

    .docs-page #documentsContainer .table-responsive,
    .docs-page #documentsContainer > table {
        background: var(--surface);
        border: 1px solid var(--line);
        border-radius: var(--radius);
        box-shadow: 0 1px 2px rgba(15, 23, 42, .04);
        overflow: auto;
    }
    .docs-page #documentsContainer table {
        margin: 0;
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        --bs-table-bg: transparent;
        --bs-table-hover-bg: #f8fafc;
    }
    .docs-page #documentsContainer thead th {
        background: #f8fafc;
        color: var(--ink-soft);
        font-size: .78rem;
        font-weight: 600;
        letter-spacing: .01em;
        padding: .8rem 1rem;
        border-bottom: 1px solid var(--line);
        white-space: nowrap;
    }
    .docs-page #documentsContainer tbody td {
        padding: .9rem 1rem;
        font-size: .9rem;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
    }
    .docs-page #documentsContainer tbody tr:last-child td { border-bottom: 0; }
    .docs-page #documentsContainer tbody tr:hover { background: #f8fafc; }

    /* Status badges: restyles whatever .badge classes the ajax markup emits */
    .docs-page #documentsContainer .badge {
        font-weight: 600;
        font-size: .76rem;
        padding: .35rem .65rem;
        border-radius: 999px;
    }
    .docs-page #documentsContainer .badge.bg-success  { background: var(--ok-tint)   !important; color: var(--ok); }
    .docs-page #documentsContainer .badge.bg-warning  { background: var(--warn-tint) !important; color: var(--warn); }
    .docs-page #documentsContainer .badge.bg-danger   { background: var(--bad-tint)  !important; color: var(--bad); }
    .docs-page #documentsContainer .badge.bg-secondary{ background: #e2e8f0         !important; color: var(--ink-soft); }

    /* Row action buttons */
    .docs-page #documentsContainer .btn-sm {
        padding: .3rem .6rem;
        font-size: .8rem;
        border-radius: 8px;
    }

    /* Pagination */
    .docs-page #documentsContainer .pagination {
        gap: .25rem;
        justify-content: flex-end;
        margin: 1rem 0 0;
    }
    .docs-page #documentsContainer .page-link {
        border: 1px solid var(--line);
        border-radius: 8px !important;
        color: var(--ink-soft);
        font-size: .85rem;
        font-weight: 500;
        padding: .4rem .75rem;
    }
    .docs-page #documentsContainer .page-link:hover { background: var(--canvas); color: var(--ink); }
    .docs-page #documentsContainer .page-item.active .page-link {
        background: var(--brand);
        border-color: var(--brand);
        color: #fff;
    }
    .docs-page #documentsContainer .page-item.disabled .page-link { opacity: .5; }

    /* ---------- Loading skeleton ---------- */
    .docs-page .skeleton-wrap { padding: .5rem 1.25rem 1.25rem; }
    .docs-page .skeleton-row {
        height: 44px;
        margin-top: .75rem;
        border-radius: 8px;
        background: linear-gradient(90deg, #f1f5f9 25%, #e8edf4 37%, #f1f5f9 63%);
        background-size: 400% 100%;
        animation: docs-shimmer 1.4s ease infinite;
    }
    @keyframes docs-shimmer {
        0%   { background-position: 100% 50%; }
        100% { background-position: 0 50%; }
    }

    /* ---------- Review modal ---------- */
    #reviewModal .modal-content {
        border: 0;
        border-radius: 16px;
        box-shadow: 0 24px 60px rgba(15, 23, 42, .22);
        font-family: 'DM Sans', system-ui, sans-serif;
    }
    #reviewModal .modal-header { border: 0; padding: 1.5rem 1.5rem .5rem; align-items: flex-start; }
    #reviewModal .modal-title { font-weight: 700; font-size: 1.2rem; letter-spacing: -0.01em; }
    #reviewModal .modal-sub { color: #475569; font-size: .88rem; margin: .2rem 0 0; }
    #reviewModal .modal-body { padding: .75rem 1.5rem 1rem; }
    #reviewModal .modal-footer { border: 0; padding: .5rem 1.5rem 1.5rem; gap: .5rem; }
    #reviewModal .form-label { font-size: .8rem; font-weight: 600; color: #475569; }
    #reviewModal .form-control { border-radius: 10px; border: 1px solid #e2e8f0; padding: .65rem .8rem; }
    #reviewModal .form-control:focus { border-color: #0f766e; box-shadow: 0 0 0 3px rgba(15,118,110,.15); }

    .decision-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .75rem; }
    .decision-card { position: relative; }
    .decision-card input { position: absolute; opacity: 0; inset: 0; cursor: pointer; }
    .decision-card .face {
        display: flex;
        align-items: center;
        gap: .65rem;
        padding: .85rem 1rem;
        border: 1.5px solid #e2e8f0;
        border-radius: 12px;
        font-weight: 600;
        font-size: .92rem;
        color: #0f172a;
        background: #fff;
        transition: border-color .15s, background-color .15s;
    }
    .decision-card .face i { font-size: 1.25rem; }
    .decision-card.approve .face i { color: #15803d; }
    .decision-card.reject  .face i { color: #b91c1c; }
    .decision-card:hover .face { border-color: #cbd5e1; }
    .decision-card input:focus-visible + .face { outline: 3px solid rgba(15,118,110,.35); outline-offset: 1px; }
    .decision-card.approve input:checked + .face { border-color: #15803d; background: #f0fdf4; }
    .decision-card.reject  input:checked + .face { border-color: #b91c1c; background: #fef2f2; }
    .decision-error { color: #b91c1c; font-size: .82rem; margin-top: .4rem; display: none; }

    @media (max-width: 575.98px) {
        .docs-page .page-title { font-size: 1.4rem; }
        .docs-page .head-actions { width: 100%; }
        .docs-page .head-actions .btn { flex: 1; }
        .decision-grid { grid-template-columns: 1fr; }
    }
    @media (prefers-reduced-motion: reduce) {
        .docs-page .skeleton-row { animation: none; }
        .docs-page .btn, #documentsContainer { transition: none; }
    }
</style>

<div class="col-md-9 col-lg-10 px-3 docs-page">

    <!-- PAGE HEADER -->
    <div class="page-head">
        <div>
            <h1 class="page-title"><?= $isAdmin ? 'All documents' : 'My documents' ?></h1>
            <p class="page-sub">
                <?= $isAdmin
                    ? 'Review, approve, and track documents submitted by cooperatives.'
                    : 'Track the status of the documents you have submitted.' ?>
            </p>
        </div>

        <div class="head-actions">
            <?php if ($isAdmin): ?>
                <a href="export_documents_excel.php" class="btn btn-ghost">
                    <i class="bi bi-file-earmark-excel"></i> Export Excel
                </a>
            <?php endif; ?>
            <a href="submit_document.php" class="btn btn-brand">
                <i class="bi bi-plus-lg"></i> Submit document
            </a>
        </div>
    </div>

    <!-- FILTERS -->
    <div class="panel filter-bar">
        <form id="filterForm" class="row g-3 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label" for="filterStatus">Status</label>
                <select id="filterStatus" name="status" class="form-select">
                    <option value="">All statuses</option>
                    <option value="pending">Pending</option>
                    <option value="approved">Approved</option>
                    <option value="rejected">Rejected</option>
                </select>
            </div>

            <div class="col-12 col-md-5">
                <label class="form-label" for="filterCoop">Cooperative</label>
                <select id="filterCoop" name="cooperative" class="form-select">
                    <option value="">All cooperatives</option>
                    <?php foreach ($cooperatives as $coop): ?>
                        <option value="<?= (int)$coop['id'] ?>"><?= htmlspecialchars($coop['cooperative_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="col-12 col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-brand flex-fill">
                    <i class="bi bi-funnel"></i> Apply filters
                </button>
                <button type="button" id="resetBtn" class="btn btn-ghost flex-fill">
                    <i class="bi bi-arrow-counterclockwise"></i> Reset
                </button>
            </div>
        </form>

        <div class="filter-meta" id="filterMeta" aria-live="polite"></div>
    </div>

    <!-- DOCUMENTS TABLE -->
    <div id="documentsContainer" class="position-relative" aria-live="polite">
        <div id="spinner" class="panel skeleton-wrap" aria-label="Loading documents">
            <div class="skeleton-row"></div>
            <div class="skeleton-row"></div>
            <div class="skeleton-row"></div>
            <div class="skeleton-row"></div>
            <div class="skeleton-row"></div>
        </div>
    </div>

</div>

<!-- REVIEW MODAL -->
<div class="modal fade" id="reviewModal" tabindex="-1" aria-labelledby="reviewModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="reviewForm" novalidate>
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="reviewModalTitle">Review document</h5>
                        <p class="modal-sub">Choose a decision. The submitter will see your notes.</p>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body">
                    <input type="hidden" name="document_id" id="documentId">

                    <div class="mb-3">
                        <label class="form-label d-block">Decision</label>
                        <div class="decision-grid">
                            <label class="decision-card approve">
                                <input type="radio" name="status" value="approved" required>
                                <span class="face"><i class="bi bi-check-circle-fill"></i> Approve</span>
                            </label>
                            <label class="decision-card reject">
                                <input type="radio" name="status" value="rejected" required>
                                <span class="face"><i class="bi bi-x-circle-fill"></i> Reject</span>
                            </label>
                        </div>
                        <div class="decision-error" id="decisionError">Select approve or reject to continue.</div>
                    </div>

                    <div class="mb-1">
                        <label class="form-label" for="reviewNotes">
                            Notes <span class="text-muted fw-normal">(optional)</span>
                        </label>
                        <textarea id="reviewNotes" class="form-control" name="review_notes" rows="3"
                                  placeholder="Add context for the submitter, such as what needs to change"></textarea>
                    </div>
                </div>

                <div class="modal-footer">
                    <button type="button" class="btn btn-ghost" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-brand" id="reviewSubmit">Save decision</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- SweetAlert2 -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>
document.addEventListener('DOMContentLoaded', () => {

    const documentsContainer = document.getElementById('documentsContainer');
    const filterForm   = document.getElementById('filterForm');
    const resetBtn     = document.getElementById('resetBtn');
    const filterMeta   = document.getElementById('filterMeta');
    const reviewModalEl = document.getElementById('reviewModal');
    const reviewForm   = document.getElementById('reviewForm');
    const reviewSubmit = document.getElementById('reviewSubmit');
    const decisionError = document.getElementById('decisionError');

    const skeleton = `
        <div id="spinner" class="panel skeleton-wrap" aria-label="Loading documents">
            <div class="skeleton-row"></div><div class="skeleton-row"></div>
            <div class="skeleton-row"></div><div class="skeleton-row"></div>
            <div class="skeleton-row"></div>
        </div>`;

    let currentPage = 1;
    let requestId = 0; // ignore out-of-order responses

    function renderActiveFilters() {
        const chips = [];
        const status = filterForm.elements['status'];
        const coop   = filterForm.elements['cooperative'];

        if (status.value) {
            chips.push(`Status: ${status.options[status.selectedIndex].text}`);
        }
        if (coop.value) {
            chips.push(`Cooperative: ${coop.options[coop.selectedIndex].text}`);
        }

        filterMeta.innerHTML = chips.length
            ? 'Showing results for ' + chips.map(c => `<span class="chip"></span>`).join('')
            : '';

        // set text safely (cooperative names are user data)
        filterMeta.querySelectorAll('.chip').forEach((el, i) => { el.textContent = chips[i]; });
    }

    function loadDocuments(page = 1) {
        currentPage = page;
        const thisRequest = ++requestId;

        documentsContainer.innerHTML = skeleton;

        const formData = new FormData(filterForm);
        formData.append('page', page);

        fetch('ajax/documents_ajax.php', { method: 'POST', body: formData })
            .then(res => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.text();
            })
            .then(html => {
                if (thisRequest !== requestId) return;
                documentsContainer.innerHTML = html;
            })
            .catch(err => {
                if (thisRequest !== requestId) return;
                console.error(err);
                documentsContainer.innerHTML = `
                    <div class="panel text-center py-5 px-3">
                        <i class="bi bi-exclamation-triangle fs-2 text-danger"></i>
                        <h2 class="h6 mt-2 mb-1">We couldn't load the documents</h2>
                        <p class="text-secondary small mb-3">Check your connection and try again.</p>
                        <button type="button" class="btn btn-ghost" id="retryBtn">
                            <i class="bi bi-arrow-clockwise"></i> Try again
                        </button>
                    </div>`;
            });
    }

    // Initial load
    loadDocuments();

    // Apply filters
    filterForm.addEventListener('submit', e => {
        e.preventDefault();
        renderActiveFilters();
        loadDocuments(1);
    });

    // Auto-apply when a filter changes
    filterForm.querySelectorAll('select').forEach(sel => {
        sel.addEventListener('change', () => {
            renderActiveFilters();
            loadDocuments(1);
        });
    });

    // Reset filters
    resetBtn.addEventListener('click', () => {
        filterForm.reset();
        renderActiveFilters();
        loadDocuments(1);
    });

    // Pagination + retry (event delegation)
    documentsContainer.addEventListener('click', e => {
        const pageLink = e.target.closest('.pagination a');
        if (pageLink) {
            e.preventDefault();
            const item = pageLink.closest('.page-item');
            if (item && (item.classList.contains('disabled') || item.classList.contains('active'))) return;
            const page = pageLink.dataset.page;
            if (page) loadDocuments(page);
            return;
        }
        if (e.target.closest('#retryBtn')) loadDocuments(currentPage);
    });

    // Review modal: reset state and pass the document id
    reviewModalEl.addEventListener('show.bs.modal', event => {
        reviewForm.reset();
        decisionError.style.display = 'none';
        const button = event.relatedTarget;
        if (button) {
            document.getElementById('documentId').value = button.getAttribute('data-doc-id');
        }
    });

    reviewForm.querySelectorAll('input[name="status"]').forEach(r => {
        r.addEventListener('change', () => { decisionError.style.display = 'none'; });
    });

    // Review submit with confirmation
    reviewForm.addEventListener('submit', e => {
        e.preventDefault();

        const decision = reviewForm.querySelector('input[name="status"]:checked');
        if (!decision) {
            decisionError.style.display = 'block';
            return;
        }

        const isApprove = decision.value === 'approved';

        Swal.fire({
            title: isApprove ? 'Approve this document?' : 'Reject this document?',
            text: 'This updates the record and cannot be undone from this screen.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: isApprove ? 'Yes, approve' : 'Yes, reject',
            cancelButtonText: 'Keep reviewing',
            confirmButtonColor: isApprove ? '#15803d' : '#b91c1c',
            cancelButtonColor: '#64748b',
            reverseButtons: true
        }).then(result => {
            if (!result.isConfirmed) return;

            reviewSubmit.disabled = true;
            reviewSubmit.textContent = 'Saving...';

            fetch('process_review.php', { method: 'POST', body: new FormData(reviewForm) })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        bootstrap.Modal.getInstance(reviewModalEl).hide();
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: data.message || 'Document updated',
                            showConfirmButton: false,
                            timer: 2500,
                            timerProgressBar: true
                        });
                        loadDocuments(currentPage);
                    } else {
                        Swal.fire({
                            title: 'Update failed',
                            text: data.message || 'The record was not changed.',
                            icon: 'error',
                            confirmButtonColor: '#0f766e'
                        });
                    }
                })
                .catch(() => {
                    Swal.fire({
                        title: 'Something went wrong',
                        text: 'We could not reach the server. Try again in a moment.',
                        icon: 'error',
                        confirmButtonColor: '#0f766e'
                    });
                })
                .finally(() => {
                    reviewSubmit.disabled = false;
                    reviewSubmit.textContent = 'Save decision';
                });
        });
    });

});
</script>