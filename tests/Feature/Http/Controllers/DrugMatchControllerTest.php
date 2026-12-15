<?php

use App\Enums\DrugMatchDecisionType;
use App\Models\DrugMatchDecision;
use App\Models\PriceUpload;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Two spellings of one drug that matching kept apart, and an unrelated drug.
 *
 * @return array{0: string, 1: string} The position keys of the two spellings.
 */
function doubtfulPair(): array
{
    $upload = PriceUpload::factory()->active()->create();
    offer($upload, 'Kamat', 'Энап таб 10мг №20', 5.0);
    offer($upload, 'Gumry', 'Энап Н таб 10мг №20', 5.5);
    offer($upload, 'Gumry', 'Цитрамон таб №6', 1.5);

    $admin = User::factory()->create();
    $candidate = null;

    test()->actingAs($admin)
        ->get(route('analytics.matches.index'))
        ->assertInertia(function (Assert $page) use (&$candidate) {
            $page->has('candidates.data', 1);
            $candidate = $page->toArray()['props']['candidates']['data'][0];
        });

    return [$candidate['position_a'], $candidate['position_b']];
}

test('the queue offers two spellings of one drug to an admin', function () {
    [$a, $b] = doubtfulPair();

    expect([$a, $b])->each->toStartWith('энап');
});

test('confirming a pair merges it, takes it out of the queue and writes the journal', function () {
    [$a, $b] = doubtfulPair();

    $this->post(route('analytics.matches.store'), ['type' => 'merge', 'position_a' => $a, 'position_b' => $b])
        ->assertRedirect()
        ->assertSessionHas('notify', ['type' => 'success', 'message' => __('messages.match_merged')]);

    $this->get(route('analytics.matches.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('candidates.data', 0)
            ->has('journal', 1)
            ->where('journal.0.type', 'merge')
        );

    $this->get(route('analytics.dictionary', ['q' => 'энап']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('rows.data', 1)
            ->where('rows.data.0.drug.positions_count', 2)
        );
});

test('rejecting a pair keeps the drugs apart and out of the queue', function () {
    [$a, $b] = doubtfulPair();

    $this->post(route('analytics.matches.store'), ['type' => 'reject', 'position_a' => $a, 'position_b' => $b])
        ->assertSessionHas('notify', ['type' => 'success', 'message' => __('messages.match_rejected')]);

    expect(DrugMatchDecision::query()->sole()->type)->toBe(DrugMatchDecisionType::Reject);

    $this->get(route('analytics.matches.index'))->assertInertia(fn (Assert $page) => $page->has('candidates.data', 0));
});

test('positions with a different pack cannot be merged', function () {
    [$a] = doubtfulPair();

    $this->post(route('analytics.matches.store'), ['type' => 'merge', 'position_a' => $a, 'position_b' => 'цитрамон||6'])
        ->assertSessionHas('notify', fn (array $notify): bool => $notify['type'] === 'error');

    expect(DrugMatchDecision::query()->count())->toBe(0);
});

test('a decision is validated', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('analytics.matches.store'), ['type' => 'split', 'position_a' => 'a', 'position_b' => 'a'])
        ->assertSessionHasErrors(['type', 'position_b']);
});

test('the last decision can be undone and any decision withdrawn', function () {
    $this->actingAs(User::factory()->create());

    $this->post(route('analytics.matches.undo'))
        ->assertSessionHas('notify', ['type' => 'warning', 'message' => __('messages.match_nothing_to_undo')]);

    $first = DrugMatchDecision::factory()->create();
    DrugMatchDecision::factory()->rejected()->create(['position_a' => 'а|||1', 'position_b' => 'б|||1']);

    $this->post(route('analytics.matches.undo'))
        ->assertSessionHas('notify', ['type' => 'success', 'message' => __('messages.match_decision_undone')]);
    expect(DrugMatchDecision::query()->pluck('id')->all())->toBe([$first->id]);

    $this->delete(route('analytics.matches.destroy', $first))
        ->assertSessionHas('notify', ['type' => 'success', 'message' => __('messages.match_decision_deleted')]);
    expect(DrugMatchDecision::query()->count())->toBe(0);
});

test('an exported journal replaces the decisions', function () {
    DrugMatchDecision::factory()->create();
    $file = UploadedFile::fake()->createWithContent('decisions.json', json_encode(['decisions' => [
        ['type' => 'reject', 'a' => 'а|||1', 'b' => 'б|||1'],
        ['type' => 'merge', 'a' => 'в|||1', 'b' => 'г|||1'],
    ]]));

    $this->actingAs(User::factory()->create())
        ->post(route('analytics.matches.import'), ['file' => $file])
        ->assertSessionHas('notify', ['type' => 'success', 'message' => __('messages.match_decisions_imported', ['count' => 2])]);

    expect(DrugMatchDecision::query()->orderBy('id')->pluck('type')->all())
        ->toBe([DrugMatchDecisionType::Reject, DrugMatchDecisionType::Merge]);
});

test('a file that is not a journal of decisions is refused', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('analytics.matches.import'), ['file' => UploadedFile::fake()->createWithContent('decisions.json', '{"events": []}')])
        ->assertSessionHasErrors(['file' => __('validation.custom.file.decisions')]);
});
