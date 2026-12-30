<link rel="stylesheet" href="https://fonts.bunny.net/css?family=ibm-plex-sans:400,500,600,700&display=swap">
<style>
    :root { --ink: #252322; --pen: #252322; --press: #7a1626; --soft: #625d5a; --rule: #dad5d0; --paper: #fff; --desk: #e6e2dd; --text: 'IBM Plex Sans', 'Segoe UI', sans-serif; --hand: var(--text); --side: 17rem; }
    html { font-size: 93.75%; }
    .pen { font-weight: 600; }
    .title .pen, .letter .pen, .form .pen, .after .pen, .confirm p .pen { font-size: 1em; }
    .sheet { width: min(66rem, 100% - 1.25rem); margin: 1rem auto; padding: 2.5rem; box-shadow: none; }

    /* Agency and trip facts beside the letter and the price. */
    .sheet.first { display: grid; grid-template-columns: var(--side) 1fr; grid-template-rows: repeat(6, auto) 1fr; column-gap: 2.5rem; padding: 0 2.5rem 2.5rem 0; background: linear-gradient(to right, var(--press) var(--side), var(--paper) var(--side)); }
    .sheet.first > * { grid-column: 2; }
    .sheet.first > .letterhead { grid-area: 1 / 1 / span 2; display: block; padding: 2.5rem 1.75rem 0; border: 0; }
    .sheet.first > .form { grid-area: 3 / 1 / span 5; margin: 0; padding: 2rem 1.75rem; }
    .letterhead img { height: auto; max-width: 100%; max-height: 6rem; margin-bottom: 1.2rem; padding: .5rem; background: #fff; }
    .letterhead strong { font-size: 1.5rem; margin-bottom: .6rem; }
    .letterhead a { display: inline-block; }
    .letterhead strong, .letterhead p, .form dd.pen { color: #fff; }
    .form div { display: block; margin: 0; padding-block: .7rem; border-top: 1px solid rgba(255, 255, 255, .3); }
    .form dt { font-size: .9rem; color: #f2cdd2; }
    .form dd { padding: 0; border: 0; line-height: 1.4; }

    .title { margin-top: 2.5rem; }
    h1 { font-weight: 600; font-size: 2rem; }
    h3 { font-weight: 600; }
    .bill { border-width: 1px 0; }
    .bill th, .bill td, .bill .amount { border-left: 0; padding: .55rem .6rem; }
    .bill thead th { border-bottom-width: 1px; background: #f5f2ef; }
    .bill td.amount { font-size: 1rem; }
    .bill tfoot td.amount { font-size: 1.4rem; color: var(--press); }
    .bill tfoot > tr > * { border-top-width: 1px; }
    .sign .pen { font-size: 1.1rem; }
    .confirm { border-width: 1px; }

    /* Headings stand in the side column on every other page. */
    .sheet:not(.first) section { display: grid; grid-template-columns: calc(var(--side) - 4.5rem) 1fr; column-gap: 2rem; }
    .sheet:not(.first) section > * { grid-column: 2; }
    .sheet:not(.first) section > h2 { grid-area: 1 / 1 / span 99; border: 0; padding: 0; font-size: 1.35rem; font-weight: 600; line-height: 1.25; }
    section + section { padding-top: 2.5rem; border-top: 1px solid var(--press); }
    .row, .list > div { grid-template-columns: 6.5rem 1fr; padding-block: .9rem; }
    .row p { margin-top: .15rem; }
    .when b { font-size: 1.1rem; color: var(--press); }
    .when { font-weight: 400; }
    .prints { gap: .4rem; padding: 0; margin: .7rem 0 0; }
    .prints img, .prints img:nth-child(n) { padding: 0; aspect-ratio: 3 / 2; box-shadow: none; transform: none; }
    .small h3:first-of-type { margin-top: 0; }
    .marks li::before { color: var(--press); }
    .tray a, .tray button, .confirm button { border-radius: 0; }

    @media screen and (max-width: 48rem) {
        .sheet { padding: 1.5rem 1.25rem; }
        .sheet.first { display: block; padding: 0 1.25rem 1.5rem; background: var(--paper); }
        .sheet.first > .letterhead { margin-inline: -1.25rem; padding: 1.5rem 1.25rem; background: var(--press); }
        .sheet.first > .form { margin: 1.25rem 0 0; padding: 0 1.1rem; background: var(--press); }
        .form div:first-child { border: 0; }
        .title { margin-top: 1.5rem; }
        .sheet:not(.first) section { display: block; }
        .sheet:not(.first) section > h2 { margin-bottom: .9rem; }
    }
    @media screen and (max-width: 36rem) {
        .row, .list > div { grid-template-columns: 1fr; }
    }
    @media print {
        :root { --side: 52mm; }
        html { font-size: 9pt; }
        .sheet { width: 100%; margin: 0; padding: 0; }
        .sheet.first { min-height: 264mm; column-gap: 8mm; padding: 0; }
        .sheet.first > .letterhead { padding: 8mm 6mm 0; }
        .sheet.first > .form { padding: 6mm; }
        .title { margin-top: 8mm; }
        .sheet:not(.first) section { grid-template-columns: 34mm 1fr; column-gap: 6mm; }
    }
</style>
