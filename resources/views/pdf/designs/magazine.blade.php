<link rel="stylesheet" href="https://fonts.bunny.net/css?family=bodoni-moda:400,500,600,700|instrument-sans:400,500,600,700&display=swap">
<style>
    :root { --ink: #2a1022; --pen: #a01c53; --press: #55123e; --soft: #705466; --rule: #e8cbd9; --paper: #fff; --desk: #fff; --text: 'Instrument Sans', 'Segoe UI', sans-serif; --hand: 'Bodoni Moda', Didot, Georgia, serif; }
    html { font-size: 100%; }
    .title .pen, .letter .pen, .after .pen { font-size: 1.1em; }
    .sheet { width: min(66rem, 100% - 2.5rem); margin: 5rem auto; padding: 0; box-shadow: none; }

    .cover { display: grid; grid-template-columns: 1fr 1fr; min-height: min(40rem, 82vh); background: #f7d3e0; color: var(--press); }
    .cover img { order: 2; width: 100%; height: 100%; min-height: 0; object-fit: cover; }
    .cover div { display: flex; flex-direction: column; justify-content: space-between; gap: 2rem; padding: 2.5rem 3rem 2.5rem max(1.25rem, 100vw / 2 - 33rem); font-size: 1.1rem; font-weight: 500; }
    .cover div:only-child { grid-column: 1 / -1; }
    .cover-name { font: 500 clamp(2.5rem, 5.4vw, 5rem)/1.02 var(--hand); letter-spacing: -.025em; text-wrap: balance; }

    .sheet.first { margin-top: 2.5rem; }
    .letterhead { padding-bottom: 1.4rem; border-bottom: 1px solid var(--press); }
    .letterhead strong, h1, h2, .stay h3 { font-family: var(--hand); font-weight: 500; }
    h1 { font-size: 2.6rem; line-height: 1.1; }
    h2 { padding: 0; border: 0; margin-bottom: 2rem; font-size: clamp(2.3rem, 5vw, 3.8rem); line-height: 1.05; letter-spacing: -.02em; }
    h3 { font-size: 1.25rem; font-weight: 600; }

    .form div { margin: 0; padding-block: .75rem; border-bottom: 1px solid var(--rule); }
    .form dt { width: 11rem; color: var(--soft); }
    .form dd, .form dd.pen { padding: 0; border: 0; font-size: 1.35rem; line-height: 1.25; }
    .form div:first-child { border-top: 1px solid var(--rule); }

    .bill { border: 0; margin-top: 2.5rem; }
    .bill thead, .bill .no { display: none; }
    .bill th, .bill td, .bill .amount { padding: .7rem 0; border-left: 0; }
    .bill td.amount { font-size: 1.3rem; }
    .bill tfoot > tr > * { border-top: 3px solid var(--press); vertical-align: baseline; }
    .bill tfoot th { font-size: 1.2rem; }
    .bill tfoot .amount, .bill tfoot td.amount { width: auto; font-size: 2.8rem; font-weight: 500; line-height: 1.2; }

    .row { grid-template-columns: 13rem 1fr; gap: 0 3rem; padding-block: 1.75rem; border-top: 1px solid var(--press); border-bottom: 0; }
    .row:first-of-type { padding-top: 1.75rem; }
    .when b { font-size: 3.2rem; font-weight: 400; line-height: 1; margin-bottom: .4rem; }
    .prose { columns: 2 17rem; column-gap: 2.5rem; }
    .stay { display: block; }
    .stay h3 { font-size: 2.1rem; line-height: 1.15; }
    .stay .when { display: flex; gap: .6rem; margin-bottom: .4rem; font-size: 1.1rem; }
    .prints { gap: .75rem; padding: 0; margin-top: 1.4rem; }
    .prints img, .prints img:nth-child(n) { padding: 0; box-shadow: none; transform: none; aspect-ratio: 3 / 4; }
    .prints img:first-child:nth-last-child(-n+2), .prints img:nth-child(2):last-child { grid-column: span 2; aspect-ratio: 4 / 3; }
    .list > div { grid-template-columns: 13rem 1fr; gap: 0 3rem; }

    .sign .pen { font-size: 2rem; }
    .confirm { border: 0; padding: 2rem; background: #fbe6ee; }
    .confirm h2 { font-size: 2.2rem; }
    .tray { background: #fff; }
    .tray a, .tray button, .confirm button { border-radius: 0; }

    @media screen and (max-width: 48rem) {
        .cover { grid-template-columns: 1fr; min-height: 0; }
        .cover img { order: 0; height: auto; aspect-ratio: 4 / 3; }
        .cover div { padding: 1.5rem 1.25rem 2rem; gap: 1rem; }
        .row { grid-template-columns: 1fr; gap: .5rem; }
    }
    @media screen and (max-width: 36rem) {
        .sheet { margin-block: 3rem; }
        .form dt { width: 7.5rem; }
        .when b { font-size: 2.4rem; margin: 0; }
        .list > div { grid-template-columns: 1fr; gap: .25rem; }
        .bill tfoot .amount, .bill tfoot td.amount { font-size: 2.1rem; }
    }
    @media print {
        html { font-size: 9.5pt; }
        .cover { min-height: 85mm; break-inside: avoid; }
        .cover img { height: 85mm; }
        .cover div { padding: 7mm; }
        .cover-name { font-size: 28pt; }
        .sheet { width: 100%; margin: 0; }
        .sheet.first { break-after: auto; }
        .sheet:not(.first) { margin-top: 9mm; }
        .sheet.first { margin-top: 6mm; }
        h2 { font-size: 26pt; margin-bottom: 5mm; }
        .row { grid-template-columns: 34mm 1fr; gap: 0 8mm; padding-block: 5mm; }
        .form div { padding-block: 1.6mm; }
        .bill { margin-top: 5mm; }
        .bill th, .bill td, .bill .amount { padding-block: 1.6mm; }
        .prose { columns: auto; }
        .prints img, .prints img:nth-child(n) { aspect-ratio: 1; }
    }
</style>
