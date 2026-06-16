/**
 * ApiVault — Realtime Helper Module
 * WebSocket and Server-Sent Events connection management.
 */
window.RealtimeHelper = {

    /**
     * Connect to a WebSocket server.
     * @param {string} url - WebSocket URL (ws:// or wss://)
     * @param {Object} callbacks - { onOpen, onMessage, onClose, onError }
     * @param {Array} protocols - Optional sub-protocols
     * @returns {WebSocket} The WebSocket connection
     */
    connectWebSocket(url, callbacks = {}, protocols = []) {
        // Auto-convert http(s) to ws(s)
        let wsUrl = url;
        if (wsUrl.startsWith('https://')) {
            wsUrl = 'wss://' + wsUrl.substring(8);
        } else if (wsUrl.startsWith('http://')) {
            wsUrl = 'ws://' + wsUrl.substring(7);
        } else if (!wsUrl.startsWith('ws://') && !wsUrl.startsWith('wss://')) {
            wsUrl = 'ws://' + wsUrl;
        }

        const ws = protocols.length > 0
            ? new WebSocket(wsUrl, protocols)
            : new WebSocket(wsUrl);

        ws.onopen = (event) => {
            if (callbacks.onOpen) callbacks.onOpen(event);
        };

        ws.onmessage = (event) => {
            if (callbacks.onMessage) callbacks.onMessage(event);
        };

        ws.onclose = (event) => {
            if (callbacks.onClose) callbacks.onClose(event);
        };

        ws.onerror = (event) => {
            if (callbacks.onError) callbacks.onError(event);
        };

        return ws;
    },

    /**
     * Send a message through a WebSocket connection.
     * @param {WebSocket} ws - The WebSocket connection
     * @param {string} data - Message to send
     * @returns {boolean} Success status
     */
    sendMessage(ws, data) {
        if (!ws || ws.readyState !== WebSocket.OPEN) {
            return false;
        }
        ws.send(data);
        return true;
    },

    /**
     * Disconnect a WebSocket connection.
     * @param {WebSocket} ws - The WebSocket connection
     * @param {number} code - Close code (default 1000 = normal)
     * @param {string} reason - Close reason
     */
    disconnectWebSocket(ws, code = 1000, reason = 'User disconnected') {
        if (ws && ws.readyState !== WebSocket.CLOSED && ws.readyState !== WebSocket.CLOSING) {
            ws.close(code, reason);
        }
    },

    /**
     * Connect to a Server-Sent Events stream.
     * @param {string} url - SSE endpoint URL
     * @param {Object} callbacks - { onOpen, onMessage, onError, onEvent }
     * @param {Object} options - { withCredentials }
     * @returns {EventSource} The EventSource connection
     */
    connectSSE(url, callbacks = {}, options = {}) {
        const eventSource = new EventSource(url, {
            withCredentials: options.withCredentials || false
        });

        eventSource.onopen = (event) => {
            if (callbacks.onOpen) callbacks.onOpen(event);
        };

        eventSource.onmessage = (event) => {
            if (callbacks.onMessage) callbacks.onMessage(event);
        };

        eventSource.onerror = (event) => {
            if (callbacks.onError) callbacks.onError(event);
        };

        // Listen for named events if provided
        if (options.eventNames && Array.isArray(options.eventNames)) {
            options.eventNames.forEach(name => {
                eventSource.addEventListener(name, (event) => {
                    if (callbacks.onEvent) callbacks.onEvent(name, event);
                });
            });
        }

        return eventSource;
    },

    /**
     * Disconnect an SSE connection.
     * @param {EventSource} eventSource
     */
    disconnectSSE(eventSource) {
        if (eventSource && eventSource.readyState !== EventSource.CLOSED) {
            eventSource.close();
        }
    },

    /**
     * Format a message for display.
     * Attempts to parse as JSON for pretty-printing.
     * @param {string} data - Raw message data
     * @returns {{ formatted: string, isJson: boolean }}
     */
    formatMessage(data) {
        if (typeof data !== 'string') {
            data = String(data);
        }

        // Try to parse as JSON
        try {
            const parsed = JSON.parse(data);
            return {
                formatted: JSON.stringify(parsed, null, 2),
                isJson: true
            };
        } catch (e) {
            return {
                formatted: data,
                isJson: false
            };
        }
    },

    /**
     * Format timestamp for message log.
     * @param {Date} date
     * @returns {string} HH:MM:SS.mmm format
     */
    formatTimestamp(date) {
        const d = date || new Date();
        const h = String(d.getHours()).padStart(2, '0');
        const m = String(d.getMinutes()).padStart(2, '0');
        const s = String(d.getSeconds()).padStart(2, '0');
        const ms = String(d.getMilliseconds()).padStart(3, '0');
        return `${h}:${m}:${s}.${ms}`;
    },

    /**
     * Calculate message size in bytes.
     * @param {string} data
     * @returns {string} Formatted size
     */
    formatSize(data) {
        if (!data) return '0 B';
        const bytes = new Blob([data]).size;
        if (bytes < 1024) return bytes + ' B';
        if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
        return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
    },

    /**
     * Get WebSocket ready state as text.
     * @param {number} state
     * @returns {string}
     */
    readyStateText(state) {
        switch (state) {
            case 0: return 'Connecting';
            case 1: return 'Connected';
            case 2: return 'Closing';
            case 3: return 'Closed';
            default: return 'Unknown';
        }
    },

    /**
     * Get WebSocket close code description.
     * @param {number} code
     * @returns {string}
     */
    closeCodeDescription(code) {
        const codes = {
            1000: 'Normal Closure',
            1001: 'Going Away',
            1002: 'Protocol Error',
            1003: 'Unsupported Data',
            1005: 'No Status Received',
            1006: 'Abnormal Closure',
            1007: 'Invalid Payload',
            1008: 'Policy Violation',
            1009: 'Message Too Big',
            1010: 'Missing Extension',
            1011: 'Internal Error',
            1012: 'Service Restart',
            1013: 'Try Again Later',
            1015: 'TLS Handshake Failed'
        };
        return codes[code] || `Code ${code}`;
    }
};
