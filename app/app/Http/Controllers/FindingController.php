<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\ExportStatus;
use App\Enums\FindingStatus;
use App\Jobs\ExportFindings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FindingController extends Controller
{
    public function index(Request $request): array
    {
        $findings = DB::table('findings as f')
            ->leftJoin('messages as m', 'm.id', '=', 'f.message_id')
            ->where('f.user_id', $request->user()->id)
            ->orderByDesc('f.id')
            ->limit(config('demo.interface.findings'))
            ->get([
                'f.id',
                'f.title',
                'f.type',
                'f.explanation',
                'f.law',
                'f.amount',
                'f.status',
                'f.comment',
                'f.decided_at',
                'f.created_at',
                'm.conversation_id',
            ]);
        $evidence = DB::table('finding_evidence')
            ->whereIn('finding_id', $findings->pluck('id'))
            ->orderBy('id')
            ->get(['id', 'finding_id', 'document_path as path', 'quote', 'record_table', 'record_id'])
            ->groupBy('finding_id');

        return $findings->map(fn($f) => (array) $f + ['evidence' => $evidence[$f->id] ?? []])->all();
    }

    /** The only way to approve or reject. The agent has no access to it. */
    public function update(Request $request, int $id): array
    {
        $values = $request->validate([
            'status' => Rule::enum(FindingStatus::class),
            'comment' => 'nullable|string|max:' . config('demo.interface.comment_chars'),
        ]);
        $change = array_intersect_key($values, array_flip(['status', 'comment']));
        if (isset($change['status'])) {
            $change += ['decided_by' => $request->user()->id, 'decided_at' => now()];
        }
        $finding = DB::table('findings')->where('id', $id)->where('user_id', $request->user()->id);
        // The number of changed rows does not tell this: it is 0 if the same values are saved again.
        abort_unless($finding->exists(), 404);
        $finding->update($change + ['updated_at' => now()]);

        return ['ok' => true];
    }

    public function startExport(Request $request): array
    {
        $id = DB::table('exports')->insertGetId([
            'user_id' => $request->user()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        ExportFindings::dispatch($id);

        return ['id' => $id];
    }

    public function getExportState(Request $request, int $id): array
    {
        return ['status' => $this->find($request, $id)->status];
    }

    public function getExportFile(Request $request, int $id): BinaryFileResponse
    {
        $export = $this->find($request, $id);
        $file = ExportFindings::getFolder() . '/' . basename((string) $export->file);
        abort_unless($export->status === ExportStatus::Ready->value && is_file($file), 404);

        return response()->download($file, 'findings.xlsx');
    }

    private function find(Request $request, int $id): object
    {
        return DB::table('exports')->where('id', $id)->where('user_id', $request->user()->id)->first() ?? abort(404);
    }
}
