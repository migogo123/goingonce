// Pesquisa com AJAX: enquanto escreves, pede os resultados ao R402 (/api/auctions)
// e troca os cartões sem recarregar a página. Full-text, ou exata se a checkbox estiver marcada.

const form = document.getElementById('search-form');

if (form) {
    const input = form.querySelector('input[name="q"]');
    const status = document.getElementById('search-status');
    const list = document.getElementById('search-results');
    const pages = document.getElementById('search-pages');

    let timer = null;
    let controller = null;

    function later(action, delay) {
        clearTimeout(timer);
        timer = setTimeout(action, delay);
    }

    // Sem texto suficiente para o R402, a página é pedida outra vez com os filtros
    function refresh() {
        clearTimeout(timer);

        if (input.value.trim().length < 2) {
            form.submit();
        } else {
            search();
        }
    }

    // O texto espera 300 ms depois da última tecla; os preços e o vendedor esperam um pouco mais
    form.addEventListener('input', (event) => {
        if (event.target === input) {
            later(search, 300);
        } else if (event.target.type === 'number' || event.target.name === 'seller') {
            later(refresh, 500);
        }
    });

    // A checkbox e as listas pesquisam logo
    form.addEventListener('change', (event) => {
        if (event.target === input || event.target.type === 'number' || event.target.name === 'seller') return;

        refresh();
    });

    form.addEventListener('submit', (event) => {
        clearTimeout(timer);
        if (input.value.trim().length < 2) return;

        event.preventDefault();
        search();
    });

    function queryString() {
        const params = new URLSearchParams();

        for (const [name, value] of new FormData(form)) {
            if (value.trim() !== '') params.append(name, value.trim());
        }

        return '?' + params.toString();
    }

    async function search() {
        const q = input.value.trim();
        if (q.length < 2) return;

        // ?q=nikon&exact=1&category=3...
        const params = queryString();

        // Cancela o pedido anterior, para uma resposta atrasada não apagar a mais recente
        controller?.abort();
        controller = new AbortController();

        let response;

        try {
            // Pede o JSON ao R402 (o endereço vem do data-api do form)
            response = await fetch(form.dataset.api + params, {
                headers: { 'Accept': 'application/json' },
                signal: controller.signal,
            });
        } catch (error) {
            if (error.name !== 'AbortError') {
                status.textContent = 'Could not load the results. Please try again.';
            }
            return;
        }

        if (!response.ok) {
            status.textContent = 'Some filters are not valid. Check the price range.';
            return;
        }

        const data = await response.json();

        list.replaceChildren();
        pages.replaceChildren();
        status.textContent = data.total === 0 ? 'No auctions found.' : data.total + ' auctions found.';

        for (const auction of data.auctions) {
            list.appendChild(createCard(auction));
        }

        // Atualiza o URL
        history.replaceState(null, '', form.action + params);
    }

    function createCard(auction) {
        const card = document.createElement('li');
        card.className = 'border border-gray-200 rounded p-4';

        const link = document.createElement('a');
        link.href = '/auctions/' + auction.id;

        if (auction.image) {
            const img = document.createElement('img');
            img.src = form.dataset.imageBase + auction.image;
            img.className = 'w-full aspect-[4/3] object-cover bg-gray-100';
            img.alt = '';
            link.appendChild(img);
        }

        const title = document.createElement('h3');
        title.className = 'text-lg font-semibold my-2';
        title.textContent = auction.title;
        link.appendChild(title);
        card.appendChild(link);

        const meta = document.createElement('p');
        meta.className = 'text-sm mb-2';
        meta.textContent = auction.current_price + ' credits · ' + (auction.bid_count === 1 ? '1 bid' : auction.bid_count + ' bids') + ' · ' + (auction.category ?? '');
        card.appendChild(meta);

        return card;
    }
}
