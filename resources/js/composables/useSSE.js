import { ref, onUnmounted } from 'vue';

export function useSSE(url, onMessage) {
    const connected = ref(false);
    const error = ref(null);
    let eventSource = null;

    function connect() {
        const token = localStorage.getItem('token');
        const fullUrl = `${url}?token=${token}`;

        eventSource = new EventSource(fullUrl);

        eventSource.onopen = () => {
            connected.value = true;
            error.value = null;
        };

        eventSource.onmessage = (event) => {
            try {
                const data = JSON.parse(event.data);
                onMessage(data);
            } catch (e) {
                console.error('SSE parse error:', e);
            }
        };

        eventSource.onerror = (e) => {
            connected.value = false;
            error.value = 'Connection lost. Retrying...';
            // EventSource akan auto-reconnect
        };
    }

    function disconnect() {
        if (eventSource) {
            eventSource.close();
            connected.value = false;
        }
    }

    // Auto disconnect saat component unmount
    onUnmounted(disconnect);

    return { connected, error, connect, disconnect };
}
