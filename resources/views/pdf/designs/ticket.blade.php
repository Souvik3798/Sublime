<link rel="stylesheet" href="https://fonts.bunny.net/css?family=barlow:400,500,600,700|barlow-condensed:500,600,700&display=swap">
<style>
    :root { --ink: #14213d; --pen: #14213d; --press: #14213d; --soft: #555f74; --rule: #ccd1dc; --paper: #fff; --desk: #f7c640; --stub: #fdeebb; --text: Barlow, 'Segoe UI', sans-serif; --hand: 'Barlow Condensed', 'Arial Narrow', sans-serif; }
    .pen { font-weight: 600; }
    .title .pen, .letter .pen, .after .pen { font-size: 1.1em; }
    .sheet { width: min(56rem, 100% - 1.25rem); margin: 2.5rem auto; padding: 0; background: none; box-shadow: none; }

    .sheet.first { padding: 0 2.25rem 2.25rem; border-radius: 1.1rem; background: var(--paper); }
    .letterhead { margin-inline: -2.25rem; padding: 1.4rem 2.25rem; border: 0; border-radius: 1.1rem 1.1rem 0 0; background: var(--press); }
    .letterhead img { padding: .4rem; border-radius: .5rem; background: #fff; }
    .letterhead strong { font: 700 2.1rem/1.1 var(--hand); color: var(--desk); }
    .letterhead p { color: #dfe4ee; }
    h1, h2 { font-family: var(--hand); font-weight: 700; line-height: 1.1; }
    h1 { font-size: 2.3rem; }
    h2 { padding: 0; border: 0; font-size: 2.3rem; }
    h3 { font-weight: 700; font-size: 1.15rem; }

    .form { display: grid; grid-template-columns: 1fr 1fr; border: 1.5px solid var(--press); border-radius: .7rem; overflow: hidden; }
    .form div { display: block; margin: 0 -1.5px -1.5px 0; padding: .7rem 1rem .8rem; border: solid var(--press); border-width: 0 1.5px 1.5px 0; }
    .form div:first-child { background: var(--stub); }
    .form div:first-child, .form div:nth-child(even):last-child { grid-column: 1 / -1; }
    .form dt { font-size: .88rem; color: var(--soft); }
    .form dd, .form dd.pen { padding: 0; border: 0; font-size: 1.45rem; line-height: 1.2; }

    /* The tear line between the trip and the price. */
    .bill { position: relative; margin-top: 2.2rem; border: 0; }
    .bill::before { content: ''; position: absolute; inset: -.05rem -2.25rem auto; border-top: 3px dashed var(--desk); }
    .bill th, .bill td, .bill .amount { border-left: 0; padding: .7rem .3rem; }
    .bill thead th:nth-child(n) { padding-top: 1.4rem; }
    .bill td.amount { font-size: 1.3rem; }
    .bill tfoot > tr > * { border-top: 3px solid var(--press); }
    .bill tfoot th { font: 700 1.7rem var(--hand); }
    .bill tfoot .amount { font-size: 2.1rem; }
    .sign .pen { font-weight: 700; }
    .confirm { border: 0; border-radius: .8rem; background: var(--stub); }
    .confirm h2 { font-size: 1.8rem; }

    .row { position: relative; grid-template-columns: 9rem 1fr; gap: 0; margin-top: 1rem; padding: 0; border: 0; border-radius: .9rem; background: var(--paper); overflow: hidden; }
    .row > * { padding: 1.3rem 1.6rem; }
    .row .when { padding-inline: 1.2rem; background: var(--stub); border-right: 3px dashed var(--desk); font-size: 1.15rem; }
    .row .when b { font-size: 2.1rem; line-height: 1.1; }
    .row::before, .row::after { content: ''; position: absolute; left: 8.1rem; width: 1.6rem; height: 1.6rem; border-radius: 50%; background: var(--desk); }
    .row::before { top: -.8rem; }
    .row::after { bottom: -.8rem; }
    .prints { padding: 0; gap: .5rem; }
    .prints img, .prints img:nth-child(n) { padding: 0; border-radius: .4rem; box-shadow: none; transform: none; aspect-ratio: 4 / 3; }

    .list, .two > div, .small, section > .marks { padding: 1.3rem 1.6rem; border-radius: .9rem; background: var(--paper); }
    .list > div { grid-template-columns: 7.4rem 1fr; }
    .list > div:last-child { border: 0; }
    .two { gap: 1rem; }

    @media screen and (max-width: 36rem) {
        .sheet.first { padding: 0 1.1rem 1.4rem; }
        .letterhead { margin-inline: -1.1rem; padding: 1.1rem; }
        .letterhead strong { font-size: 1.6rem; }
        .bill::before { inset-inline: -1.1rem; }
        .row { grid-template-columns: 1fr; }
        .row > * { padding: 1rem 1.1rem; }
        .row .when { padding-block: .6rem; border: 0; border-bottom: 3px dashed var(--desk); }
        .row::before, .row::after { content: none; }
        .list > div { grid-template-columns: 1fr; }
    }
    @media print {
        html { font-size: 9.5pt; }
        .sheet { width: 100%; margin: 0; }
        .sheet.first { break-after: auto; }
        .sheet:not(.first) { margin-top: 9mm; }
        .sheet.first { padding: 0 8mm 6mm; border: 1px solid var(--press); }
        .letterhead { margin-inline: -8mm; padding: 5mm 8mm; }
        .bill::before { inset-inline: -8mm; }
        .row, .list, .two > div, .small, section > .marks { border: 1px solid var(--press); }
        .row { box-decoration-break: clone; -webkit-box-decoration-break: clone; }
        .row:not(.stay) { break-inside: avoid-page; }
        .row::before, .row::after { content: none; }
    }
</style>
