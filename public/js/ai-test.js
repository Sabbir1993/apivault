/**
 * AI Penetration Test Module
 * Comprehensive security testing for API endpoints
 * This file should be included in the workspace Alpine component
 */

const AiTestModule = {
    // Security Payloads Library (OWASP Top 10 2021)
    getSecurityPayloads() {
        return {
            // A03: Injection (SQLi)
            sqli: [
                { payload: "' OR '1'='1", desc: "Basic OR bypass (Auth Bypass)" },
                { payload: "'; DROP TABLE users;--", desc: "Destructive/Drop Table" },
                { payload: "' UNION SELECT null,null,null--", desc: "Union Based Injection" },
                { payload: "1' AND '1'='1", desc: "Boolean-based Blind" },
                { payload: "1' WAITFOR DELAY '0:0:5'--", desc: "Time-based Blind (MSSQL)" },
                { payload: "1' AND SLEEP(5)--", desc: "Time-based Blind (MySQL)" },
                { payload: "admin'--", desc: "Comment Bypass (Auth)" },
                { payload: "') OR ('1'='1", desc: "Parenthesis Bypass" },
                { payload: "1 OR 1=1", desc: "Integer Auth Bypass" }
            ],
            // A03: Injection (XSS)
            xss: [
                { payload: "<script>alert(document.cookie)</script>", desc: "Basic Stored XSS" },
                { payload: "<img src=x onerror=alert(1)>", desc: "Event-based XSS" },
                { payload: "javascript:alert(1)", desc: "Protocol-based XSS" },
                { payload: "\"><script>alert(1)</script>", desc: "Context Breakout XSS" },
                { payload: "<svg/onload=alert(1)>", desc: "SVG XSS" }
            ],
            // A01: Broken Access Control (Path Traversal / LFI)
            pathTraversal: [
                { payload: "../../../etc/passwd", desc: "LFI (Linux)" },
                { payload: "..\\..\\..\\windows\\system.ini", desc: "LFI (Windows)" },
                { payload: "....//....//....//etc/passwd", desc: "LFI (Bypass Filters)" }
            ],
            // A10: Server-Side Request Forgery (SSRF)
            ssrf: [
                { payload: "http://169.254.169.254/latest/meta-data/", desc: "AWS Metadata (Cloud)" },
                { payload: "http://127.0.0.1:80", desc: "Loopback Port Scan" },
                { payload: "file:///etc/passwd", desc: "File Protocol SSRF" }
            ],
            // A03: Injection (Command Injection)
            cmdInjection: [
                { payload: "; cat /etc/passwd", desc: "Command Chaining (Unix)" },
                { payload: "| whoami", desc: "Command Piping" },
                { payload: "$(whoami)", desc: "Command Substitution" },
                { payload: "& ping 127.0.0.1 &", desc: "Background Command" }
            ],
            // A03: Injection (NoSQL)
            nosql: [
                { payload: '{"$ne": null}', desc: "NoSQL Auth Bypass" },
                { payload: '{"$gt": ""}', desc: "NoSQL Generic True" },
                { payload: '{"$where": "sleep(5000)"}', desc: "NoSQL Time-based" }
            ],
            // A02: Cryptographic Failures (Sensative Data)
            // * Handled by response analysis (regex)

            // A05: Security Misconfiguration (XXE)
            xxe: [
                { payload: '<?xml version="1.0"?><!DOCTYPE root [<!ENTITY test SYSTEM "file:///etc/passwd">]><root>&test;</root>', desc: "Basic XXE" }
            ],
            // A07: Identification and Authentication Failures
            authBypass: [
                { payload: "admin", desc: "Default User" },
                { payload: "null", desc: "Type Juggling (Null)" },
                { payload: "true", desc: "Type Juggling (Bool)" },
                { payload: "[]", desc: "Type Juggling (Array)" }
            ],
            // A06: Vulnerable and Outdated Components
            // * Handled by header analysis (Server, X-Powered-By)

            // A04: Insecure Design (Rate Limiting check - simplified)
            rateLimit: [
                { payload: "RATELIMIT_TEST", desc: "Rate Limit Check" } // Special flag to trigger burst
            ],

            // A08: Software and Data Integrity Failures (Insecure Deserialization)
            deserialization: [
                { payload: "rO0ABXNyABFqYXZhLnV0aWwuSGFzaFNldLpEhZWWuLc0AwAAeHB3DAAAAAI/QAAAAAAAAXg=", desc: "Java Base64 Object" }
            ]
        };
    },

    // Severity Classification
    getSeverityForTestType(testType) {
        const severityMap = {
            'security_sqli': 'CRITICAL',
            'security_xss': 'HIGH',
            'security_path_traversal': 'HIGH',
            'security_ssrf': 'CRITICAL',
            'security_cmd_injection': 'CRITICAL',
            'security_nosql': 'HIGH',
            'security_xxe': 'CRITICAL',
            'security_header_injection': 'MEDIUM',
            'security_auth_bypass': 'HIGH',
            'http_method': 'MEDIUM',
            'missing_param': 'LOW',
            'empty_param': 'LOW',
            'missing_header': 'LOW',
            'empty_header': 'LOW',
            'invalid_header': 'LOW',
            'body_missing': 'LOW',
            'body_empty': 'LOW',
            'form_missing': 'LOW',
            'form_empty': 'LOW',
            'happy_path': 'INFO'
        };

        for (const key of Object.keys(severityMap)) {
            if (testType.includes(key) || testType === key) {
                return severityMap[key];
            }
        }
        return 'INFO';
    },

    // Analyze Security Headers
    analyzeSecurityHeaders(responseHeaders) {
        const requiredHeaders = {
            'x-frame-options': {
                name: 'X-Frame-Options',
                issue: 'Missing - Clickjacking vulnerability',
                severity: 'MEDIUM'
            },
            'x-content-type-options': {
                name: 'X-Content-Type-Options',
                issue: 'Missing - MIME sniffing vulnerability',
                severity: 'LOW'
            },
            'x-xss-protection': {
                name: 'X-XSS-Protection',
                issue: 'Missing - XSS filter disabled',
                severity: 'LOW'
            },
            'strict-transport-security': {
                name: 'Strict-Transport-Security',
                issue: 'Missing - No HSTS',
                severity: 'MEDIUM'
            },
            'content-security-policy': {
                name: 'Content-Security-Policy',
                issue: 'Missing - No CSP protection',
                severity: 'MEDIUM'
            },
            'referrer-policy': {
                name: 'Referrer-Policy',
                issue: 'Missing - Referrer leakage possible',
                severity: 'LOW'
            },
            'permissions-policy': {
                name: 'Permissions-Policy',
                issue: 'Missing - No feature policy',
                severity: 'LOW'
            }
        };

        const issues = [];
        if (!responseHeaders) return issues;

        const headerKeys = Object.keys(responseHeaders).map(k => k.toLowerCase());

        Object.entries(requiredHeaders).forEach(([key, info]) => {
            if (!headerKeys.includes(key)) {
                issues.push({
                    header: info.name,
                    issue: info.issue,
                    severity: info.severity
                });
            }
        });

        return issues;
    },

    // Detect Vulnerabilities in Response
    detectVulnerabilities(responseBody, testType) {
        // OWASP Top 10 Detection Indicators
        const vulnerabilityIndicators = {
            // A03: Injection (SQLi)
            sqli: [
                { pattern: /SQL syntax/i, desc: 'SQL syntax error exposed' },
                { pattern: /mysql_fetch/i, desc: 'MySQL function exposed' },
                { pattern: /ORA-\d{5}/i, desc: 'Oracle error exposed' },
                { pattern: /PostgreSQL.*ERROR/i, desc: 'PostgreSQL error exposed' },
                { pattern: /SQLite3::SQLException/i, desc: 'SQLite error exposed' },
                { pattern: /Warning.*mysql/i, desc: 'MySQL warning exposed' },
                { pattern: /ODBC.*Driver/i, desc: 'ODBC driver error' }
            ],
            // A03: Injection (XSS)
            xss: [
                { pattern: /<script>/i, desc: 'Script tag reflected' },
                { pattern: /javascript:/i, desc: 'JavaScript protocol reflected' },
                { pattern: /onerror\s*=/i, desc: 'Event handler reflected' },
                { pattern: /onload\s*=/i, desc: 'Onload event reflected' }
            ],
            // A01: Broken Access Control (LFI)
            pathTraversal: [
                { pattern: /root:.*:0:0/i, desc: '/etc/passwd content found' },
                { pattern: /\[extensions\]/i, desc: 'Windows .ini file found' },
                { pattern: /\[boot loader\]/i, desc: 'Windows boot.ini found' },
                { pattern: /Volume Serial Number/i, desc: 'Windows volume serial found' }
            ],
            // A03: Injection (Command Injection)
            cmdInjection: [
                { pattern: /uid=\d+.*gid=\d+/i, desc: 'Command execution output (id)' },
                { pattern: /total \d+/i, desc: 'Directory listing output' },
                { pattern: /Directory of/i, desc: 'Windows dir output' }
            ],
            // A10: Server-Side Request Forgery
            ssrf: [
                { pattern: /ami-id/i, desc: 'AWS metadata exposed' },
                { pattern: /instance-id/i, desc: 'Cloud instance ID exposed' },
                { pattern: /Connection refused/i, desc: 'Port scan indicator' }
            ],
            // A03: Injection (NoSQL)
            nosql: [
                { pattern: /MongoError/i, desc: 'MongoDB error exposed' },
                { pattern: /Cast to ObjectId failed/i, desc: 'MongoDB casting error' },
                { pattern: /ReferenceError/i, desc: 'Server-side JS error' }
            ],
            // A05: Security Misconfiguration (XXE)
            xxe: [
                { pattern: /root:.*:0:0/i, desc: 'XXE successful (passwd file)' }
            ],
            // A02: Cryptographic Failures (Sensitive Data Exposure)
            sensitiveData: [
                { pattern: /-----BEGIN PRIVATE KEY-----/i, desc: 'Private Key exposed' },
                { pattern: /eyJ[A-Za-z0-9-_]+\.eyJ[A-Za-z0-9-_]+\.[A-Za-z0-9-_]+/i, desc: 'JWT Token exposed (check signature)' },
                { pattern: /AKIA[0-9A-Z]{16}/i, desc: 'AWS Access Key exposed' },
                { pattern: /password/i, desc: 'Potential password usage in response' }
            ],
            // A06: Vulnerable and Outdated Components
            serverInfo: [
                { pattern: /Apache\/[0-2]\./i, desc: 'Old Apache version exposed' },
                { pattern: /nginx\/1\.[0-9]\./i, desc: 'Old Nginx version exposed' },
                { pattern: /X-Powered-By/i, desc: 'Technology stack disclosed' },
                { pattern: /phpinfo\(\)/i, desc: 'PHP info exposed' },
                { pattern: /stack trace/i, desc: 'Stack trace exposed' }
            ],
            // A08: Software and Data Integrity Failures
            deserialization: [
                { pattern: /java\.io\.EOFException/i, desc: 'Java Deserialization Error' },
                { pattern: /org\.apache\.commons/i, desc: 'Java Commons Collection Error' },
                { pattern: /O:8:"stdClass":/i, desc: 'PHP Object Injection' }
            ]
        };

        const detected = [];
        if (!responseBody) return detected;

        const bodyStr = typeof responseBody === 'string' ? responseBody : JSON.stringify(responseBody);

        // 1. Check vulnerabilities specific to the Test Type
        let checkCategory = testType;
        if (testType.startsWith('security_')) {
            checkCategory = testType.replace('security_', '');
        }

        // If detection capability exists for this test type
        if (vulnerabilityIndicators[checkCategory]) {
            vulnerabilityIndicators[checkCategory].forEach(ind => {
                if (ind.pattern.test(bodyStr)) {
                    detected.push({
                        category: checkCategory,
                        description: ind.desc,
                        severity: 'CRITICAL',
                        remediation: this.getRemediation(checkCategory)
                    });
                }
            });
        }

        // 2. ALWAYS Check for Global Issues (Data Leaks, Server Info)
        ['sensitiveData', 'serverInfo'].forEach(cat => {
            vulnerabilityIndicators[cat].forEach(ind => {
                if (ind.pattern.test(bodyStr)) {
                    detected.push({
                        category: cat,
                        description: ind.desc,
                        severity: cat === 'sensitiveData' ? 'HIGH' : 'LOW',
                        remediation: this.getRemediation(cat)
                    });
                }
            });
        });

        return detected;
    },

    // Get Remediation Advice based on vulnerability type
    getRemediation(type) {
        const remedies = {
            'sqli': 'Use parameterized queries (Prepared Statements) to prevent SQL injection. Never concatenate user input directly into queries.',
            'xss': 'Encode all user-supplied data before rendering it in the browser. Use Content Security Policy (CSP) to restrict script execution.',
            'pathTraversal': 'Validate and sanitize all file path inputs. Use an allowlist of permitted filenames and avoid using user input for filesystem operations.',
            'ssrf': 'Validate and sanitize user-supplied URLs. Use an allowlist of permitted domains/IPs and block internal network ranges.',
            'cmdInjection': 'Avoid calling system commands with user input. If necessary, use strict validation and parameterized APIs (e.g., `execFile` instead of `exec`).',
            'nosql': 'Validate input types and avoid using `$where` operator or similar unsafe evaluation features in NoSQL queries.',
            'xxe': 'Disable external entity processing (XXE) in your XML parser configuration.',
            'authBypass': 'Implement robust authentication and session management. Ensure all sensitive endpoints require valid authentication.',
            'sensitiveData': 'Ensure sensitive data is encrypted at rest and in transit. Avoid logging or displaying sensitive information like keys, tokens, or PII.',
            'serverInfo': 'Disable server version banners and remove `X-Powered-By` headers to reduce information disclosure.',
            'deserialization': 'Avoid deserializing untrusted data. Use safe data formats like JSON instead of serialization where possible.',
            'rateLimit': 'Implement rate limiting on all API endpoints to prevent abuse and DoS attacks.'
        };

        // Normalize key
        let key = type;
        if (type.startsWith('security_')) key = type.replace('security_', '');

        return remedies[key] || 'Follow OWASP best practices to secure this vulnerability.';
    },

    // Generate Test Variants
    generateTestVariants(baseReq, resolveString) {
        const variants = [];
        const clone = (obj) => JSON.parse(JSON.stringify(obj));
        const secPayloads = this.getSecurityPayloads();

        // Basic Fuzz Payloads
        const fuzzPayloads = {
            invalidChars: "✨_!@#$%^&*()_+{}|:\"<>?~`-=[]\\;',./_✨",
            longString: "A".repeat(1000),
            nullByte: "null\0",
            bool: "true",
            numeric: "1234567890",
            text: "invalid_text_input"
        };

        // 1. Happy Path
        variants.push({
            ...baseReq,
            name: 'Happy Path',
            test_type: 'happy_path',
            test_category: 'Functional',
            payload_used: 'Original request',
            payload_desc: 'Baseline test with original values'
        });

        // 2. HTTP Method Testing
        const methods = ['GET', 'POST', 'PUT', 'DELETE', 'PATCH', 'OPTIONS', 'HEAD'];
        methods.forEach(method => {
            if (method !== baseReq.method) {
                const variant = clone(baseReq);
                variant.method = method;
                variant.name = `HTTP Method: ${method}`;
                variant.test_type = 'http_method';
                variant.test_category = 'HTTP Method';
                variant.payload_used = method;
                variant.payload_desc = `Testing endpoint with ${method} method instead of ${baseReq.method}`;
                variants.push(variant);
            }
        });

        // Helper function to add security tests to a field
        const addSecurityTests = (fieldType, fieldKey, setValue) => {
            // SQL Injection Tests
            secPayloads.sqli.forEach((sqli, idx) => {
                const variant = clone(baseReq);
                setValue(variant, sqli.payload, fieldKey);
                variant.name = `SQLi #${idx + 1} (${fieldType}: ${fieldKey})`;
                variant.test_type = 'security_sqli';
                variant.test_category = 'SQL Injection';
                variant.payload_used = sqli.payload;
                variant.payload_desc = sqli.desc;
                variant.target_field = `${fieldType}: ${fieldKey}`;
                variants.push(variant);
            });

            // XSS Tests
            secPayloads.xss.forEach((xss, idx) => {
                const variant = clone(baseReq);
                setValue(variant, xss.payload, fieldKey);
                variant.name = `XSS #${idx + 1} (${fieldType}: ${fieldKey})`;
                variant.test_type = 'security_xss';
                variant.test_category = 'XSS';
                variant.payload_used = xss.payload;
                variant.payload_desc = xss.desc;
                variant.target_field = `${fieldType}: ${fieldKey}`;
                variants.push(variant);
            });

            // Path Traversal Tests
            secPayloads.pathTraversal.forEach((pt, idx) => {
                const variant = clone(baseReq);
                setValue(variant, pt.payload, fieldKey);
                variant.name = `Path Traversal #${idx + 1} (${fieldType}: ${fieldKey})`;
                variant.test_type = 'security_path_traversal';
                variant.test_category = 'Path Traversal';
                variant.payload_used = pt.payload;
                variant.payload_desc = pt.desc;
                variant.target_field = `${fieldType}: ${fieldKey}`;
                variants.push(variant);
            });

            // Command Injection Tests
            secPayloads.cmdInjection.forEach((cmd, idx) => {
                const variant = clone(baseReq);
                setValue(variant, cmd.payload, fieldKey);
                variant.name = `CmdInj #${idx + 1} (${fieldType}: ${fieldKey})`;
                variant.test_type = 'security_cmd_injection';
                variant.test_category = 'Command Injection';
                variant.payload_used = cmd.payload;
                variant.payload_desc = cmd.desc;
                variant.target_field = `${fieldType}: ${fieldKey}`;
                variants.push(variant);
            });
        };

        // 3. Params Testing
        if (baseReq.params_list) {
            baseReq.params_list.forEach((p, fieldIndex) => {
                if (!p.enabled || !p.key) return;

                // Missing Param
                const missing = clone(baseReq);
                missing.params_list = missing.params_list.filter((item, idx) => idx !== fieldIndex);
                missing.name = `Missing Param: ${p.key}`;
                missing.test_type = 'missing_param';
                missing.test_category = 'Fuzzing';
                missing.payload_used = '[removed]';
                missing.payload_desc = 'Parameter removed from request';
                variants.push(missing);

                // Empty Param
                const empty = clone(baseReq);
                if (empty.params_list[fieldIndex]) empty.params_list[fieldIndex].value = '';
                empty.name = `Empty Param: ${p.key}`;
                empty.test_type = 'empty_param';
                empty.test_category = 'Fuzzing';
                empty.payload_used = '';
                empty.payload_desc = 'Empty value for parameter';
                variants.push(empty);

                // Security Tests - use index to modify exact field
                const currentFieldIndex = fieldIndex;
                addSecurityTests('Param', p.key, (v, payload, fieldKey) => {
                    if (v.params_list[currentFieldIndex]) {
                        v.params_list[currentFieldIndex].value = payload;
                    }
                });
            });
        }

        // 4. Headers Testing
        if (baseReq.headers_list) {
            baseReq.headers_list.forEach(h => {
                if (!h.enabled || !h.key) return;
                // Skip content-type and authorization for security tests
                const skipKeys = ['content-type', 'authorization', 'accept'];
                if (skipKeys.includes(h.key.toLowerCase())) return;

                // Missing Header
                const missing = clone(baseReq);
                missing.headers_list = missing.headers_list.filter(item => item.key !== h.key);
                missing.name = `Missing Header: ${h.key}`;
                missing.test_type = 'missing_header';
                missing.test_category = 'Fuzzing';
                missing.payload_used = '[removed]';
                missing.payload_desc = 'Header removed from request';
                variants.push(missing);
            });
        }

        // 5. Body Fuzzing (JSON)
        if (baseReq.body_type === 'json' && baseReq.body) {
            try {
                const bodyObj = JSON.parse(baseReq.body);

                Object.keys(bodyObj).forEach(key => {
                    // Missing Key
                    const missing = clone(baseReq);
                    const mBody = JSON.parse(missing.body);
                    delete mBody[key];
                    missing.body = JSON.stringify(mBody, null, 2);
                    missing.name = `Body Missing: ${key}`;
                    missing.test_type = 'body_missing';
                    missing.test_category = 'Fuzzing';
                    missing.payload_used = '[removed]';
                    missing.payload_desc = 'Field removed from body';
                    variants.push(missing);

                    // Security Tests on JSON body
                    addSecurityTests('Body', key, (v, payload, fieldKey) => {
                        const b = JSON.parse(v.body);
                        b[fieldKey] = payload;
                        v.body = JSON.stringify(b, null, 2);
                    });
                });
            } catch (e) { }
        }

        // 6. Body Fuzzing (Form Data)
        if (baseReq.body_type === 'form-data' && baseReq.body_form_data_list) {
            baseReq.body_form_data_list.forEach((p, fieldIndex) => {
                if (!p.enabled || !p.key) return;

                // Missing
                const missing = clone(baseReq);
                missing.body_form_data_list = missing.body_form_data_list.filter((item, idx) => idx !== fieldIndex);
                missing.name = `Form Missing: ${p.key}`;
                missing.test_type = 'form_missing';
                missing.test_category = 'Fuzzing';
                missing.payload_used = '[removed]';
                missing.payload_desc = 'Field removed from form data';
                variants.push(missing);

                // Security Tests on form data - use index to ensure we modify the correct field
                const currentFieldIndex = fieldIndex;
                const currentFieldKey = p.key;

                addSecurityTests('Form', currentFieldKey, (v, payload, fieldKey) => {
                    // Use index to modify the exact field, not find by key
                    if (v.body_form_data_list[currentFieldIndex]) {
                        v.body_form_data_list[currentFieldIndex].value = payload;
                    }
                });
            });
        }

        return variants;
    },

    // Run AI Test
    async runAiTest(variants, performRequest, context) {
        const results = [];
        let testedCount = 0;
        const totalCount = variants.length;

        // Create progress bar UI
        const progressContainer = document.createElement('div');
        progressContainer.id = 'pentest-progress-container';
        progressContainer.innerHTML = `
            <style>
                #pentest-progress-container {
                    position: fixed;
                    bottom: 20px;
                    left: 50%;
                    transform: translateX(-50%);
                    background: rgba(26, 26, 46, 0.95);
                    border: 1px solid rgba(72, 219, 251, 0.5);
                    border-radius: 12px;
                    padding: 15px 25px;
                    z-index: 99999;
                    min-width: 350px;
                    box-shadow: 0 8px 32px rgba(0, 0, 0, 0.5);
                    backdrop-filter: blur(10px);
                }
                #pentest-progress-title {
                    color: #48dbfb;
                    font-weight: 600;
                    margin-bottom: 10px;
                    font-size: 14px;
                }
                #pentest-progress-bar-bg {
                    background: rgba(255, 255, 255, 0.1);
                    border-radius: 8px;
                    height: 12px;
                    overflow: hidden;
                }
                #pentest-progress-bar {
                    background: linear-gradient(90deg, #48dbfb, #0abde3);
                    height: 100%;
                    width: 0%;
                    border-radius: 8px;
                    transition: width 0.15s ease-out;
                }
                #pentest-progress-text {
                    display: flex;
                    justify-content: space-between;
                    margin-top: 8px;
                    font-size: 12px;
                    color: #a0a0a0;
                }
                #pentest-progress-percent {
                    color: #48dbfb;
                    font-weight: 600;
                }
            </style>
            <div id="pentest-progress-title">🔒 Penetration Testing...</div>
            <div id="pentest-progress-bar-bg">
                <div id="pentest-progress-bar"></div>
            </div>
            <div id="pentest-progress-text">
                <span id="pentest-progress-count">0 / ${totalCount}</span>
                <span id="pentest-progress-percent">0%</span>
            </div>
        `;
        document.body.appendChild(progressContainer);

        const progressBar = document.getElementById('pentest-progress-bar');
        const progressCount = document.getElementById('pentest-progress-count');
        const progressPercent = document.getElementById('pentest-progress-percent');

        for (const variant of variants) {
            testedCount++;

            // Update progress bar in real-time
            const percent = Math.round((testedCount / totalCount) * 100);
            progressBar.style.width = percent + '%';
            progressCount.textContent = `${testedCount} / ${totalCount}`;
            progressPercent.textContent = percent + '%';

            try {
                const res = await performRequest(variant);

                // Get severity for this test type
                const severity = this.getSeverityForTestType(variant.test_type);

                // Analyze security headers
                const headerIssues = this.analyzeSecurityHeaders(res.response_headers);

                // Detect vulnerabilities in response
                const vulnDetected = this.detectVulnerabilities(res.response_body, variant.test_type);

                // Custom Validation Logic
                let passed = false;
                let failureReason = '';
                let conditionMet = null; // Store boolean result of custom condition

                const userCondition = context.userCondition; // String or null

                // Check if this is a negative/security test
                const isSecurityTest = variant.test_type.startsWith('security_') ||
                    variant.test_type === 'http_method' ||
                    variant.test_category === 'Fuzzing';

                // Parse Body for Eval
                let jsonBody = null;
                try {
                    if (res.response_body) jsonBody = JSON.parse(res.response_body);
                } catch (e) { }
                const evalData = jsonBody || {};

                if (userCondition) {
                    // 1. User-Defined Condition Logic
                    // Condition evaluates to TRUE = SUCCESS (Functional)
                    // Condition evaluates to FALSE = FAILURE (Error)

                    const evalRes = {
                        status: res.status_code,
                        data: evalData,
                        body: res.response_body,
                        headers: res.response_headers || {}
                    };

                    let evaluationResult = false;
                    try {
                        // Safe evaluation
                        const func = new Function('res', `return (${userCondition})`);
                        evaluationResult = func(evalRes);
                    } catch (e) {
                        console.warn('Condition Eval Error', e);
                        evaluationResult = false; // Treat eval error as condition failure
                    }

                    conditionMet = evaluationResult; // Store for report

                    if (evaluationResult) {
                        // Condition Met = SUCCESS
                        if (isSecurityTest) {
                            passed = false; // Security Fail (Attack Success/Vulnerability)
                            failureReason = `Vulnerability: Custom condition '${userCondition}' met (Success)`;
                        } else {
                            passed = true;
                        }
                    } else {
                        // Condition Not Met = ERROR/FAILURE
                        if (isSecurityTest) {
                            passed = true; // Security Pass (Attack Blocked)
                            failureReason = '';
                        } else {
                            passed = false;
                            failureReason = `Condition '${userCondition}' not met`;
                        }
                    }

                } else {
                    // 2. Standard HTTP Status Logic
                    if (res.status_code === 200) {
                        // Standard Mode: HTTP 200 is assumed FAIL for security tests (Vulnerable) 
                        // unless we find an explicit internal error code.

                        if (isSecurityTest) {
                            passed = false;
                            failureReason = 'Vulnerability: Server returned HTTP 200 OK';
                        } else {
                            passed = true;
                        }

                        // Intelligent Fallback: Check for standard 'error' or 'code' fields even in Standard Mode
                        // This helps catch { code: 500 } cases even if user didn't specify condition
                        try {
                            if (evalData && typeof evalData.code !== 'undefined') {
                                const internalCode = parseInt(evalData.code);
                                if (internalCode !== 200) {
                                    // Error Code found
                                    if (isSecurityTest) { passed = true; failureReason = ''; }
                                    else { passed = false; failureReason = `Data Code: ${internalCode}`; }
                                }
                            }
                            if (evalData && evalData.error) {
                                // Error Message found
                                if (isSecurityTest) { passed = true; failureReason = ''; }
                                else { passed = false; failureReason = typeof evalData.error === 'string' ? evalData.error : 'API Error'; }
                            }
                        } catch (e) { }

                    } else {
                        // HTTP Status != 200
                        if (isSecurityTest) {
                            // SECURITY TEST: HTTP Error = PASSED (Attack blocked)
                            passed = true;
                        } else {
                            failureReason = `HTTP ${res.status_code}`;
                        }
                    }
                }

                // Capture ACTUAL request details that were sent
                const actualReq = res.actual_request || {};
                const actualUrl = actualReq.url || context.resolveString(variant.url);
                const actualMethod = actualReq.method || variant.method;
                const actualHeaders = actualReq.headers || {};

                // Get actual body - fallback to variant's body if not captured
                let actualBody = actualReq.body;
                if (!actualBody) {
                    // Fallback: reconstruct body from variant
                    if (variant.body_type === 'json' && variant.body) {
                        try {
                            actualBody = JSON.parse(variant.body);
                        } catch (e) {
                            actualBody = variant.body;
                        }
                    } else if (variant.body_type === 'form-data' && variant.body_form_data_list) {
                        actualBody = {};
                        variant.body_form_data_list.forEach(field => {
                            if (field.enabled && field.key) {
                                actualBody[field.key] = field.value;
                            }
                        });
                    }
                }

                // Format body for display
                let bodyForDisplay = '';
                if (actualBody) {
                    if (typeof actualBody === 'object') {
                        bodyForDisplay = JSON.stringify(actualBody, null, 2);
                    } else if (typeof actualBody === 'string') {
                        bodyForDisplay = actualBody;
                    }
                }

                results.push({
                    variant: variant.name,
                    type: variant.test_type,
                    category: variant.test_category || 'General',
                    severity: severity,
                    status: res.status_code,
                    is_passed: passed ? 'PASS' : 'FAIL',
                    failure_reason: failureReason,
                    duration: res.duration_ms,
                    size: res.size_bytes,
                    method: actualMethod,
                    url: actualUrl,
                    req_headers: JSON.stringify(actualHeaders),
                    req_body: bodyForDisplay,
                    payload_used: variant.payload_used || '',
                    payload_desc: variant.payload_desc || '',
                    target_field: variant.target_field || '',
                    response_headers: JSON.stringify(res.response_headers || {}),
                    response_body: res.response_body || '',
                    header_issues: headerIssues,
                    vulnerabilities_detected: vulnDetected,
                    condition_met: conditionMet,
                    error: null
                });
            } catch (e) {
                results.push({
                    variant: variant.name,
                    type: variant.test_type,
                    category: variant.test_category || 'General',
                    severity: this.getSeverityForTestType(variant.test_type),
                    status: 0,
                    is_passed: 'FAIL',
                    failure_reason: 'Client Error',
                    duration: 0,
                    size: 0,
                    method: variant.method,
                    url: '',
                    req_headers: '',
                    req_body: '',
                    payload_used: variant.payload_used || '',
                    payload_desc: variant.payload_desc || '',
                    response_headers: '',
                    response_body: '',
                    header_issues: [],
                    vulnerabilities_detected: [],
                    condition_met: null,
                    error: e.message
                });
            }

            await new Promise(r => setTimeout(r, 50));
        }

        // Remove progress bar
        const progressEl = document.getElementById('pentest-progress-container');
        if (progressEl) progressEl.remove();

        // Calculate Score & Stats
        const validationStats = {
            total: results.length,
            passed: results.filter(r => r.is_passed === 'PASS').length,
            failed: results.filter(r => r.is_passed === 'FAIL').length,
            vulnsFound: results.filter(r => r.vulnerabilities_detected && r.vulnerabilities_detected.length > 0).length,
            critical: results.filter(r => r.severity === 'CRITICAL' && r.is_passed === 'FAIL').length,
            high: results.filter(r => r.severity === 'HIGH' && r.is_passed === 'FAIL').length,
            medium: results.filter(r => r.severity === 'MEDIUM' && r.is_passed === 'FAIL').length,
            low: results.filter(r => r.severity === 'LOW' && r.is_passed === 'FAIL').length
        };

        // Save Scan Results to Database
        try {
            const scanData = {
                workspace_id: context.workspaceId,
                collection_id: context.collectionId || null,
                request_id: context.requestId || null,
                scan_name: `Security Scan #${Date.now()}`,
                target_url: context.targetUrl,
                method: context.method,
                total_tests: validationStats.total,
                passed_tests: validationStats.passed,
                failed_tests: validationStats.failed,
                critical_count: validationStats.critical,
                high_count: validationStats.high,
                medium_count: validationStats.medium,
                low_count: validationStats.low,
                // Group by OWASP category for coverage
                owasp_coverage: this.calculateOwaspCoverage(results),
                results_data: JSON.stringify(results),
                remediation_summary: this.generateRemediationSummary(results)
            };

            // Send to backend API
            if (window.axios) {
                const route = `/workspaces/${context.workspaceId}/security-scans`;
                window.axios.post(route, scanData).then(() => {
                    if (window.toastr) window.toastr.success('Security scan results saved to database.');
                }).catch(err => {
                    console.error('Failed to save scan:', err);
                });
            }
        } catch (err) {
            console.error('Failed to save security scan results:', err);
        }

        this.downloadAiTestReport(results, context.userCondition);
        if (window.toastr) window.toastr.success(`AI Security Test Completed! Found ${validationStats.vulnsFound} vulnerabilities.`);
    },

    // Helper functions
    escapeHtml(text) {
        if (!text) return '';
        if (typeof text !== 'string') text = String(text);
        return text
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    },

    formatJson(str) {
        try {
            const obj = typeof str === 'string' ? JSON.parse(str) : str;
            return JSON.stringify(obj, null, 2);
        } catch (e) {
            return str;
        }
    },

    // Sanitize all string fields in results to prevent XSS
    sanitizeResults(results) {
        const stripDangerous = (str) => {
            if (!str || typeof str !== 'string') return str || '';
            return str
                .replace(/<script\b[^<]*(?:(?!<\/script>)<[^<]*)*<\/script>/gi, '[SCRIPT REMOVED]')
                .replace(/<[^>]+on\w+\s*=\s*["'][^"']*["'][^>]*>/gi, '[EVENT HANDLER REMOVED]')
                .replace(/javascript:/gi, 'javascript-blocked:')
                .replace(/data:/gi, 'data-blocked:');
        };

        return results.map(r => ({
            ...r,
            response_body: stripDangerous(r.response_body || ''),
            req_body: stripDangerous(r.req_body || ''),
            payload_used: stripDangerous(r.payload_used || ''),
            url: stripDangerous(r.url || ''),
            error: stripDangerous(r.error || '')
        }));
    },

    // Download AI Test Report
    downloadAiTestReport(results, userCondition) {
        // Sanitize results first to prevent XSS
        results = this.sanitizeResults(results);

        const now = new Date();
        const timestamp = now.toISOString().replace(/[:.]/g, '-');
        const self = this;

        // Calculate summary statistics
        const stats = {
            total: results.length,
            passed: results.filter(r => r.is_passed === 'PASS').length,
            failed: results.filter(r => r.is_passed === 'FAIL').length,
            critical: results.filter(r => r.severity === 'CRITICAL' && r.is_passed === 'FAIL').length,
            high: results.filter(r => r.severity === 'HIGH' && r.is_passed === 'FAIL').length,
            medium: results.filter(r => r.severity === 'MEDIUM' && r.is_passed === 'FAIL').length,
            low: results.filter(r => r.severity === 'LOW' && r.is_passed === 'FAIL').length,
            vulnsFound: results.filter(r => r.vulnerabilities_detected && r.vulnerabilities_detected.length > 0).length
        };

        // Calculate Score & Grade (New Logic: Per Hit Points)
        let score = 0;
        if (stats.total > 0) {
            const perHit = 100 / stats.total;
            const successPoint = stats.passed * perHit;

            // Deduct penalties based on weighted severity
            const penalty = (stats.critical * perHit * 2) +
                (stats.high * perHit * 1.5) +
                (stats.medium * perHit * 1.25) +
                (stats.low * perHit * 1);

            score = successPoint - penalty;
            if (score < 0) score = 0;
            if (score > 100) score = 100;

            score = Math.round(score * 100) / 100; // Round to 2 decimals
        }

        let grade = 'F';
        if (score >= 90) grade = 'A';
        else if (score >= 75) grade = 'B';
        else if (score >= 60) grade = 'C';
        else if (score >= 40) grade = 'D';

        // Generate Remediation Summary
        const remediationSummary = {};
        results.forEach(r => {
            if (r.vulnerabilities_detected) {
                r.vulnerabilities_detected.forEach(v => {
                    const type = v.category || 'General';
                    if (!remediationSummary[type]) {
                        remediationSummary[type] = { count: 1, advice: v.remediation || 'Refer to OWASP guidelines.' };
                    } else {
                        remediationSummary[type].count++;
                    }
                });
            }
        });

        // Group by category
        const byCategory = {};
        results.forEach(r => {
            if (!byCategory[r.category]) byCategory[r.category] = [];
            byCategory[r.category].push(r);
        });

        // Generate HTML Report
        const html = `<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Penetration Test Report - ${timestamp}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            background: linear-gradient(135deg, #1a1a2e 0%, #16213e 100%);
            color: #e0e0e0;
            min-height: 100vh;
            padding: 20px;
        }
        .container { max-width: 1400px; margin: 0 auto; }
        h1 { 
            text-align: center; 
            margin-bottom: 30px; 
            background: linear-gradient(90deg, #ff6b6b, #feca57, #48dbfb);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-size: 2.5em;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        .stat-card {
            background: rgba(255,255,255,0.05);
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            border: 1px solid rgba(255,255,255,0.1);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .stat-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.3);
        }
        .stat-card .number { font-size: 2.5em; font-weight: bold; margin-bottom: 5px; }
        .stat-card .label { font-size: 0.9em; opacity: 0.7; }
        .stat-card.critical .number { color: #ff4757; }
        .stat-card.high .number { color: #ffa502; }
        .stat-card.medium .number { color: #feca57; }
        .stat-card.low .number { color: #2ed573; }
        .stat-card.passed .number { color: #2ed573; }
        .stat-card.failed .number { color: #ff6b6b; }
        .stat-card.vuln .number { color: #ff4757; }

        .score-card {
            background: linear-gradient(135deg, #6c5ce7 0%, #a29bfe 100%);
            grid-column: span 2;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 20px;
        }
        .score-circle {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: rgba(0,0,0,0.2);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5em;
            font-weight: 800;
            border: 4px solid rgba(255,255,255,0.3);
        }
        .score-details { text-align: left; }
        .score-label { font-size: 0.9em; text-transform: uppercase; letter-spacing: 1px; opacity: 0.8; }
        .score-value { font-size: 2em; font-weight: bold; }
        
        .remediation-section {
            background: rgba(255,255,255,0.03);
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 30px;
            border: 1px solid rgba(255,255,255,0.1);
        }
        .remediation-title {
            font-size: 1.2em;
            color: #feca57;
            margin-bottom: 15px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
            padding-bottom: 10px;
        }
        .remediation-item {
            margin-bottom: 15px;
            padding: 15px;
            background: rgba(0,0,0,0.2);
            border-radius: 8px;
            border-left: 3px solid #feca57;
        }
        .remediation-category { font-weight: bold; color: #48dbfb; margin-bottom: 5px; }
        
        .category-section {
            background: rgba(255,255,255,0.03);
            border-radius: 12px;
            margin-bottom: 20px;
            border: 1px solid rgba(255,255,255,0.1);
            overflow: hidden;
        }
        .category-header {
            background: rgba(255,255,255,0.05);
            padding: 15px 20px;
            font-size: 1.2em;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .category-header:hover { background: rgba(255,255,255,0.08); }
        .category-content { padding: 0; }
        
        .test-row {
            padding: 15px 20px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
            display: grid;
            grid-template-columns: 2fr 1fr 80px 80px 90px 120px; /* Added column for Condition */
            gap: 15px;
            align-items: center;
            cursor: pointer;
            transition: background 0.2s;
        }
        .test-row:hover { background: rgba(255,255,255,0.05); }
        .test-row:last-child { border-bottom: none; }
        
        .severity-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75em;
            font-weight: 600;
            text-transform: uppercase;
            display: inline-block;
        }
        .severity-CRITICAL { background: rgba(255,71,87,0.2); color: #ff4757; }
        .severity-HIGH { background: rgba(255,165,2,0.2); color: #ffa502; }
        .severity-MEDIUM { background: rgba(254,202,87,0.2); color: #feca57; }
        .severity-LOW { background: rgba(46,213,115,0.2); color: #2ed573; }
        .severity-INFO { background: rgba(72,219,251,0.2); color: #48dbfb; }
        
        .status-badge { padding: 4px 10px; border-radius: 20px; font-size: 0.75em; font-weight: 600; }
        .status-PASS { background: rgba(46,213,115,0.2); color: #2ed573; }
        .status-FAIL { background: rgba(255,107,107,0.2); color: #ff6b6b; }
        
        .http-status { font-weight: 600; padding: 4px 8px; border-radius: 4px; }
        .http-2xx { background: rgba(46,213,115,0.2); color: #2ed573; }
        .http-3xx { background: rgba(72,219,251,0.2); color: #48dbfb; }
        .http-4xx { background: rgba(254,202,87,0.2); color: #feca57; }
        .http-5xx { background: rgba(255,71,87,0.2); color: #ff4757; }
        .http-0xx { background: rgba(108,92,231,0.2); color: #a29bfe; }
        
        .details-panel { display: none; background: rgba(0,0,0,0.3); padding: 20px; margin: 0 10px 10px; border-radius: 8px; }
        .details-panel.open { display: block; }
        
        .detail-section { margin-bottom: 15px; }
        .detail-section h4 { color: #48dbfb; margin-bottom: 8px; font-size: 0.9em; text-transform: uppercase; letter-spacing: 1px; }
        .detail-content {
            background: rgba(0,0,0,0.3);
            padding: 12px;
            border-radius: 6px;
            font-family: 'Monaco', 'Menlo', monospace;
            font-size: 0.85em;
            overflow-x: auto;
            white-space: pre-wrap;
            word-break: break-all;
            max-height: 300px;
            overflow-y: auto;
        }
        
        .vuln-alert {
            background: rgba(255,71,87,0.15);
            border-left: 4px solid #ff4757;
            padding: 12px;
            margin-bottom: 10px;
            border-radius: 0 6px 6px 0;
        }
        .vuln-alert strong { color: #ff6b6b; }
        
        .header-alert {
            background: rgba(254,202,87,0.15);
            border-left: 4px solid #feca57;
            padding: 12px;
            margin-bottom: 10px;
            border-radius: 0 6px 6px 0;
        }
        
        .info-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 10px; margin-bottom: 15px; }
        .info-item { background: rgba(255,255,255,0.05); padding: 10px; border-radius: 6px; }
        .info-label { font-size: 0.75em; opacity: 0.6; margin-bottom: 4px; }
        .info-value { font-weight: 500; }
        
        .toggle-icon { transition: transform 0.3s; }
        .category-section.collapsed .toggle-icon { transform: rotate(-90deg); }
        
        .download-section { text-align: center; margin-top: 30px; padding: 20px; }
        .btn {
            background: linear-gradient(90deg, #48dbfb, #0abde3);
            color: #1a1a2e;
            border: none;
            padding: 12px 30px;
            font-size: 1em;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            margin: 5px;
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 5px 20px rgba(72,219,251,0.4); }
        
        .meta-info { text-align: center; font-size: 0.85em; opacity: 0.6; margin-bottom: 30px; }
        
        @media (max-width: 768px) {
            .test-row { grid-template-columns: 1fr; gap: 8px; }
            .summary-grid { grid-template-columns: repeat(2, 1fr); }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🔒 Penetration Test Report</h1>
        <p class="meta-info">Generated: ${now.toLocaleString()} | Target: ${results[0]?.url || 'N/A'}</p>
        ${userCondition ? `<p class="meta-info" style="color:#feca57; margin-top:-20px;">Custom Success Condition: <code style="background:rgba(0,0,0,0.3);padding:2px 6px;border-radius:4px;">${this.escapeHtml(userCondition)}</code></p>` : ''}
        
        <div class="summary-grid">
            <div class="score-card">
                <div class="score-circle">${grade}</div>
                <div class="score-details">
                    <div class="score-label">Security Score</div>
                    <div class="score-value">${score}/100</div>
                </div>
            </div>
            
            <div class="stat-card"><div class="number">${stats.total}</div><div class="label">Total Tests</div></div>
            <div class="stat-card passed"><div class="number">${stats.passed}</div><div class="label">Passed</div></div>
            <div class="stat-card failed"><div class="number">${stats.failed}</div><div class="label">Failed</div></div>
            <div class="stat-card critical"><div class="number">${stats.critical}</div><div class="label">Critical</div></div>
            <div class="stat-card high"><div class="number">${stats.high}</div><div class="label">High</div></div>
            <div class="stat-card medium"><div class="number">${stats.medium}</div><div class="label">Medium</div></div>
            <div class="stat-card low"><div class="number">${stats.low}</div><div class="label">Low</div></div>
            <div class="stat-card vuln"><div class="number">${stats.vulnsFound}</div><div class="label">Vulns Found</div></div>
        </div>

        ${Object.keys(remediationSummary).length > 0 ? `
        <div class="remediation-section">
            <h3 class="remediation-title">🛡️ Top Remediation Actions</h3>
            ${Object.entries(remediationSummary).map(([type, data]) => `
            <div class="remediation-item">
                <div class="remediation-category">${type} (${data.count} issues)</div>
                <div>${data.advice}</div>
            </div>
            `).join('')}
        </div>
        ` : ''}
        
        ${Object.entries(byCategory).map(([category, tests]) => `
        <div class="category-section">
            <div class="category-header" onclick="toggleCategory(this)">
                <span>${category} (${tests.length} tests)</span>
                <span class="toggle-icon">▼</span>
            </div>
            <div class="category-content">
                ${tests.map((r, idx) => `
                <div class="test-row" onclick="toggleDetails('${category.replace(/\s+/g, '_')}-${idx}')">
                    <div>
                        <strong>${self.escapeHtml(r.variant)}</strong>
                        <div style="font-size:0.85em;opacity:0.7;margin-top:4px;">${self.escapeHtml(r.payload_desc || '')}</div>
                        <div style="font-size:0.75em;color:#48dbfb;margin-top:4px;">📋 Click to view request/response details</div>
                    </div>
                    <div><span class="severity-badge severity-${r.severity}">${r.severity}</span></div>
                    <div><span class="status-badge status-${r.is_passed}">${r.is_passed}</span></div>
                    <div><span class="http-status http-${Math.floor(r.status / 100)}xx">${r.status}</span></div>
                    <div>${r.condition_met != null ? `<span style="font-size:0.75em;padding:4px 8px;border-radius:4px;background:${r.condition_met ? '#ff475733;color:#ff6b6b' : '#2ed57333;color:#2ed573'}">Cond: ${r.condition_met}</span>` : '<span style="opacity:0.3">-</span>'}</div>
                    <div style="font-size:0.85em;opacity:0.7;">${r.duration}ms / ${r.size}B</div>
                </div>
                <div class="details-panel" id="${category.replace(/\s+/g, '_')}-${idx}">
                    <div class="info-grid">
                        <div class="info-item"><div class="info-label">METHOD</div><div class="info-value">${r.method}</div></div>
                        <div class="info-item"><div class="info-label">URL</div><div class="info-value" style="word-break:break-all;">${self.escapeHtml(r.url)}</div></div>
                        <div class="info-item"><div class="info-label">TARGET FIELD</div><div class="info-value" style="color:#ffd93d;">${self.escapeHtml(r.target_field || 'N/A')}</div></div>
                        <div class="info-item"><div class="info-label">PAYLOAD USED</div><div class="info-value" style="word-break:break-all;color:#ff6b6b;">${self.escapeHtml(r.payload_used)}</div></div>
                        <div class="info-item"><div class="info-label">TEST TYPE</div><div class="info-value">${r.type}</div></div>
                    </div>
                    
                    ${r.vulnerabilities_detected && r.vulnerabilities_detected.length > 0 ? `
                    <div class="detail-section">
                        <h4>⚠️ Vulnerabilities Detected</h4>
                        ${r.vulnerabilities_detected.map(v => `
                        <div class="vuln-alert"><strong>${v.category.toUpperCase()}</strong>: ${v.description} <span class="severity-badge severity-${v.severity}" style="margin-left:10px;">${v.severity}</span></div>
                        `).join('')}
                    </div>
                    ` : ''}
                    
                    ${r.header_issues && r.header_issues.length > 0 ? `
                    <div class="detail-section">
                        <h4>🔐 Security Header Issues</h4>
                        ${r.header_issues.map(h => `
                        <div class="header-alert"><strong>${h.header}</strong>: ${h.issue} <span class="severity-badge severity-${h.severity}" style="margin-left:10px;">${h.severity}</span></div>
                        `).join('')}
                    </div>
                    ` : ''}
                    
                    <div class="detail-section"><h4>Request Headers</h4><div class="detail-content">${self.escapeHtml(r.req_headers ? self.formatJson(r.req_headers) : 'None')}</div></div>
                    <div class="detail-section"><h4>Request Body</h4><div class="detail-content">${self.escapeHtml(r.req_body || 'None')}</div></div>
                    <div class="detail-section"><h4>Response Headers</h4><div class="detail-content">${self.escapeHtml(r.response_headers ? self.formatJson(r.response_headers) : 'None')}</div></div>
                    <div class="detail-section"><h4>Response Body (Preview)</h4><div class="detail-content">${self.escapeHtml((r.response_body || '').substring(0, 2000))}${(r.response_body || '').length > 2000 ? '\\n\\n... (truncated)' : ''}</div></div>
                    
                    ${r.error ? `<div class="detail-section"><h4>❌ Error</h4><div class="vuln-alert">${self.escapeHtml(r.error)}</div></div>` : ''}
                </div>
                `).join('')}
            </div>
        </div>
        `).join('')}
        
        <div class="download-section">
            <button class="btn" onclick="downloadCSV()">📊 Download CSV</button>
            <button class="btn" onclick="window.print()">🖨️ Print Report</button>
        </div>
    </div>
    
    <script>
        // Sanitize results to prevent XSS in embedded JSON
        const testResults = JSON.parse(${JSON.stringify(JSON.stringify(results.map(r => ({
            ...r,
            response_body: (r.response_body || '').substring(0, 500),
            req_body: r.req_body || '',
            req_headers: r.req_headers || '',
            response_headers: r.response_headers || ''
        }))))});
        
        function toggleCategory(el) {
            const section = el.parentElement;
            const content = el.nextElementSibling;
            section.classList.toggle('collapsed');
            if (content.style.display === 'none') {
                content.style.display = 'block';
            } else {
                content.style.display = 'none';
            }
        }
        
        function toggleDetails(id) {
            if (event) event.stopPropagation();
            const panel = document.getElementById(id);
            if (panel) {
                if (panel.classList.contains('open')) {
                    panel.classList.remove('open');
                    panel.style.display = 'none';
                } else {
                    panel.classList.add('open');
                    panel.style.display = 'block';
                }
            }
        }
        
        function downloadCSV() {
            const headers = ['Variant', 'Category', 'Test Type', 'Severity', 'Status Code', 'Result', 'Failure Reason', 
                'Duration (ms)', 'Size (bytes)', 'Method', 'URL', 'Payload Used', 'Payload Description',
                'Request Headers', 'Request Body', 'Response Headers', 'Response Body', 
                'Vulnerabilities', 'Header Issues', 'Condition Met', 'Error'];
            
            const csvRows = [headers.join(',')];
            
            testResults.forEach(row => {
                const vulns = (row.vulnerabilities_detected || []).map(v => v.category + ': ' + v.description).join('; ');
                const headerIssues = (row.header_issues || []).map(h => h.header + ': ' + h.issue).join('; ');
                
                const values = [
                    '"' + (row.variant || '').replace(/"/g, '""') + '"',
                    '"' + (row.category || '').replace(/"/g, '""') + '"',
                    row.type,
                    row.severity,
                    row.status,
                    row.is_passed,
                    '"' + (row.failure_reason || '').replace(/"/g, '""') + '"',
                    row.duration,
                    row.size,
                    row.method,
                    '"' + (row.url || '').replace(/"/g, '""') + '"',
                    '"' + (row.payload_used || '').replace(/"/g, '""') + '"',
                    '"' + (row.payload_desc || '').replace(/"/g, '""') + '"',
                    '"' + (row.req_headers || '').replace(/"/g, '""') + '"',
                    '"' + (row.req_body || '').replace(/"/g, '""') + '"',
                    '"' + (row.response_headers || '').replace(/"/g, '""') + '"',
                    '"' + ((row.response_body || '').substring(0, 500)).replace(/"/g, '""') + '"',
                    '"' + vulns.replace(/"/g, '""') + '"',
                    '"' + headerIssues.replace(/"/g, '""') + '"',
                    row.condition_met != null ? row.condition_met : '',
                    '"' + (row.error || '').replace(/"/g, '""') + '"'
                ];
                csvRows.push(values.join(','));
            });
            
            const blob = new Blob([csvRows.join('\\r\\n')], { type: 'text/csv;charset=utf-8;' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = 'pentest_report_${timestamp}.csv';
            link.click();
            URL.revokeObjectURL(url);
        }
    </script>
</body>
</html>`;

        // Download HTML Report
        const blob = new Blob([html], { type: 'text/html;charset=utf-8;' });
        const url = URL.createObjectURL(blob);

        const link = document.createElement("a");
        link.setAttribute("href", url);
        link.setAttribute("download", `pentest_report_${timestamp}.html`);
        document.body.appendChild(link);
        link.click();

        // Cleanup
        setTimeout(() => {
            document.body.removeChild(link);
            URL.revokeObjectURL(url);
        }, 100);
    },

    // Helper: Calculate OWASP Coverage
    calculateOwaspCoverage(results) {
        const coverage = {};
        results.forEach(r => {
            const cat = r.category || 'Other';
            if (!coverage[cat]) coverage[cat] = { total: 0, passed: 0, failed: 0 };
            coverage[cat].total++;
            if (r.is_passed === 'PASS') coverage[cat].passed++;
            else coverage[cat].failed++;
        });
        return coverage;
    },

    // Helper: Generate Remediation Summary
    generateRemediationSummary(results) {
        const summary = {};
        results.forEach(r => {
            if (r.vulnerabilities_detected && r.vulnerabilities_detected.length > 0) {
                r.vulnerabilities_detected.forEach(v => {
                    const cat = v.category || 'General';
                    if (!summary[cat]) {
                        summary[cat] = {
                            count: 0,
                            remediation: v.remediation || 'Refer to OWASP guidelines.'
                        };
                    } else {
                        summary[cat].count++;
                    }
                });
            }
        });
        return summary;
    }
};

// Export for use in Alpine component
if (typeof window !== 'undefined') {
    window.AiTestModule = AiTestModule;
}
