<link rel="stylesheet" href="https://fonts.bunny.net/css?family=marcellus:400|mulish:400,500,600,700&display=swap">
<style>
    :root { --ink: #efeaf8; --pen: #f1c98f; --press: #e6b26a; --soft: #b9b0d6; --rule: #433b78; --paper: #1d1846; --desk: #120e30; --text: Mulish, 'Segoe UI', sans-serif; --hand: Marcellus, Georgia, serif; }
    html { font-size: 100%; }
    .sheet { width: min(52rem, 100% - 1.25rem); padding: clamp(1.75rem, 7vw, 4.5rem); box-shadow: none; }
    .sheet.first { outline: 1px solid var(--press); outline-offset: -.8rem; text-align: center; }

    .letterhead { flex-direction: column; gap: 1rem; border: 0; padding: 0; }
    .letterhead img { height: 5.5rem; max-width: 12rem; padding: .5rem; background: #fff; }
    .letterhead strong, h1, h2, h3 { font-family: var(--hand); font-weight: 400; }
    .letterhead strong { font-size: 2rem; margin-bottom: .4rem; }
    .title { display: block; }
    h1 { font-size: 2.6rem; line-height: 1.2; }
    h2 { padding: 0; border: 0; margin-bottom: 2rem; font-size: 2.3rem; line-height: 1.2; text-align: center; }
    h3 { font-size: 1.45rem; }
    section + section { margin-top: 4rem; }
    .letter p { max-width: 34rem; margin-inline: auto; }

    .form { margin-block: 2rem; padding-block: 1.5rem; border-block: 1px solid var(--rule); }
    .form div { display: block; margin: 0; }
    .form div + div { margin-top: 1rem; }
    .form dt { font-size: .9rem; color: var(--soft); }
    .form dd, .form dd.pen { padding: 0; border: 0; font-size: 1.3rem; }
    .form div:first-child dd { font-size: 2rem; line-height: 1.2; }

    .bill { border: 0; }
    .bill thead, .bill .no { display: none; }
    .bill th, .bill td, .bill .amount { border-left: 0; padding: .6rem 0; }
    .bill tfoot > tr > * { border-top: 1px solid var(--press); }
    .bill tfoot th { font: 400 1.5rem var(--hand); }
    .bill tfoot td.amount { width: auto; font-size: 2.2rem; font-weight: 400; }

    .row { display: block; padding-block: 0 2.5rem; margin-bottom: 2.5rem; }
    .row:last-child { margin: 0; padding: 0; border: 0; }
    .when { text-align: center; }
    .when b { display: block; font-size: 1.25rem; font-weight: 400; }
    .row h3, .row p, .stay h3 { text-align: center; }
    .row h3 { margin-top: .5rem; }
    .prose { max-width: 38rem; margin: 1rem auto 0; }
    .prose p { text-align: left; }
    .prints { display: flex; justify-content: center; margin-top: 1.5rem; }
    .prints img, .prints img:nth-child(n) { flex: 0 1 11rem; min-width: 0; padding: 0; aspect-ratio: 3 / 4; border-radius: 50vw 50vw 0 0; background: none; box-shadow: none; transform: none; }
    .list > div { grid-template-columns: 8rem 1fr; }
    .list h3 { font-size: 1.2rem; color: var(--pen); }
    .two h3, .small h3 { color: var(--pen); }
    .marks li::before { font-family: var(--text); }

    .confirm { background: var(--desk); }
    .confirm h2 { font-size: 1.7rem; }
    .confirm form { text-align: left; }
    .confirm input.pen { border-bottom-color: var(--soft); }
    .tray a, .confirm button { background: var(--press); color: #1d1846; }

    @media screen and (max-width: 36rem) {
        h2 { font-size: 1.9rem; }
        .when { display: block; }
        .prints { display: grid; }
        .list > div { grid-template-columns: 1fr; }
    }
    @media print {
        :root { --ink: #272048; --pen: #7d5012; --press: #8f5e1b; --soft: #5f587c; --rule: #d9d2e6; --paper: #fff; --desk: #fff; }
        html { font-size: 9.5pt; }
        .sheet { width: 100%; padding: 0; }
        .sheet.first { outline: 0; break-after: auto; }
        .sheet:last-child { break-before: page; }
        .sheet:not(.first) { margin-top: 12mm; }
        .form { margin-block: 5mm; padding-block: 4mm; }
        .form div + div { margin-top: 2mm; }
        .row { padding-bottom: 5mm; margin-bottom: 5mm; }
        .prints img, .prints img:nth-child(n) { flex-basis: 34mm; }
    }
</style>
