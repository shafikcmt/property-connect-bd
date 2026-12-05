<?php

use App\Models\Project;
use App\Models\Property;

it('shows an uploaded project video as a player and nothing when there is none', function () {
    $with = Project::factory()->published()->create(['videos' => [['title' => 'Site walk', 'url' => 'https://youtu.be/abc', 'file' => 'videos/tour.mp4'], ['title' => 'Drone', 'url' => 'https://vimeo.com/1', 'file' => null]]]);
    $without = Project::factory()->published()->create();

    $this->get("/projects/{$with->slug}")->assertOk()->assertSee('<video', false)->assertSee('videos/tour.mp4', false)->assertSee('video/mp4', false)->assertSee('Site walk')->assertSee('Drone')->assertSee('https://vimeo.com/1', false);
    expect(substr_count($this->get("/projects/{$with->slug}")->getContent(), '<video'))->toBe(1);
    $this->get("/projects/{$without->slug}")->assertOk()->assertDontSee('<video', false);
});

it('shows an uploaded property video as a player', function () {
    $p = Property::factory()->published()->create(['videos' => [['title' => null, 'url' => null, 'file' => 'videos/walk.webm']]]);

    $this->get("/properties/{$p->slug}")->assertOk()->assertSee('<video', false)->assertSee('video/webm', false);
});

it('lets admins upload video files up to 90 MB through the temporary-upload rule', function () {
    expect(config('livewire.temporary_file_upload.rules'))->toContain('max:92160');
});

it('still shows the old single video link when no list was saved', function () {
    $p = Project::factory()->published()->create(['video_url' => 'https://youtu.be/old']);

    $this->get("/projects/{$p->slug}")->assertOk()->assertSee('https://youtu.be/old', false);
});
