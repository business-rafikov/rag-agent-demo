<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Ai\Budget;
use App\Ai\Connector;
use App\Enums\DocumentStatus;
use Illuminate\Support\Facades\DB;

class AdminController extends Controller
{
    public function getOverview(Connector $connector, Budget $budget): array
    {
        return [
            'provider' => $connector->getProvider(),
            'model' => $connector->getModel(),
            'problem' => $connector->findProblem(),
            'free' => $connector->isFree(),
            'prices' => $connector->getPrices(),
            'budget' => $budget->getStatus(),
            'limits' => ['cost_per_question' => $connector->getLimit('cost_per_question')] + config('demo.limits'),
            'documents' => DB::table('docs.documents')->pluck('status')->countBy(),
            'failed_documents' => DB::table('docs.documents')
                ->where('status', DocumentStatus::Failed)
                ->limit(config('demo.interface.rows'))
                ->get(['path', 'error']),
        ];
    }

    public function getRuns(): array
    {
        $page = DB::table('agent_runs as r')
            ->join('users as u', 'u.id', '=', 'r.user_id')
            ->orderByDesc('r.id')
            ->paginate(config('demo.interface.rows'), [
                'r.id',
                'u.name as user',
                'r.question',
                'r.provider',
                'r.model',
                'r.status',
                'r.input_tokens',
                'r.output_tokens',
                'r.cost',
                'r.milliseconds',
                'r.citations_rejected',
                'r.error',
                'r.created_at',
            ]);

        return ['pages' => $page->lastPage(), 'total' => $page->total(), 'runs' => $page->items()];
    }

    public function getRun(int $id): array
    {
        $run = DB::table('agent_runs')->where('id', $id)->first() ?? abort(404);
        $steps = DB::table('agent_steps')
            ->where('agent_run_id', $id)
            ->orderBy('number')
            ->get()
            ->map(function ($step) {
                $step->input = json_decode($step->input ?? 'null');
                $step->documents = DB::table('docs.documents')
                    ->whereIn('id', json_decode($step->documents ?? '[]'))
                    ->pluck('path');

                return $step;
            });

        return [
            'run' => $run,
            'steps' => $steps->all(),
            'answer' => DB::table('messages')->where('id', $run->message_id)->value('content'),
        ];
    }
}
