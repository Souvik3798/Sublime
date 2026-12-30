<link rel="stylesheet" href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap">
<style>
    :root { --ink: #12303a; --pen: #0b6b72; --press: #07474f; --soft: #4b666d; --rule: #cbe0e0; --paper: #fff; --desk: #fff; --text: Figtree, 'Segoe UI', sans-serif; --hand: var(--text); }
    html { font-size: 100%; }
    .pen { font-weight: 600; }
    .title .pen, .letter .pen, .form .pen, .after .pen, .confirm p .pen { font-size: 1em; }
    .sheet { width: min(62rem, 100% - 2.5rem); margin: 3.5rem auto; padding: 0; box-shadow: none; }

    .cover { position: relative; display: grid; align-items: end; min-height: min(36rem, 72vh); background: var(--press); color: #fff; overflow: hidden; }
    .cover img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .cover div { position: relative; padding: 9rem max(1.25rem, 50% - 31rem) 2.5rem; background: linear-gradient(transparent, rgba(3, 38, 43, .88)); font-size: 1.1rem; }
    .cover-name { margin-block: .3rem .6rem; font-size: clamp(2.1rem, 6vw, 4rem); font-weight: 800; line-height: 1.05; letter-spacing: -.025em; text-wrap: balance; }

    .sheet.first { margin-top: 2rem; }
    .letterhead { border: 0; padding: 0; }
    h1 { font-weight: 800; }
    h2 { padding: 0; border: 0; font-size: 1.9rem; font-weight: 800; line-height: 1.2; letter-spacing: -.02em; }
    h3 { font-weight: 700; font-size: 1.15rem; }

    .form { display: grid; grid-template-columns: repeat(auto-fit, minmax(12rem, 1fr)); gap: 1.25rem 2rem; margin-top: 1.75rem; padding: 1.4rem 1.6rem; border-radius: 1rem; background: #e9f5f4; }
    .form div { display: block; margin: 0; }
    .form div:first-child { display: none; }
    .form dt { font-size: .88rem; color: var(--soft); }
    .form dd { padding: 0; border: 0; font-size: 1.1rem; line-height: 1.35; }

    .bill { border: 0; }
    .bill th, .bill td { border-left: 0; padding: .75rem 1rem; }
    .bill thead th { border-bottom: 2px solid var(--press); }
    .bill .amount { border-left: 0; }
    .bill tfoot > tr > * { border: 0; background: var(--press); color: #fff; }
    .bill tfoot > tr > :first-child { border-radius: .7rem 0 0 .7rem; }
    .bill tfoot > tr > :last-child { border-radius: 0 .7rem .7rem 0; }

    .row { position: relative; grid-template-columns: 7.5rem 1fr; gap: 0 2.5rem; padding-block: 0 2.25rem; border: 0; }
    .row::before { content: ''; position: absolute; left: 8.65rem; top: .5rem; bottom: -.5rem; width: 2px; background: var(--rule); }
    .row:last-child::before { bottom: 1rem; }
    .row::after { content: ''; position: absolute; left: 8.3rem; top: .45rem; width: .8rem; height: .8rem; border-radius: 50%; background: var(--pen); box-shadow: 0 0 0 .25rem var(--paper); }
    .when { text-align: right; font-weight: 500; }
    .when b { font-size: 1.35rem; font-weight: 800; }

    .stay { display: block; }
    .stay::before, .stay::after { content: none; }
    .stay .when { display: flex; gap: .6rem; text-align: left; margin-bottom: .2rem; }
    .stay h3 { font-size: 1.4rem; }
    .prints { grid-auto-rows: 10rem; gap: .6rem; padding: 0; }
    .prints img, .prints img:nth-child(n) { height: 100%; padding: 0; aspect-ratio: auto; border-radius: .7rem; box-shadow: none; transform: none; }
    .prints img:first-child { grid-area: span 2 / span 2; }
    .prints img:nth-child(2), .prints img:nth-child(3):last-child { grid-column: span 2; }
    .prints img:nth-child(2):last-child { grid-row: span 2; }
    .prints img:only-child { grid-column: 1 / -1; }

    .sign .pen { font-size: 1.35rem; font-weight: 700; }
    .confirm { border: 0; border-radius: 1rem; background: #e9f5f4; padding: 1.75rem; }
    .confirm h2 { font-size: 1.5rem; }
    .tray { background: #fff; }
    .tray a, .tray button, .confirm button { border-radius: 2rem; }

    @media screen and (max-width: 36rem) {
        .cover { min-height: 26rem; }
        .form { grid-template-columns: 1fr 1fr; padding: 1.1rem; gap: 1rem; }
        .row { grid-template-columns: 1fr; padding-left: 1.7rem; }
        .row::before { left: .35rem; }
        .row::after { left: 0; }
        .stay { padding-left: 0; }
        .when { text-align: left; }
        .prints { grid-template-columns: repeat(4, minmax(0, 1fr)); grid-auto-rows: 6rem; }
    }
    @media print {
        html { font-size: 9.5pt; }
        .cover { min-height: 78mm; border-radius: 4mm; break-inside: avoid; }
        .cover div { padding: 25mm 8mm 6mm; }
        .sheet { width: 100%; margin: 0; }
        .sheet.first { break-after: auto; }
        .sheet:last-child { break-before: page; }
        .sheet:not(.first) { margin-top: 9mm; }
        .sheet.first { margin-top: 6mm; }
        .form { grid-template-columns: repeat(4, auto); }
        .prints { grid-auto-rows: 28mm; }
    }
</style>
