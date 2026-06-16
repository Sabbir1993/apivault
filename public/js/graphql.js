/**
 * ApiVault — GraphQL Helper Module
 * Schema introspection, syntax highlighting, autocomplete, and query formatting.
 */
window.GraphQLHelper = {

    // Standard introspection query
    INTROSPECTION_QUERY: `
        query IntrospectionQuery {
            __schema {
                queryType { name }
                mutationType { name }
                subscriptionType { name }
                types {
                    ...FullType
                }
            }
        }

        fragment FullType on __Type {
            kind
            name
            description
            fields(includeDeprecated: true) {
                name
                description
                args {
                    ...InputValue
                }
                type {
                    ...TypeRef
                }
                isDeprecated
                deprecationReason
            }
            inputFields {
                ...InputValue
            }
            enumValues(includeDeprecated: true) {
                name
                description
                isDeprecated
                deprecationReason
            }
        }

        fragment InputValue on __InputValue {
            name
            description
            type {
                ...TypeRef
            }
            defaultValue
        }

        fragment TypeRef on __Type {
            kind
            name
            ofType {
                kind
                name
                ofType {
                    kind
                    name
                    ofType {
                        kind
                        name
                        ofType {
                            kind
                            name
                        }
                    }
                }
            }
        }
    `,

    /**
     * Introspect a GraphQL schema from a URL.
     * @param {string} url - The GraphQL endpoint URL
     * @param {Object} headers - Optional headers to include
     * @returns {Promise<Object>} Parsed schema data
     */
    async introspectSchema(url, headers = {}) {
        const response = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                ...headers
            },
            body: JSON.stringify({ query: this.INTROSPECTION_QUERY })
        });

        if (!response.ok) {
            throw new Error(`Introspection failed: ${response.status} ${response.statusText}`);
        }

        const result = await response.json();
        if (result.errors && result.errors.length > 0) {
            throw new Error(`Introspection errors: ${result.errors.map(e => e.message).join(', ')}`);
        }

        return result.data.__schema;
    },

    /**
     * Parse schema into organized docs structure.
     * @param {Object} schema - The introspected __schema object
     * @returns {Object} Organized schema { queries, mutations, subscriptions, types }
     */
    parseSchemaForDocs(schema) {
        if (!schema) return { queries: [], mutations: [], subscriptions: [], types: [] };

        const builtInTypes = ['String', 'Int', 'Float', 'Boolean', 'ID', '__Schema', '__Type', '__Field', '__InputValue', '__EnumValue', '__Directive', '__DirectiveLocation'];

        const findType = (name) => schema.types.find(t => t.name === name);

        const queries = [];
        const mutations = [];
        const subscriptions = [];
        const types = [];

        // Extract queries
        if (schema.queryType) {
            const qt = findType(schema.queryType.name);
            if (qt && qt.fields) {
                qt.fields.forEach(f => {
                    queries.push({
                        name: f.name,
                        description: f.description || '',
                        args: f.args || [],
                        returnType: this.typeToString(f.type),
                        isDeprecated: f.isDeprecated,
                        deprecationReason: f.deprecationReason
                    });
                });
            }
        }

        // Extract mutations
        if (schema.mutationType) {
            const mt = findType(schema.mutationType.name);
            if (mt && mt.fields) {
                mt.fields.forEach(f => {
                    mutations.push({
                        name: f.name,
                        description: f.description || '',
                        args: f.args || [],
                        returnType: this.typeToString(f.type),
                        isDeprecated: f.isDeprecated
                    });
                });
            }
        }

        // Extract subscriptions
        if (schema.subscriptionType) {
            const st = findType(schema.subscriptionType.name);
            if (st && st.fields) {
                st.fields.forEach(f => {
                    subscriptions.push({
                        name: f.name,
                        description: f.description || '',
                        args: f.args || [],
                        returnType: this.typeToString(f.type)
                    });
                });
            }
        }

        // Extract user-defined types (filter out builtins)
        schema.types.forEach(t => {
            if (!t.name.startsWith('__') && !builtInTypes.includes(t.name) &&
                t.name !== schema.queryType?.name &&
                t.name !== schema.mutationType?.name &&
                t.name !== schema.subscriptionType?.name) {
                types.push({
                    name: t.name,
                    kind: t.kind,
                    description: t.description || '',
                    fields: (t.fields || []).map(f => ({
                        name: f.name,
                        type: this.typeToString(f.type),
                        description: f.description || '',
                        args: f.args || []
                    })),
                    inputFields: (t.inputFields || []).map(f => ({
                        name: f.name,
                        type: this.typeToString(f.type),
                        description: f.description || ''
                    })),
                    enumValues: (t.enumValues || []).map(v => ({
                        name: v.name,
                        description: v.description || ''
                    }))
                });
            }
        });

        return { queries, mutations, subscriptions, types };
    },

    /**
     * Convert a __Type reference to a human-readable string.
     */
    typeToString(type) {
        if (!type) return 'Unknown';
        if (type.kind === 'NON_NULL') {
            return this.typeToString(type.ofType) + '!';
        }
        if (type.kind === 'LIST') {
            return '[' + this.typeToString(type.ofType) + ']';
        }
        return type.name || 'Unknown';
    },

    /**
     * Get autocomplete suggestions based on the schema and current context.
     * @param {Object} parsedSchema - Output from parseSchemaForDocs()
     * @param {string} currentWord - The word being typed
     * @returns {Array} List of suggestion objects { label, type, detail }
     */
    getSuggestions(parsedSchema, currentWord) {
        if (!parsedSchema || !currentWord) return [];

        const word = currentWord.toLowerCase();
        const suggestions = [];

        // Suggest query fields
        parsedSchema.queries.forEach(q => {
            if (q.name.toLowerCase().startsWith(word)) {
                suggestions.push({
                    label: q.name,
                    type: 'query',
                    detail: `→ ${q.returnType}`,
                    description: q.description
                });
            }
        });

        // Suggest mutation fields
        parsedSchema.mutations.forEach(m => {
            if (m.name.toLowerCase().startsWith(word)) {
                suggestions.push({
                    label: m.name,
                    type: 'mutation',
                    detail: `→ ${m.returnType}`,
                    description: m.description
                });
            }
        });

        // Suggest type names
        parsedSchema.types.forEach(t => {
            if (t.name.toLowerCase().startsWith(word)) {
                suggestions.push({
                    label: t.name,
                    type: 'type',
                    detail: t.kind,
                    description: t.description
                });
            }
            // Suggest fields of types
            (t.fields || []).forEach(f => {
                if (f.name.toLowerCase().startsWith(word)) {
                    suggestions.push({
                        label: f.name,
                        type: 'field',
                        detail: `${t.name}.${f.name}: ${f.type}`,
                        description: f.description
                    });
                }
            });
        });

        // Deduplicate by label
        const seen = new Set();
        return suggestions.filter(s => {
            if (seen.has(s.label)) return false;
            seen.add(s.label);
            return true;
        }).slice(0, 20);
    },

    /**
     * Syntax highlight a GraphQL query string for display.
     * Returns HTML with color spans.
     */
    highlightGraphQL(code) {
        if (!code) return '';

        let html = this.escapeHtml(code);

        // Comments
        html = html.replace(/(#[^\n]*)/g, '<span class="text-gray-500 italic">$1</span>');

        // Keywords
        html = html.replace(/\b(query|mutation|subscription|fragment|on|type|input|enum|scalar|interface|union|extend|schema|directive)\b/g,
            '<span class="text-pink-400 font-semibold">$1</span>');

        // Directives
        html = html.replace(/(@\w+)/g, '<span class="text-purple-400">$1</span>');

        // Variables
        html = html.replace(/(\$\w+)/g, '<span class="text-orange-400">$1</span>');

        // Type names (capitalized words after : or in type refs)
        html = html.replace(/:\s*(\[?)([A-Z]\w*)/g, ': $1<span class="text-yellow-300">$2</span>');

        // Strings
        html = html.replace(/"([^"\\]|\\.)*"/g, '<span class="text-green-400">$&</span>');

        // Numbers
        html = html.replace(/\b(\d+\.?\d*)\b/g, '<span class="text-cyan-400">$1</span>');

        // Booleans and null
        html = html.replace(/\b(true|false|null)\b/g, '<span class="text-cyan-400 font-semibold">$1</span>');

        // Braces and brackets
        html = html.replace(/([{}()\[\]])/g, '<span class="text-gray-400">$1</span>');

        // Exclamation (non-null)
        html = html.replace(/!/g, '<span class="text-red-400 font-bold">!</span>');

        return html;
    },

    /**
     * Format/beautify a GraphQL query.
     */
    formatQuery(query) {
        if (!query || !query.trim()) return '';

        let result = '';
        let indent = 0;
        let inString = false;
        const INDENT = '  ';

        // Normalize whitespace first
        const tokens = this.tokenize(query);

        for (let i = 0; i < tokens.length; i++) {
            const token = tokens[i];
            const next = tokens[i + 1] || '';
            const prev = tokens[i - 1] || '';

            if (token === '{') {
                result += ' {\n';
                indent++;
                result += INDENT.repeat(indent);
            } else if (token === '}') {
                indent = Math.max(0, indent - 1);
                result = result.trimEnd() + '\n' + INDENT.repeat(indent) + '}';
                if (next && next !== '}' && next !== ')') {
                    result += '\n' + INDENT.repeat(indent);
                }
            } else if (token === '(') {
                result += '(';
            } else if (token === ')') {
                result += ')';
            } else if (token === ':') {
                result += ': ';
            } else if (token === ',') {
                result += ', ';
            } else if (token === '...') {
                result += '...';
            } else {
                // Regular token (field name, type, keyword, etc.)
                if (result.endsWith('\n' + INDENT.repeat(indent))) {
                    result += token;
                } else if (prev === '(' || prev === ':' || prev === '...' || prev === '$' || prev === '@' || prev === '!' || prev === '[') {
                    result += token;
                } else if (token === '!' || token === ']') {
                    result += token;
                } else if (token === '$' || token === '@' || token === '[') {
                    result += token;
                } else {
                    // Add space/newline between fields
                    if (result.length > 0 && !result.endsWith(' ') && !result.endsWith('\n') && !result.endsWith('(') && !result.endsWith('[')) {
                        // Check if this is a new field on the same level
                        const lastChar = result.trimEnd().slice(-1);
                        if (lastChar === '}' || (prev !== '{' && prev !== '(' && prev !== ':' && prev !== ',' && prev !== '[' && prev !== '!' && !result.endsWith(INDENT.repeat(indent)))) {
                            result += '\n' + INDENT.repeat(indent);
                        } else {
                            result += ' ';
                        }
                    }
                    result += token;
                }
            }
        }

        return result.trim();
    },

    /**
     * Tokenize a GraphQL query string.
     */
    tokenize(query) {
        const tokens = [];
        let current = '';
        let inString = false;
        let i = 0;

        while (i < query.length) {
            const char = query[i];

            if (inString) {
                current += char;
                if (char === '"' && query[i - 1] !== '\\') {
                    tokens.push(current);
                    current = '';
                    inString = false;
                }
                i++;
                continue;
            }

            if (char === '"') {
                if (current.trim()) tokens.push(current.trim());
                current = '"';
                inString = true;
                i++;
                continue;
            }

            if (char === '#') {
                // Comment — skip to end of line
                if (current.trim()) tokens.push(current.trim());
                current = '';
                while (i < query.length && query[i] !== '\n') i++;
                continue;
            }

            if ('{}()[]!:,@$'.includes(char)) {
                if (current.trim()) tokens.push(current.trim());
                current = '';

                // Handle spread operator
                if (char === '.' && query[i + 1] === '.' && query[i + 2] === '.') {
                    tokens.push('...');
                    i += 3;
                    continue;
                }

                tokens.push(char);
                i++;
                continue;
            }

            // Handle spread operator
            if (char === '.' && query[i + 1] === '.' && query[i + 2] === '.') {
                if (current.trim()) tokens.push(current.trim());
                current = '';
                tokens.push('...');
                i += 3;
                continue;
            }

            if (/\s/.test(char)) {
                if (current.trim()) tokens.push(current.trim());
                current = '';
                i++;
                continue;
            }

            current += char;
            i++;
        }

        if (current.trim()) tokens.push(current.trim());

        return tokens;
    },

    /**
     * Generate an example query from schema docs.
     */
    generateExampleQuery(parsedSchema) {
        if (!parsedSchema || parsedSchema.queries.length === 0) return '{\n  \n}';

        const firstQuery = parsedSchema.queries[0];
        let query = '{\n';
        query += `  ${firstQuery.name}`;

        if (firstQuery.args && firstQuery.args.length > 0) {
            const argExamples = firstQuery.args.slice(0, 2).map(a => {
                return `${a.name}: ${this.defaultValueForType(this.typeToString(a.type))}`;
            });
            if (argExamples.length > 0) {
                query += `(${argExamples.join(', ')})`;
            }
        }

        query += ' {\n    __typename\n  }\n}';
        return query;
    },

    /**
     * Get a default example value for a GraphQL type.
     */
    defaultValueForType(typeName) {
        const clean = typeName.replace(/[!\[\]]/g, '');
        switch (clean) {
            case 'String': return '"example"';
            case 'Int': return '0';
            case 'Float': return '0.0';
            case 'Boolean': return 'true';
            case 'ID': return '"1"';
            default: return '"..."';
        }
    },

    /**
     * Build args signature string for display.
     */
    argsToString(args) {
        if (!args || args.length === 0) return '';
        return '(' + args.map(a => `${a.name}: ${this.typeToString(a.type)}`).join(', ') + ')';
    },

    /**
     * Escape HTML special characters.
     */
    escapeHtml(str) {
        const map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return str.replace(/[&<>"']/g, c => map[c]);
    }
};
