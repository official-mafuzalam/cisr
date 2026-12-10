<?php

use App\Enums\ItemClaimStatus;
use App\Enums\ItemReportStatus;
use App\Enums\ItemReportType;
use App\Models\ItemClaim;
use App\Models\ItemReport;
use App\Models\ItemReportActivity;
use App\Models\User;
use App\Notifications\ItemClaimOutcomeNotification;
use App\Notifications\ItemClaimSubmittedNotification;
use Illuminate\Support\Facades\Notification;

function createFoundReport(User $finder): ItemReport
{
    return ItemReport::query()->create([
        'type' => ItemReportType::Found,
        'title' => 'Found blue backpack',
        'description' => 'A blue backpack found in the student center.',
        'category' => 'bags',
        'occurred_on' => now()->toDateString(),
        'location' => 'Student center',
        'reporter_id' => $finder->getKey(),
        'status' => ItemReportStatus::Open,
    ]);
}

it('keeps claim details private to the claimant and finder', function () {
    Notification::fake();
    $finder = User::factory()->create();
    $claimant = User::factory()->create(['phone' => '555-0199']);
    $other = User::factory()->create();
    $report = createFoundReport($finder);

    $this->actingAs($claimant)->post(route('lost-found.claims.store', $report), [
        'message' => 'There is a distinctive patch on the inside pocket.',
    ])->assertRedirect(route('lost-found.show', $report));

    $claim = ItemClaim::query()->firstOrFail();
    expect($claim->status)->toBe(ItemClaimStatus::Pending);
    Notification::assertSentTo($finder, ItemClaimSubmittedNotification::class);
    expect(ItemReportActivity::query()->where('item_report_id', $report->getKey())->where('action', 'claim_submitted')->count())->toBe(1);

    $this->actingAs($finder)->get(route('lost-found.show', $report))
        ->assertInertia(fn ($page) => $page
            ->where('report.claims.0.message', 'There is a distinctive patch on the inside pocket.')
            ->where('report.claims.0.claimant.email', $claimant->email)
            ->where('report.can_mark_returned', true)
        );

    $this->actingAs($claimant)->get(route('lost-found.show', $report))
        ->assertInertia(fn ($page) => $page
            ->where('report.my_claim.message', 'There is a distinctive patch on the inside pocket.')
            ->where('report.claims', [])
        );

    $this->actingAs($other)->get(route('lost-found.show', $report))
        ->assertInertia(fn ($page) => $page
            ->where('report.my_claim', null)
            ->where('report.claims', [])
            ->where('report.activities', fn ($activities) => collect($activities)->where('action', 'claim_submitted')->isEmpty())
        );

    $this->actingAs($claimant)->post(route('lost-found.claims.store', $report), [
        'message' => 'I am submitting a duplicate ownership claim.',
    ])->assertForbidden();
});

it('lets only the finder return a found item after selecting a pending claimant', function () {
    Notification::fake();
    $finder = User::factory()->create();
    $firstClaimant = User::factory()->create();
    $secondClaimant = User::factory()->create();
    $other = User::factory()->create();
    $report = createFoundReport($finder);

    $this->actingAs($firstClaimant)->post(route('lost-found.claims.store', $report), [
        'message' => 'I can identify the unique keychain attached to it.',
    ])->assertRedirect();
    $firstClaim = ItemClaim::query()->where('claimant_id', $firstClaimant->id)->firstOrFail();

    $this->actingAs($secondClaimant)->post(route('lost-found.claims.store', $report), [
        'message' => 'The side pocket has a repair I made myself.',
    ])->assertRedirect();
    $secondClaim = ItemClaim::query()->where('claimant_id', $secondClaimant->id)->firstOrFail();

    $this->actingAs($firstClaimant)->post(route('lost-found.return', $report), [
        'claim_id' => $firstClaim->id,
    ])->assertForbidden();

    $this->actingAs($finder)->post(route('lost-found.return', $report), [
        'claim_id' => 999999,
    ])->assertSessionHasErrors(['claim_id']);
    expect($report->refresh()->status)->toBe(ItemReportStatus::Open);

    $this->actingAs($finder)->post(route('lost-found.return', $report), [
        'claim_id' => $firstClaim->getKey(),
    ])->assertRedirect(route('lost-found.show', $report));

    expect($report->refresh()->status)->toBe(ItemReportStatus::Returned)
        ->and($firstClaim->refresh()->status)->toBe(ItemClaimStatus::Returned)
        ->and($secondClaim->refresh()->status)->toBe(ItemClaimStatus::NotSelected)
        ->and(ItemReportActivity::query()->where('item_report_id', $report->getKey())->where('action', 'returned')->count())->toBe(1);
    Notification::assertSentTo($firstClaimant, ItemClaimOutcomeNotification::class, fn (ItemClaimOutcomeNotification $notification): bool => $notification->returned);
    Notification::assertSentTo($secondClaimant, ItemClaimOutcomeNotification::class, fn (ItemClaimOutcomeNotification $notification): bool => ! $notification->returned);

    $this->actingAs($firstClaimant)->get(route('lost-found.show', $report))
        ->assertInertia(fn ($page) => $page->where('report.my_claim.status', 'returned'));
    $this->actingAs($finder)->get(route('lost-found.show', $report))
        ->assertInertia(fn ($page) => $page->where(
            'report.claims',
            fn ($claims) => collect($claims)->firstWhere('id', $firstClaim->getKey())['status'] === 'returned',
        ));

    $this->actingAs($other)->post(route('lost-found.claims.store', $report), [
        'message' => 'I can identify the backpack contents exactly.',
    ])->assertForbidden();
});

it('rejects claims on a lost report and on the finder’s own found report', function () {
    $finder = User::factory()->create();
    $other = User::factory()->create();
    $found = createFoundReport($finder);
    $lost = ItemReport::query()->create([
        'type' => ItemReportType::Lost,
        'title' => 'Lost wallet',
        'description' => 'A brown wallet lost near the library.',
        'category' => 'accessories',
        'occurred_on' => now()->toDateString(),
        'location' => 'Library',
        'reporter_id' => $finder->getKey(),
        'status' => ItemReportStatus::Open,
    ]);

    $this->actingAs($finder)->post(route('lost-found.claims.store', $found), [
        'message' => 'I want to claim the item I reported finding.',
    ])->assertForbidden();
    $this->actingAs($other)->post(route('lost-found.claims.store', $lost), [
        'message' => 'I want to claim a lost item report.',
    ])->assertForbidden();

    expect(ItemClaim::query()->count())->toBe(0);
});
