<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Ai\Budget;
use App\Ai\Connector;
use App\Ai\SavedAnswers;
use App\Enums\AnswerStatus;
use App\Enums\DocumentType;
use App\Enums\FindingStatus;
use App\Enums\StepKind;
use App\Languages\Language;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SessionController extends Controller
{
    /** Everything the user interface needs at the start. Before the login only that a login is needed. */
    public function getState(Request $request, Connector $connector, Budget $budget, SavedAnswers $saved): array
    {
        $user = $request->user();
        if (!$user) {
            return ['user' => null];
        }
        $problem = $connector->findProblem() ?? ($budget->isUsedUp() ? 'The budget for AI answers is used up.' : null);
        // Also while documents are read again after an update; files that cannot be read count as finished.
        $import = DB::table('docs.import_state')->pluck('value', 'name');
        $total = (int) ($import['documents_total'] ?? 0);

        return [
            'user' => ['name' => $user->name, 'is_admin' => $user->is_admin],
            'ai' => [
                'problem' => $problem,
                'is_simulated' => $connector->isSimulated(),
                'is_local' => $connector->isLocal(),
                'question_chars' => config('limits.question_chars'),
            ],
            'documents' => [
                'ready' => $total - (int) ($import['documents_left'] ?? 0),
                'total' => $total,
            ],
            'examples' => $saved->getQuestions(),
            'labels' => $this->getLabels(),
        ];
    }

    /** Names and lists that the user interface shows. They are defined only here in the backend. */
    private function getLabels(): array
    {
        $labels = fn(array $cases) => array_combine(
            array_column($cases, 'value'),
            array_map(fn($case) => $case->getLabel(), $cases),
        );

        return [
            'company' => config('company.name'),
            'currency' => config('company.currency'),
            'comment_chars' => config('interface.comment_chars'),
            'languages' => Language::getNames(),
            'directions' => Language::getAll('direction'),
            'document_types' => DocumentType::getChoices(),
            'steps' => $labels(StepKind::cases()),
            'finding_statuses' => $labels(FindingStatus::cases()),
            'answers' => array_combine(
                AnswerStatus::getValues(),
                array_map(fn($s) => ['title' => $s->getTitle(), 'note' => $s->getNote(), 'can_be_recorded' => $s->canBeRecorded()], AnswerStatus::cases()),
            ),
        ];
    }

    public function login(Request $request): array
    {
        $values = $request->validate([
            'name' => 'required|string|max:' . config('storage.lengths.user_name'),
            'password' => 'required|string|max:' . config('interface.password.longest'),
        ]);
        if (!Auth::attempt($values)) {
            abort(422, 'The name or the password is wrong.');
        }
        $request->session()->regenerate();

        return ['is_done' => true];
    }

    public function logout(Request $request): array
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return ['is_done' => true];
    }

    /** Values for the filters. */
    public function getOptions(): array
    {
        return [
            'suppliers' => DB::table('company.suppliers')
                ->whereIn('id', DB::table('docs.documents')->select('supplier_id'))
                ->orderBy('name')
                ->get(['id', 'name']),
            'properties' => DB::table('company.properties')
                ->whereIn('id', DB::table('docs.documents')->select('property_id'))
                ->orderBy('name')
                ->get(['id', 'name']),
        ];
    }
}
