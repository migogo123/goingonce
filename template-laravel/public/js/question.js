// R902 (US57): sends the question with AJAX and adds it to the top of the list

const questionForm = document.getElementById('question-form');

if (questionForm) {
    const textarea = questionForm.querySelector('textarea');
    const message = document.getElementById('question-message');
    const button = questionForm.querySelector('button');
    const list = document.getElementById('question-list');

    questionForm.addEventListener('submit', async (event) => {
        event.preventDefault();

        const text = textarea.value.trim();
        if (text === '') return;

        button.disabled = true;
        message.textContent = '';

        try {
            const response = await fetch(questionForm.dataset.url, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ question_text: text }),
            });

            const data = await response.json().catch(() => ({}));

            if (response.status === 401) {
                window.location.href = '/login';
                return;
            }

            if (response.status !== 201) {
                const error = data.errors?.question_text?.[0] ?? data.message ?? 'The question could not be sent.';
                showMessage(error, true);
                return;
            }

            document.getElementById('no-questions')?.remove();
            list.prepend(questionItem(data));
            textarea.value = '';
            showMessage('Your question was sent.', false);
        } catch {
            showMessage('The question could not be sent. Check your connection.', true);
        } finally {
            button.disabled = false;
        }
    });

    function showMessage(text, isError) {
        message.textContent = text;
        message.classList.toggle('text-red-600', isError);
        textarea.setAttribute('aria-invalid', isError ? 'true' : 'false');
    }

    // Same markup as partials/questions; textContent keeps the text safe from XSS
    function questionItem(question) {
        const item = document.createElement('li');
        item.className = 'border border-gray-200 rounded p-4';
        item.dataset.questionId = question.id;

        const text = document.createElement('p');
        text.className = 'font-semibold';
        text.textContent = question.question_text;

        const meta = document.createElement('p');
        meta.className = 'text-sm text-gray-500';
        meta.textContent = `${question.asker} · just now`;

        const answer = document.createElement('p');
        answer.className = 'question-answer mt-2 text-sm text-gray-500';
        answer.textContent = 'Not answered yet.';

        item.append(text, meta, answer);
        return item;
    }
}

// R903 (US47): the seller answers a question; one listener for every answer form on the page

document.addEventListener('submit', async (event) => {
    const form = event.target.closest('.answer-form');
    if (!form) return;

    event.preventDefault();

    const textarea = form.querySelector('textarea');
    const message = form.querySelector('.answer-message');
    const button = form.querySelector('button');
    const text = textarea.value.trim();
    if (text === '') return;

    button.disabled = true;
    message.textContent = '';

    try {
        const response = await fetch(form.dataset.url, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            },
            body: JSON.stringify({ answer_text: text }),
        });

        const data = await response.json().catch(() => ({}));
        const refused = response.status !== 200;

        message.textContent = refused
            ? (data.errors?.answer_text?.[0] ?? data.message ?? 'The answer could not be saved.')
            : 'Answer saved.';
        message.classList.toggle('text-red-600', refused);
        textarea.setAttribute('aria-invalid', refused ? 'true' : 'false');

        if (!refused) {
            const answer = form.closest('li').querySelector('.question-answer');
            answer.textContent = data.answer_text;
            answer.className = 'question-answer mt-2 pl-4 border-l-2 border-black';
            form.closest('details').querySelector('summary').textContent = 'Edit answer';
        }
    } catch {
        message.textContent = 'The answer could not be saved. Check your connection.';
        message.classList.add('text-red-600');
    } finally {
        button.disabled = false;
    }
});
