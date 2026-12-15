<?php

namespace App\Http\Controllers\Analytics;

use App\Enums\DrugMatchDecisionType;
use App\Http\Requests\Analytics\DrugMatchQueueRequest;
use App\Http\Requests\Analytics\ImportDrugMatchDecisionsRequest;
use App\Http\Requests\Analytics\StoreDrugMatchDecisionRequest;
use App\Http\Resources\Analytics\DrugMatchDecisionResource;
use App\Http\Resources\Analytics\MatchCandidateResource;
use App\Models\DrugMatchDecision;
use App\Models\User;
use App\Services\Analytics\DrugMatchService;
use App\Support\ArrayPaginator;
use Illuminate\Http\RedirectResponse;
use Inertia\Response;

class DrugMatchController extends AnalyticsController
{
    /**
     * The queue of doubtful matches and the journal of decisions.
     */
    public function index(DrugMatchQueueRequest $request, DrugMatchService $matches): Response
    {
        $queue = $matches->queue(trim((string) $request->validated('q')), $request->minScore());

        return $this->render('analytics/Matches', [
            'filters' => ['q' => trim((string) $request->validated('q')), 'min_score' => $request->minScore()],
            'candidates' => MatchCandidateResource::collection(ArrayPaginator::paginate(
                $queue,
                (int) config('prices.analytics.review_per_page'),
                $request,
            )),
            'journal' => DrugMatchDecisionResource::collection($matches->journal())->resolve(),
        ]);
    }

    /**
     * Confirm that two positions are one drug, or say they are different.
     */
    public function store(StoreDrugMatchDecisionRequest $request, DrugMatchService $matches): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();
        [$a, $b] = [(string) $request->validated('position_a'), (string) $request->validated('position_b')];

        $done = $request->type() === DrugMatchDecisionType::Merge
            ? $matches->merge($a, $b, $admin)
            : $matches->reject($a, $b, $admin);

        if (! $done) {
            notify('error', __($request->type() === DrugMatchDecisionType::Merge ? 'messages.match_merge_refused' : 'messages.match_unknown_position'));
        } else {
            notify('success', __($request->type() === DrugMatchDecisionType::Merge ? 'messages.match_merged' : 'messages.match_rejected'));
        }

        return back();
    }

    /**
     * Withdraw the latest decision.
     */
    public function undo(DrugMatchService $matches): RedirectResponse
    {
        if ($matches->undo()) {
            notify('success', __('messages.match_decision_undone'));
        } else {
            notify('warning', __('messages.match_nothing_to_undo'));
        }

        return back();
    }

    /**
     * Withdraw a decision from the journal.
     */
    public function destroy(DrugMatchDecision $decision, DrugMatchService $matches): RedirectResponse
    {
        $matches->withdraw($decision);

        notify('success', __('messages.match_decision_deleted'));

        return back();
    }

    /**
     * Replace the decisions with a journal exported earlier.
     */
    public function import(ImportDrugMatchDecisionsRequest $request, DrugMatchService $matches): RedirectResponse
    {
        /** @var User $admin */
        $admin = $request->user();
        $count = $matches->replaceAll($request->decisions(), $admin);

        notify('success', __('messages.match_decisions_imported', ['count' => $count]));

        return back();
    }
}
