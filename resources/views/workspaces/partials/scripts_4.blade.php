                saveCurrentResponse() {
                    if (!this.response) return;
                    this.newResponseExampleName = 'Example Response';
                    this.showSaveResponseModal = true;
                    
                    window.focus();
                    setTimeout(() => {
                        const el = document.getElementById('new-response-example-name');
                        if (el) el.focus();
                    }, 100);
                },

                confirmSaveResponse() {
                    const name = this.newResponseExampleName;
                    if (!name) {
                        toastr.error('Please enter a name');
                        return;
                    }

                    axios.post(`/api/collections/${this.currentRequest.collection_id}/requests/${this.currentRequest.id}/responses`, {
                        name: name,
                        status_code: this.response.status_code,
                        duration_ms: this.response.duration_ms,
                        size_bytes: this.response.size_bytes,
                        response_headers: this.response.response_headers,
                        response_body: this.response.response_body
                    })
                    .then(res => {
                        this.showSaveResponseModal = false;
                        toastr.success('Response saved as example');
                        if (!this.currentRequest.saved_responses) {
                            this.currentRequest.saved_responses = [];
                        }
                        this.currentRequest.saved_responses.push(res.data);
                    })
                    .catch(err => {
                        toastr.error('Error saving response');
                    });
                },

                deleteSavedResponse(responseId) {
                    if (!confirm('Delete this example?')) return;

                    axios.delete(`/api/collections/${this.currentRequest.collection_id}/requests/${this.currentRequest.id}/responses/${responseId}`)
                        .then(() => {
                            this.currentRequest.saved_responses = this.currentRequest.saved_responses.filter(r => r.id !== responseId);
                            toastr.success('Example deleted');
                        })
                        .catch(err => {
                            toastr.error('Error deleting example');
                        });
                },

                copyCodeSnippet() {
                    const code = this.generateCodeSnippet();
                    navigator.clipboard.writeText(code).then(() => {
                        toastr.success('Code copied to clipboard');
                    });
                },

                generateCodeSnippet() {
                    if (!this.currentRequest) return '';
                    
                    const req = this.currentRequest;
                    const method = req.method;
                    const rawUrl = req.url || '';
                    const url = this.resolveString(rawUrl);
                    const rawHeaders = this.keyValueListToObj(req.headers_list);
                    const headers = {};
                    Object.entries(rawHeaders).forEach(([k, v]) => {
                        headers[this.resolveString(k)] = this.resolveString(v);
                    });

                    let body = '';
                    if (req.body_type === 'json') {
                        body = this.resolveString(req.body);
                    } else if (req.body_type === 'form-data') {
                        // For form-data, we'll build a simplified representation or specific code for each lang
                    }
                    
                    const lang = this.selectedCodeLanguage;

                    // cURL
                    if (lang === 'curl') {
                        let snippet = `curl --location '${url}' \\\n--request ${method}`;
                        Object.entries(headers).forEach(([k, v]) => {
                            snippet += ` \\\n--header '${k}: ${v}'`;
                        });
                        if (method !== 'GET' && req.body_type === 'json' && body) {
                            snippet += ` \\\n--data-raw '${body}'`;
                        } else if (method !== 'GET' && req.body_type === 'form-data') {
                            req.body_form_data_list.forEach(f => {
                                if (f.enabled) {
                                    if (f.type === 'file') {
                                        snippet += ` \\\n--form '${this.resolveString(f.key)}=@"/path/to/file"'`;
                                    } else {
                                        snippet += ` \\\n--form '${this.resolveString(f.key)}="${this.resolveString(f.value)}"'`;
                                    }
                                }
                            });
                        }
                        return snippet;
                    }

                    // HTTP
                    if (lang === 'http') {
                        const urlObj = new URL(url.startsWith('http') ? url : 'http://' + url);
                        let snippet = `${method} ${urlObj.pathname}${urlObj.search} HTTP/1.1\nHost: ${urlObj.host}\n`;
                        Object.entries(headers).forEach(([k, v]) => {
                            snippet += `${k}: ${v}\n`;
                        });
                        if (method !== 'GET' && body) {
                            snippet += `\n${body}`;
                        }
                        return snippet;
                    }

                    // Go
                    if (lang === 'go') {
                        let snippet = `package main\n\nimport (\n  "fmt"\n  "strings"\n  "net/http"\n  "io/ioutil"\n)\n\nfunc main() {\n  url := "${url}"\n  method := "${method}"\n`;
                        if (body) {
                            snippet += `  payload := strings.NewReader(\`${body}\`)\n`;
                        } else {
                            snippet += `  payload := nil\n`;
                        }
                        snippet += `  client := &http.Client {}\n  req, err := http.NewRequest(method, url, payload)\n\n  if err != nil {\n    fmt.Println(err)\n    return\n  }\n`;
                        Object.entries(headers).forEach(([k, v]) => {
                            snippet += `  req.Header.Add("${k}", "${v}")\n`;
                        });
                        snippet += `\n  res, err := client.Do(req)\n  if err != nil {\n    fmt.Println(err)\n    return\n  }\n  defer res.Body.Close()\n\n  body, err := ioutil.ReadAll(res.Body)\n  if err != nil {\n    fmt.Println(err)\n    return\n  }\n  fmt.Println(string(body))\n}`;
                        return snippet;
                    }

                    // Python - Requests
                    if (lang === 'python-requests') {
                        let snippet = `import requests\nimport json\n\nurl = "${url}"\n\n`;
                        if (req.body_type === 'json' && body) {
                            snippet += `payload = json.dumps(${body})\n`;
                        } else {
                            snippet += `payload = {}\n`;
                        }
                        snippet += `headers = {\n`;
                        Object.entries(headers).forEach(([k, v]) => {
                            snippet += `  '${k}': '${v}',\n`;
                        });
                        snippet += `}\n\nresponse = requests.request("${method}", url, headers=headers, data=payload)\n\nprint(response.text)`;
                        return snippet;
                    }

                    // JavaScript - Fetch
                    if (lang === 'javascript-fetch') {
                        let snippet = `const myHeaders = new Headers();\n`;
                        Object.entries(headers).forEach(([k, v]) => {
                            snippet += `myHeaders.append("${k}", "${v}");\n`;
                        });
                        snippet += `\nconst requestOptions = {\n  method: "${method}",\n  headers: myHeaders,\n`;
                        if (method !== 'GET' && body) {
                            snippet += `  body: \`${body}\`,\n`;
                        }
                        snippet += `  redirect: "follow"\n};\n\nfetch("${url}", requestOptions)\n  .then((response) => response.text())\n  .then((result) => console.log(result))\n  .catch((error) => console.error(error));`;
                        return snippet;
                    }

                    // Node.js - Axios
                    if (lang === 'nodejs-axios') {
                        let snippet = `const axios = require('axios');\n`;
                        if (method !== 'GET' && body) {
                            snippet += `let data = JSON.stringify(${body});\n\n`;
                        } else {
                            snippet += `let data = '';\n\n`;
                        }
                        snippet += `let config = {\n  method: '${method.toLowerCase()}',\n  maxBodyLength: Infinity,\n  url: '${url}',\n  headers: {\n`;
                        Object.entries(headers).forEach(([k, v], i, arr) => {
                            snippet += `    '${k}': '${v}'${i === arr.length - 1 ? '' : ','}\n`;
                        });
                        snippet += `  }${body ? ',\n  data : data' : ''}\n};\n\naxios.request(config)\n.then((response) => {\n  console.log(JSON.stringify(response.data));\n})\n.catch((error) => {\n  console.log(error);\n});\n`;
                        return snippet;
                    }

                    // PHP - cURL
                    if (lang === 'php-curl') {
                        let snippet = `\x3C?php\n\n$curl = curl_init();\n\ncurl_setopt_array($curl, array(\n  CURLOPT_URL => '${url}',\n  CURLOPT_RETURNTRANSFER => true,\n  CURLOPT_ENCODING => '',\n  CURLOPT_MAXREDIRS => 10,\n  CURLOPT_TIMEOUT => 0,\n  CURLOPT_FOLLOWLOCATION => true,\n  CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,\n  CURLOPT_CUSTOMREQUEST => '${method}',\n`;
                        if (method !== 'GET' && body) {
                            snippet += `  CURLOPT_POSTFIELDS => '${body}',\n`;
                        }
                        const headerLines = Object.entries(headers).map(([k, v]) => `    '${k}: ${v}'`).join(',\n');
                        if (headerLines) {
                            snippet += `  CURLOPT_HTTPHEADER => array(\n${headerLines}\n  ),\n`;
                        }
                        snippet += `));\n\n$response = curl_exec($curl);\n\ncurl_close($curl);\necho $response;\n`;
                        return snippet;
                    }

                    // Java - OkHttp
                    if (lang === 'java-okhttp') {
                        let snippet = `OkHttpClient client = new OkHttpClient().newBuilder().build();\n`;
                        if (method !== 'GET' && body) {
                            snippet += `MediaType mediaType = MediaType.parse("application/json");\nRequestBody body = RequestBody.create(mediaType, "${body.replace(/"/g, '\\"')}");\n`;
                        } else {
                            snippet += `RequestBody body = null;\n`;
                        }
                        snippet += `Request request = new Request.Builder()\n  .url("${url}")\n  .method("${method}", body)\n`;
                        Object.entries(headers).forEach(([k, v]) => {
                            snippet += `  .addHeader("${k}", "${v}")\n`;
                        });
                        snippet += `  .build();\nResponse response = client.newCall(request).execute();`;
                        return snippet;
                    }

                    // JavaScript - jQuery
                    if (lang === 'javascript-jquery') {
                        let snippet = `var settings = {\n  "url": "${url}",\n  "method": "${method}",\n  "timeout": 0,\n  "headers": {\n`;
                        Object.entries(headers).forEach(([k, v], i, arr) => {
                            snippet += `    "${k}": "${v}"${i === arr.length - 1 ? '' : ','}\n`;
                        });
                        snippet += `  },\n`;
                        if (method !== 'GET' && body) {
                            snippet += `  "data": ${JSON.stringify(body)},\n`;
                        }
                        snippet += `};\n\n$.ajax(settings).done(function (response) {\n  console.log(response);\n});`;
                        return snippet;
                    }

                    // JavaScript - XHR
                    if (lang === 'javascript-xhr') {
                        let snippet = `var data = ${body ? JSON.stringify(body) : 'null'};\n\nvar xhr = new XMLHttpRequest();\nxhr.withCredentials = true;\n\nxhr.addEventListener("readystatechange", function() {\n  if(this.readyState === 4) {\n    console.log(this.responseText);\n  }\n});\n\nxhr.open("${method}", "${url}");\n`;
                        Object.entries(headers).forEach(([k, v]) => {
                            snippet += `xhr.setRequestHeader("${k}", "${v}");\n`;
                        });
                        snippet += `\nxhr.send(data);`;
                        return snippet;
                    }

                    // Node.js - Native
                    if (lang === 'nodejs-native') {
                        const urlObj = new URL(url.startsWith('http') ? url : 'http://' + url);
                        const isHttps = urlObj.protocol === 'https:';
                        let snippet = `var ${isHttps ? 'https' : 'http'} = require('follow-redirects').${isHttps ? 'https' : 'http'};\nvar fs = require('fs');\n\nvar options = {\n  'method': '${method}',\n  'hostname': '${urlObj.hostname}',\n  'path': '${urlObj.pathname}${urlObj.search}',\n  'headers': {\n`;
                        Object.entries(headers).forEach(([k, v], i, arr) => {
                            snippet += `    '${k}': '${v}'${i === arr.length - 1 ? '' : ','}\n`;
                        });
                        snippet += `  },\n  'maxRedirects': 20\n};\n\nvar req = ${isHttps ? 'https' : 'http'}.request(options, function (res) {\n  var chunks = [];\n\n  res.on("data", function (chunk) {\n    chunks.push(chunk);\n  });\n\n  res.on("end", function (chunk) {\n    var body = Buffer.concat(chunks);\n    console.log(body.toString());\n  });\n\n  res.on("error", function (error) {\n    console.error(error);\n  });\n});\n`;
                        if (method !== 'GET' && body) {
                            snippet += `\nvar postData = ${JSON.stringify(body)};\n\nreq.write(postData);\n`;
                        }
                        snippet += `req.end();`;
                        return snippet;
                    }

                    // PHP - Guzzle
                    if (lang === 'php-guzzle') {
                        let snippet = `\x3C?php\n$client = new \\GuzzleHttp\\Client();\n$response = $client->request('${method}', '${url}', [\n`;
                        if (method !== 'GET' && body) {
                            snippet += `  'body' => '${body}',\n`;
                        }
                        if (Object.keys(headers).length > 0) {
                            snippet += `  'headers' => [\n`;
                            Object.entries(headers).forEach(([k, v]) => {
                                snippet += `    '${k}' => '${v}',\n`;
                            });
                            snippet += `  ]\n`;
                        }
                        snippet += `]);\n\necho $response->getBody();\n`;
                        return snippet;
                    }

                    // Ruby - Net::HTTP
                    if (lang === 'ruby-nethttp') {
                        const urlObj = new URL(url.startsWith('http') ? url : 'http://' + url);
                        let snippet = `require "uri"\nrequire "net/http"\n\nurl = URI("${url}")\n\nhttps = Net::HTTP.new(url.host, url.port)\n`;
                        if (urlObj.protocol === 'https:') {
                            snippet += `https.use_ssl = true\n`;
                        }
                        snippet += `\nrequest = Net::HTTP::${method.charAt(0) + method.slice(1).toLowerCase()}.new(url)\n`;
                        Object.entries(headers).forEach(([k, v]) => {
                            snippet += `request["${k}"] = "${v}"\n`;
                        });
                        if (method !== 'GET' && body) {
                            snippet += `request.body = ${JSON.stringify(body)}\n`;
                        }
                        snippet += `\nresponse = https.request(request)\nputs response.read_body\n`;
                        return snippet;
                    }

                    // Kotlin - OkHttp
                    if (lang === 'kotlin-okhttp') {
                        let snippet = `val client = OkHttpClient()\n`;
                        if (method !== 'GET' && body) {
                            snippet += `val mediaType = "application/json".toMediaTypeOrNull()\nval body = "${body.replace(/"/g, '\\"')}".toRequestBody(mediaType)\n`;
                        } else {
                            snippet += `val body = null\n`;
                        }
                        snippet += `val request = Request.Builder()\n  .url("${url}")\n  .method("${method}", body)\n`;
                        Object.entries(headers).forEach(([k, v]) => {
                            snippet += `  .addHeader("${k}", "${v}")\n`;
                        });
                        snippet += `  .build()\nval response = client.newCall(request).execute()`;
                        return snippet;
                    }

                    // Rust - reqwest
                    if (lang === 'rust-reqwest') {
                        let snippet = `use reqwest::header::HeaderMap;\n\n#[tokio::main]\nasync func main() -> Result<(), Box<dyn std::error::Error>> {\n    let client = reqwest::Client::new();\n    let mut headers = HeaderMap::new();\n`;
                        Object.entries(headers).forEach(([k, v]) => {
                            snippet += `    headers.insert("${k}", "${v}".parse()?);\n`;
                        });
                        snippet += `\n    let res = client.${method.toLowerCase()}("${url}")\n        .headers(headers)\n`;
                        if (method !== 'GET' && body) {
                            snippet += `        .body(\`${body}\`)\n`;
                        }
                        snippet += `        .send()\n        .await?;\n    println!("{}", res.text().await?);\n    Ok(())\n}`;
                        return snippet;
                    }

                    // Dart - http
                    if (lang === 'dart-http') {
                        let snippet = `import 'package:http/http.dart' as http;\n\nvoid main() async {\n  var headers = {\n`;
                        Object.entries(headers).forEach(([k, v]) => {
                            snippet += `    '${k}': '${v}',\n`;
                        });
                        snippet += `  };\n  var request = http.Request('${method}', Uri.parse('${url}'));\n`;
                        if (method !== 'GET' && body) {
                            snippet += `  request.body = \`\`\`${body}\`\`\`;\n`;
                        }
                        snippet += `  request.headers.addAll(headers);\n\n  http.StreamedResponse response = await request.send();\n\n  if (response.statusCode == 200) {\n    print(await response.stream.bytesToString());\n  }\n  else {\n    print(response.reasonPhrase);\n  }\n}\n`;
                        return snippet;
                    }

                    // Swift - URLSession
                    if (lang === 'swift-urlsession') {
                        let snippet = `import Foundation\n\nvar semaphore = DispatchSemaphore (value: 0)\n\nvar request = URLRequest(url: URL(string: "${url}")!,timeoutInterval: Double.infinity)\nrequest.httpMethod = "${method}"\n`;
                        Object.entries(headers).forEach(([k, v]) => {
                            snippet += `request.addValue("${v}", forHTTPHeaderField: "${k}")\n`;
                        });
                        if (method !== 'GET' && body) {
                            snippet += `\nlet parameters = "${body.replace(/"/g, '\\"')}"\nlet postData = parameters.data(using: .utf8)\nrequest.httpBody = postData\n`;
                        }
                        snippet += `\nlet task = URLSession.shared.dataTask(with: request) { data, response, error in \n  guard let data = data else {\n    print(String(describing: error))\n    semaphore.signal()\n    return\n  }\n  print(String(data: data, encoding: .utf8)!)\n  semaphore.signal()\n}\n\ntask.resume()\nsemaphore.wait()\n`;
                        return snippet;
                    }

                    // Default Fallback
                    return `// Code generation for ${this.selectedCodeLanguage} implementation is coming soon.\n// Method: ${method}\n// URL: ${url}\n\n// Resolved Body:\n${body}`;
                },
                
                // Helper: Convert Object to Key-Value List ({a:1} -> [{key:'a', value:'1'}])
                objToKeyValueList(obj) {
                    if (!obj) return [];
                    if (Array.isArray(obj)) return obj;
                    return Object.entries(obj).map(([key, value]) => ({
                        key: key,
                        value: value || '', // Ensure no nulls
                        description: '',
                        enabled: true
                    }));
                },

                // Helper: Convert Key-Value List to Object ([{key:'a', value:'1'}] -> {a:1})
                keyValueListToObj(list, includeDisabled = false) {
                    if (!list) return {};
                    const obj = {};
                    list.forEach(item => {
                        if ((item.enabled || includeDisabled) && item.key) {
                            obj[item.key] = item.value;
                        }
                    });
                    return obj;
                },

                get filteredCollections() {
                    if (!this.searchQuery) return this.collections;
                    const query = this.searchQuery.toLowerCase();
                    
                    const filterRecursive = (items) => {
                         return items.map(item => {
                             const newItem = { ...item };
                             const validChildren = item.all_children ? filterRecursive(item.all_children) : [];
                             const validRequests = item.requests ? item.requests.filter(r => {
                                 const nameMatch = r.name.toLowerCase().includes(query);
                                 const urlMatch = r.url && r.url.toLowerCase().includes(query);
                                 return nameMatch || urlMatch;
                             }) : [];
                             
                             const matchesSelf = item.name.toLowerCase().includes(query);
                             const hasContent = validChildren.length > 0 || validRequests.length > 0;
                             
                             if (matchesSelf || hasContent) {
                                 newItem.all_children = validChildren;
                                 newItem.requests = validRequests;
                                 newItem.expanded = true; 
                                 return newItem;
                             }
                             return null;
                         }).filter(Boolean);
                    };
                    
                    return filterRecursive(this.collections);
                },

                get filteredMockServers() {
                    if (!this.mockServerSearchQuery) return this.mockServers;
                    const lower = this.mockServerSearchQuery.toLowerCase();
                    return this.mockServers.filter(s => s.name.toLowerCase().includes(lower));
                },

                methodColor(method) {
                    if (!method) return 'text-text-dim';
                    const colors = {
                        'GET': 'text-green-400',
                        'POST': 'text-orange-400',
                        'PUT': 'text-blue-400',
                        'DELETE': 'text-red-400',
                        'PATCH': 'text-purple-400'
                    };
                    return colors[method.toUpperCase()] || 'text-text-dim';
                },

                statusColor(status) {
                    if (!status) return 'text-text-dim';
                    if (status >= 200 && status < 300) return 'text-green-400';
                    if (status >= 300 && status < 400) return 'text-yellow-400 font-bold';
                    if (status >= 400 && status < 500) return 'text-red-400 font-bold';
                    return 'text-red-500 font-bold shadow-sm';
                },

                statusText(code) {
                    if (!code) return '';
                    const texts = {
                        200: 'OK', 
                        201: 'Created', 
                        202: 'Accepted', 
                        204: 'No Content',
                        301: 'Moved Permanently', 
                        302: 'Found', 
                        304: 'Not Modified',
                        400: 'Bad Request', 
                        401: 'Unauthorized', 
                        403: 'Forbidden', 
                        404: 'Not Found', 
                        405: 'Method Not Allowed',
                        500: 'Internal Server Error', 
                        502: 'Bad Gateway', 
                        503: 'Service Unavailable', 
                        504: 'Gateway Timeout'
                    };
                    return texts[code] || '';
                },

                handleAutoRow(list, index, el) {
                    if (index === list.length - 1) {
                        // Check if current row has content
                        if (list[index].key || list[index].value) {
                             list.push({ key: '', value: '', description: '', enabled: true, type: 'text' });
                        }
                    }
                },
                
                removeKeyValueRow(list, index) {
                    list.splice(index, 1);
                    if (list.length === 0) {
                        list.push({ key: '', value: '', description: '', enabled: true, type: 'text' });
                    }
                },

                updateUrlFromParams() {
                    if (!this.currentRequest) return;
                    
                    let url = this.currentRequest.url || '';
                    // Split at first '?' to preserve base
                    let [base, ...rest] = url.split('?');
                    
                    // Rebuild query string from enabled params
                    const params = (this.currentRequest.params_list || []).filter(p => p.enabled && p.key);
                    
                    if (params.length > 0) {
                        const queryString = params.map(p => {
                            // Simple concatenation to preserve variables
                            // Ideally use encodeURIComponent if not containing variables, 
                            // but basic join is safer for now to avoid double encoding variables.
                            return `${p.key}=${p.value}`;
                        }).join('&');
                        this.currentRequest.url = `${base}?${queryString}`;
                    } else {
                        // If no params, remove '?' if it exists in current logic, 
                        // essentially just the base.
                        this.currentRequest.url = base;
                    }
                },
