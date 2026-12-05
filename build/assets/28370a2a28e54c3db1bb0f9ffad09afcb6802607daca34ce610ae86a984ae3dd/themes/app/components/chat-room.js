// The ChatRoom's script (#32). Tessera imports it when a page holds an
// element naming it in `data-mount` and calls mount() with the element's
// `data-mount-data`: the socket server's base URL (empty for the page's own
// host), the socket's path and the room. It opens the socket, joins the room,
// lists every line said in it, and sends the form's line as `say <room>
// <text>` instead of submitting the form. The element's `data-state` is
// `joined` once the room answers, which the kept browser test waits for.

export function mount(element, data) {
    const room = String(data?.room ?? 'lobby');
    const scheme = window.location.protocol === 'https:' ? 'wss:' : 'ws:';
    const base = data?.url ? String(data.url) : `${scheme}//${window.location.host}`;
    const socket = new WebSocket(`${base}${String(data?.path ?? '/ws/chat')}`);
    const log = element.querySelector('#chat-log');
    const form = element.querySelector('#chat-form');
    const input = element.querySelector('#chat-text');

    socket.addEventListener('open', () => socket.send(`join ${room}`));
    socket.addEventListener('message', (event) => {
        if (event.data === `joined ${room}`) {
            element.dataset.state = 'joined';

            return;
        }

        const line = document.createElement('li');
        line.textContent = String(event.data);
        log?.append(line);
    });
    socket.addEventListener('close', () => {
        element.dataset.state = 'closed';
    });

    const send = (event) => {
        event.preventDefault();
        const text = input?.value.trim() ?? '';

        if (text !== '' && socket.readyState === WebSocket.OPEN) {
            socket.send(`say ${room} ${text}`);
            input.value = '';
        }
    };

    form?.addEventListener('submit', send);

    return () => {
        form?.removeEventListener('submit', send);
        socket.close(1000, 'bye');
    };
}
