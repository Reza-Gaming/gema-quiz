<style nonce="{{ Vite::cspNonce() }}">
    [x-cloak] { display: none !important; }
    html { scroll-behavior: smooth; }

    /* ─── App background ─── */
    .app-bg {
        background-color: #f5f8f6;
    }

    /* ─── Navigation link ─── */
    .nav-link {
        display: inline-flex;
        align-items: center;
        gap: 0.35rem;
        border-radius: 0.6rem;
        padding: 0.45rem 0.8rem;
        font-size: 0.8125rem;
        font-weight: 600;
        color: rgba(187, 247, 208, 0.85);
        transition: background-color .15s ease, color .15s ease;
        white-space: nowrap;
    }
    .nav-link:hover { background-color: rgba(255,255,255,.1); color: #fff; }
    .nav-link.is-active {
        background-color: rgba(255,255,255,.15);
        color: #fff;
        box-shadow: inset 0 0 0 1px rgba(255,255,255,.12);
    }

    .sidebar-link {
        display: flex;
        align-items: center;
        gap: .75rem;
        border-radius: .6rem;
        padding: .62rem .75rem;
        color: #52665d;
        font-size: .75rem;
        font-weight: 600;
        transition: background-color .15s ease, color .15s ease;
    }
    .sidebar-link svg { width: 1rem; height: 1rem; flex: none; color: #81958b; }
    .sidebar-link:hover { background: #f2f7f2; color: #145742; }
    .sidebar-link.is-active { background: #17664e; color: #fff; box-shadow: 0 2px 5px rgba(23,102,78,.16); }
    .sidebar-link.is-active svg { color: #fff; }

    /* ─── Sidebar: tombol pengaturan akun ─── */
    .sidebar-profile-link {
        display: flex;
        flex-direction: column;
        gap: .55rem;
        margin-top: 1.5rem;
        padding: .7rem .7rem .55rem;
        border: 1px solid #cfe0d5;
        border-radius: .85rem;
        background: #f4faf6;
        transition: border-color .15s ease, background-color .15s ease, box-shadow .15s ease, transform .15s ease;
    }
    .sidebar-profile-link:hover {
        border-color: #9cc9b2;
        background: #eef7f1;
        box-shadow: 0 4px 12px rgba(23, 102, 78, .1);
        transform: translateY(-1px);
    }
    .sidebar-profile-link:focus-visible {
        outline: 2px solid #17664e;
        outline-offset: 2px;
    }
    .sidebar-profile-link.is-active {
        border-color: #17664e;
        background: #eaf5ee;
        box-shadow: 0 0 0 2px rgba(23, 102, 78, .08);
    }
    .sidebar-profile-head {
        display: flex;
        align-items: center;
        gap: .65rem;
        min-width: 0;
    }
    .sidebar-profile-action {
        display: flex;
        align-items: center;
        gap: .4rem;
        border-radius: .55rem;
        background: #e3f1e8;
        padding: .4rem .55rem;
        font-size: .65rem;
        font-weight: 700;
        color: #17664e;
        transition: background-color .15s ease, color .15s ease;
    }
    .sidebar-profile-action svg { width: .85rem; height: .85rem; flex: none; }
    .sidebar-profile-action-arrow { margin-left: auto; }
    .sidebar-profile-link:hover .sidebar-profile-action,
    .sidebar-profile-link.is-active .sidebar-profile-action {
        background: #17664e;
        color: #fff;
    }

    /* ─── Card ─── */
    .card {
        background: #ffffff;
        border: 1px solid #e8eee9;
        border-radius: .9rem;
        box-shadow: 0 1px 3px rgba(15,23,42,.06);
    }

    /* ─── Form elements ─── */
    .form-input, .form-select, .form-textarea {
        width: 100%;
        padding: 0.5rem 0.75rem;
        border-radius: 0.625rem;
        border: 1px solid #cbd5e1;
        font-size: 0.875rem;
        color: #1e293b;
        background: #fff;
        transition: border-color .15s, box-shadow .15s;
        outline: none;
    }
    .form-input:focus, .form-select:focus, .form-textarea:focus {
        border-color: #21805e;
        box-shadow: 0 0 0 3px rgba(33, 128, 94, .15);
    }
    .form-input::placeholder { color: #94a3b8; }

    /* Input angka dengan satuan di ujung kanan */
    .duration-with-unit { padding-right: 4.5rem !important; }
    .input-unit {
        background: #fff;
        padding-left: .5rem;
        padding-right: .875rem;
    }

    /* Kotak input kode OTP (6 digit) */
    .otp-digit {
        width: 100%;
        max-width: 3.5rem;
        min-width: 0;
        height: 3.75rem;
        padding: 0;
        border: 1px solid #cbd5e1;
        border-radius: 0.75rem;
        background: #fff;
        text-align: center;
        font-size: 1.5rem;
        font-weight: 800;
        color: #143e32;
        outline: none;
        transition: border-color .15s, box-shadow .15s, background-color .15s;
    }
    .otp-digit:focus {
        border-color: #17664e;
        box-shadow: 0 0 0 3px rgba(23, 102, 78, .15);
    }
    .otp-digit.is-filled {
        border-color: #17664e;
        background: #f0f9f4;
    }

    .form-label {
        display: block;
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.06em;
        color: #475569;
        margin-bottom: 0.3rem;
    }
    .form-hint { font-size: 0.7rem; color: #94a3b8; margin-top: 0.3rem; }

    /* ─── Buttons ─── */
    .btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.4rem;
        padding: 0.5rem 1rem;
        border-radius: 0.625rem;
        font-size: 0.8125rem;
        font-weight: 600;
        cursor: pointer;
        transition: background-color .15s, box-shadow .15s, transform .1s;
        white-space: nowrap;
    }
    .btn:active { transform: scale(.98); }
    .btn:focus-visible { outline: 2px solid #17664e; outline-offset: 2px; }
    .btn:disabled { cursor: not-allowed; opacity: .5; }
    .btn:disabled:active { transform: none; }
    .btn-primary { background: #17664e; color: #fff; box-shadow: 0 1px 2px rgba(23,102,78,.2); }
    .btn-primary:hover { background: #104a39; }
    .btn-secondary { background: #f1f5f9; color: #334155; border: 1px solid #e2e8f0; }
    .btn-secondary:hover { background: #e2e8f0; }
    .btn-danger { background: #fee2e2; color: #b91c1c; border: 1px solid #fecaca; }
    .btn-danger:hover { background: #fecaca; }
    .btn-ghost { color: #64748b; background: transparent; }
    .btn-ghost:hover { background: #f1f5f9; color: #1e293b; }
    button[class~="bg-emerald-600"], a[class~="bg-emerald-600"] { background-color: #17664e; }
    button[class~="hover:bg-emerald-700"]:hover, a[class~="hover:bg-emerald-700"]:hover { background-color: #104a39; }

    /* ─── Badge / pill ─── */
    .badge {
        display: inline-flex;
        align-items: center;
        gap: 0.3rem;
        padding: 0.15rem 0.65rem;
        border-radius: 9999px;
        font-size: 0.7rem;
        font-weight: 700;
        letter-spacing: 0.02em;
    }
    .badge-green  { background: #e5f1e7; color: #17664e; }
    .badge-red    { background: #fee2e2; color: #b91c1c; }
    .badge-slate  { background: #f1f5f9; color: #475569; }
    .badge-amber  { background: #fef3c7; color: #92400e; }
    .badge-blue   { background: #dbeafe; color: #1d4ed8; }
    .badge-purple { background: #ede9fe; color: #6d28d9; }

    /* ─── Top bar: filter semester ─── */
    .header-semester-form {
        display: flex;
        align-items: center;
        gap: 0.6rem;
        min-width: 0;
    }
    .header-semester-select-wrap { position: relative; display: flex; align-items: center; min-width: 0; }
    .header-semester-select {
        appearance: none;
        -webkit-appearance: none;
        max-width: 16rem;
        padding: 0.35rem 1.9rem 0.35rem 0.7rem;
        border: 1px solid #d7e4db;
        border-radius: 0.5rem;
        background: #f2f8f3;
        color: #17664e;
        font-size: 0.7rem;
        font-weight: 700;
        line-height: 1.35;
        cursor: pointer;
        text-overflow: ellipsis;
        transition: background-color .15s ease, border-color .15s ease;
    }
    .header-semester-select:hover { background: #e8f2ea; border-color: #b4d4c3; }
    .header-semester-select:focus-visible { outline: 2px solid #17664e; outline-offset: 2px; }
    .header-semester-chevron {
        position: absolute;
        right: 0.55rem;
        width: 0.8rem;
        height: 0.8rem;
        color: #17664e;
        pointer-events: none;
    }
    .header-semester-submit {
        border: 1px solid #17664e;
        border-radius: 0.5rem;
        background: #17664e;
        padding: 0.35rem 0.7rem;
        color: #fff;
        font-size: 0.7rem;
        font-weight: 700;
        cursor: pointer;
    }
    @media (max-width: 639px) {
        .header-semester-select { max-width: 12.5rem; }
    }
    @media (max-width: 400px) {
        .header-semester-select { max-width: 9.5rem; }
    }

    /* ─── Mini switch (low profile) ─── */
    .mini-switch {
        position: relative;
        display: inline-flex;
        align-items: center;
        width: 30px;
        height: 16px;
        flex: none;
        border-radius: 9999px;
        background: #cbd5e1;
        transition: background .15s ease;
        vertical-align: middle;
    }
    .mini-switch::after {
        content: "";
        position: absolute;
        top: 2px;
        left: 2px;
        width: 12px;
        height: 12px;
        border-radius: 9999px;
        background: #fff;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .25);
        transition: transform .15s ease;
    }
    .mini-switch[aria-checked="true"] { background: #17664e; }
    .mini-switch[aria-checked="true"]::after { transform: translateX(14px); }
    .mini-switch:focus-visible { outline: 2px solid #17664e; outline-offset: 2px; }

    /* ─── Table ─── */
    .table-scroll {
        max-width: 100%;
        overflow-x: auto;
        overscroll-behavior-x: contain;
        -webkit-overflow-scrolling: touch;
        scrollbar-width: thin;
        scrollbar-color: #cbd5e1 transparent;
    }
    .table-scroll:focus-visible { outline: 2px solid #17664e; outline-offset: -2px; }
    .table-scroll::before {
        content: "Geser tabel ke samping untuk melihat kolom lainnya";
        display: block;
        padding: 0.5rem 1rem;
        color: #64748b;
        background: #fff;
        font-size: 0.6875rem;
    }
    .table-scroll::-webkit-scrollbar { height: 6px; }
    .table-scroll::-webkit-scrollbar-thumb { border-radius: 9999px; background: #cbd5e1; }
    @media (min-width: 640px) {
        .table-scroll::before { display: none; }
    }
    @media (max-width: 639px) {
        .data-table thead th,
        .data-table tbody td { padding-right: 0.75rem; padding-left: 0.75rem; }
    }
    .data-table { width: 100%; text-align: left; font-size: 0.875rem; border-collapse: collapse; }
    .data-table thead tr {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }
    .data-table thead th {
        padding: 0.65rem 1rem;
        font-size: 0.6875rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.07em;
        color: #64748b;
    }
    .data-table tbody tr { border-bottom: 1px solid #f1f5f9; transition: background .1s; }
    .data-table tbody tr:last-child { border-bottom: none; }
    .data-table tbody tr:hover { background: #f8fafc; }
    .data-table tbody td { padding: 0.75rem 1rem; }

    /* Row warna berdasarkan jenis ujian */
    tr.type-remedial,
    tr.type-remedial > td {
        background: #fffbeb !important;
    }
    tr.type-remedial:hover,
    tr.type-remedial:hover > td {
        background: #fef3c7 !important;
    }

    tr.type-susulan,
    tr.type-susulan > td {
        background: #eff6ff !important;
    }
    tr.type-susulan:hover,
    tr.type-susulan:hover > td {
        background: #dbeafe !important;
    }

    /* Data lama bertipe "both" */
    tr.type-both,
    tr.type-both > td {
        background: #f5f3ff !important;
    }
    tr.type-both:hover,
    tr.type-both:hover > td {
        background: #ede9fe !important;
    }

    /* ─── Page header ─── */
    .page-header { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 1rem; }
    .page-header-eyebrow { font-size: 0.6875rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.14em; color: #17664e; }
    .page-header-title { font-size: 1.5rem; font-weight: 800; color: #0f172a; letter-spacing: -0.01em; margin-top: 0.15rem; line-height: 1.25; }
    .page-header-desc { font-size: 0.8125rem; color: #64748b; margin-top: 0.2rem; }

    /* ─── Hero banner ─── */
    .hero-banner {
        position: relative;
        overflow: hidden;
        border-radius: 1.25rem;
        border: 1px solid rgba(23, 102, 78, .15);
        background: linear-gradient(115deg, #0d4938 0%, #17664e 100%);
        padding: 1.75rem;
        color: #fff;
    }
    @media (min-width: 640px) { .hero-banner { padding: 2.25rem; } }

    /* ─── Stat card ─── */
    .stat-card { background: #fff; border: 1px solid #e2e8f0; border-radius: 1rem; padding: 1.25rem; box-shadow: 0 1px 3px rgba(15,23,42,.06); }
    .stat-card-value { font-size: 2rem; font-weight: 800; line-height: 1; margin-top: 0.75rem; color: #0f172a; }
    .stat-card-label { font-size: 0.6875rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.07em; color: #94a3b8; }
    .stat-card-sub { font-size: 0.75rem; color: #94a3b8; margin-top: 0.35rem; }

    /* ─── Halaman Kuis Saya: ringkasan ─── */
    .quiz-summary-grid {
        display: grid;
        grid-template-columns: repeat(5, minmax(0, 1fr));
        gap: .75rem;
    }
    .quiz-summary-card {
        position: relative;
        display: flex;
        align-items: center;
        gap: .7rem;
        min-height: 5rem;
        padding: .85rem 1rem;
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: .9rem;
        box-shadow: 0 1px 2px rgba(15, 23, 42, .05);
        transition: transform .15s ease, border-color .15s ease, box-shadow .15s ease, background-color .15s ease;
    }
    .quiz-summary-card:hover {
        transform: translateY(-1px);
        border-color: #b7d6c7;
        box-shadow: 0 6px 14px rgba(15, 23, 42, .06);
    }
    .quiz-summary-card.is-active {
        background: #f6fbf8;
        border-color: #17664e;
        box-shadow: 0 0 0 2px rgba(23, 102, 78, .1);
    }
    .quiz-summary-icon {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 2.25rem;
        height: 2.25rem;
        flex: none;
        border-radius: .7rem;
        background: #edf4ef;
        color: #17664e;
    }
    .quiz-summary-card.is-active .quiz-summary-icon { background: #dceee3; }
    .quiz-summary-icon svg { width: 1.15rem; height: 1.15rem; }
    .quiz-summary-copy { min-width: 0; display: flex; flex-direction: column; gap: .2rem; }
    .quiz-summary-label {
        font-size: .75rem;
        font-weight: 600;
        color: #475569;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .quiz-summary-value { font-size: 1.5rem; font-weight: 800; line-height: 1; color: #0f172a; }
    .quiz-summary-card.is-active .quiz-summary-value { color: #17664e; }
    .quiz-summary-flag {
        position: absolute;
        top: .65rem;
        right: .7rem;
        width: .42rem;
        height: .42rem;
        border-radius: 9999px;
        background: #17664e;
        opacity: 0;
    }
    .quiz-summary-card.is-active .quiz-summary-flag { opacity: 1; }

    /* ─── Halaman Kuis Saya: filter ─── */
    .quiz-filter { overflow: hidden; }
    .quiz-filter-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: .5rem;
        padding: .85rem 1.15rem;
        border-bottom: 1px solid #eef2f5;
        background: #fbfdfb;
    }
    .quiz-filter-title { font-size: .875rem; font-weight: 700; color: #1e293b; }
    .quiz-filter-desc { font-size: .75rem; color: #64748b; margin-top: .1rem; }
    .quiz-filter-count {
        font-size: .6875rem;
        font-weight: 700;
        color: #17664e;
        background: #eaf4ee;
        border-radius: 9999px;
        padding: .25rem .65rem;
        white-space: nowrap;
    }
    .quiz-filter-grid {
        display: grid;
        grid-template-columns: repeat(4, minmax(0, 1fr));
        gap: 1rem;
        padding: 1.15rem 1.15rem .55rem;
    }
    .quiz-filter-actions {
        display: flex;
        flex-wrap: wrap;
        justify-content: flex-end;
        gap: .5rem;
        padding: .6rem 1.15rem 1.15rem;
    }

    /* ─── Halaman Kuis Saya: kartu kuis ─── */
    .quiz-grid {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 1rem;
    }
    .quiz-card { display: flex; flex-direction: column; overflow: hidden; }
    .quiz-card-body { flex: 1; padding: 1.1rem; }
    .quiz-card-title { font-size: .9rem; font-weight: 700; line-height: 1.4; color: #143e32; margin-top: .8rem; }
    .quiz-card-meta { font-size: .7rem; color: #64748b; margin-top: .3rem; }
    .quiz-card-detail-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: .65rem;
        margin-top: 1rem;
        padding: .75rem;
        border: 1px solid #eef2f5;
        border-radius: .75rem;
        background: #f8faf9;
    }
    .quiz-card-detail { min-width: 0; }
    .quiz-card-detail-wide { grid-column: 1 / -1; padding-top: .55rem; border-top: 1px solid #e2e8f0; }
    .quiz-card-detail-label {
        display: block;
        font-size: .62rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .07em;
        color: #94a3b8;
    }
    .quiz-card-detail-value { display: block; font-size: .72rem; font-weight: 600; color: #334155; margin-top: .15rem; }
    .quiz-card-footer {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
        padding: .8rem 1.1rem;
        border-top: 1px solid #eef2f5;
        background: #fbfdfb;
    }
    .quiz-card-note { font-size: .7rem; color: #94a3b8; }

    /* ─── Halaman Kuis Saya: riwayat ─── */
    .quiz-recent { overflow: hidden; }
    .quiz-recent-head, .quiz-history-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
        padding: 1rem 1.15rem;
        border-bottom: 1px solid #eef2f5;
    }
    .quiz-recent-title, .quiz-history-title { font-size: .875rem; font-weight: 700; color: #1e293b; }
    .quiz-recent-desc, .quiz-history-desc { font-size: .75rem; color: #64748b; margin-top: .15rem; }
    .quiz-recent-link {
        display: inline-flex;
        align-items: center;
        gap: .3rem;
        font-size: .75rem;
        font-weight: 700;
        color: #17664e;
        white-space: nowrap;
    }
    .quiz-recent-link:hover { color: #104a39; text-decoration: underline; }
    .quiz-history-count {
        font-size: .7rem;
        font-weight: 700;
        color: #475569;
        background: #f1f5f9;
        border-radius: .5rem;
        padding: .3rem .6rem;
        white-space: nowrap;
    }
    .quiz-history-table tbody td { padding-top: .7rem; padding-bottom: .7rem; }
    .quiz-history-table .quiz-title { font-size: .75rem; font-weight: 700; color: #1e293b; }
    .quiz-history-table .quiz-subtitle { font-size: .68rem; color: #64748b; margin-top: .1rem; }
    .quiz-history-table .quiz-time { font-size: .72rem; color: #64748b; white-space: nowrap; }
    .quiz-history-footer { padding: .75rem 1.15rem; border-top: 1px solid #eef2f5; }
    .btn-xs { padding: .3rem .6rem; font-size: .7rem; border-radius: .5rem; }

    @media (max-width: 1200px) {
        .quiz-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 1024px) {
        .quiz-summary-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
        .quiz-filter-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 720px) {
        .quiz-grid { grid-template-columns: minmax(0, 1fr); }
    }
    @media (max-width: 640px) {
        .quiz-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        .quiz-summary-card { min-height: 4.75rem; padding: .75rem; }
        .quiz-summary-card:last-child { grid-column: 1 / -1; }
        .quiz-filter-grid { grid-template-columns: minmax(0, 1fr); gap: .85rem; padding-top: 1rem; }
        .quiz-filter-actions { justify-content: stretch; }
        .quiz-filter-actions .btn { flex: 1; }
    }

    /* ─── Section heading ─── */
    .section-title { font-size: 1rem; font-weight: 700; color: #1e293b; }

    /* ─── Empty state ─── */
    .empty-state {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 3rem 1.5rem;
        color: #94a3b8;
        font-size: 0.875rem;
        gap: 0.5rem;
    }

    /* ─── Alert ─── */
    .alert { padding: 0.875rem 1rem; border-radius: 0.75rem; display: flex; align-items: flex-start; gap: 0.625rem; font-size: 0.8125rem; }
    .alert-success { background: #eff7ef; border: 1px solid #c4dfc3; color: #17664e; }
    .alert-error   { background: #fff1f2; border: 1px solid #fecdd3; color: #be123c; }
    .alert-warning { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; }
    .alert-info    { background: #eff6ff; border: 1px solid #bfdbfe; color: #1d4ed8; }

    /* ─── Teacher dashboard: interactive class average donut ─── */
    .donut-dialog { max-height: calc(100vh - 2rem); overflow-y: auto; }
    .donut-chart { position: relative; width: 220px; height: 220px; flex: none; margin: 0 auto; }
    .donut-chart svg { width: 100%; height: 100%; overflow: visible; }
    .donut-segment {
        cursor: pointer;
        opacity: .92;
        transition: stroke-width .18s ease, opacity .18s ease, filter .18s ease;
    }
    .donut-segment:hover,
    .donut-segment:focus,
    .donut-segment.is-active {
        stroke-width: 24;
        opacity: 1;
        filter: drop-shadow(0 3px 5px rgba(23, 102, 78, .28));
        outline: none;
    }
    .donut-center {
        position: absolute;
        inset: 0;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        padding: 0 2.75rem;
        text-align: center;
        pointer-events: none;
    }
    .donut-center-label {
        max-width: 100%;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        font-size: .66rem;
        font-weight: 700;
        letter-spacing: .06em;
        text-transform: uppercase;
        color: #64748b;
    }
    .donut-center-value { margin-top: .2rem; font-size: 1.9rem; font-weight: 800; line-height: 1.1; color: #17664e; }
    .donut-center-meta { margin-top: .3rem; font-size: .62rem; color: #94a3b8; }
    .donut-empty-note {
        position: absolute;
        bottom: .35rem;
        left: 50%;
        transform: translateX(-50%);
        border-radius: 9999px;
        background: #f1f5f9;
        padding: .15rem .55rem;
        font-size: .6rem;
        font-weight: 700;
        color: #64748b;
        white-space: nowrap;
    }
    .donut-legend { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .5rem; max-height: 17rem; overflow-y: auto; padding-right: .25rem; }
    .donut-legend-item {
        display: grid;
        grid-template-columns: auto minmax(0, 1fr) auto;
        align-items: center;
        gap: .35rem .55rem;
        border: 1px solid #e2e8f0;
        border-radius: .75rem;
        background: #fff;
        padding: .6rem .7rem;
        text-align: left;
        transition: border-color .15s ease, background-color .15s ease, box-shadow .15s ease;
    }
    .donut-legend-item:hover { border-color: #9ad9b6; background: #f8fcfa; }
    .donut-legend-item.is-active { border-color: #17664e; background: #f0f8f3; box-shadow: 0 0 0 1px rgba(23, 102, 78, .25); }
    .donut-legend-dot { width: .6rem; height: .6rem; border-radius: 9999px; }
    .donut-dot-0 { background-color: #17664e; }
    .donut-dot-1 { background-color: #2f9e75; }
    .donut-dot-2 { background-color: #54b98d; }
    .donut-dot-3 { background-color: #8ed0a9; }
    .donut-dot-4 { background-color: #0f766e; }
    .donut-dot-5 { background-color: #14b8a6; }
    .donut-dot-6 { background-color: #65a30d; }
    .donut-dot-7 { background-color: #a3e635; }
    .donut-legend-name { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: .7rem; font-weight: 700; color: #1e293b; }
    .donut-legend-share { font-size: .62rem; font-weight: 700; color: #64748b; }
    .donut-legend-value { grid-column: 2; font-size: 1rem; font-weight: 800; color: #17664e; }
    .donut-legend-meta { grid-column: 3; grid-row: 2; font-size: .58rem; color: #94a3b8; text-align: right; white-space: nowrap; }
    @media (max-width: 480px) {
        .donut-chart { width: 190px; height: 190px; }
        .donut-legend { grid-template-columns: 1fr; }
    }

    /* ─── Admin: class subject board ─── */
    .cs-period-banner {
        border: 1px solid #bce3c9;
        border-radius: .85rem;
        background: #f0f9f3;
        padding: .9rem 1.1rem;
    }
    .cs-guide { padding: .9rem 1.15rem; }
    .cs-guide summary {
        cursor: pointer;
        font-size: .8125rem;
        font-weight: 700;
        color: #17664e;
        list-style: none;
    }
    .cs-guide summary::-webkit-details-marker { display: none; }
    .cs-guide summary::before { content: '▸ '; }
    .cs-guide[open] summary::before { content: '▾ '; }
    .cs-guide-steps { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1rem; margin-top: .9rem; }
    .cs-guide-step { display: flex; gap: .6rem; align-items: flex-start; }
    .cs-guide-number {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: none;
        width: 1.4rem;
        height: 1.4rem;
        border-radius: 9999px;
        background: #17664e;
        color: #fff;
        font-size: .68rem;
        font-weight: 800;
    }
    .cs-guide-title { font-size: .75rem; font-weight: 700; color: #1e293b; }
    .cs-guide-text { margin-top: .15rem; font-size: .7rem; line-height: 1.5; color: #64748b; }

    .cs-board-grid { display: grid; grid-template-columns: minmax(0, 20rem) minmax(0, 1fr); gap: 1.15rem; align-items: start; }
    .cs-form-panel { position: sticky; top: 1rem; }
    .cs-form-notice {
        border-radius: .6rem;
        border: 1px solid #bce3c9;
        background: #f0f9f3;
        padding: .55rem .7rem;
        font-size: .7rem;
        line-height: 1.5;
        color: #17664e;
    }
    .cs-search-wrap { position: relative; display: flex; align-items: center; gap: .45rem; width: 100%; max-width: 20rem; }
    .cs-search { padding-left: .7rem; font-size: .75rem; }
    .cs-filter {
        display: inline-flex;
        align-items: center;
        gap: .4rem;
        border: 1px solid #e2e8f0;
        border-radius: 9999px;
        background: #fff;
        padding: .35rem .65rem;
        font-size: .7rem;
        font-weight: 700;
        color: #475569;
        transition: background-color .15s ease, border-color .15s ease, color .15s ease;
    }
    .cs-filter:hover { border-color: #9ad9b6; color: #17664e; }
    .cs-filter.is-active { border-color: #17664e; background: #17664e; color: #fff; }
    .cs-filter span {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 1.1rem;
        height: 1.1rem;
        border-radius: 9999px;
        background: #f1f5f9;
        padding: 0 .25rem;
        font-size: .62rem;
        color: #475569;
    }
    .cs-filter.is-active span { background: rgba(255,255,255,.2); color: #fff; }
    .cs-legend { display: flex; flex-wrap: wrap; gap: .75rem 1rem; margin-top: .8rem; font-size: .68rem; color: #94a3b8; }
    .cs-legend span { display: inline-flex; align-items: center; gap: .35rem; }
    .cs-legend-dot { display: inline-block; width: .5rem; height: .5rem; border-radius: 9999px; }
    .cs-legend-green { background: #17664e; }
    .cs-legend-amber { background: #f59e0b; }
    .cs-legend-slate { background: #cbd5e1; }

    .cs-class-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(19rem, 1fr)); gap: 1rem; }
    .cs-class-card { display: flex; flex-direction: column; padding: 1rem 1.1rem; }
    .cs-card-head { display: flex; align-items: flex-start; justify-content: space-between; gap: .6rem; }
    .cs-class-name { font-size: .9rem; font-weight: 800; color: #143e32; line-height: 1.25; }
    .cs-class-meta { margin-top: .2rem; font-size: .65rem; color: #94a3b8; }
    .cs-status {
        flex: none;
        border-radius: 9999px;
        padding: .22rem .5rem;
        font-size: .62rem;
        font-weight: 800;
        white-space: nowrap;
    }
    .cs-status-complete { background: #e5f1e7; color: #17664e; }
    .cs-status-incomplete { background: #fef3c7; color: #92400e; }
    .cs-status-empty { background: #f1f5f9; color: #475569; }
    .cs-progress-head { display: flex; justify-content: space-between; margin-top: .95rem; font-size: .68rem; color: #64748b; }
    .cs-progress-track { width: 100%; height: .42rem; margin-top: .35rem; border-radius: 9999px; background: #eef2f5; overflow: hidden; }
    .cs-progress-fill { height: 100%; border-radius: 9999px; background: #17664e; transition: width .25s ease; }
    .cs-step-0 { width: 0%; }
    .cs-step-10 { width: 10%; }
    .cs-step-20 { width: 20%; }
    .cs-step-30 { width: 30%; }
    .cs-step-40 { width: 40%; }
    .cs-step-50 { width: 50%; }
    .cs-step-60 { width: 60%; }
    .cs-step-70 { width: 70%; }
    .cs-step-80 { width: 80%; }
    .cs-step-90 { width: 90%; }
    .cs-step-100 { width: 100%; }
    .cs-warning {
        margin-top: .6rem;
        border-radius: .5rem;
        background: #fff7ed;
        padding: .45rem .55rem;
        font-size: .65rem;
        line-height: 1.45;
        color: #9a3412;
    }
    .cs-section-label {
        display: flex;
        align-items: center;
        gap: .4rem;
        margin-top: .9rem;
        font-size: .62rem;
        font-weight: 800;
        letter-spacing: .05em;
        text-transform: uppercase;
        color: #64748b;
    }
    .cs-assignment {
        display: flex;
        align-items: center;
        gap: .6rem;
        margin-top: .45rem;
        border: 1px solid #f1f5f9;
        border-radius: .6rem;
        background: #fbfdfc;
        padding: .5rem .6rem;
    }
    .cs-assignment-title { font-size: .72rem; font-weight: 700; color: #1e293b; line-height: 1.35; }
    .cs-assignment-meta { margin-top: .15rem; font-size: .64rem; color: #94a3b8; }
    .cs-locked { flex: none; font-size: .61rem; font-weight: 700; color: #94a3b8; }
    .cs-delete { flex: none; font-size: .66rem; font-weight: 700; color: #b91c1c; }
    .cs-delete:hover { text-decoration: underline; }
    .cs-muted { margin-top: .5rem; font-size: .68rem; line-height: 1.5; color: #94a3b8; }
    .cs-hint { margin-top: .25rem; }
    .cs-chip-row { display: flex; flex-wrap: wrap; gap: .35rem; margin-top: .5rem; }
    .cs-chip-add {
        border: 1px dashed #9ad9b6;
        border-radius: 9999px;
        background: #f6fbf8;
        padding: .3rem .55rem;
        font-size: .66rem;
        font-weight: 700;
        color: #17664e;
        transition: background-color .15s ease, border-color .15s ease;
    }
    .cs-chip-add:hover { border-style: solid; border-color: #17664e; background: #e5f1e7; }
    .cs-card-footer { display: flex; margin-top: auto; padding-top: .85rem; }

    @media (max-width: 1023px) {
        .cs-board-grid { grid-template-columns: 1fr; }
        .cs-form-panel { position: static; }
    }
    @media (max-width: 640px) {
        .cs-guide-steps { grid-template-columns: 1fr; }
        .cs-class-grid { grid-template-columns: 1fr; }
    }

    /* ─── Bank Soal: pemilih soal untuk kuis ─── */
    .bank-picker-mini-btn {
        border: 1px solid #dbe6df;
        border-radius: .55rem;
        background: #f6faf7;
        padding: .35rem .6rem;
        font-size: .65rem;
        font-weight: 700;
        color: #17664e;
        cursor: pointer;
        transition: background-color .15s ease, border-color .15s ease;
    }
    .bank-picker-mini-btn:hover { background: #e6f3ea; border-color: #9cc9b2; }
    .bank-picker-mini-btn:focus-visible { outline: 2px solid #17664e; outline-offset: 2px; }
    .bank-picker-list {
        display: flex;
        flex-direction: column;
        gap: .6rem;
        padding: 1rem;
    }
    .bank-picker-item {
        display: flex;
        align-items: flex-start;
        gap: .7rem;
        border: 1px solid #e2e8f0;
        border-radius: .85rem;
        background: #fff;
        padding: .8rem .9rem;
        cursor: pointer;
        transition: border-color .15s ease, background-color .15s ease, box-shadow .15s ease;
    }
    .bank-picker-item:hover {
        border-color: #9cc9b2;
        background: #f8fcf9;
        box-shadow: 0 2px 8px rgba(23, 102, 78, .06);
    }
    .bank-picker-item:has(.bank-picker-check:checked) {
        border-color: #17664e;
        background: #f1f9f4;
        box-shadow: 0 0 0 2px rgba(23, 102, 78, .08);
    }
    .bank-picker-check {
        width: 1rem;
        height: 1rem;
        margin-top: .15rem;
        flex: none;
        accent-color: #17664e;
        cursor: pointer;
    }
    .bank-picker-body { display: flex; flex-direction: column; min-width: 0; flex: 1; }
    .bank-picker-meta {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        gap: .35rem .65rem;
        font-size: .65rem;
        font-weight: 600;
        color: #64748b;
    }
    .bank-picker-text {
        margin-top: .35rem;
        font-size: .78rem;
        font-weight: 500;
        line-height: 1.55;
        color: #1e293b;
        white-space: pre-line;
    }
    .bank-picker-submitbar {
        position: sticky;
        bottom: 1rem;
        z-index: 10;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
        border: 1px solid #cfe0d5;
        border-radius: .9rem;
        background: #fff;
        padding: .85rem 1rem;
        box-shadow: 0 8px 24px rgba(15, 23, 42, .08);
    }

    /* ─── 2FA: tombol salin kunci rahasia ─── */
    .two-factor-secret-field {
        display: flex;
        align-items: stretch;
        gap: .5rem;
        margin-top: .5rem;
    }
    .two-factor-secret-value {
        flex: 1;
        min-width: 0;
        border: 1px solid #a7f3d0;
        border-radius: .5rem;
        background: #fff;
        padding: .5rem .75rem;
        word-break: break-all;
    }
    .two-factor-copy-btn {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .35rem;
        flex: none;
        border: 1px solid #a7f3d0;
        border-radius: .5rem;
        background: #ecfdf5;
        padding: .45rem .7rem;
        font-size: .7rem;
        font-weight: 700;
        color: #17664e;
        cursor: pointer;
        transition: background-color .15s ease, border-color .15s ease, color .15s ease;
    }
    .two-factor-copy-btn:hover { background: #d1fae5; border-color: #6ee7b7; }
    .two-factor-copy-btn.is-copied { background: #17664e; border-color: #17664e; color: #fff; }
    .two-factor-copy-btn:focus-visible { outline: 2px solid #17664e; outline-offset: 2px; }
    .two-factor-copy-btn svg { width: .9rem; height: .9rem; flex: none; }

    /* Dialog pop up edit pengguna admin */
    .edit-user-dialog {
        width: calc(100% - 2rem);
        max-width: 42rem;
        max-height: calc(100vh - 2rem);
        margin: auto;
        padding: 0;
        border: 0;
        border-radius: 1rem;
        background: transparent;
        color: inherit;
        overflow: visible;
    }
    .edit-user-dialog::backdrop {
        background: rgba(2, 6, 23, .5);
        backdrop-filter: blur(4px);
    }
    .edit-user-dialog-card {
        max-height: calc(100vh - 2rem);
        overflow-y: auto;
        border-radius: 1rem;
        background: #fff;
        padding: 1.25rem;
        box-shadow: 0 25px 50px -12px rgba(2, 6, 23, .35), 0 0 0 1px rgba(15, 23, 42, .08);
    }
    @media (min-width: 640px) {
        .edit-user-dialog-card { padding: 1.5rem; }
    }

    /* Switch filter status akun */
    .status-switch {
        display: inline-flex;
        align-items: center;
        gap: .15rem;
        padding: .2rem;
        border: 1px solid #e2e8f0;
        border-radius: .6rem;
        background: #f1f5f9;
    }
    .status-switch a {
        border-radius: .45rem;
        padding: .32rem .7rem;
        font-size: .7rem;
        font-weight: 700;
        line-height: 1.2;
        color: #475569;
        transition: background-color .15s ease, color .15s ease, box-shadow .15s ease;
    }
    .status-switch a:hover { background: #e2e8f0; color: #0f172a; }
    .status-switch a.is-active {
        background: #17664e;
        color: #fff;
        box-shadow: 0 1px 2px rgba(2, 6, 23, .18);
    }
    .status-switch a:focus-visible { outline: 2px solid #17664e; outline-offset: 2px; }

    /* Pop up konfirmasi hapus backup database */
    .confirm-dialog {
        width: calc(100% - 2rem);
        max-width: 26rem;
        margin: auto;
        padding: 0;
        border: 0;
        border-radius: 1rem;
        background: transparent;
        color: inherit;
        overflow: visible;
    }
    .confirm-dialog::backdrop {
        background: rgba(2, 6, 23, .5);
        backdrop-filter: blur(4px);
    }
    .confirm-dialog-card {
        border-radius: 1rem;
        background: #fff;
        padding: 1.35rem;
        text-align: center;
        box-shadow: 0 25px 50px -12px rgba(2, 6, 23, .35), 0 0 0 1px rgba(15, 23, 42, .08);
    }
    .confirm-dialog-icon {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 2.75rem;
        height: 2.75rem;
        margin: 0 auto .85rem;
        border-radius: 999px;
        background: #fee2e2;
        color: #b91c1c;
    }
    .confirm-dialog-icon svg { width: 1.4rem; height: 1.4rem; }
    .confirm-dialog-title {
        font-size: .98rem;
        font-weight: 700;
        color: #0f172a;
    }
    .confirm-dialog-text {
        margin-top: .4rem;
        font-size: .78rem;
        line-height: 1.5;
        color: #64748b;
    }
    .confirm-dialog-text strong {
        color: #0f172a;
        font-weight: 700;
        word-break: break-all;
    }
    .confirm-dialog-actions {
        display: flex;
        justify-content: center;
        gap: .5rem;
        margin-top: 1.1rem;
    }
    .confirm-dialog-actions .btn { flex: 1 1 0; justify-content: center; }

    /* ─── Responsive reduced motion ─── */
    @media (prefers-reduced-motion: reduce) {
        *, *::before, *::after {
            animation-duration: .001ms !important;
            animation-iteration-count: 1 !important;
            transition-duration: .001ms !important;
        }
    }
</style>
