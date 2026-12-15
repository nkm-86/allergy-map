(() => {
    const busy = new Set();
    const channel = 'BroadcastChannel' in window ? new BroadcastChannel('bookmark-change') : null;
    const notice = document.createElement('div');
    notice.className = 'bookmark-notice';
    notice.setAttribute('role', 'status');
    document.body.append(notice);
    let timer, revision = 0;

    function announce(message) {
        clearTimeout(timer);
        notice.textContent = message;
        timer = setTimeout(() => notice.textContent = '', 4500);
    }

    function update(form, saved) {
        const button = form.querySelector('button');
        form.elements.namedItem('action').value = saved ? 'remove' : 'add';
        button.setAttribute('aria-pressed', String(saved));
        button.title = saved ? '保存を解除' : '店舗を保存';
        const label = button.querySelector('span');
        if (label) label.textContent = saved ? '保存済み' : '店舗を保存';
    }

    async function refresh() {
        const version = ++revision;
        try {
            const response = await fetch(location.href, {cache: 'no-store'});
            if (!response.ok) throw Error();
            const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (version !== revision) return;
            const token = root => root.querySelector('input[name="csrf"]')?.value;
            if (response.redirected || token(doc) !== token(document)) return location.reload();
            const list = document.querySelector('[data-saved-list]');
            if (list) {
                const focused = list.contains(document.activeElement);
                list.replaceWith(doc.querySelector('[data-saved-list]'));
                if (focused) document.querySelector('[data-saved-list] button, [data-saved-list] a, #store-filter')?.focus({preventScroll:true});
            } else {
                for (const form of doc.querySelectorAll('.bookmark[method="post"]')) {
                    const id = form.dataset.store;
                    if (!busy.has(id)) document.querySelectorAll('.bookmark[data-store="' + id + '"]').forEach(
                        item => update(item, form.querySelector('button').getAttribute('aria-pressed') === 'true'));
                }
            }
        } catch {
            announce('最新の保存状態を取得できません。ページを再読み込みしてください。');
        }
    }

    document.addEventListener('submit', async event => {
        const form = event.target;
        if (!form.matches('.bookmark')) return;
        if (form.method === 'get') {
            if (!confirm('店舗の保存にはログインが必要です。ログイン画面へ移動しますか？')) event.preventDefault();
            return;
        }
        event.preventDefault();
        const id = form.dataset.store;
        if (busy.has(id)) return;
        busy.add(id);
        ++revision;
        const copies = () => document.querySelectorAll('.bookmark[data-store="' + id + '"]');
        copies().forEach(item => item.querySelector('button').setAttribute('aria-disabled','true'));
        try {
            const response = await fetch(form.getAttribute('action'), {
                method:'POST', headers:{Accept:'application/json'},
                body:new URLSearchParams(new FormData(form)), signal:AbortSignal.timeout(15000)
            });
            if ([401,403].includes(response.status)) {
                announce('ログインの有効期限が切れました。ページを開き直してください。');
                return;
            }
            if (!response.ok) throw Error();
            const {saved} = await response.json();
            if (typeof saved !== 'boolean') throw Error();
            ++revision;
            copies().forEach(item => update(item, saved));
            announce(saved ? '店舗を保存しました' : '保存を解除しました');
            channel?.postMessage('refresh');
            if (document.querySelector('[data-saved-list]')) await refresh();
        } catch {
            announce('保存状態を確認できません。通信環境を確認し、もう一度お試しください。');
        } finally {
            busy.delete(id);
            copies().forEach(item => item.querySelector('button').removeAttribute('aria-disabled'));
        }
    });
    channel?.addEventListener('message', refresh);
    window.addEventListener('pageshow', event => { if (event.persisted) refresh(); });
})();
