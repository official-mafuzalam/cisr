<?php

use App\Enums\ItemReportStatus;
use App\Enums\ItemReportType;
use App\Models\ItemReport;
use App\Models\ItemReportActivity;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('publishes a lost or found report with public reporter contact and a private photo', function () {
    Storage::fake('local');
    $reporter = User::factory()->create(['phone' => '555-0101']);

    $this->actingAs($reporter)->post(route('lost-found.store'), [
        'type' => 'found',
        'title' => 'Black water bottle',
        'description' => 'Found near the library entrance after the afternoon lecture.',
        'category' => 'accessories',
        'occurred_on' => now()->toDateString(),
        'location' => 'Library entrance',
        'photo' => UploadedFile::fake()->image('bottle.png'),
    ])->assertRedirect();

    $report = ItemReport::query()->firstOrFail();
    expect($report->type)->toBe(ItemReportType::Found)
        ->and($report->status)->toBe(ItemReportStatus::Open)
        ->and($report->reporter_id)->toBe($reporter->id)
        ->and($report->photo_path)->not->toBeNull();

    Storage::disk('local')->assertExists($report->photo_path);
    expect(ItemReportActivity::query()->where('item_report_id', $report->id)->value('action'))->toBe('created');

    $this->actingAs(User::factory()->create())
        ->get(route('lost-found.show', $report))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('lost-found/Show')
            ->where('report.reporter.email', $reporter->email)
            ->where('report.reporter.phone', '555-0101')
        );
});

it('allows signed-in users to browse and filter open reports', function () {
    $user = User::factory()->create();
    $open = ItemReport::query()->create([
        'type' => ItemReportType::Lost,
        'title' => 'Silver keychain',
        'description' => 'A silver keychain with two keys attached.',
        'category' => 'keys',
        'occurred_on' => now()->toDateString(),
        'location' => 'Science building',
        'reporter_id' => $user->id,
        'status' => ItemReportStatus::Open,
    ]);
    ItemReport::query()->create([
        'type' => ItemReportType::Found,
        'title' => 'Blue umbrella',
        'description' => 'A blue umbrella left in a lecture room.',
        'category' => 'accessories',
        'occurred_on' => now()->toDateString(),
        'location' => 'Lecture hall',
        'reporter_id' => $user->id,
        'status' => ItemReportStatus::Returned,
    ]);

    $this->actingAs(User::factory()->create())
        ->get(route('lost-found.index', ['type' => 'lost', 'q' => 'keychain']))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('lost-found/Index')
            ->has('reports.data', 1)
            ->where('reports.data.0.id', $open->id)
        );
});

it('lets owners edit open reports and close only their lost reports', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $lost = ItemReport::query()->create([
        'type' => ItemReportType::Lost,
        'title' => 'Lost notebook',
        'description' => 'A green notebook with lecture notes inside.',
        'category' => 'books',
        'occurred_on' => now()->toDateString(),
        'location' => 'Main hall',
        'reporter_id' => $owner->id,
        'status' => ItemReportStatus::Open,
    ]);
    $found = ItemReport::query()->create([
        'type' => ItemReportType::Found,
        'title' => 'Found notebook',
        'description' => 'A green notebook found in the cafeteria.',
        'category' => 'books',
        'occurred_on' => now()->toDateString(),
        'location' => 'Cafeteria',
        'reporter_id' => $owner->id,
        'status' => ItemReportStatus::Open,
    ]);

    $this->actingAs($other)->put(route('lost-found.update', $lost), [
        'type' => 'lost',
        'title' => 'Changed by another user',
        'description' => 'This change must be rejected because the reporter is different.',
        'category' => 'books',
        'occurred_on' => now()->toDateString(),
        'location' => 'Main hall',
    ])->assertForbidden();

    $this->actingAs($owner)->put(route('lost-found.update', $lost), [
        'type' => 'lost',
        'title' => 'Updated notebook',
        'description' => 'A green notebook with lecture notes from class.',
        'category' => 'books',
        'occurred_on' => now()->toDateString(),
        'location' => 'Main hall, second floor',
    ])->assertRedirect(route('lost-found.show', $lost));

    $this->post(route('lost-found.close', $lost))->assertRedirect(route('lost-found.show', $lost));
    $this->post(route('lost-found.close', $found))->assertForbidden();

    expect($lost->refresh()->status)->toBe(ItemReportStatus::Closed)
        ->and($lost->title)->toBe('Updated notebook')
        ->and($found->refresh()->status)->toBe(ItemReportStatus::Open)
        ->and(ItemReportActivity::query()->where('item_report_id', $lost->id)->count())->toBe(2);
});

it('requires valid report fields and rejects future item dates', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->post(route('lost-found.store'), [
        'type' => 'missing',
        'title' => 'x',
        'description' => 'short',
        'category' => 'invalid',
        'occurred_on' => now()->addDay()->toDateString(),
        'location' => '',
    ])->assertSessionHasErrors(['type', 'title', 'description', 'category', 'occurred_on', 'location']);

    expect(ItemReport::query()->count())->toBe(0);
});
