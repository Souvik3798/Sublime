<?php

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Pages\Auth\PasswordReset\RequestPasswordReset;
use Filament\Pages\Auth\PasswordReset\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['queue.default' => 'database', 'mail.default' => 'array']);
    $this->sent = fn () => app('mailer')->getSymfonyTransport()->messages();
    $this->cron = fn () => $this->artisan('schedule:run')->assertSuccessful();
    // 08:30 in India, before the daily reminders.
    $this->travelTo('2027-03-10 03:00:00');
});

it('sends the forgot password email as a job, and its link works', function () {
    $agency = User::factory()->create(['is_admin' => false]);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->get('/admin/login')->assertSee('/admin/password-reset/request');

    Livewire::test(RequestPasswordReset::class)->fillForm(['email' => $agency->email])->call('request')->assertHasNoFormErrors();
    expect(DB::table('jobs')->count())->toBe(1)->and(($this->sent)())->toHaveCount(0);

    ($this->cron)();
    expect(DB::table('jobs')->count())->toBe(0)->and(DB::table('failed_jobs')->count())->toBe(0)->and(($this->sent)())->toHaveCount(1);

    preg_match('~https?://\S+/admin/password-reset/reset\S+~', ($this->sent)()[0]->getOriginalMessage()->getTextBody(), $link);
    $this->get(html_entity_decode($link[0]))->assertOk();
    parse_str(parse_url(html_entity_decode($link[0]), PHP_URL_QUERY), $query);
    Livewire::test(ResetPassword::class, ['email' => $query['email'], 'token' => $query['token']])
        ->fillForm(['password' => 'New-secret-123', 'passwordConfirmation' => 'New-secret-123'])->call('resetPassword')->assertHasNoFormErrors();
    expect(Hash::check('New-secret-123', $agency->fresh()->password))->toBeTrue();
});

it('reminds agencies once at 9 in the morning, 7 days and 1 day before and after the plan ends', function () {
    foreach (['2027-03-17' => 'week', '2027-03-11' => 'tomorrow', '2027-03-09' => 'ended', '2027-03-10' => 'today', '2027-03-14' => 'later'] as $end => $name) {
        User::factory()->create(['email' => "{$name}@example.com", 'plan_ends_on' => $end, 'is_admin' => false]);
    }
    User::factory()->create(['is_admin' => false]);
    User::factory()->create(['plan_ends_on' => '2027-03-11', 'is_admin' => true]);

    ($this->cron)();
    expect(($this->sent)())->toHaveCount(0);
    foreach (['03:30', '03:31', '03:32'] as $time) {
        $this->travelTo("2027-03-10 {$time}:00");
        ($this->cron)();
    }

    $subjects = ($this->sent)()->mapWithKeys(fn ($sent) => [$sent->getOriginalMessage()->getTo()[0]->getAddress() => $sent->getOriginalMessage()->getSubject()]);
    expect($subjects->all())->toEqual([
        'week@example.com' => 'Your Tour Craft plan ends on 17 Mar 2027',
        'tomorrow@example.com' => 'Your Tour Craft plan ends on 11 Mar 2027',
        'ended@example.com' => 'Your Tour Craft plan has ended',
    ])->and(($this->sent)())->toHaveCount(3);
});
