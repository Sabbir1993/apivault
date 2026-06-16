/**
 * FullCheckEngine.js
 * Client-side auditing engine for Speed, SEO, Orientation, and Network.
 */

class FullCheckEngine {
    constructor() {
        this.results = {
            runtime: { score: 100, metrics: { errors: [] } },
            macro: { score: 100, metrics: { errors: [] } },
            ui: { score: 100, metrics: { errors: [] } },
            performance: { score: 0, metrics: {} },
            seo: { score: 0, metrics: {} },
            orientation: { score: 0, metrics: {} },
            network: { score: 0, metrics: {} },
            accessibility: { score: 0, metrics: {} },
            bestPractices: { score: 0, metrics: {} },
            security: { score: 0, metrics: {} },
            technologies: { score: 100, metrics: {} },
            uxContent: { score: 100, metrics: {} },
            overall: 0
        };
    }

    logQAError(category, issue, fix) {
        if (!this.results[category]) {
            this.results[category] = { score: 100, metrics: { errors: [] } };
        }
        this.results[category].score = Math.max(0, this.results[category].score - 15);
        if (!this.results[category].metrics) this.results[category].metrics = {};
        if (!this.results[category].metrics.errors) this.results[category].metrics.errors = [];
        this.results[category].metrics.errors.push({ issue, fix });
    }

    async runAll(url, options = { device: 'desktop', throttling: 'none', headers: {}, interactive: false, disableCache: false, macro: null }, onProgress = null) {
        console.log(`Starting Full Check for: ${url} (Interactive: ${options.interactive})`);
        this.options = options;
        this.onProgress = onProgress;

        const reportProgress = (phase, status) => {
            if (this.onProgress) this.onProgress({ phase, status });
        };

        const throttlingDelays = { 'none': 0, 'fast3g': 1500, 'slow3g': 4000 };
        const simulatedDelay = throttlingDelays[options.throttling] || 0;

        reportProgress('INITIALIZING', 'Preparing environment...');

        // Use existing iframe if provided in options (for live view)
        const iframe = options.existingIframe || document.createElement('iframe');
        if (!options.existingIframe) {
            iframe.style.display = 'none';
        }

        if (options.device === 'mobile') {
            iframe.style.width = '375px';
            iframe.style.height = '667px';
        } else {
            iframe.style.width = '100%';
            iframe.style.height = '100%';
        }

        // Cache Bypass
        let finalUrl = url;
        if (options.disableCache) {
            const separator = finalUrl.includes('?') ? '&' : '?';
            finalUrl += `${separator}_fail_cache=${Date.now()}`;
        }

        // Interactive Mode: Load but wait for user signal
        if (options.interactive) {
            iframe.src = finalUrl;
            if (!options.existingIframe) document.body.appendChild(iframe);

            reportProgress('WAITING_FOR_USER', 'Waiting for manual navigation...');

            return new Promise((resolve, reject) => {
                // We attach a global handler that the UI will call when user clicks "Start Analysis"
                window.__startFullCheckAnalysis = async () => {
                    try {
                        const startTime = performance.now();
                        reportProgress('LOADING', 'Starting analysis on current page...');
                        const result = await this._performAudit(iframe, simulatedDelay, reportProgress, url, startTime);
                        resolve(result);
                    } catch (e) {
                        console.error("FullCheckEngine Error:", e);
                        reject(e);
                    }
                };
            });
        }

        // Standard Auto-Run
        iframe.src = finalUrl;
        if (!options.existingIframe) document.body.appendChild(iframe);

        return new Promise(async (resolve) => {
            const startTime = performance.now();

            // Safety Timeout for onload
            const loadTimeout = setTimeout(async () => {
                console.warn("FullCheckEngine: Load timeout, attempting immediate audit...");
                const result = await this._performAudit(iframe, simulatedDelay, reportProgress, url, startTime);
                resolve(result);
            }, 10000);

            iframe.onload = async () => {
                clearTimeout(loadTimeout);
                const result = await this._performAudit(iframe, simulatedDelay, reportProgress, url, startTime);
                resolve(result);
            };
        });
    }



    async _performAudit(iframe, simulatedDelay, reportProgress, originalUrl, startTime = performance.now()) {
        const win = iframe.contentWindow;
        let doc = null;
        try {
            doc = iframe.contentDocument || win.document;
        } catch (e) {
            doc = null; // CORS
        }

        // Native Bypass if CORS blocked or Frame-Refused
        if ((!doc || (doc && doc.body && doc.body.innerHTML.length < 50)) && window.apiVaultNative) {
            console.log("FullCheckEngine: Attempting Native Bypass for", originalUrl);
            try {
                const response = await window.apiVaultNative.sendRequest({
                    method: 'GET',
                    url: originalUrl,
                    headers: this.options?.headers || {}
                });

                if (response.data) {
                    // Inject <base> tag to help relative links/assets load
                    const baseTag = `<base href="${originalUrl}">`;
                    let htmlWithBase = response.data;
                    if (htmlWithBase.includes('<head>')) {
                        htmlWithBase = htmlWithBase.replace('<head>', `<head>${baseTag}`);
                    } else if (htmlWithBase.includes('<html>')) {
                        htmlWithBase = htmlWithBase.replace('<html>', `<html><head>${baseTag}</head>`);
                    } else {
                        htmlWithBase = baseTag + htmlWithBase;
                    }

                    // Force the content into the iframe visually
                    iframe.srcdoc = htmlWithBase;

                    // Wait for srcdoc to render
                    await new Promise(r => setTimeout(r, 800));

                    doc = iframe.contentDocument || iframe.contentWindow.document;
                    console.log("FullCheckEngine: Native Bypass Successful via srcdoc, Doc length:", response.data.length);
                } else {
                    console.warn("FullCheckEngine: Native Response had no data");
                    reportProgress('load_warning', 'Native bypass returned empty data');
                }
            } catch (err) {
                console.error("FullCheckEngine: Native bypass failed", err);
                reportProgress('load_warning', 'Native bypass failed: ' + err.message);
            }
        }

        // QA: Error Interception (Wrapped in try-catch for Cross-Origin safety)
        if (win) {
            try {
                // Check if we have access to the frame's window object
                const _accessCheck = win.location.href;

                win.onerror = (message, source, lineno, colno, error) => {
                    let fix = "Check the console for stack traces and verify variable initialization.";
                    if (message && message.toString().includes('is not defined')) fix = "Ensure the script defining this variable is loaded before it is used.";
                    if (message && message.toString().includes('null')) fix = "Add null checks before accessing object properties (e.g., use optional chaining obj?.prop).";
                    this.logQAError('runtime', `JS Crash: ${message} at ${source}:${lineno}`, fix);
                };

                win.addEventListener('unhandledrejection', (event) => {
                    this.logQAError('runtime', `Promise Rejection: ${event.reason}`, "Ensure all async calls and Promises have a .catch() block or use try/catch in async functions.");
                });

                // QA: API Interception
                const originalFetch = win.fetch;
                if (originalFetch) {
                    win.fetch = async (...args) => {
                        const reqStartTime = performance.now();
                        try {
                            const response = await originalFetch(...args);
                            const duration = performance.now() - reqStartTime;

                            if (!response.ok) {
                                let fix = "Verify the API endpoint URL and ensure the backend service is running.";
                                if (response.status === 401 || response.status === 403) fix = "Check authentication tokens/cookies sent with the request.";
                                if (response.status >= 500) fix = "Check backend server logs for crashes or unhandled exceptions.";
                                this.logQAError('network', `API Error (${response.status}): ${args[0]}`, fix);
                            } else if (duration > 3000) {
                                this.logQAError('network', `Slow API (${duration.toFixed(0)}ms): ${args[0]}`, "Optimize backend DB queries, add caching, or use CDN edge caching.");
                            }
                            return response;
                        } catch (error) {
                            this.logQAError('network', `API Failed: ${args[0]} - ${error.message}`, "Check if the API server is down, blocked by CORS, or if the client lost network connection.");
                            throw error;
                        }
                    };
                }
            } catch (e) {
                console.warn("FullCheckEngine: QA Error Interception blocked by Cross-Origin policy. Depth of audit may be reduced.");
            }
        }

        // Long Task Tracking during Simulation
        let totalBlockingTime = 0;
        const observer = new PerformanceObserver((list) => {
            list.getEntries().forEach(entry => {
                totalBlockingTime += entry.duration;
            });
        });

        try {
            observer.observe({ entryTypes: ['longtask'] });
        } catch (e) {
            console.warn('LongTask observer not supported or restricted.');
        }

        // Visual Simulation: Scrolling & Macros
        if (win && doc) {
            if (this.options.macro && Array.isArray(this.options.macro) && this.options.macro.length > 0) {
                reportProgress('MACRO', 'Executing automated user journey...');
                await this.executeMacro(win, doc, this.options.macro);
            }

            reportProgress('ANALYZING', 'Analyzing Visual Layout...');
            try {
                win.scrollTo({ top: 500, behavior: 'smooth' });
                await new Promise(r => setTimeout(r, 800));
                win.scrollTo({ top: 0, behavior: 'smooth' });
                await new Promise(r => setTimeout(r, 500));
            } catch (e) { }
        }

        observer.disconnect();

        reportProgress('PERFORMANCE', 'Measuring boot timings...');
        const loadTime = (performance.now() - startTime) + simulatedDelay;
        await this.checkPerformance(originalUrl, loadTime, win, doc, totalBlockingTime);

        reportProgress('SEO', 'Evaluating search optimization...');
        await this.checkSEO(doc);

        reportProgress('UI_CHECK', 'Testing layout resilience...');
        await this.checkOrientation(doc);

        reportProgress('QA_UI', 'Checking clickability and bloat...');
        await this.checkClickability(doc);
        await this.checkDOMBloat(doc, win);

        reportProgress('ACCESSIBILITY', 'Verifying high-contrast & accessibility...');
        await this.checkAccessibility(doc);

        reportProgress('BEST_PRACTICES', 'Auditing security & standards...');
        await this.checkBestPractices(win, doc, originalUrl);
        await this.checkAssetHealth(doc, win);

        reportProgress('CONNECTIVITY', 'Testing network bottlenecks...');
        const throttling = this.options ? this.options.throttling : 'none';
        await this.checkNetwork(throttling);

        reportProgress('SECURITY', 'Analyzing security headers (Native)...');
        await this.checkSecurityHeaders(originalUrl);

        reportProgress('LINKS', 'Checking for broken links...');
        await this.checkBrokenLinks(doc);

        reportProgress('MODERN_WEB', 'Analyzing Tech Stack, PWA, and Eco-Impact...');
        await this.checkModernStandards(win, doc);

        reportProgress('UX_CONTENT', 'Auditing UX, Privacy, and Content...');
        await this.checkUXContent(doc);
        await this.checkContentQuality(doc);

        reportProgress('COMPLETED', 'Finalizing report...');
        this.calculateOverallScore();

        if (!this.options.existingIframe && document.body.contains(iframe)) {
            document.body.removeChild(iframe);
        }
        return this.results;
    }

    async executeMacro(win, doc, macroScript) {
        for (const step of macroScript) {
            const el = doc.querySelector(step.target);
            if (!el && step.action !== 'wait') {
                this.logQAError('macro', `Journey Step failed: Could not find ${step.target}`, `Verify that the selector exists on the page. Ensure previous steps completed loading or add a 'wait' step.`);
                break; // Stop execution
            }

            if (step.action === 'click') {
                el.click();
                await new Promise(r => setTimeout(r, 500)); // wait for UI reaction
            }
            else if (step.action === 'type') {
                el.value = step.value;
                el.dispatchEvent(new Event('input', { bubbles: true }));
                el.dispatchEvent(new Event('change', { bubbles: true }));
            }
            else if (step.action === 'wait') {
                await new Promise(r => setTimeout(r, step.value || 1000));
            }
            else if (step.action === 'assert') {
                if (!doc.body.innerText.includes(step.value)) {
                    this.logQAError('macro', `Assertion failed: Text '${step.value}' not found`, `The expected outcome did not occur. Check if an API call failed or if the UI state didn't update correctly.`);
                }
            }
        }
    }

    async checkClickability(doc) {
        if (!doc) return;
        const buttons = doc.querySelectorAll('button, a.btn, input[type="submit"]');

        buttons.forEach(btn => {
            const rect = btn.getBoundingClientRect();
            if (rect.width === 0 || rect.height === 0) return;

            const centerX = rect.left + rect.width / 2;
            const centerY = rect.top + rect.height / 2;

            const topElement = doc.elementFromPoint(centerX, centerY);
            if (topElement && !btn.contains(topElement) && topElement !== btn) {
                this.logQAError('ui', `Unclickable element: ${btn.innerText || btn.id} is covered by <${topElement.tagName.toLowerCase()}>`, `Adjust the z-index of the button or verify if a transparent modal/overlay is failing to hide.`);
            }
        });
    }

    async checkDOMBloat(doc, win) {
        if (!doc) return;
        const totalElements = doc.querySelectorAll('*').length;
        if (totalElements > 1500) {
            this.logQAError('ui', `DOM Bloat: Document has ${totalElements} elements (>1500 limit)`, `Implement virtualization/infinite scroll for long lists and remove hidden off-screen DOM nodes.`);
        }

        try {
            if (win && win.performance && win.performance.memory) {
                const usedMB = win.performance.memory.usedJSHeapSize / (1024 * 1024);
                if (usedMB > 50) {
                    this.logQAError('runtime', `High Memory Usage: ${usedMB.toFixed(1)}MB JS Heap`, `Check for un-detached event listeners or uncleared setIntervals/Timeouts.`);
                }
            }
        } catch (e) { }
    }

    async checkPerformance(url, loadTime, win, doc, jitter = 0) {
        // Lighthouse v10 Calibration: Adaptive Baseline
        // heavily dependent on throttling mode
        const throttling = this.options.throttling || 'none';
        let baseline = 1000;

        // Adjust baseline based on expected network latency
        if (throttling === 'fast3g') baseline = 2500; // 1.5s delay + 1.5s load
        if (throttling === 'slow3g') baseline = 5000; // 4s delay + 2s load

        let score = 100;

        if (loadTime > baseline) {
            const extraTime = loadTime - baseline;
            const penalty = Math.floor(extraTime / 500) * 10; // Slightly reduced penalty slope
            score -= penalty;
        }

        // Additional penalty for cross-origin (estimated data only)
        if (!doc) score -= 10;

        // Jitter Penalty (Interaction Lag)
        if (jitter > 150) {
            score -= 15; // Significant lag detected during simulation
        }

        const metrics = {
            loadTime: `${loadTime.toFixed(2)}ms`,
            jitter: `${jitter.toFixed(2)}ms`,
            isFidled: !!doc,
            device: this.options.device
        };

        try {
            if (win && win.performance) {
                // Navigation Timings
                const timing = win.performance.getEntriesByType('navigation')[0];
                if (timing && doc) {
                    const fetchStart = timing.fetchStart;
                    metrics.domReady = `${(timing.domContentLoadedEventStart - fetchStart).toFixed(2)}ms`;
                    metrics.fullyLoaded = `${(timing.loadEventEnd - fetchStart).toFixed(2)}ms`;
                    metrics.firstContentfulPaint = `${(timing.domContentLoadedEventStart - fetchStart).toFixed(2)}ms`; // Estimating FCP

                    // Delay after initial HTML ready
                    const lateDelay = timing.loadEventEnd - timing.domContentLoadedEventStart;
                    if (lateDelay > 1500) {
                        score -= 10;
                        metrics.lateArrivalDelay = `${lateDelay.toFixed(2)}ms`;
                    }
                }

                // Resource Timings (Slow Asset Detection & Stats)
                const resources = win.performance.getEntriesByType('resource');
                const slowAssets = [];
                const lateArrivals = [];
                const assetStats = {
                    totalCount: resources.length,
                    totalSize: 0,
                    breakdown: { js: 0, css: 0, img: 0, font: 0, other: 0 }
                };
                const dclTime = timing ? (timing.domContentLoadedEventStart - timing.fetchStart) : 0;

                resources.forEach(res => {
                    // Slow Asset (> 200ms)
                    if (res.duration > 200) {
                        slowAssets.push({
                            name: res.name.split('/').pop() || res.name,
                            type: res.initiatorType,
                            duration: `${res.duration.toFixed(2)}ms`
                        });
                        score -= 2;
                    }

                    // Late Arrival (Started after DOM was ready)
                    if (dclTime > 0 && res.startTime > dclTime) {
                        lateArrivals.push({
                            name: res.name.split('/').pop() || res.name,
                            startTime: `${res.startTime.toFixed(2)}ms`
                        });
                    }

                    // Asset Breakdown
                    const size = res.transferSize || 0;
                    assetStats.totalSize += size;

                    const ext = res.name.split('.').pop().toLowerCase();
                    if (res.initiatorType === 'script' || ext === 'js') assetStats.breakdown.js += size;
                    else if (res.initiatorType === 'link' || res.initiatorType === 'css' || ext === 'css') assetStats.breakdown.css += size;
                    else if (res.initiatorType === 'img' || ext === 'png' || ext === 'jpg' || ext === 'jpeg' || ext === 'webp' || ext === 'svg') assetStats.breakdown.img += size;
                    else if (res.initiatorType === 'font' || ext === 'woff' || ext === 'woff2' || ext === 'ttf') assetStats.breakdown.font += size;
                    else assetStats.breakdown.other += size;
                });

                metrics.slowAssets = slowAssets;
                metrics.lateArrivals = lateArrivals.slice(0, 5); // Just top 5
                metrics.assetStats = assetStats;
            }
        } catch (e) {
            console.warn('Could not access live performance metrics due to CORS. Using load time only.');
        }

        this.results.performance = {
            score: Math.max(0, score),
            metrics: metrics
        };
    }

    async checkSEO(doc) {
        let score = 100;
        const issues = [];
        const metrics = {};

        if (!doc) {
            this.results.seo = { score: 40, metrics: { status: 'CROSS_ORIGIN_RESTRICTED' } };
            return;
        }

        // Title: Critical
        if (!doc.title || doc.title.length < 5) {
            score -= 25;
            issues.push('Document does not have a unique, descriptive title [CRITICAL]');
        }

        // Meta Description: High
        const desc = doc.querySelector('meta[name="description"]');
        if (!desc || !desc.content) {
            score -= 20;
            issues.push('Missing Meta Description for search snippets [HIGH]');
        }

        // H1 tag check: High
        const h1s = doc.querySelectorAll('h1');
        if (h1s.length === 0) {
            score -= 20;
            issues.push('Page lacks a top-level H1 heading [HIGH]');
        } else if (h1s.length > 1) {
            score -= 10;
            issues.push('Multiple H1 headings found; recommendation is one per page');
        }

        // Canonical: Medium
        if (!doc.querySelector('link[rel="canonical"]')) {
            score -= 15;
            issues.push('Missing Canonical link to prevent duplicate content indexing');
        }

        // Robots: Low
        if (!doc.querySelector('meta[name="robots"]')) {
            score -= 10;
            issues.push('Ensure robots meta tag is present (recommended)');
        }

        metrics.title = doc.title;
        metrics.issues = issues;

        this.results.seo = { score: Math.max(0, score), metrics };
    }

    async checkAccessibility(doc) {
        let score = 100;
        const issues = [];

        if (!doc) {
            this.results.accessibility = { score: 40, metrics: { status: 'CROSS_ORIGIN_RESTRICTED' } };
            return;
        }

        // [lang]: High
        if (!doc.documentElement.lang) {
            score -= 20;
            issues.push('<html> element missing [lang] attribute');
        }

        // Image [alt]: High
        const images = doc.querySelectorAll('img');
        let noAlt = 0;
        images.forEach(img => { if (!img.alt) noAlt++; });
        if (noAlt > 0) {
            score -= (noAlt * 10); // Cumulative penalty up to 30
            issues.push(`${noAlt} images are missing alternative text [alt]`);
        }

        // Accessible names for buttons/links: Critical
        const interactives = doc.querySelectorAll('button, a:not([href])');
        let noName = 0;
        interactives.forEach(el => { if (!el.innerText && !el.getAttribute('aria-label')) noName++; });
        if (noName > 0) {
            score -= 25;
            issues.push(`${noName} interactive elements lack accessible names`);
        }

        // Heading order: Medium
        const headings = doc.querySelectorAll('h1, h2, h3, h4, h5, h5, h6');
        let disordered = false;
        let lastLevel = 0;
        headings.forEach(h => {
            const level = parseInt(h.tagName[1]);
            if (level > lastLevel + 1 && lastLevel !== 0) disordered = true;
            lastLevel = level;
        });
        if (disordered) {
            score -= 15;
            issues.push('Heading levels do not follow a sequentially descending order');
        }

        this.results.accessibility = { score: Math.max(0, score), metrics: { issues } };
    }

    async checkBestPractices(win, doc, itemUrl) {
        let score = 100;
        const issues = [];
        const metrics = {
            https: 'Checked',
            doctype: 'Checked',
            viewport: 'Checked',
            charset: 'Checked'
        };

        if (!doc) {
            this.results.bestPractices = { score: 40, metrics: { status: 'CROSS_ORIGIN_RESTRICTED' } };
            return;
        }

        // HTTPS: Critical
        try {
            const protocol = itemUrl ? new URL(itemUrl).protocol : (win ? win.location.protocol : '');
            if (protocol !== 'https:') {
                score -= 30;
                issues.push('Site does not use HTTPS protocol [CRITICAL]');
                metrics.https = 'Failed';
            } else {
                metrics.https = 'HTTPS';
            }
        } catch (e) {
            metrics.https = 'Unknown (CORS)';
        }

        // Doctype: High
        if (!doc.doctype) {
            score -= 20;
            issues.push('Page lacks a valid HTML doctype');
            metrics.doctype = 'Missing';
        } else {
            metrics.doctype = 'HTML5';
        }

        // Viewport: Critical
        if (!doc.querySelector('meta[name="viewport"]')) {
            score -= 30;
            issues.push('Lacks a viewport meta tag for mobile responsiveness');
            metrics.viewport = 'Missing';
        } else {
            metrics.viewport = 'Optimized';
        }

        // Charset: Medium
        if (!doc.querySelector('meta[charset]') && !doc.querySelector('meta[http-equiv="Content-Type"]')) {
            score -= 15;
            issues.push('Character encoding is not declared');
            metrics.charset = 'Missing';
        } else {
            metrics.charset = 'UTF-8';
        }

        metrics.issues = issues;
        this.results.bestPractices = { score: Math.max(0, score), metrics: metrics };
    }

    async checkOrientation(doc) {
        if (!doc) {
            this.results.orientation = { score: 50, metrics: { status: 'CROSS_ORIGIN_RESTRICTED' } };
            return;
        }

        let score = 100;
        const issues = [];
        const metrics = {
            deviceTested: this.options.device === 'mobile' ? 'Mobile' : 'Desktop',
            layout: 'Fluid'
        };

        // We check for viewport settings
        const viewport = doc.querySelector('meta[name="viewport"]');
        if (!viewport) {
            score -= 30;
            issues.push('No viewport meta tag found to control layout');
            metrics.layout = 'Static';
        }

        // If it's a mobile audit, check if the content width matches the simulated scale
        if (this.options.device === 'mobile') {
            if (doc.documentElement.scrollWidth > 400) { // Slight buffer
                score -= 20;
                issues.push('Horizontal overflow detected on Mobile (viewport leak)');
                metrics.scroll = 'Horizontal Leak';
            } else {
                metrics.scroll = 'No Overflow';
            }
        }

        metrics.issues = issues;
        this.results.orientation = { score: Math.max(0, score), metrics };
    }

    async checkNetwork(throttling = 'none') {
        const conn = navigator.connection || navigator.mozConnection || navigator.webkitConnection;
        let score = 100;
        const issues = [];
        const metrics = {
            simulatedThrottling: throttling === 'none' ? 'None' : throttling.toUpperCase(),
            type: conn ? conn.effectiveType.toUpperCase() : 'Unknown'
        };

        if (conn) {
            if (conn.effectiveType === '2g') score = 40;
            // else if (conn.effectiveType === '3g') score = 60; // Don't penalize 3G if it's just the effective type
            else if (conn.rtt > 800) {
                score -= 20;
                metrics.latency = 'High Latency';
            }
        }
        metrics.issues = issues;
        this.results.network = { score: Math.max(0, score), metrics };
    }

    async checkSecurityHeaders(url) {
        let score = 100;
        const issues = [];
        const metrics = {
            hsts: 'Missing',
            csp: 'Missing',
            xFrame: 'Missing',
            xContentType: 'Missing',
            referrer: 'Missing'
        };

        if (!window.apiVaultNative) {
            this.results.security = {
                score: 0,
                metrics: { status: 'NATIVE_APP_REQUIRED', message: 'Security headers can only be audited in the Native App.' }
            };
            return;
        }

        try {
            const response = await window.apiVaultNative.sendRequest({
                method: 'HEAD', // Light request just for headers
                url: url,
                headers: this.options?.headers || {}
            });

            // Normalize headers to lowercase for case-insensitive check
            const headers = {};
            if (response.headers) {
                for (const [key, value] of Object.entries(response.headers)) {
                    headers[key.toLowerCase()] = value;
                }
            }

            // 1. HSTS
            if (headers['strict-transport-security']) {
                metrics.hsts = 'Present';
            } else {
                score -= 20;
                issues.push('Missing Strict-Transport-Security (HSTS) header');
            }

            // 2. CSP
            if (headers['content-security-policy']) {
                metrics.csp = 'Present';
            } else {
                score -= 25;
                issues.push('Missing Content-Security-Policy (CSP) header');
            }

            // 3. X-Frame-Options
            if (headers['x-frame-options']) {
                metrics.xFrame = headers['x-frame-options'];
            } else {
                score -= 15;
                issues.push('Missing X-Frame-Options header (Clickjacking protection)');
            }

            // 4. X-Content-Type-Options
            if (headers['x-content-type-options'] === 'nosniff') {
                metrics.xContentType = 'nosniff';
            } else {
                score -= 15;
                issues.push('Missing X-Content-Type-Options: nosniff');
            }

            // 5. Referrer-Policy
            if (headers['referrer-policy']) {
                metrics.referrer = 'Present';
            } else {
                score -= 10;
                issues.push('Missing Referrer-Policy header');
            }

        } catch (e) {
            console.error("Security Audit Failed", e);
            score = 0;
            issues.push('Failed to fetch headers via Native Bridge');
        }
        metrics.issues = issues;
        this.results.security = { score: Math.max(0, score), metrics };
    }

    async checkBrokenLinks(doc) {
        if (!doc) return;

        const links = Array.from(doc.querySelectorAll('a[href^="http"]'));
        const totalLinks = links.length;
        // Limit to top 15 to avoid timeouts/rate-limits
        const linksToCheck = links.slice(0, 15);
        const issues = [];
        let brokenCount = 0;

        // Start with a perfect score, deduct for broken links
        let score = 100;

        if (window.apiVaultNative) {
            console.log(`Checking ${linksToCheck.length} links via Native Bridge...`);

            // Check in parallel batches of 5
            const batchSize = 5;
            for (let i = 0; i < linksToCheck.length; i += batchSize) {
                const batch = linksToCheck.slice(i, i + batchSize);
                await Promise.all(batch.map(async (link) => {
                    try {
                        const res = await window.apiVaultNative.sendRequest({
                            method: 'HEAD',
                            url: link.href
                        });
                        if (res.status >= 400) {
                            brokenCount++;
                            issues.push(`Broken Link (${res.status}): ${link.href}`);
                        }
                    } catch (e) {
                        // Network error arguably means broken or unreachable
                        brokenCount++;
                        issues.push(`Unreachable Link: ${link.href}`);
                    }
                }));
            }
        } else {
            console.warn("Skipping robust link check (No Native Bridge).");
            // In browser, we can't reliably check external links due to CORS
            // We could try fetch with no-cors but opaque responses don't give status (so we can't know if 404)
        }

        if (brokenCount > 0) {
            score -= (brokenCount * 10);
        }

        // We append to Best Practices or create a new category? 
        // Let's add it to Best Practices for now as it fits "Quality"
        if (brokenCount > 0) {
            this.results.bestPractices.score = Math.max(0, this.results.bestPractices.score - (brokenCount * 5));
            if (!this.results.bestPractices.metrics.issues) this.results.bestPractices.metrics.issues = [];
            this.results.bestPractices.metrics.issues.push(...issues);
        }
    }

    async checkModernStandards(win, doc) {
        if (!doc) return;

        // Helper to safely check window properties
        const hasGlobal = (prop) => {
            try {
                return win && win[prop];
            } catch (e) {
                return false;
            }
        };

        const getVersion = (prop, path = 'version') => {
            try {
                let val = win[prop];
                if (!val) return null;
                const parts = path.split('.');
                for (const part of parts) {
                    val = val[part];
                    if (!val) return null;
                }
                return typeof val === 'string' ? val : null;
            } catch (e) { return null; }
        };

        // 1. Tech Stack Detection & Version Extraction
        const techStack = [];
        const frameworks = [
            { name: 'React', global: 'React', path: 'version', selector: '[data-reactroot], [data-reactid]' },
            { name: 'Vue.js', global: 'Vue', path: 'version', selector: '[data-v-]' },
            { name: 'jQuery', global: 'jQuery', path: 'fn.jquery', selector: '' },
            { name: 'Angular', global: 'ng', path: 'version.full', selector: '.ng-binding, [ng-app], [data-ng-app]' },
            { name: 'Alpine.js', global: 'Alpine', path: 'version', selector: '' },
        ];

        frameworks.forEach(fw => {
            let detected = false;
            let version = null;

            if (hasGlobal(fw.global)) {
                detected = true;
                version = getVersion(fw.global, fw.path);
            } else if (fw.selector && doc.querySelector(fw.selector)) {
                detected = true;
            }

            if (detected) {
                const vulnerabilities = this.checkLibraryVulnerabilities(fw.name, version);
                techStack.push({
                    name: fw.name,
                    type: 'Framework',
                    version: version || 'Unknown',
                    vulnerabilities: vulnerabilities
                });
            }
        });

        // Other libs (without versioning for now)
        if (hasGlobal('Livewire')) techStack.push({ name: 'Livewire', type: 'Framework' });
        if (hasGlobal('ga') || hasGlobal('GoogleAnalyticsObject')) techStack.push({ name: 'Google Analytics', type: 'Analytics' });
        if (hasGlobal('fbq')) techStack.push({ name: 'Facebook Pixel', type: 'Analytics' });

        // 2. PWA Check
        const pwa = { score: 0, issues: [] };
        const manifest = doc.querySelector('link[rel="manifest"]');
        const themeColor = doc.querySelector('meta[name="theme-color"]');
        const appleIcon = doc.querySelector('link[rel="apple-touch-icon"]');

        if (manifest) pwa.score += 40; else pwa.issues.push('Missing Web App Manifest');
        if (themeColor) pwa.score += 30; else pwa.issues.push('Missing theme-color meta tag');
        if (appleIcon) pwa.score += 30; else pwa.issues.push('Missing apple-touch-icon');

        // 3. Eco-Index (Carbon Footprint)
        let transferSizeMB = 0;
        if (this.results.performance?.metrics?.assetStats?.totalSize) {
            transferSizeMB = this.results.performance.metrics.assetStats.totalSize / (1024 * 1024);
        }
        const co2 = (transferSizeMB * 0.81).toFixed(2);
        let ecoGrade = 'A';
        if (co2 > 0.5) ecoGrade = 'B';
        if (co2 > 1) ecoGrade = 'C';
        if (co2 > 2) ecoGrade = 'D';
        if (co2 > 3) ecoGrade = 'E';
        if (co2 > 5) ecoGrade = 'F';

        // 4. Third-Party Code
        const thirdParties = [];
        try {
            if (win && win.performance) {
                const resources = win.performance.getEntriesByType('resource');
                const origin = new URL(this.results.url || (win.location ? win.location.href : 'http://localhost')).origin;

                resources.forEach(res => {
                    try {
                        const resOrigin = new URL(res.name).origin;
                        if (resOrigin !== origin) {
                            thirdParties.push({ name: res.name, duration: res.duration });
                        }
                    } catch (e) { }
                });
            }
        } catch (e) { }

        const thirdPartyCount = thirdParties.length;
        const thirdPartyTime = thirdParties.reduce((acc, curr) => acc + curr.duration, 0);

        // 5. CDN Security Checks
        const untrustedCDNs = ['rawgit.com', 'gitcdn.xyz', 'github.com'];
        thirdParties.forEach(tp => {
            try {
                const url = new URL(tp.name);
                if (untrustedCDNs.some(cdn => url.hostname.includes(cdn))) {
                    if (!this.results.security.metrics.issues) this.results.security.metrics.issues = [];
                    this.results.security.metrics.issues.push(`Untrusted/Deprecated CDN detected: ${url.hostname} (Risk of content change or performance issues) [LOW]`);
                    this.results.security.score = Math.max(0, this.results.security.score - 5);
                }
            } catch (e) { }
        });

        // Store results
        this.results.technologies = {
            score: 100,
            metrics: {
                stack: techStack,
                pwa: { score: pwa.score, issues: pwa.issues },
                eco: { co2: co2, grade: ecoGrade, sizeMB: transferSizeMB.toFixed(2) },
                thirdParty: { count: thirdPartyCount, blockingTime: `${thirdPartyTime.toFixed(0)}ms` }
            }
        };

        // Deduct points for vulnerabilities
        const vulnTotal = techStack.reduce((acc, t) => acc + (t.vulnerabilities?.length || 0), 0);
        if (vulnTotal > 0) {
            this.results.security.score = Math.max(0, this.results.security.score - (vulnTotal * 15));
            if (!this.results.security.metrics.issues) this.results.security.metrics.issues = [];
            techStack.forEach(t => {
                if (t.vulnerabilities) {
                    t.vulnerabilities.forEach(v => {
                        this.results.security.metrics.issues.push(`Vulnerable ${t.name} ${t.version}: ${v.title} [${v.severity}]`);
                    });
                }
            });
        }
    }

    checkLibraryVulnerabilities(name, version) {
        if (!version) return null;

        const parseVersion = (v) => v.split('.').map(Number);
        const isLess = (v1, v2) => {
            const p1 = parseVersion(v1);
            const p2 = parseVersion(v2);
            for (let i = 0; i < Math.max(p1.length, p2.length); i++) {
                const n1 = p1[i] || 0;
                const n2 = p2[i] || 0;
                if (n1 < n2) return true;
                if (n1 > n2) return false;
            }
            return false;
        };

        const db = {
            'jQuery': [
                { max: '3.0.0', title: 'Prototype Pollution', severity: 'High' },
                { max: '3.4.0', title: 'Reflected XSS in jQuery.htmlPrefilter', severity: 'Medium' },
                { max: '3.5.0', title: 'Regex performance issue', severity: 'Low' }
            ],
            'React': [
                { max: '16.0.0', title: 'Various older XSS vectors', severity: 'Medium' }
            ],
            'Vue.js': [
                { max: '2.6.10', title: 'XSS in server-side rendering', severity: 'Medium' }
            ],
            'Angular': [
                { max: '1.7.0', title: 'Multiple sandbox escape vulnerabilities', severity: 'Critical' }
            ],
            'Bootstrap': [
                { max: '4.3.1', title: 'XSS in Tooltip/Popover', severity: 'Medium' }
            ]
        };

        const libVulns = db[name];
        if (!libVulns) return null;

        const matched = libVulns.filter(v => isLess(version, v.max));
        return matched.length > 0 ? matched : null;
    }

    async checkUXContent(doc) {
        if (!doc) return;

        let score = 100;
        const issues = [];
        const metrics = {
            social: { ogTitle: false, ogImage: false, twitterCard: false },
            privacy: { pixels: [], cookies: false },
            forms: { score: 100, issues: [] },
            images: { modern: 0, legacy: 0, issues: [] },
            links: { unsafe: 0 }
        };

        // 1. Social Media Preview
        if (doc.querySelector('meta[property="og:title"]')) metrics.social.ogTitle = true;
        else issues.push('Missing Open Graph Title (og:title)');

        if (doc.querySelector('meta[property="og:image"]')) metrics.social.ogImage = true;
        else issues.push('Missing Open Graph Image (og:image)');

        if (doc.querySelector('meta[name="twitter:card"]')) metrics.social.twitterCard = true;

        // 2. Privacy & Tracking
        const scripts = Array.from(doc.querySelectorAll('script'));
        scripts.forEach(s => {
            if (s.src.includes('facebook.net') || s.src.includes('fbevents.js')) metrics.privacy.pixels.push('Facebook Pixel');
            if (s.src.includes('linkedin.com/insight')) metrics.privacy.pixels.push('LinkedIn Insight');
            if (s.src.includes('googletagmanager') || s.src.includes('analytics.js')) metrics.privacy.pixels.push('Google Analytics');
        });
        // Simple heuristic for cookie banner
        if (doc.body.innerText.toLowerCase().includes('cookie') && doc.body.innerText.toLowerCase().includes('accept')) {
            metrics.privacy.cookies = true;
        }

        // 3. Forms & UX
        const inputs = Array.from(doc.querySelectorAll('input:not([type="hidden"])'));
        inputs.forEach(input => {
            if (!input.hasAttribute('autocomplete')) {
                metrics.forms.issues.push(`Input missing autocomplete: ${input.name || input.id || 'Unnamed'}`);
                metrics.forms.score -= 5;
            }
            // Label check
            if (input.id) {
                const label = doc.querySelector(`label[for="${input.id}"]`);
                if (!label) {
                    metrics.forms.issues.push(`Input missing label: ${input.name || input.id}`);
                    metrics.forms.score -= 5;
                }
            }
        });

        // 4. Image Modernization
        const imgs = Array.from(doc.querySelectorAll('img'));
        imgs.forEach(img => {
            const src = img.src.toLowerCase();
            if (src.endsWith('.webp') || src.endsWith('.avif') || src.endsWith('.svg')) {
                metrics.images.modern++;
            } else {
                metrics.images.legacy++;
            }

            if (!img.hasAttribute('width') || !img.hasAttribute('height')) {
                metrics.images.issues.push(`Image missing explicit width/height: ${img.src.split('/').pop()}`);
            }
        });

        // 5. Link Safety
        const links = Array.from(doc.querySelectorAll('a[target="_blank"]'));
        links.forEach(a => {
            const rel = a.getAttribute('rel') || '';
            if (!rel.includes('noopener') && !rel.includes('noreferrer')) {
                metrics.links.unsafe++;
                issues.push(`Unsafe target="_blank" link: ${a.href}`);
                score -= 5;
            }
        });

        metrics.forms.score = Math.max(0, metrics.forms.score);
        this.results.uxContent = {
            score: Math.max(0, score),
            metrics: metrics
        };
    }

    calculateOverallScore() {
        const categories = ['performance', 'seo', 'orientation', 'network', 'accessibility', 'bestPractices', 'security', 'technologies', 'uxContent', 'runtime', 'macro', 'ui'];
        const total = categories.reduce((acc, cat) => acc + (this.results[cat]?.score || 0), 0);
        this.results.overall = Math.round(total / categories.length);
    }

    async checkAssetHealth(doc, win) {
        if (!doc) return;

        // Check for broken images
        const images = doc.querySelectorAll('img');
        let brokenImages = 0;
        images.forEach(img => {
            if (img.src && (!img.complete || img.naturalWidth === 0)) {
                brokenImages++;
            }
        });

        if (brokenImages > 0) {
            this.logQAError('ui', `${brokenImages} Broken Images detected.`, "Check for missing files or CORS restrictions blocking image loading from external CDNs. If using Native App, verify asset origin permissions.");
        }

        // Check for suspected CORS blocks on scripts/styles (Common in Native/Iframe)
        if (win && win.location.origin.includes('localhost')) {
            const scripts = doc.querySelectorAll('script[src]');
            let externalScripts = 0;
            scripts.forEach(s => {
                try {
                    const sUrl = new URL(s.src);
                    if (sUrl.origin !== win.location.origin && !s.src.includes('localhost')) externalScripts++;
                } catch (e) { }
            });

            if (externalScripts > 3) {
                this.logQAError('runtime', `CORS Asset Restriction: ${externalScripts} external scripts may be blocked.`, "The browser blocked external assets for security. In your Native Wrapper, enable 'Web Security' bypass (e.g., 'webSecurity: false' in Electron) to allow cross-origin assets during audits.");
            }
        }
    }

    async checkContentQuality(doc) {
        if (!doc || !doc.body) return;
        const text = doc.body.innerText || "";

        // 1. Check for Placeholder Text
        if (text.toLowerCase().includes("lorem ipsum")) {
            this.logQAError('uxContent', "Placeholder 'Lorem Ipsum' detected.", "Replace all temporary 'Lorem Ipsum' text with real production content before launch.");
        }

        // 2. Check for common typos (Repeated Words)
        const repeatedWords = text.match(/\b(\w+)\s+\1\b/gi);
        if (repeatedWords && repeatedWords.length > 0) {
            this.logQAError('uxContent', `Potential Typo: Repeated words found ("${repeatedWords[0]}").`, "Check your copy for accidental double-words (e.g., 'the the').");
        }

        // 3. Check for Encoding Issues (Garbage characters)
        if (text.includes("") || text.includes("Ã")) {
            this.logQAError('uxContent', "Character encoding issue detected (Garbage characters found).", "Ensure your HTML has <meta charset='UTF-8'> and that files are saved with UTF-8 encoding.");
        }
    }
}

window.FullCheckEngine = FullCheckEngine;
