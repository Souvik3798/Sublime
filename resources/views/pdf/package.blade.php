@php
    $money = fn ($amount) => '₹' . \Illuminate\Support\Number::format(round($amount), locale: 'en_IN');
    $arrival = $record->dateofarrival;
    $departure = $record->dateofdeparture;
    $phone = trim((string) $agency?->phone);
    $number = \App\Support\WhatsApp::number($phone);
    $total = (int) round($price['total']);
    $accepted = $record->accepted_at && (int) $record->accepted_total === $total;
    $canAccept = ! $accepted && $record->openForAcceptance();
    $cover = $stays->pluck('photos')->flatten()->first();
    $nights = fn ($stay) => $stay['from'] === $stay['to'] ? 'Night ' . $stay['from'] : "Nights {$stay['from']} to {$stay['to']}";
    $words = Str::ucfirst(\Illuminate\Support\Number::spell(round($price['total']), locale: 'en_IN'));
    $name = $customer?->customer ?? 'Guest';
    $website = trim((string) $agency?->website);
    $websiteUrl = preg_match('~^https?://~i', $website) ? $website : "https://{$website}";
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $record->name }} | {{ $agency?->name }}</title>
    <meta property="og:title" content="{{ $record->name }}">
    <meta property="og:description" content="Your travel package from {{ $agency?->name }}">
    @if ($cover)<meta property="og:image" content="{{ asset('storage/' . $cover) }}">@endif
    <link rel="preconnect" href="https://fonts.bunny.net">
    @if ($design === 'letter')<link rel="stylesheet" href="https://fonts.bunny.net/css?family=gelasio:400,500,600,700|kalam:400,700&display=swap">@endif
    <style>
        :root { --ink: #1c2b45; --pen: #1f3fa8; --press: #1b3a7a; --soft: #52617c; --rule: #b9c9e6; --paper: #fdfdfb; --desk: #cfd9e8; --text: Gelasio, Georgia, serif; --hand: Kalam, 'Segoe Print', cursive; }
        * { box-sizing: border-box; margin: 0; }
        html { font-size: 106.25%; }
        body { font: 400 1rem/1.6 var(--text); color: var(--ink); background: var(--desk); overflow-wrap: anywhere; font-variant-numeric: lining-nums; }
        ul { padding: 0; list-style: none; }
        a { color: inherit; text-decoration: none; }
        a:focus-visible, button:focus-visible { outline: 3px solid var(--pen); outline-offset: 3px; }
        .pen { font-family: var(--hand); color: var(--pen); font-weight: 400; }
        .soft { color: var(--soft); }

        .sheet { width: min(50rem, 100% - 1.25rem); margin: 2rem auto; padding: clamp(1.4rem, 6vw, 4rem); background: var(--paper); box-shadow: 0 1px 2px rgba(28, 43, 69, .25), 0 .8rem 1.8rem rgba(28, 43, 69, .16); }

        .letterhead { display: flex; align-items: center; gap: 1.25rem; padding-bottom: 1.1rem; border-bottom: 4px double var(--press); }
        .letterhead img { height: 4.75rem; max-width: 9.5rem; object-fit: contain; }
        .letterhead strong { display: block; font-size: 1.65rem; line-height: 1.15; color: var(--press); }
        .letterhead p { font-size: .88rem; line-height: 1.5; color: var(--soft); }

        .title { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: baseline; gap: .25rem 2rem; margin-top: 1.5rem; }
        h1 { font-size: 1.75rem; color: var(--press); }
        .title .pen, .letter .pen, .form .pen { font-size: 1.15em; line-height: 1.35; }
        .letter { margin-top: 1.4rem; }
        .letter p + p { margin-top: .6rem; }

        .form { margin-top: 1.2rem; }
        .form div { display: flex; align-items: baseline; gap: .75rem; margin-top: .45rem; }
        .form dt { flex: none; }
        .form dd { flex: 1; margin: 0; padding-left: .3rem; border-bottom: 1px dotted var(--soft); }

        h2 { font-size: 1.3rem; color: var(--press); margin-bottom: .9rem; padding-bottom: .4rem; border-bottom: 1px solid var(--press); }
        section + section { margin-top: 2.5rem; }
        h3 { font-size: 1.08rem; line-height: 1.35; }

        .bill { width: 100%; margin-top: 1.8rem; border-collapse: collapse; border: 1.5px solid var(--press); }
        .bill th, .bill td { padding: .5rem .8rem; text-align: left; border-left: 1px solid var(--rule); }
        .bill th { color: var(--press); font-weight: 600; }
        .bill thead th { border-bottom: 1.5px solid var(--press); }
        .bill tbody td { border-bottom: 1px solid var(--rule); }
        .bill .no { width: 3.6rem; text-align: center; white-space: nowrap; }
        .bill .amount { width: 9rem; text-align: right; white-space: nowrap; border-left: 4px double var(--press); }
        .bill td.amount { font-size: 1.12rem; line-height: 1.4; }
        .bill tfoot > tr > * { border-top: 1.5px solid var(--press); }
        .bill tfoot .amount { font-size: 1.45rem; font-weight: 700; }
        .after { margin-top: .9rem; }
        .after .pen { font-size: 1.12em; }

        .row { display: grid; grid-template-columns: 6.2rem 1fr; gap: 0 1.4rem; padding-block: 1.1rem; border-bottom: 1px solid var(--rule); }
        .row:first-of-type { padding-top: 0; }
        .when { line-height: 1.35; }
        .when b { display: block; font-size: 1.3rem; font-weight: 700; }
        .row p { margin-top: .3rem; }
        .prose { margin-top: .6rem; font-size: .95rem; }
        .prose > * + * { margin-top: .55rem; }
        .prose ul, .prose ol { padding-left: 1.2rem; list-style: revert; }

        .prints { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .8rem; margin: 1rem 0 .5rem; padding-inline: .25rem; }
        .prints img { display: block; width: 100%; aspect-ratio: 1; object-fit: cover; padding: .35rem .35rem 1.1rem; background: #fff; box-shadow: 0 1px 4px rgba(28, 43, 69, .4); }
        .prints img:nth-child(odd) { transform: rotate(-1.6deg); }
        .prints img:nth-child(even) { transform: rotate(1.2deg); }

        .list > div { display: grid; grid-template-columns: 6.2rem 1fr; gap: 0 1.4rem; padding-block: .7rem; border-bottom: 1px solid var(--rule); }
        .list h3 { font-size: 1rem; }
        .two { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 16rem), 1fr)); gap: 1.5rem 2.5rem; }
        .marks li { position: relative; padding-left: 1.7rem; margin-top: .45rem; }
        .marks li::before { position: absolute; left: 0; font-family: var(--hand); font-weight: 700; color: var(--pen); }
        .yes li::before { content: '✓'; }
        .not li::before { content: '✕'; }
        .small { font-size: .92rem; }
        .small h3 { margin: 1.3rem 0 .4rem; }
        .small ol { padding-left: 1.5rem; }
        .small li { margin-top: .3rem; }

        .sign { margin-top: 1.8rem; break-inside: avoid; }
        .sign .pen { font-size: 1.7rem; line-height: 1.3; }

        .confirm { margin-top: 2rem; padding: 1.2rem 1.4rem 1.4rem; border: 1.5px solid var(--press); scroll-margin-top: 1rem; break-inside: avoid; }
        .confirm h2 { border: 0; padding: 0; margin-bottom: .4rem; }
        .confirm p .pen { font-size: 1.15em; }
        .confirm label { display: block; margin-top: .9rem; }
        .confirm input.pen { display: block; width: 100%; padding: .3rem .2rem; border: 0; border-bottom: 1px dotted var(--ink); border-radius: 0; background: none; font-size: 1.4rem; }
        .confirm input:focus { outline: 0; border-bottom: 2px solid var(--pen); }
        .confirm button { margin: 1rem 0 .6rem; }

        .tray { position: sticky; bottom: 0; display: flex; justify-content: center; gap: .75rem; padding: .7rem 1rem; background: var(--desk); border-top: 1px solid var(--rule); }
        .tray a, .tray button, .confirm button { display: inline-flex; align-items: center; justify-content: center; min-height: 2.9rem; padding: .4rem 1.3rem; border: 1.5px solid var(--press); border-radius: .2rem; background: var(--paper); color: var(--press); font: 600 1rem var(--text); text-decoration: none; cursor: pointer; }
        .tray a, .confirm button { background: var(--press); color: #fff; }

        @media screen and (max-width: 36rem) {
            html { font-size: 100%; }
            .sheet { margin-block: .65rem 1rem; }
            .letterhead { gap: .9rem; }
            .letterhead img { height: 3.5rem; max-width: 6rem; }
            .letterhead strong { font-size: 1.3rem; }
            .row, .list > div { grid-template-columns: 1fr; gap: .25rem; }
            .when { display: flex; align-items: baseline; gap: .6rem; }
            .prints { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .bill .no { display: none; }
            .bill th, .bill td { padding-inline: .6rem; }
            .bill .amount { width: 7.2rem; }
            .bill tfoot .amount { font-size: 1.25rem; }
            .tray > :is(a, button) { flex: 1; padding-inline: .5rem; }
        }
        @media print {
            @page { size: A4; margin: 15mm; }
            * { print-color-adjust: exact; -webkit-print-color-adjust: exact; }
            html { font-size: 10pt; }
            body { background: none; }
            .tray, .confirm button { display: none; }
            .sheet { width: 100%; margin: 0; padding: 0; background: none; box-shadow: none; }
            .sheet + .sheet { margin-top: 9mm; }
            .sheet.first { break-after: page; }
            .stay, .prints, .list > div, .two > div, .bill tr, .prose p { break-inside: avoid; }
            h2, h3 { break-after: avoid; }
        }
    </style>
    @includeUnless($design === 'letter', "pdf.designs.{$design}")
</head>
<body>
    <main>
        @if (in_array($design, ['lagoon', 'magazine']))
            <div class="cover">
                @if ($cover)<img src="{{ asset('storage/' . $cover) }}" alt="">@endif
                <div>
                    <p>{{ $agency?->name }}</p>
                    <p class="cover-name">{{ $record->name }}</p>
                    <p>{{ collect([$route->join(', ', ' and '), $record->nights . ' ' . Str::plural('night', (int) $record->nights)])->filter()->join(', ') }}</p>
                </div>
            </div>
        @endif
        <div class="sheet first">
            @if ($agency)
                <header class="letterhead">
                    @if ($agency->logo)<img src="{{ asset('storage/' . $agency->logo) }}" alt="">@endif
                    <div>
                        <strong>{{ $agency->name }}</strong>
                        @if ($agency->address)<p>{{ $agency->address }}</p>@endif
                        <p>
                            @if ($phone !== '')<a href="tel:+{{ $number ?: preg_replace('/\D/', '', $phone) }}">{{ $phone }}</a>@endif
                            @if ($agency->email) &nbsp;<a href="mailto:{{ $agency->email }}">{{ $agency->email }}</a>@endif
                            @if ($website !== '') &nbsp;<a href="{{ $websiteUrl }}" rel="noopener">{{ $website }}</a>@endif
                        </p>
                    </div>
                </header>
            @endif

            <div class="title">
                <h1>Quotation</h1>
                <p>No. <span class="pen">{{ $record->id }}</span> &emsp; Date <span class="pen">{{ $record->created_at?->format('d M Y') }}</span></p>
            </div>

            <div class="letter">
                <p>Dear <span class="pen">{{ $name }}</span>,</p>
                <p>Thank you for planning your holiday with us. We have made this package for you, and every detail is written in the pages that follow.</p>
            </div>

            <dl class="form">
                <div><dt>Package</dt><dd class="pen">{{ $record->name }}</dd></div>
                @if ($arrival)<div><dt>Dates</dt><dd class="pen">{{ $arrival->format('d M') }} to {{ $departure?->format('d M Y') ?? 'be confirmed' }}</dd></div>@endif
                <div><dt>Length of stay</dt><dd class="pen">{{ $record->nights }} {{ Str::plural('night', (int) $record->nights) }}, {{ $record->days }} {{ Str::plural('day', (int) $record->days) }}</dd></div>
                @if ($travellers)<div><dt>Travellers</dt><dd class="pen">{{ $travellers }}</dd></div>@endif
                @if ($route->isNotEmpty())<div><dt>Staying in</dt><dd class="pen">{{ $route->join(', ', ' and ') }}</dd></div>@endif
            </dl>

            <table class="bill">
                <thead><tr><th class="no">No.</th><th>Particulars</th><th class="amount">Amount</th></tr></thead>
                <tbody>
                    @forelse ($sections as $label => $amount)
                        <tr><td class="no">{{ $loop->iteration }}</td><td>{{ $label }}</td><td class="amount pen">{{ $money($amount) }}</td></tr>
                    @empty
                        <tr><td class="no">1</td><td>Complete package, as written in these pages</td><td class="amount pen">{{ $money($price['total']) }}</td></tr>
                    @endforelse
                </tbody>
                <tfoot><tr><td class="no"></td><th>Total</th><td class="amount pen">{{ $money($price['total']) }}</td></tr></tfoot>
            </table>
            <div class="after">
                <p>Rupees <span class="pen">{{ $words }} only</span></p>
                @if ($price['payingPersons'] > 1)
                    <p>That is <strong>{{ $money($price['perPerson']) }} per person</strong> for {{ $price['payingPersons'] }} travellers{{ (int) $record->childlessthan5 ? ' aged 5 and over' : '' }}.</p>
                @endif
            </div>
            <div class="sign">
                <p>We look forward to welcoming you to the Andamans.</p>
                <p>With warm regards,</p>
                <p class="pen">{{ $agency?->name }}</p>
            </div>

            @if ($accepted || $record->voucher)
                <div class="confirm" id="confirm">
                    <h2>{{ $record->voucher ? 'Booking confirmed' : 'You accepted this quotation' }}</h2>
                    @if ($accepted)<p>Accepted by <span class="pen">{{ $record->accepted_by }}</span> on <span class="pen">{{ $record->accepted_at->format('d M Y') }}</span></p>@endif
                    @unless ($record->voucher)<p>Thank you. {{ $agency?->name }} will contact you about the payment and the next steps.</p>@endunless
                </div>
            @elseif ($canAccept)
                <div class="confirm" id="confirm">
                    <h2>Your confirmation</h2>
                    @if (session('notice'))<p role="alert"><strong>{{ session('notice') }}</strong></p>@endif
                    @if (! $customer?->numbers())
                        <p>To go ahead with this package, please contact {{ $agency?->name }}{{ $phone !== '' ? " on {$phone}" : '' }}.</p>
                        @auth<p role="alert"><strong>The customer's saved mobile number is incomplete. Correct it under Customers, and they can accept here.</strong></p>@endauth
                    @else
                        <p>Yes, I would like to go ahead with this package for <span class="pen">{{ $money($total) }}</span>.</p>
                        @auth
                            <p class="soft">Your customer accepts here with the mobile number you saved for them.</p>
                        @else
                            <form method="post" action="{{ URL::signedRoute('CustomPackage.accept', $record, absolute: false) }}">
                                <input type="hidden" name="total" value="{{ $total }}">
                                <label for="number">Your mobile number</label>
                                <input class="pen" id="number" name="number" type="tel" value="{{ old('number') }}" maxlength="30" autocomplete="tel" aria-describedby="number-help" required>
                                @error('number')<p role="alert"><strong>{{ $message }}</strong></p>@enderror
                                <p class="soft" id="number-help">The number you gave to {{ $agency?->name }}, so we know it is you.</p>
                                <label for="name">Your name (optional)</label>
                                <input class="pen" id="name" name="name" value="{{ old('name') }}" maxlength="100" autocomplete="name">
                                @error('name')<p role="alert"><strong>{{ $message }}</strong></p>@enderror
                                <button type="submit">Accept quotation</button>
                                <p class="soft">You do not pay anything now. {{ $agency?->name }} will contact you.</p>
                            </form>
                        @endauth
                    @endif
                </div>
            @else
                <div class="confirm" id="confirm">
                    <h2>{{ $record->lost_at ? 'This quotation is closed' : 'The travel dates have passed' }}</h2>
                    <p>To plan this trip again, please contact {{ $agency?->name }}{{ $phone !== '' ? " on {$phone}" : '' }}.</p>
                    @auth
                        <p role="alert"><strong>{{ $record->lost_at
                            ? 'You marked this quote as lost. Choose "Reopen quote" in the package list, and your customer can accept here.'
                            : 'The arrival date is over. Correct it in this custom package, and your customer can accept here.' }}</strong></p>
                    @endauth
                </div>
            @endif
        </div>

        @if ($days->isNotEmpty())
            <div class="sheet">
                <section>
                    <h2>Your plan, day by day</h2>
                    @foreach ($days as $day)
                        <article class="row">
                            <div class="when pen"><b>Day {{ $day['number'] }}</b>{{ $day['date']?->format('D, d M') }}</div>
                            <div>
                                <h3>{{ $day['title'] }}</h3>
                                @if ($day['summary'])<p class="soft">{{ $day['summary'] }}</p>@endif
                                @if ($day['places'])<p>You visit: {{ implode(', ', $day['places']) }}</p>@endif
                                @if ($day['stay'])<p>Night at: {{ $day['stay']['hotel'] }}</p>@endif
                                @if (filled(strip_tags($day['text'])))<div class="prose">{!! $day['text'] !!}</div>@endif
                            </div>
                        </article>
                    @endforeach
                </section>
            </div>
        @endif

        @if ($stays->isNotEmpty() || $ferries->isNotEmpty() || $cabs->isNotEmpty() || $entries->isNotEmpty() || $extras->isNotEmpty())
            <div class="sheet">
                @if ($stays->isNotEmpty())
                    <section>
                        <h2>Where you will stay</h2>
                        @foreach ($stays as $stay)
                            <article class="row stay">
                                <div class="when pen">{{ $nights($stay) }}<br>@if ($arrival){{ \App\Support\CustomerPage::date($record, $stay['from'])->format('d M') }}@endif</div>
                                <div>
                                    <h3>{{ $stay['hotel'] }}</h3>
                                    <p class="soft">{{ collect([$stay['place'], $stay['type']])->filter()->join(', ') }}</p>
                                    <p>{{ collect([$stay['rooms'] ? $stay['rooms'] . ' × ' . ($stay['room'] ?? 'room') : $stay['room'], $stay['meals']])->filter()->join(', ') }}</p>
                                    @if ($stay['photos'])
                                        <div class="prints">@foreach ($stay['photos'] as $photo)<img src="{{ asset('storage/' . $photo) }}" alt="{{ $stay['hotel'] }}" loading="lazy">@endforeach</div>
                                    @endif
                                </div>
                            </article>
                        @endforeach
                    </section>
                @endif

                @if ($ferries->isNotEmpty() || $cabs->isNotEmpty() || $entries->isNotEmpty() || $extras->isNotEmpty())
                    <section>
                        <h2>Travel and activities</h2>
                        <div class="list">
                            @if ($ferries->isNotEmpty())
                                <div><h3>Ferries</h3><ul>@foreach ($ferries as $ferry)<li>{{ $ferry['route'] ?: $ferry['name'] }} <span class="soft">{{ collect([$ferry['route'] ? $ferry['name'] : null, $ferry['class'] ? $ferry['class'] . ' class' : null])->filter()->join(', ') }}</span></li>@endforeach</ul></div>
                            @endif
                            @if ($cabs->isNotEmpty())<div><h3>Cabs</h3><ul>@foreach ($cabs as $cab)<li>{{ $cab }}</li>@endforeach</ul></div>@endif
                            @if ($entries->isNotEmpty())<div><h3>Tickets</h3><ul>@foreach ($entries as $entry)<li>{{ $entry }}</li>@endforeach</ul></div>@endif
                            @if ($extras->isNotEmpty())
                                <div><h3>Extras</h3><ul>@foreach ($extras as $extra)<li>{{ $extra['name'] }} @if ($extra['detail'])<span class="soft">{{ $extra['detail'] }}</span>@endif</li>@endforeach</ul></div>
                            @endif
                        </div>
                    </section>
                @endif
            </div>
        @endif

        @if ($record->inclusions || $record->exclusions || $notes->isNotEmpty() || $refunds->isNotEmpty() || $terms->isNotEmpty() || $agency?->highlights)
        <div class="sheet">
            @if ($record->inclusions || $record->exclusions)
                <section>
                    <h2>What the price covers</h2>
                    <div class="two">
                        @if ($record->inclusions)<div><h3>Included</h3><ul class="marks yes">@foreach ($record->inclusions as $item)<li>{{ Str::ucfirst($item) }}</li>@endforeach</ul></div>@endif
                        @if ($record->exclusions)<div><h3>Not included</h3><ul class="marks not">@foreach ($record->exclusions as $item)<li>{{ Str::ucfirst($item) }}</li>@endforeach</ul></div>@endif
                    </div>
                </section>
            @endif

            @if ($notes->isNotEmpty() || $refunds->isNotEmpty() || $terms->isNotEmpty())
                <section class="small">
                    <h2>Before you book</h2>
                    @foreach (['Please note' => $notes, 'Refunds and cancellation' => $refunds, 'Terms and conditions' => $terms] as $heading => $points)
                        @if ($points->isNotEmpty())<h3>{{ $heading }}</h3><ol>@foreach ($points as $point)<li>{{ $point }}</li>@endforeach</ol>@endif
                    @endforeach
                </section>
            @endif

            @if ($agency?->highlights)
                <section>
                    <h2>Why travel with us</h2>
                    <ul class="marks yes">@foreach ($agency->highlights as $highlight)<li>{{ $highlight }}</li>@endforeach</ul>
                </section>
            @endif
        </div>
        @endif
    </main>

    <div class="tray">
        @if ($canAccept && $customer?->numbers())<a href="#confirm">Accept quotation</a>@endif
        <button type="button" onclick="window.print()">Print or save PDF</button>
    </div>
</body>
</html>
