@extends('site.layout')
@section('title', 'Tour Craft: package quotes for Andaman travel agencies')
@section('description', 'Build a priced Andaman tour package, send it to your customer on WhatsApp and see when they open it.')

@section('style')
    <style>
        .hero { background: linear-gradient(180deg, #fff 0, var(--shallow) 70%); padding-block: clamp(2rem, 5vw, 4.5rem) 0; overflow: hidden; }
        .hero p { font-size: 1.2rem; color: var(--muted); max-width: 36rem; margin-block: 1.25rem 1.75rem; }
        .stage { position: relative; margin-top: clamp(2.5rem, 5vw, 4rem); padding-right: clamp(0rem, 9vw, 7rem); }
        .stage img { box-shadow: 0 24px 60px -24px rgba(10, 47, 66, .45); border: 1px solid var(--line); }
        .desk { border-radius: .9rem .9rem 0 0; border-bottom: 0 !important; width: 100%; }
        .phone { position: absolute; right: 0; bottom: 0; width: clamp(7.5rem, 24vw, 16rem); border-radius: 1.2rem 1.2rem 0 0; border: .4rem solid var(--deep) !important; border-bottom: 0 !important; }
        section { padding-block: clamp(3.5rem, 8vw, 6rem); }
        .steps { list-style: none; padding: 0; margin-top: 2.5rem; display: grid; grid-template-columns: repeat(auto-fit, minmax(16rem, 1fr)); gap: 2.5rem; counter-reset: s; }
        .steps li { counter-increment: s; border-top: 2px solid var(--sea); padding-top: 1.1rem; }
        .steps h3::before { content: counter(s) '. '; color: var(--sea); }
        .steps p, .list dd { color: var(--muted); margin-top: .5rem; }
        .deep { background: var(--deep); color: #fff; }
        .deep .wrap { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 22rem), 1fr)); gap: 2rem 4rem; align-items: center; }
        .deep p { color: #c4d8e1; margin-top: 1rem; }
        .list { margin-top: 2.5rem; border-top: 1px solid var(--line); }
        .list > div { display: grid; grid-template-columns: minmax(0, 17rem) 1fr; gap: .25rem 2rem; padding-block: 1.25rem; border-bottom: 1px solid var(--line); }
        .list dt { font-weight: 600; }
        .list dd { margin: 0; max-width: 42rem; }
        .end { background: var(--shallow); }
        .end p { color: var(--muted); max-width: 38rem; margin-block: 1rem 1.75rem; }
        @media (max-width: 40rem) { .list > div { grid-template-columns: 1fr; } .stage { padding-right: 0; } .hero .actions .button { flex: 1 1 100%; } }
    </style>
@endsection

@section('content')
    <div class="hero">
        <div class="wrap">
            <h1>Send a priced Andaman package while the customer is still asking</h1>
            <p>Pick the hotels, ferries and cabs. Tour Craft adds up the price as you go and gives you a page to send on WhatsApp.</p>
            <div class="actions">
                @include('site.demo')
                <a class="button plain" href="#how">See how it works</a>
            </div>
            <div class="stage">
                <img class="desk" src="{{ asset('Images/site/packages.webp') }}" width="1280" height="700" alt="The custom packages list, with a WhatsApp button beside each customer">
                <img class="phone" src="{{ asset('Images/site/customer.webp') }}" width="480" height="900" alt="The package page a customer opens on their phone">
            </div>
        </div>
    </div>

    <section id="how">
        <div class="wrap">
            <h2>From enquiry to booking</h2>
            <ol class="steps">
                <li><h3>Build the package</h3><p>Add the customer and their dates, then choose the itinerary, rooms, ferries and cabs step by step. The total updates with every choice.</p></li>
                <li><h3>Send it on WhatsApp</h3><p>One button opens WhatsApp with the message and the customer's private link ready. You press send from your own number.</p></li>
                <li><h3>Follow up and take payment</h3><p>See when the customer opened the page. Record part payments and give them a voucher that shows the balance.</p></li>
            </ol>
        </div>
    </section>

    <section class="deep">
        <div class="wrap">
            <h2>Start with the hotels already in place</h2>
            <div>
                <p>Andaman hotels and destinations are in one shared list, so you never type them from scratch. Missing one? Add it and use it straight away.</p>
                <p>With the starter set you also get hotel photos, room prices, transport and ready-made itineraries. Put in your own prices whenever you like, and yours are used first.</p>
            </div>
        </div>
    </section>

    <section>
        <div class="wrap">
            <h2>What your team gets</h2>
            <dl class="list">
                <div><dt>Your name on every quote</dt><dd>Customers see your agency's logo, phone number and address on their package.</dd></div>
                <div><dt>Prices that stay yours</dt><dd>Other agencies cannot see your room prices, customers or packages.</dd></div>
                <div><dt>Logins for your staff</dt><dd>Give each person their own login. Everyone works on the same customers and packages.</dd></div>
                <div><dt>A dashboard for the day</dt><dd>Who arrives this week, who is travelling now, and who still has a balance to pay.</dd></div>
                <div><dt>Templates for repeat trips</dt><dd>Save itineraries and inclusions once, then change them for each customer.</dd></div>
            </dl>
        </div>
    </section>

    <section class="end">
        <div class="wrap">
            <h2>See it with one of your own trips</h2>
            <p>Send us a recent enquiry and we will build the package with you in the demo. We will also go through the plans and what they cost.</p>
            <div class="actions">
                @include('site.demo')
                <a class="button plain" href="{{ url('/admin/login') }}">Log in</a>
            </div>
        </div>
    </section>
@endsection
