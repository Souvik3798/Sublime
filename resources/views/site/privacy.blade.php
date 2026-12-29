@extends('site.text')
@section('title', 'Privacy policy | Tour Craft')
@section('description', 'What information Tour Craft keeps, why, and who can see it.')
@section('text')
    <h1>Privacy policy</h1>
    <p class="date">Last updated 29 December 2026</p>
    <p>Tour Craft is software that travel agencies use to make tour packages for their customers. This page explains what information we keep and why.</p>

    <h2>What we keep</h2>
    <ul>
        <li><strong>About agencies and their staff:</strong> name, email address, encrypted password, phone number, address, website and logo.</li>
        <li><strong>About travellers, entered by their agency:</strong> name, phone number, travel dates, number of adults and children, the package made for them, and payments the agency records.</li>
        <li><strong>When a traveller opens their package link:</strong> the time it was last opened, so the agency can follow up.</li>
        <li><strong>Technical records:</strong> the server keeps basic logs, such as IP addresses, to keep the service running and secure.</li>
    </ul>
    <p>We do not take card or bank details. Payments in Tour Craft are notes made by the agency.</p>

    <h2>How we use it</h2>
    <p>We use this information only to run Tour Craft: to show agencies their own records, show travellers their package, send account emails and fix problems. We do not sell it or use it for advertising.</p>

    <h2>Who can see it</h2>
    <ul>
        <li>An agency and its staff see that agency's customers, packages, prices and payments. Other agencies do not.</li>
        <li>Anyone who has a traveller's private package link can open that package, so please share it only with people who should see it.</li>
        <li>Tour Craft administrators can see agency records to give support and run the service.</li>
        <li>Our hosting and email providers store or carry the information for us.</li>
    </ul>
    <p>Hotel and destination names that an agency adds may be shared with all agencies.</p>

    <h2>Cookies and other services</h2>
    <p>We use cookies only to keep people logged in and to protect forms. Our pages load fonts, icons and styles from other providers, who receive your IP address when they do. The WhatsApp button opens WhatsApp, which has its own privacy policy.</p>

    <h2>How long we keep it</h2>
    <p>We keep an agency's records while it has an account. When we delete an account, its customers, packages, prices and payments are deleted with it. Copies can remain in backups for a limited time.</p>

    <h2>Your choices</h2>
    <p>Travellers can ask their travel agency to show, correct or delete their information, and can also contact us. Agencies can change most of their information themselves, or ask us to correct or delete it.</p>

    <h2>Contact</h2>
    @include('site.contact')
@endsection
