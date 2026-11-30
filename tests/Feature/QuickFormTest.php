<?php

use App\Enums\RequestType;
use App\Models\Lead;
use App\Models\Project;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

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

it('turns "I want to visit the site" into a site-visit lead that says the day is agreed by phone', function () {
    $this->post(route('quick.store'), $this->base + ['intent' => 'visit'])->assertRedirect();

    $lead = Lead::firstOrFail();
    expect($lead->request_type)->toBe(RequestType::SiteVisit)->and($lead->message)->toContain('by phone')->and($lead->meta['intent'] ?? null)->toBe('visit');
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
