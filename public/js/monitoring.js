/**
 * ApiVault — Monitoring Helper Module
 * Canvas-based charts for uptime and latency visualization.
 */
window.MonitoringHelper = {

    /**
     * Draw an uptime bar chart on a canvas element.
     * Each bar represents a check: green=success, red=failure.
     * @param {HTMLCanvasElement} canvas
     * @param {Array} checks - Array of { is_success, checked_at }
     */
    drawUptimeBar(canvas, checks) {
        if (!canvas || !checks.length) return;
        const ctx = canvas.getContext('2d');
        const w = canvas.width = canvas.offsetWidth * 2;
        const h = canvas.height = canvas.offsetHeight * 2;
        ctx.scale(2, 2);
        const dw = canvas.offsetWidth;
        const dh = canvas.offsetHeight;
        ctx.clearRect(0, 0, dw, dh);

        const barCount = Math.min(checks.length, 90);
        const recentChecks = checks.slice(-barCount);
        const gap = 1;
        const barWidth = Math.max(2, (dw - (barCount - 1) * gap) / barCount);

        recentChecks.forEach((check, i) => {
            const x = i * (barWidth + gap);
            ctx.fillStyle = check.is_success ? '#22c55e' : '#ef4444';
            ctx.beginPath();
            ctx.roundRect(x, 2, barWidth, dh - 4, 1);
            ctx.fill();
        });
    },

    /**
     * Draw a latency sparkline on a canvas element.
     * @param {HTMLCanvasElement} canvas
     * @param {Array} checks - Array of { response_time_ms }
     * @param {string} color - Line color
     */
    drawLatencySparkline(canvas, checks, color = '#8b5cf6') {
        if (!canvas || !checks.length) return;
        const ctx = canvas.getContext('2d');
        const w = canvas.width = canvas.offsetWidth * 2;
        const h = canvas.height = canvas.offsetHeight * 2;
        ctx.scale(2, 2);
        const dw = canvas.offsetWidth;
        const dh = canvas.offsetHeight;
        ctx.clearRect(0, 0, dw, dh);

        const values = checks.map(c => c.response_time_ms);
        const max = Math.max(...values) || 1;
        const min = Math.min(...values) || 0;
        const range = max - min || 1;

        const padding = 4;
        const chartH = dh - padding * 2;
        const stepX = (dw - padding * 2) / Math.max(values.length - 1, 1);

        // Fill gradient
        const gradient = ctx.createLinearGradient(0, 0, 0, dh);
        gradient.addColorStop(0, color + '30');
        gradient.addColorStop(1, color + '05');

        ctx.beginPath();
        ctx.moveTo(padding, dh);
        values.forEach((v, i) => {
            const x = padding + i * stepX;
            const y = padding + chartH - ((v - min) / range) * chartH;
            if (i === 0) ctx.moveTo(x, y);
            else ctx.lineTo(x, y);
        });
        // Close for fill
        ctx.lineTo(padding + (values.length - 1) * stepX, dh);
        ctx.lineTo(padding, dh);
        ctx.fillStyle = gradient;
        ctx.fill();

        // Line
        ctx.beginPath();
        values.forEach((v, i) => {
            const x = padding + i * stepX;
            const y = padding + chartH - ((v - min) / range) * chartH;
            if (i === 0) ctx.moveTo(x, y);
            else ctx.lineTo(x, y);
        });
        ctx.strokeStyle = color;
        ctx.lineWidth = 1.5;
        ctx.lineJoin = 'round';
        ctx.stroke();
    },

    /**
     * Draw a detailed latency chart with axes labels.
     * @param {HTMLCanvasElement} canvas
     * @param {Array} checks - Array of { response_time_ms, checked_at, is_success }
     */
    drawDetailedLatencyChart(canvas, checks) {
        if (!canvas || !checks.length) return;
        const ctx = canvas.getContext('2d');
        const w = canvas.width = canvas.offsetWidth * 2;
        const h = canvas.height = canvas.offsetHeight * 2;
        ctx.scale(2, 2);
        const dw = canvas.offsetWidth;
        const dh = canvas.offsetHeight;
        ctx.clearRect(0, 0, dw, dh);

        const leftPad = 50;
        const rightPad = 16;
        const topPad = 16;
        const bottomPad = 30;
        const chartW = dw - leftPad - rightPad;
        const chartH = dh - topPad - bottomPad;

        const values = checks.map(c => c.response_time_ms);
        const max = Math.max(...values) * 1.1 || 100;

        // Grid lines
        ctx.strokeStyle = '#ffffff10';
        ctx.lineWidth = 0.5;
        ctx.font = '9px system-ui';
        ctx.fillStyle = '#ffffff40';
        ctx.textAlign = 'right';
        for (let i = 0; i <= 4; i++) {
            const y = topPad + (i / 4) * chartH;
            const val = Math.round(max - (i / 4) * max);
            ctx.beginPath();
            ctx.moveTo(leftPad, y);
            ctx.lineTo(leftPad + chartW, y);
            ctx.stroke();
            ctx.fillText(val + 'ms', leftPad - 6, y + 3);
        }

        // Data points
        const stepX = chartW / Math.max(checks.length - 1, 1);

        // Fill
        const gradient = ctx.createLinearGradient(0, topPad, 0, topPad + chartH);
        gradient.addColorStop(0, '#8b5cf630');
        gradient.addColorStop(1, '#8b5cf605');
        ctx.beginPath();
        ctx.moveTo(leftPad, topPad + chartH);
        checks.forEach((c, i) => {
            const x = leftPad + i * stepX;
            const y = topPad + chartH - (c.response_time_ms / max) * chartH;
            ctx.lineTo(x, y);
        });
        ctx.lineTo(leftPad + (checks.length - 1) * stepX, topPad + chartH);
        ctx.closePath();
        ctx.fillStyle = gradient;
        ctx.fill();

        // Line
        ctx.beginPath();
        checks.forEach((c, i) => {
            const x = leftPad + i * stepX;
            const y = topPad + chartH - (c.response_time_ms / max) * chartH;
            if (i === 0) ctx.moveTo(x, y);
            else ctx.lineTo(x, y);
        });
        ctx.strokeStyle = '#8b5cf6';
        ctx.lineWidth = 1.5;
        ctx.lineJoin = 'round';
        ctx.stroke();

        // Dots for failures
        checks.forEach((c, i) => {
            if (!c.is_success) {
                const x = leftPad + i * stepX;
                const y = topPad + chartH - (c.response_time_ms / max) * chartH;
                ctx.beginPath();
                ctx.arc(x, y, 3, 0, Math.PI * 2);
                ctx.fillStyle = '#ef4444';
                ctx.fill();
            }
        });

        // Time labels
        ctx.fillStyle = '#ffffff30';
        ctx.textAlign = 'center';
        ctx.font = '8px system-ui';
        const labelCount = Math.min(6, checks.length);
        for (let i = 0; i < labelCount; i++) {
            const idx = Math.floor(i * (checks.length - 1) / Math.max(labelCount - 1, 1));
            const x = leftPad + idx * stepX;
            const d = new Date(checks[idx].checked_at);
            ctx.fillText(d.getHours().toString().padStart(2, '0') + ':' + d.getMinutes().toString().padStart(2, '0'), x, topPad + chartH + 16);
        }
    },

    /**
     * Draw uptime percentage donut.
     * @param {HTMLCanvasElement} canvas
     * @param {number} percentage - 0-100
     */
    drawUptimeDonut(canvas, percentage) {
        if (!canvas) return;
        const ctx = canvas.getContext('2d');
        const w = canvas.width = canvas.offsetWidth * 2;
        const h = canvas.height = canvas.offsetHeight * 2;
        ctx.scale(2, 2);
        const dw = canvas.offsetWidth;
        const dh = canvas.offsetHeight;
        ctx.clearRect(0, 0, dw, dh);

        const cx = dw / 2;
        const cy = dh / 2;
        const r = Math.min(cx, cy) - 4;
        const lineWidth = 6;

        // Background ring
        ctx.beginPath();
        ctx.arc(cx, cy, r, 0, Math.PI * 2);
        ctx.strokeStyle = '#ffffff10';
        ctx.lineWidth = lineWidth;
        ctx.stroke();

        // Progress ring
        const angle = (percentage / 100) * Math.PI * 2;
        ctx.beginPath();
        ctx.arc(cx, cy, r, -Math.PI / 2, -Math.PI / 2 + angle);
        ctx.strokeStyle = percentage >= 99 ? '#22c55e' : percentage >= 95 ? '#eab308' : '#ef4444';
        ctx.lineWidth = lineWidth;
        ctx.lineCap = 'round';
        ctx.stroke();

        // Percentage text
        ctx.fillStyle = '#ffffff';
        ctx.font = 'bold 14px system-ui';
        ctx.textAlign = 'center';
        ctx.textBaseline = 'middle';
        ctx.fillText(percentage + '%', cx, cy);
    },

    /**
     * Format interval for display.
     */
    formatInterval(minutes) {
        if (minutes < 60) return minutes + 'min';
        return (minutes / 60) + 'hr';
    },

    /**
     * Format latency for display.
     */
    formatLatency(ms) {
        if (ms < 1000) return Math.round(ms) + 'ms';
        return (ms / 1000).toFixed(2) + 's';
    },

    /**
     * Get status color class.
     */
    statusColor(percentage) {
        if (percentage >= 99) return 'text-green-400';
        if (percentage >= 95) return 'text-yellow-400';
        return 'text-red-400';
    },

    /**
     * Get status bg color class.
     */
    statusBg(percentage) {
        if (percentage >= 99) return 'bg-green-400';
        if (percentage >= 95) return 'bg-yellow-400';
        return 'bg-red-400';
    }
};
