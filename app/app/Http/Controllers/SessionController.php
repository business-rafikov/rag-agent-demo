<?php

namespace App\Http\Controllers;

use App\Ai\Budget;
use App\Ai\Connector;
use App\Ai\SavedAnswers;
use App\Search\Filters;
use App\Support\Language;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class SessionController extends Controller
{
    /** Everything the user interface needs at the start. Before the login only that a login is needed. */
    public function state(Request $request, Connector $connector, Budget $budget, SavedAnswers $saved): array
    {
        $user = $request->user();
        if (! $user) {
            return ['user' => null];
        }
        $problem = $connector->problem() ?? ($budget->isUsedUp() ? 'The budget for AI answers is used up.' : null);
        $ready = DB::table('docs.documents')->where('status', 'ready')->count();

        return [
            'user' => ['name' => $user->name, 'is_admin' => $user->is_admin],
            'ai' => ['problem' => $problem, 'simulated' => $connector->provider() === 'simulated', 'local' => $connector->provider() === 'ollama', 'question_chars' => config('demo.limits.question_chars')],
            'documents' => ['ready' => $ready, 'total' => max($ready, (int) DB::table('docs.import_state')->where('name', 'documents_total')->value('value'))],
            'examples' => $saved->questions(),
        ];
    }

    public function login(Request $request): array
    {
        $values = $request->validate(['name' => 'required|string|max:60', 'password' => 'required|string|max:200']);
        if (! Auth::attempt($values)) {
            abort(422, 'The name or the password is wrong.');
        }
        $request->session()->regenerate();

        return ['ok' => true];
    }

    public function logout(Request $request): array
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return ['ok' => true];
    }

    /** Values for the filters. */
    public function options(): array
    {
        return [
            'types' => Filters::TYPES,
            'languages' => Language::NAMES,
            'suppliers' => DB::table('company.suppliers')->whereIn('id', DB::table('docs.documents')->select('supplier_id'))->orderBy('name')->get(['id', 'name']),
            'properties' => DB::table('company.properties')->whereIn('id', DB::table('docs.documents')->select('property_id'))->orderBy('name')->get(['id', 'name']),
        ];
    }
}
