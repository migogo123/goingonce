{{-- Public questions and answers of an auction (US57, US47) --}}
<section id="auction-questions" class="my-8">
    <h3 class="text-xl font-semibold mb-4">Questions and answers</h3>

    {{-- Form to ask a question (R902), sent with AJAX by question.js; owner and blocked users don't see it --}}
    @auth('web')
        @can('create', [App\Models\Question::class, $auction])
            <form id="question-form" class="flex flex-col gap-2 max-w-xl mb-6"
                  data-url="{{ route('api.question.store', $auction) }}">
                <div>
                    <label for="question-text">Ask the seller a question</label>
                    <x-help text="Questions and answers are public: everyone can read them. Don't write personal data like your phone number." />
                </div>
                <textarea id="question-text" name="question_text" required maxlength="1000"
                          placeholder="e.g. Does it come with the original box?"
                          aria-describedby="question-message"></textarea>
                <p id="question-message" class="text-sm" role="status" aria-live="polite"></p>
                <button type="submit">Ask</button>
            </form>
        @endcan
    @else
        <p class="mb-6 text-sm"><a href="{{ route('login') }}" class="underline">Log in</a> to ask the seller a question.</p>
    @endauth

    <ul id="question-list" class="flex flex-col gap-4">
        @forelse ($auction->questions as $question)
            <li class="border border-gray-200 rounded p-4" data-question-id="{{ $question->id }}">
                <p class="font-semibold">{{ $question->question_text }}</p>
                <p class="text-sm text-gray-500">
                    {{ $question->asker?->name }} · {{ $question->question_date?->format('d/m/Y H:i') }}
                </p>

                @if ($question->isAnswered())
                    <p class="question-answer mt-2 pl-4 border-l-2 border-black">{{ $question->answer_text }}</p>
                @else
                    <p class="question-answer mt-2 text-sm text-gray-500">Not answered yet.</p>
                @endif

                {{-- Seller only: answer or change the answer (R903), sent with AJAX by question.js --}}
                @auth('web')
                    @can('answer', $question)
                        <details class="mt-2" @if (!$question->isAnswered()) open @endif>
                            <summary class="inline-block text-sm underline cursor-pointer">{{ $question->isAnswered() ? 'Edit answer' : 'Answer' }}</summary>
                            <form class="answer-form flex flex-col gap-2 mt-2"
                                  data-url="{{ route('api.question.answer', $question) }}">
                                <label for="answer-{{ $question->id }}" class="sr-only">Answer</label>
                                <textarea id="answer-{{ $question->id }}" name="answer_text" required maxlength="1000"
                                          placeholder="Write your answer (everyone can read it)"
                                          aria-describedby="answer-message-{{ $question->id }}">{{ $question->answer_text }}</textarea>
                                <p id="answer-message-{{ $question->id }}" class="answer-message text-sm" role="status" aria-live="polite"></p>
                                <button type="submit">Save answer</button>
                            </form>
                        </details>
                    @endcan
                @endauth
            </li>
        @empty
            <li id="no-questions" class="text-gray-500">No questions yet.</li>
        @endforelse
    </ul>
</section>
