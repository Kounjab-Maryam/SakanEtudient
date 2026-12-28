{{-- resources/views/partials/owner-ui.blade.php : styles communs des nouvelles pages --}}
<style>
    .ou-page { max-width: 1000px; padding: 8px 4px 48px; }
    .ou-h1 { margin: 0 0 4px; font-size: 32px; color: #1e3a2f; }
    .ou-sub { margin: 0 0 22px; color: #5c7468; }
    .ou-flash { padding: 12px 16px; border-radius: 12px; background: #d8f0e4; color: #1e3a2f; margin-bottom: 16px; }
    .ou-flash--error { background: #f8dcd7; color: #7a2a1d; }
    .ou-meta { color: #6b8176; font-size: 14px; }
    .ou-row { display: flex; justify-content: space-between; align-items: flex-start; gap: 14px; flex-wrap: wrap; }

    .ou-tabs { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 18px; }
    .ou-tabs a { padding: 8px 16px; border-radius: 999px; background: #eaf0ec; color: #1e3a2f; text-decoration: none; font-size: 14px; }
    .ou-tabs a.is-active { background: #1e3a2f; color: #fff; }
    .ou-tabs a span { margin-left: 6px; font-weight: 700; }

    .ou-card { background: #fff; border: 1px solid #e2ebe6; border-radius: 22px; padding: 20px 24px; margin-bottom: 14px; }
    .ou-card h3 { margin: 0 0 12px; font-size: 17px; color: #1e3a2f; }

    .ou-btn { padding: 10px 18px; border: 0; border-radius: 12px; background: #1e3a2f; color: #fff; font: inherit; font-size: 14px; cursor: pointer; text-decoration: none; display: inline-block; }
    .ou-btn:hover { background: #2b5443; }
    .ou-btn--ghost { background: #eaf0ec; color: #1e3a2f; }
    .ou-btn--ghost:hover { background: #dbe6df; }
    .ou-btn--danger { background: #f8dcd7; color: #7a2a1d; }
    .ou-btn--danger:hover { background: #f2c8c1; }

    .ou-pill { font-size: 12px; font-weight: 700; padding: 4px 12px; border-radius: 999px; background: #eaf0ec; color: #1e3a2f; white-space: nowrap; }
    .ou-pill--pending { background: #fbe9c8; color: #7a5410; }
    .ou-pill--approved { background: #d8f0e4; color: #1e5a3e; }
    .ou-pill--rejected { background: #f8dcd7; color: #7a2a1d; }

    .ou-form { display: flex; flex-direction: column; gap: 12px; }
    .ou-form label { display: flex; flex-direction: column; gap: 5px; font-size: 14px; font-weight: 600; color: #1e3a2f; }
    .ou-input, .ou-form input[type=text], .ou-form input[type=file], .ou-form select, .ou-form textarea {
        padding: 10px 14px; border: 1px solid #cddad3; border-radius: 12px; font: inherit; background: #fff; width: 100%; box-sizing: border-box; }
    .ou-inline { display: flex; gap: 10px; flex-wrap: wrap; align-items: center; }
    .ou-inline .ou-input { flex: 1; min-width: 220px; }
    .ou-cols { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }

    .ou-kpis { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 14px; margin-bottom: 22px; }
    .ou-kpi { padding: 20px 22px; border-radius: 22px; background: #fff; border: 1px solid #e2ebe6; color: #1e3a2f; display: flex; flex-direction: column; gap: 10px; }
    .ou-kpi span { font-size: 14px; }
    .ou-kpi strong { font-size: 30px; line-height: 1.1; }
    .ou-kpi--dark { background: #1e3a2f; border-color: #1e3a2f; color: #fff; }
    .ou-kpi--green { background: #3f7f65; border-color: #3f7f65; color: #fff; }

    .ou-grid2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; margin-bottom: 18px; }
    .ou-wide { grid-column: 1 / -1; }
    .ou-canvas { position: relative; height: 280px; }
    .ou-empty { padding: 40px; text-align: center; color: #6b8176; background: #fff; border: 1px solid #e2ebe6; border-radius: 18px; }

    .ou-table-wrap { overflow-x: auto; }
    .ou-table { width: 100%; border-collapse: collapse; font-size: 14px; }
    .ou-table th, .ou-table td { padding: 11px 12px; text-align: left; border-bottom: 1px solid #eef2ef; white-space: nowrap; }
    .ou-table th { color: #5c7468; font-weight: 600; }

    .ou-stars { color: #e8a33d; letter-spacing: 2px; }
    @media (max-width: 800px) { .ou-grid2, .ou-cols { grid-template-columns: 1fr; } }
</style>
