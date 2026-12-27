<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Ai\AskQuestion;
use App\Ai\Connector;
use App\Http\Controllers\ChatController;
use App\Models\User;
use App\Search\Filters;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * Asks questions given on standard input, for the tests. The right answers stay outside the app.
 * The financial limits apply as always; only the limits of requests per user do not.
 */
class Ask extends Command
{
    protected $signature = 'demo:ask
        {--user=evaluation : The questions are stored for this user, who is created if necessary}
        {--without-documents : The AI model gets no tools and answers from its own knowledge}';

    protected $description = 'Reads questions as a JSON list of {id, text} from standard input and prints one answer per line';

    public function handle(AskQuestion $ask, Connector $connector): int
    {
        if ($problem = $connector->findProblem()) {
            $this->error($problem);

            return self::FAILURE;
        }
        if ($this->option('without-documents')) {
            config(['agent.tools' => [], 'agent.prompt' => 'without_documents']);
        }
        $user = User::firstOrCreate(['name' => $this->option('user')], ['password' => Str::password()]);
        foreach (json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR) as $question) {
            $id = $ask->answerAndSave($user, null, $question['text'], Filters::make([]), [], fn() => null);
            $answer = ['id' => $question['id'], 'model' => $connector->getModel()] + ChatController::getMessage($id);
            $this->output->writeln(json_encode($answer, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));
        }

        return self::SUCCESS;
    }
}
