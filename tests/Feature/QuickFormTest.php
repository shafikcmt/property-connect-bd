<?php

use App\Enums\RequestType;
use App\Enums\SiteVisitStatus;
use App\Models\Lead;
use App\Models\Project;
use App\Models\SiteVisit;
use App\Support\VisitSchedule;
use Carbon\Carbon;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\ThrottleRequests;

beforeEach(function () {
    $this->withoutMiddleware(PreventRequestForgery::class);
    $this->project = Project::factory()->published()->create();
    $this->base = ['project_id' => $this->project->id, 'name' => 'Rafiq Hasan', 'phone' => '01712345678', 'consent' => '1', '_t' => now()->subMinutes(1)->timestamp];
});

it('shows one short form on a project page instead of two long ones', function () {
    $this->get("/projects/{$this->project->slug}")->assertOk()
        ->assertSee('Interested in this project?')->assertSee('I want to visit the site')->assertSee('I want to know more')->assertSee('Send request')
        ->assertDontSee('Preferred date')->assertDontSee('Request project details')->assertDontSee('Email (optional)');
});

it('turns "I want to know more" into a project inquiry lead with consent recorded', function () {
    $this->post(route('quick.store'), $this->base + ['intent' => 'info'])->assertRedirect()->assertSessionHas('form', 'quick');

    $lead = Lead::firstOrFail();
    expect($lead->request_type)->toBe(RequestType::ProjectInquiry)->and($lead->project_id)->toBe($this->project->id)
        ->and($lead->phone)->toBe('+8801712345678')->and($lead->consent_given_at)->not->toBeNull();
});

it('turns "I want to visit the site" into a site-visit lead and a pending visit for the chosen Friday, slot and party size', function () {
    $friday = VisitSchedule::fridays()[0];
    $this->post(route('quick.store'), $this->base + ['intent' => 'visit', 'preferred_date' => $friday, 'preferred_window' => 'afternoon', 'visitor_count' => '4', 'message' => 'Bringing my father'])
        ->assertRedirect()->assertSessionHas('form', 'quick')->assertSessionHas('intent', 'site_visit');

    $lead = Lead::firstOrFail();
    $visit = SiteVisit::firstOrFail();
    expect($lead->request_type)->toBe(RequestType::SiteVisit)->and($lead->message)->toContain('Bringing my father')->and($lead->consent_given_at)->not->toBeNull()
        ->and($visit->project_id)->toBe($this->project->id)->and($visit->lead_id)->toBe($lead->id)->and($visit->preferred_date->toDateString())->toBe($friday)
        ->and($visit->preferred_window)->toBe('afternoon')->and($visit->visitor_count)->toBe(4)->and($visit->status)->toBe(SiteVisitStatus::Requested);
});

it('rejects visits on other days, past Fridays, the lunch break and bad visitor counts', function () {
    $this->withoutMiddleware(ThrottleRequests::class);
    $ok = ['intent' => 'visit', 'preferred_date' => VisitSchedule::fridays()[0], 'preferred_window' => 'morning', 'visitor_count' => '2'];
    $monday = now('Asia/Dhaka')->next(Carbon::MONDAY)->toDateString();
    $pastFriday = now('Asia/Dhaka')->previous(Carbon::FRIDAY)->toDateString();
    $this->post(route('quick.store'), $this->base + ['preferred_date' => $monday] + $ok)->assertSessionHasErrors('preferred_date');
    $this->post(route('quick.store'), $this->base + ['preferred_date' => $pastFriday] + $ok)->assertSessionHasErrors('preferred_date');
    $this->post(route('quick.store'), $this->base + ['preferred_window' => 'lunch'] + $ok)->assertSessionHasErrors('preferred_window');
    $this->post(route('quick.store'), $this->base + ['visitor_count' => '9'] + $ok)->assertSessionHasErrors('visitor_count');
    $this->post(route('quick.store'), $this->base + ['intent' => 'visit'])->assertSessionHasErrors(['preferred_date', 'preferred_window', 'visitor_count']);
    expect(Lead::count())->toBe(0)->and(SiteVisit::count())->toBe(0);
});

it('does not create a second visit for the same phone, project and Friday', function () {
    $post = ['intent' => 'visit', 'preferred_date' => VisitSchedule::fridays()[1], 'preferred_window' => 'morning', 'visitor_count' => '1'];
    $this->post(route('quick.store'), $this->base + $post)->assertSessionHasNoErrors();
    $this->post(route('quick.store'), ['phone' => '+8801712345678'] + $this->base + $post)->assertSessionHas('intent', 'site_visit');
    expect(SiteVisit::count())->toBe(1);
});

it('offers only upcoming Fridays and the two time slots on the project page', function () {
    $html = $this->get("/projects/{$this->project->slug}")->assertOk()->assertSee('Preferred site visit date')->assertSee('Morning: 10:00 AM – 12:40 PM', false)->assertSee('Jummah Prayer Break')->assertSee('Booking resumes from 2:00 PM')->assertSee('4+ Persons')->assertSee('Additional message')->getContent();
    expect(substr_count($html, 'name="preferred_date"'))->toBe(1)->and($html)->not->toContain('2:00 PM – 12');
    foreach (VisitSchedule::fridays() as $d) {
        expect(Carbon::parse($d)->isFriday())->toBeTrue()->and($d > now('Asia/Dhaka')->toDateString())->toBeTrue();
    }
});

it('shows staff Pending and Visited as the names of requested and completed visits', function () {
    expect(SiteVisitStatus::Requested->label())->toBe('Pending')->and(SiteVisitStatus::Completed->label())->toBe('Visited');
});

it('needs consent, a valid phone, a real project and a known choice', function () {
    $this->post(route('quick.store'), array_diff_key($this->base, ['consent' => 1]) + ['intent' => 'info'])->assertSessionHasErrors('consent');
    $this->post(route('quick.store'), ['phone' => '123'] + $this->base + ['intent' => 'info'])->assertSessionHasErrors('phone');
    $this->post(route('quick.store'), ['project_id' => 999999] + $this->base + ['intent' => 'info'])->assertSessionHasErrors('project_id');
    $this->post(route('quick.store'), $this->base + ['intent' => 'buy'])->assertSessionHasErrors('intent');
    expect(Lead::count())->toBe(0);
});

it('ignores bots that fill the hidden field', function () {
    $this->post(route('quick.store'), $this->base + ['intent' => 'info', 'website' => 'spam.example'])->assertRedirect();
    expect(Lead::count())->toBe(0);
});

it('opens the project form on "I want to visit the site" by default', function () {
    $this->get("/projects/{$this->project->slug}")->assertOk()->assertSee("intent: 'visit'", false);
});
