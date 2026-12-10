<?php

use App\Enums\ItemReportStatus;
use App\Enums\ItemReportType;
use App\Enums\Role;
use App\Models\ItemClaim;
use App\Models\ItemReport;
use App\Models\ItemReportActivity;
use App\Models\User;
use App\Notifications\ItemReportClosedNotification;
use Illuminate\Support\Facades\Notification;

function moderationAdminUser(): User
{
    return User::factory()->create([
        'role' => Role::Admin,
        'requester_type' => null,
        'university_id' => null,
        'department_id' => null,
    ]);
}

function moderationReport(User $reporter, ItemReportType $type = ItemReportType::Found): ItemReport
{
    return ItemReport::query()->create([
        'type' => $type,
        'title' => 'Found red laptop sleeve',
        'description' => 'A red laptop sleeve was found beside the lecture hall.',
        'category' => 'accessories',
        'occurred_on' => now()->toDateString(),
        'location' => 'Lecture hall',
        'reporter_id' => $reporter->getKey(),
        'status' => ItemReportStatus::Open,
    ]);
}

it('allows admins to hide and restore reports without exposing them to unrelated users', function () {
    Notification::fake();
    $admin = moderationAdminUser();
    $finder = User::factory()->create();
    $claimant = User::factory()->create();
    $outsider = User::factory()->create();
    $report = moderationReport($finder);

    $this->actingAs($claimant)->post(route('lost-found.claims.store', $report), [
        'message' => 'There is a stitched name tag inside the sleeve.',
    ])->assertRedirect();
    $claim = ItemClaim::query()->firstOrFail();

    $this->actingAs($admin)->get(route('admin.lost-found.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->component('admin/ItemReports')
            ->where('reports.data.0.id', $report->getKey())
        );

    $this->post(route('admin.lost-found.hide', $report), [
        'reason' => '   ',
    ])->assertSessionHasErrors(['reason']);

    $this->post(route('admin.lost-found.hide', $report), [
        'reason' => 'This listing includes identifying information.',
    ])->assertRedirect(route('admin.lost-found.index'));

    expect($report->refresh()->moderated_at)->not->toBeNull()
        ->and($report->moderated_by)->toBe($admin->getKey())
        ->and($report->moderation_reason)->toBe('This listing includes identifying information.')
        ->and(ItemReportActivity::query()->where('item_report_id', $report->getKey())->where('action', 'moderated_hidden')->count())->toBe(1);

    $this->actingAs($outsider)->get(route('lost-found.show', $report))->assertForbidden();
    $this->get(route('lost-found.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->has('reports.data', 0));

    $this->actingAs($finder)->get(route('lost-found.show', $report))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->where('report.is_moderated', true)->where('report.moderation_reason', 'This listing includes identifying information.'));
    $this->actingAs($claimant)->get(route('lost-found.show', $report))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('report.is_moderated', true)
            ->where('report.moderation_reason', null)
            ->where('report.my_claim.id', $claim->getKey())
        );

    $this->actingAs($finder)->post(route('lost-found.return', $report), [
        'claim_id' => $claim->getKey(),
    ])->assertForbidden();

    $this->actingAs($admin)->get(route('lost-found.show', $report))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('report.moderation_reason', 'This listing includes identifying information.')
            ->where('report.claims', [])
            ->where('report.can_manage_claims', false)
        );

    $this->actingAs($outsider)->get(route('admin.lost-found.index'))->assertForbidden();
    $this->post(route('admin.lost-found.hide', $report), ['reason' => 'This should be forbidden.'])->assertForbidden();

    $this->actingAs($admin)->post(route('admin.lost-found.restore', $report))
        ->assertRedirect(route('admin.lost-found.index'));
    expect($report->refresh()->moderated_at)->toBeNull()
        ->and($report->moderated_by)->toBeNull()
        ->and($report->moderation_reason)->toBeNull()
        ->and(ItemReportActivity::query()->where('item_report_id', $report->getKey())->where('action', 'moderated_restored')->count())->toBe(1);

    $this->actingAs($outsider)->get(route('lost-found.show', $report))->assertOk();
});

it('notifies a report owner when an administrator closes their lost-item report', function () {
    Notification::fake();
    $admin = moderationAdminUser();
    $reporter = User::factory()->create();
    $report = moderationReport($reporter, ItemReportType::Lost);

    $this->actingAs($admin)->post(route('lost-found.close', $report))
        ->assertRedirect(route('lost-found.show', $report));

    expect($report->refresh()->status)->toBe(ItemReportStatus::Closed);
    Notification::assertSentTo($reporter, ItemReportClosedNotification::class);
});
