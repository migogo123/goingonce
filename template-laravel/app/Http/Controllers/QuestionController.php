<?php

namespace App\Http\Controllers;

use App\Models\Auction;
use App\Models\Question;
use App\Support\TriggerError;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class QuestionController extends Controller
{
    // R902 (US57): a public question on the auction page, sent with AJAX
    public function store(Request $request, Auction $auction): JsonResponse
    {
        Gate::authorize('create', [Question::class, $auction]);

        $validated = $request->validate([
            'question_text' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $question = Question::create([
                'question_text' => $validated['question_text'],
                'id_auction' => $auction->id,
                'id_asker' => Auth::id(),
            ]);
        } catch (QueryException $e) {
            // The trigger is the last check (BR12, BR18) if something changed after the policy
            if (!TriggerError::is($e)) {
                throw $e;
            }

            return response()->json(['message' => TriggerError::message($e)], 403);
        }

        return response()->json($this->toJson($question->refresh()->load('asker')), 201);
    }

    // R903 (US47): the seller answers a question, or changes the answer, with AJAX
    public function answer(Request $request, Question $question): JsonResponse
    {
        Gate::authorize('answer', $question);

        $validated = $request->validate([
            'answer_text' => ['required', 'string', 'max:1000'],
        ]);

        try {
            $question->update([
                'answer_text' => $validated['answer_text'],
                'answer_date' => now(),
            ]);
        } catch (QueryException $e) {
            if (!TriggerError::is($e)) {
                throw $e;
            }

            return response()->json(['message' => TriggerError::message($e)], 403);
        }

        return response()->json($this->toJson($question->load('asker')));
    }

    private function toJson(Question $question): array
    {
        return [
            'id' => $question->id,
            'question_text' => $question->question_text,
            'question_date' => $question->question_date?->toIso8601String(),
            'asker' => $question->asker?->name,
            'answer_text' => $question->answer_text,
            'answer_date' => $question->answer_date?->toIso8601String(),
        ];
    }
}
