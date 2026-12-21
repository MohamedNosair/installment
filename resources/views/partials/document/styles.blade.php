{{-- Shared look of the customer-facing documents (invoice, account statement). --}}
    <style>
        :root {
            --ink: #0f172a; --ink-2: #334155; --muted: #64748b; --line: #e5e7eb; --soft: #f8fafc;
            --brand: #1e3a8a; --accent: #2f54eb; --good: #027a48; --good-bg: #ecfdf3; --warn: #b54708; --warn-bg: #fffaeb;
            --bad: #b42318; --bad-bg: #fef3f2;
        }
        * { box-sizing: border-box; }
        body {
            margin: 0; background: #eef1f6; color: var(--ink-2);
            font-family: "IBM Plex Sans Arabic", "Segoe UI", Tahoma, sans-serif; font-size: 14px; line-height: 1.6;
            -webkit-font-smoothing: antialiased;
        }
        .num { font-variant-numeric: tabular-nums; direction: ltr; unicode-bidi: isolate; display: inline-block; white-space: nowrap; }

        .toolbar { max-width: 860px; margin: 24px auto 0; padding: 0 16px; display: flex; justify-content: space-between; align-items: center; gap: 12px; }
        .toolbar .hint { color: var(--muted); font-size: 13px; }
        .btn {
            display: inline-flex; align-items: center; gap: 8px; border: 1px solid var(--line); background: #fff; color: var(--ink);
            padding: 9px 16px; border-radius: 10px; font: inherit; font-weight: 600; cursor: pointer; text-decoration: none;
        }
        .btn:hover { border-color: #cbd5e1; }
        .btn-primary { background: var(--brand); border-color: var(--brand); color: #fff; }
        .btn-primary:hover { background: #172e6e; }

        .paper {
            max-width: 860px; margin: 16px auto 40px; background: #fff; border-radius: 16px; overflow: hidden;
            box-shadow: 0 1px 2px rgba(15, 23, 42, .04), 0 12px 40px rgba(15, 23, 42, .08);
        }
        .accent { height: 6px; background: linear-gradient(90deg, var(--accent), var(--brand)); }
        .inner { padding: 40px 48px; }

        /* Header */
        .head { display: flex; justify-content: space-between; align-items: flex-start; gap: 24px; padding-bottom: 28px; border-bottom: 1px solid var(--line); }
        .shop { display: flex; gap: 14px; align-items: center; }
        .monogram {
            width: 56px; height: 56px; border-radius: 14px; flex: none; display: flex; align-items: center; justify-content: center;
            background: var(--brand); color: #fff; font-size: 24px; font-weight: 700;
        }
        .shop h1 { margin: 0; font-size: 22px; color: var(--ink); font-weight: 700; }
        .shop .meta { color: var(--muted); font-size: 13px; margin-top: 2px; }
        .shop .meta i { margin-left: 4px; }
        .doc { text-align: left; }
        .doc .title { font-size: 30px; font-weight: 700; color: var(--brand); letter-spacing: -.01em; line-height: 1.1; }
        .doc .no { color: var(--ink); font-weight: 600; margin-top: 6px; }
        .pill { display: inline-flex; align-items: center; gap: 6px; padding: 4px 12px; border-radius: 999px; font-size: 12px; font-weight: 600; margin-top: 10px; }
        .pill-paid { background: var(--good-bg); color: var(--good); }
        .pill-open { background: var(--warn-bg); color: var(--warn); }
        .pill-cancelled { background: #f2f4f7; color: #344054; }

        /* Parties */
        .parties { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 16px; margin: 28px 0; }
        .party { background: var(--soft); border: 1px solid var(--line); border-radius: 12px; padding: 14px 16px; }
        .label { color: var(--muted); font-size: 12px; font-weight: 500; margin-bottom: 4px; }
        .party .value { color: var(--ink); font-weight: 600; }
        .party .sub { color: var(--muted); font-size: 13px; }

        /* Items */
        table { width: 100%; border-collapse: collapse; }
        .items thead th {
            text-align: right; font-size: 12px; font-weight: 600; color: var(--muted); padding: 10px 12px;
            background: var(--soft); border-top: 1px solid var(--line); border-bottom: 1px solid var(--line);
        }
        .items tbody td { padding: 14px 12px; border-bottom: 1px solid #f0f2f5; vertical-align: top; }
        .items .c { text-align: center; }
        .items .e { text-align: left; }
        .items .name { color: var(--ink); font-weight: 600; }
        .items .idx { color: var(--muted); width: 40px; }

        /* Totals */
        .bottom { display: grid; grid-template-columns: 1fr 340px; gap: 32px; margin-top: 24px; align-items: start; }
        .totals { border: 1px solid var(--line); border-radius: 12px; overflow: hidden; }
        .totals .row { display: flex; justify-content: space-between; padding: 11px 16px; border-bottom: 1px solid #f0f2f5; }
        .totals .row:last-child { border-bottom: 0; }
        .totals .row span:first-child { color: var(--muted); }
        .totals .row span:last-child { color: var(--ink); font-weight: 600; }
        .totals .grand { background: var(--brand); }
        .totals .grand span:first-child, .totals .grand span:last-child { color: #fff !important; font-weight: 700; font-size: 16px; }
        .note { margin-top: 16px; color: var(--muted); font-size: 13px; background: var(--soft); border: 1px dashed var(--line); border-radius: 10px; padding: 10px 14px; }

        /* Mini charts */
        .mini-chart { display: flex; align-items: center; gap: 20px; }
        .donut { width: 120px; height: 120px; flex: none; }
        .donut-pct { font-size: 19px; font-weight: 700; fill: var(--ink); font-family: inherit; }
        .donut-cap { font-size: 9px; fill: var(--muted); font-family: inherit; }
        .mini-legend { flex: 1; }
        .lg-row { display: flex; justify-content: space-between; padding: 5px 0; font-size: 13px; color: var(--ink-2); }
        .lg-row .num { font-weight: 600; color: var(--ink); }
        .lg-total { border-top: 1px solid var(--line); margin-top: 4px; padding-top: 8px; color: var(--muted); }
        .sw { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-left: 6px; vertical-align: -1px; }
        .inst-strip { display: flex; gap: 3px; margin-bottom: 8px; }
        .inst-strip .seg { flex: 1; height: 12px; border-radius: 4px; background: #d0d5dd; position: relative; overflow: hidden; }
        .inst-strip .seg-paid { background: #2f54eb; }
        .inst-strip .seg-late { background: #f04438; }
        .inst-strip .seg-fill { position: absolute; inset: 0 0 0 auto; background: #2f54eb; opacity: .55; }
        .strip-legend { display: flex; gap: 16px; font-size: 12px; color: var(--muted); margin-bottom: 14px; }

        /* Schedule */
        .section-title { display: flex; align-items: center; justify-content: space-between; margin: 36px 0 12px; }
        .section-title h2 { margin: 0; font-size: 16px; color: var(--ink); }
        .schedule thead th { text-align: right; font-size: 12px; font-weight: 600; color: var(--muted); padding: 10px 12px; border-bottom: 1px solid var(--line); }
        .schedule tbody td { padding: 12px; border-bottom: 1px solid #f0f2f5; }
        .schedule .e { text-align: left; }
        .tag { display: inline-flex; align-items: center; gap: 5px; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; }
        .tag-paid { background: var(--good-bg); color: var(--good); }
        .tag-due { background: var(--warn-bg); color: var(--warn); }
        .tag-late { background: var(--bad-bg); color: var(--bad); }

        /* Footer */
        .foot { margin-top: 40px; padding-top: 20px; border-top: 1px solid var(--line); display: flex; justify-content: space-between; gap: 16px; color: var(--muted); font-size: 12px; }
        .foot strong { color: var(--ink); font-size: 14px; display: block; margin-bottom: 2px; }

        .toolbar-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn[disabled] { opacity: .6; cursor: progress; }
        .btn-wa { background: #25d366; border-color: #25d366; color: #fff; }
        .btn-wa:hover { background: #1ebe5b; border-color: #1ebe5b; }
        .send-panel { max-width: 860px; margin: 12px auto 0; padding: 16px; background: #fff; border: 1px solid #bbf7d0; border-radius: 14px; display: flex; gap: 16px; align-items: center; box-shadow: 0 8px 24px rgba(15, 23, 42, .06); }
        .send-preview { width: 110px; flex: none; border: 1px solid var(--line); border-radius: 8px; overflow: hidden; max-height: 150px; }
        .send-preview img { width: 100%; display: block; }
        .send-title { color: var(--good); font-weight: 700; margin-bottom: 4px; }
        .send-steps { margin: 0 0 10px; padding-right: 18px; color: var(--ink-2); font-size: 13px; }
        .send-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        /* While capturing: drop the page shadow/margins so the image is just the invoice. */
        .paper.capturing { margin: 0; box-shadow: none; border-radius: 0; }

        @media (max-width: 720px) {
            .toolbar .lbl { display: none; }
            .send-panel { margin: 12px 16px 0; flex-direction: column; align-items: stretch; }
            .send-preview { width: 100%; max-height: 180px; }
            .inner { padding: 24px 20px; }
            .head { flex-direction: column; }
            .doc { text-align: right; }
            .parties { grid-template-columns: 1fr; }
            .bottom { grid-template-columns: 1fr; }
            .items .hide-sm { display: none; }
            .toolbar .hint { display: none; }
            .foot { flex-direction: column; }
        }
        @media print {
            @page { size: A4; margin: 12mm; }
            body { background: #fff; font-size: 12.5px; }
            .toolbar, .send-panel { display: none !important; }
            .paper { box-shadow: none; margin: 0; max-width: none; border-radius: 0; }
            .inner { padding: 0; }
            .accent { margin-bottom: 20px; }
            .accent, .monogram, .totals .grand, .pill, .tag, .donut circle, .inst-strip .seg, .seg-fill, .sw { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .items tr, .schedule tr { page-break-inside: avoid; }
        }
    </style>
