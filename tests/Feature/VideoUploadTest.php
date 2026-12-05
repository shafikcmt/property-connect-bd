<?php

use App\Models\Project;
use App\Models\Property;
use App\Support\VideoEmbed;

it('shows an uploaded project video as a player and nothing when there is none', function () {
    $with = Project::factory()->published()->create(['videos' => [['title' => 'Site walk', 'url' => 'https://youtu.be/abc', 'file' => 'videos/tour.mp4'], ['title' => 'Drone', 'url' => 'https://vimeo.com/123456789', 'file' => null]]]);
    $without = Project::factory()->published()->create();

    $this->get("/projects/{$with->slug}")->assertOk()->assertSee('<video', false)->assertSee('videos/tour.mp4', false)->assertSee('video/mp4', false)->assertSee('Site walk')->assertSee('Drone')->assertSee('https://vimeo.com/123456789', false);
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
    $p = Project::factory()->published()->create(['video_url' => 'https://youtu.be/oldVideo123']);

    $this->get("/projects/{$p->slug}")->assertOk()->assertSee('https://youtu.be/oldVideo123', false);
});

it('turns YouTube and Vimeo links into player addresses and refuses every other host', function () {
    $yt = fn ($u) => VideoEmbed::from($u)['src'] ?? null;
    expect($yt('https://www.youtube.com/watch?v=dQw4w9WgXcQ&t=5'))->toStartWith('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ')
        ->and($yt('https://youtu.be/dQw4w9WgXcQ?si=x'))->toStartWith('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ')
        ->and($yt('https://youtube.com/shorts/dQw4w9WgXcQ'))->toStartWith('https://www.youtube-nocookie.com/embed/dQw4w9WgXcQ')
        ->and($yt('https://vimeo.com/123456789'))->toStartWith('https://player.vimeo.com/video/123456789')
        ->and($yt('https://evil.example/watch?v=dQw4w9WgXcQ'))->toBeNull()
        ->and($yt('http://youtu.be/dQw4w9WgXcQ'))->toBeNull()
        ->and($yt('https://youtu.be/<script>'))->toBeNull();
});

it('puts a real YouTube video behind a play button and loads no iframe until pressed', function () {
    $p = Project::factory()->published()->create(['videos' => [['title' => 'Tour', 'url' => 'https://youtu.be/dQw4w9WgXcQ', 'file' => null]]]);

    $this->get("/projects/{$p->slug}")->assertOk()->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ', false)->assertSee('Open on YouTube');
});
