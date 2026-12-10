<?php

use App\Enums\ActivityAction;
use App\Enums\CategoryType;
use App\Enums\Priority;
use App\Enums\RequestStatus;
use App\Models\Category;
use App\Models\Department;
use App\Models\RequestAttachment;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

it('submits a routed request with a unique ticket, calculated SLA, activity, and private attachment', function () {
    Storage::fake('local');
    $this->travelTo(now()->setDate(2026, 12, 10)->setTime(10, 0));

    $requester = User::factory()->create();
    $department = Department::factory()->create();
    $category = Category::factory()->create([
        'department_id' => $department->id,
        'type' => CategoryType::Both,
        'default_priority' => Priority::Urgent,
        'sla_hours' => 5,
    ]);

    $response = $this->actingAs($requester)->post(route('requests.store'), [
        'type' => 'issue',
        'category_id' => $category->id,
        'title' => 'Ceiling fan stopped',
        'description' => 'The fan in the classroom stopped working this morning.',
        'attachments' => [UploadedFile::fake()->create('fan.pdf', 16, 'application/pdf')],
    ]);
    $response->assertSessionHasNoErrors()->assertRedirect();

    $serviceRequest = ServiceRequest::query()->firstOrFail();

    $response->assertRedirect(route('requests.show', $serviceRequest));
    expect($serviceRequest->ticket_no)->toBe('CIS-2026-000001')
        ->and($serviceRequest->department_id)->toBe($department->id)
        ->and($serviceRequest->priority)->toBe(Priority::Urgent)
        ->and($serviceRequest->status)->toBe(RequestStatus::Pending)
        ->and($serviceRequest->due_at->toDateTimeString())->toBe(now()->addHours(3)->toDateTimeString())
        ->and($serviceRequest->activities()->firstOrFail()->action)->toBe(ActivityAction::Created);

    $attachment = RequestAttachment::query()->firstOrFail();
    Storage::disk('local')->assertExists($attachment->path);

    $this->actingAs($requester)->post(route('requests.store'), [
        'type' => 'issue',
        'category_id' => $category->id,
        'title' => 'Second campus issue',
        'description' => 'Another report for the same campus department.',
    ])->assertRedirect();

    expect(ServiceRequest::query()->latest('id')->firstOrFail()->ticket_no)->toBe('CIS-2026-000002');
});

it('rejects categories that do not support the selected request type', function () {
    $requester = User::factory()->create();
    $category = Category::factory()->create(['type' => CategoryType::Service]);

    $this->actingAs($requester)
        ->from(route('requests.create'))
        ->post(route('requests.store'), [
            'type' => 'issue',
            'category_id' => $category->id,
            'title' => 'Broken fan',
            'description' => 'The ceiling fan has stopped working.',
        ])
        ->assertSessionHasErrors('category_id');

    expect(ServiceRequest::count())->toBe(0);
});

it('enforces attachment count and allowed file types', function () {
    $requester = User::factory()->create();
    $category = Category::factory()->create(['type' => CategoryType::Both]);
    $payload = [
        'type' => 'issue',
        'category_id' => $category->id,
        'title' => 'Broken classroom fan',
        'description' => 'The fan has stopped working in this classroom.',
    ];

    $this->actingAs($requester)
        ->from(route('requests.create'))
        ->post(route('requests.store'), [
            ...$payload,
            'attachments' => array_fill(0, 6, UploadedFile::fake()->create('photo.pdf', 8, 'application/pdf')),
        ])
        ->assertSessionHasErrors('attachments');

    $this->from(route('requests.create'))
        ->post(route('requests.store'), [
            ...$payload,
            'attachments' => [UploadedFile::fake()->create('program.exe', 8, 'application/octet-stream')],
        ])
        ->assertSessionHasErrors('attachments.0');

    expect(ServiceRequest::count())->toBe(0);
});

it('limits request listing and detail access to the current user scope', function () {
    $owner = User::factory()->create();
    $otherRequester = User::factory()->create();
    $ownedRequest = ServiceRequest::factory()->create(['requester_id' => $owner->id]);
    $otherRequest = ServiceRequest::factory()->create(['requester_id' => $otherRequester->id]);

    $response = $this->actingAs($owner)->get(route('requests.index'));
    $response->assertOk()->assertInertia(fn ($page) => $page
        ->component('requests/Index')
        ->has('requests.data', 1)
        ->where('requests.data.0.id', $ownedRequest->id));

    $this->get(route('requests.show', $otherRequest))->assertForbidden();
});

it('allows only the requester to edit a pending request', function () {
    $owner = User::factory()->create();
    $otherRequester = User::factory()->create();
    $serviceRequest = ServiceRequest::factory()->create([
        'requester_id' => $owner->id,
        'status' => RequestStatus::Pending,
    ]);

    $this->actingAs($otherRequester)
        ->put(route('requests.update', $serviceRequest), [
            'title' => 'Changed title',
            'description' => 'Changed request details are sufficiently long.',
            'status' => 'closed',
            'department_id' => 999,
        ])
        ->assertForbidden();

    $this->actingAs($owner)
        ->put(route('requests.update', $serviceRequest), [
            'title' => 'Changed title',
            'description' => 'Changed request details are sufficiently long.',
        ])
        ->assertRedirect(route('requests.show', $serviceRequest));

    expect($serviceRequest->refresh()->title)->toBe('Changed title')
        ->and($serviceRequest->status)->toBe(RequestStatus::Pending);
});

it('serves private attachments only to users allowed to view the request', function () {
    Storage::fake('local');
    $owner = User::factory()->create();
    $otherRequester = User::factory()->create();
    $serviceRequest = ServiceRequest::factory()->create(['requester_id' => $owner->id]);
    $path = "requests/{$serviceRequest->id}/report.pdf";
    Storage::disk('local')->put($path, 'private file');
    $attachment = RequestAttachment::factory()->create([
        'request_id' => $serviceRequest->id,
        'uploaded_by' => $owner->id,
        'path' => $path,
        'original_name' => 'report.pdf',
    ]);

    $this->actingAs($owner)
        ->get(route('attachments.download', $attachment))
        ->assertDownload('report.pdf');

    $this->actingAs($otherRequester)
        ->get(route('attachments.download', $attachment))
        ->assertForbidden();
});
