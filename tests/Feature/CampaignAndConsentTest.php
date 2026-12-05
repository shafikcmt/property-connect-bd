<?php

use App\Enums\RoleName;
use App\Filament\Resources\Projects\Pages\EditProject;
use App\Models\Project;
use App\Services\SettingsService;
use App\Support\VisitSchedule;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Livewire\Livewire;

beforeEach(function () {
    $this->project = Project::factory()->published()->create(['status' => 'upcoming', 'name' => 'Skyline Demo']);
    $this->settings = app(SettingsService::class);
});

it('serves a campaign page with one form, no site navigation, and keeps search engines on the main page', function () {
    app()->detectEnvironment(fn () => 'production'); // outside production the whole site is noindex anyway
    config(['pcbd.noindex' => false]);
    $res = $this->get(route('projects.campaign', $this->project->slug))->assertOk();

    $res->assertSee('Skyline Demo')->assertSee('Interested in this project?')->assertSee('I want to visit the site')
        ->assertSee('content="noindex,follow"', false)->assertSee('<link rel="canonical" href="'.route('projects.show', $this->project->slug).'">', false)
        ->assertSee('Marketed by')->assertSee('Full project page')
        ->assertDontSee('Submit Property')->assertDontSee('Why Ghorbari');
});

it('returns 404 for a draft project on the campaign route', function () {
    $draft = Project::factory()->create(['publish_status' => 'draft']);

    $this->get(route('projects.campaign', $draft->slug))->assertNotFound();
});

it('shows no cookie banner and loads nothing from third parties when no tracker is configured', function () {
    $html = $this->get(route('projects.show', $this->project->slug))->assertOk()->getContent();

    expect($html)->not->toContain('connect.facebook.net')->not->toContain('googletagmanager')->not->toContain('Cookie settings')
        ->and($html)->not->toContain('consent({');
});

it('adds the consent banner when a Pixel ID is set, but never puts the tracker script in the page itself', function () {
    $this->settings->set('analytics.meta_pixel_id', '1234567890');

    $res = $this->get(route('projects.campaign', $this->project->slug))->assertOk();
    $html = $res->getContent();

    $res->assertSee('We use cookies to see how the site is used')->assertSee('Cookie settings')->assertSee('1234567890')
        ->assertSee('data-track-event="ViewContent"', false);
    // the loader lives in the bundled JS and runs only after "Accept": the HTML must not reference the tracker host
    expect($html)->not->toContain('connect.facebook.net');
    expect($res->headers->get('Content-Security-Policy-Report-Only'))->toContain('https://connect.facebook.net');
});

it('keeps the tracker hosts out of the CSP while nothing is configured', function () {
    expect($this->get('/')->headers->get('Content-Security-Policy-Report-Only'))->not->toContain('facebook');
});

it('ignores malformed analytics IDs instead of printing them into the page', function () {
    $this->settings->set('analytics.meta_pixel_id', '12"><script>alert(1)</script>');
    $this->settings->set('analytics.meta_domain_verification', 'x"><b>');

    $html = $this->get('/')->getContent();

    expect($html)->not->toContain('<script>alert(1)')->not->toContain('facebook-domain-verification')->not->toContain('consent({');
});

it('prints the Meta domain verification tag when a valid code is saved', function () {
    $this->settings->set('analytics.meta_domain_verification', 'abcd1234efgh5678ijkl');

    $this->get('/')->assertSee('<meta name="facebook-domain-verification" content="abcd1234efgh5678ijkl">', false);
});

it('marks a successful enquiry as a Lead event without sending personal data', function () {
    $this->withoutMiddleware(PreventRequestForgery::class);

    $res = $this->from(route('projects.campaign', $this->project->slug))->followingRedirects()->post(route('quick.store'), [
        'project_id' => $this->project->id, 'name' => 'Rafiq Hasan', 'phone' => '01712345678', 'consent' => '1', 'intent' => 'visit', 'preferred_date' => VisitSchedule::fridays()[0], 'preferred_window' => 'morning', 'visitor_count' => '2', '_t' => now()->subMinute()->timestamp,
    ]);

    $html = $res->getContent();
    $res->assertOk()->assertSee('data-track-event="Lead"', false)->assertSee('site_visit');
    expect($html)->not->toContain('Rafiq Hasan,')->not->toContain('01712345678');
});

it('gives admins a copyable ad link only for published projects', function () {
    $this->actingAs(userWithRole(RoleName::SuperAdmin));
    $draft = Project::factory()->create(['publish_status' => 'draft']);

    Livewire::test(EditProject::class, ['record' => $this->project->getKey()])->assertActionVisible('adLink');
    Livewire::test(EditProject::class, ['record' => $draft->getKey()])->assertActionHidden('adLink');
});
