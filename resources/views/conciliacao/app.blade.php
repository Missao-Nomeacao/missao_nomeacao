<!DOCTYPE html>
<html lang="pt-BR" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>@yield('title')</title>
    <link href="https://fonts.googleapis.com/css2?family=Figtree:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('conciliacao-app/conciliacao.css') }}?v={{ filemtime(public_path('conciliacao-app/conciliacao.css')) }}">
</head>
<body>
    <div id="app"><main><p>Carregando...</p></main></div>
    <script>
        (function () {
            const csrf = @json(csrf_token());
            const urls = @json($urls);
            async function chama(url, metodo, corpo) {
                const r = await fetch(url, {
                    method: metodo,
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
                    body: corpo === undefined ? undefined : JSON.stringify(corpo),
                });
                if (!r.ok) throw new Error('HTTP ' + r.status);
                return r.json();
            }
            const dados = chama(urls.dados, 'GET');
            // Mesma interface que a tela usa no protótipo, com o servidor no lugar.
            const db = {
                collection: () => ({
                    onSnapshot: (ok, erro) => dados.then(d => ok({ docs: Object.entries(d.editais).map(([id, v]) => ({ id, data: () => v })) })).catch(erro),
                }),
                doc: caminho => {
                    const [colecao, id] = caminho.split('/');
                    return {
                        onSnapshot: (ok, erro) => dados.then(d => ok({ exists: !!d.regras, data: () => d.regras })).catch(erro),
                        set: v => colecao === 'config' ? chama(urls.regras, 'POST', v) : chama(urls.edital.replace('__ID__', id), 'POST', { dados: v }),
                        delete: () => chama(urls.edital.replace('__ID__', id), 'DELETE'),
                    };
                },
            };
            const downloads = {
                save: async ({ filename, data }) => {
                    const a = document.createElement('a');
                    a.href = URL.createObjectURL(data);
                    a.download = filename;
                    document.body.append(a);
                    a.click();
                    a.remove();
                    setTimeout(() => URL.revokeObjectURL(a.href), 60000);
                },
            };
            window.claude = { use: async n => ({ db, downloads })[n] || null };
            window.CONC = {
                perfil: @json($perfil),
                nome: '',
                assets: @json(asset('conciliacao-app').'/'),
            };
        })();
    </script>
    <script src="{{ asset('conciliacao-app/conciliacao.js') }}?v={{ filemtime(public_path('conciliacao-app/conciliacao.js')) }}"></script>
</body>
</html>
