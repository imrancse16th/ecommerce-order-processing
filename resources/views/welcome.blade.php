<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OpCommerce — E-commerce Order Processing API</title>
    <meta name="description" content="A powerful e-commerce order processing system with async queue processing, Redis caching, and rate limiting.">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <style>
        *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

        :root {
            --bg-primary: #0a0e1a;
            --bg-secondary: #111827;
            --bg-card: rgba(17, 24, 39, 0.7);
            --border: rgba(99, 102, 241, 0.15);
            --text-primary: #f1f5f9;
            --text-secondary: #94a3b8;
            --text-muted: #64748b;
            --accent: #6366f1;
            --accent-light: #818cf8;
            --accent-glow: rgba(99, 102, 241, 0.3);
            --green: #10b981;
            --green-glow: rgba(16, 185, 129, 0.2);
            --amber: #f59e0b;
            --red: #ef4444;
            --cyan: #06b6d4;
            --pink: #ec4899;
            --radius: 16px;
            --radius-sm: 10px;
        }

        body {
            font-family: 'Inter', -apple-system, sans-serif;
            background: var(--bg-primary);
            color: var(--text-primary);
            min-height: 100vh;
            overflow-x: hidden;
        }

        /* Animated background */
        .bg-grid {
            position: fixed; inset: 0; z-index: 0;
            background-image:
                radial-gradient(ellipse 80% 50% at 50% -20%, rgba(99,102,241,0.12), transparent),
                radial-gradient(ellipse 60% 40% at 80% 100%, rgba(6,182,212,0.08), transparent);
        }
        .bg-grid::before {
            content: ''; position: absolute; inset: 0;
            background-image: linear-gradient(rgba(99,102,241,0.03) 1px, transparent 1px),
                              linear-gradient(90deg, rgba(99,102,241,0.03) 1px, transparent 1px);
            background-size: 60px 60px;
        }

        .container { max-width: 1200px; margin: 0 auto; padding: 0 24px; position: relative; z-index: 1; }

        /* ===== HEADER ===== */
        header {
            padding: 20px 0;
            border-bottom: 1px solid var(--border);
            backdrop-filter: blur(20px);
            position: sticky; top: 0; z-index: 100;
            background: rgba(10, 14, 26, 0.8);
        }
        .header-inner { display: flex; align-items: center; justify-content: space-between; }
        .logo { display: flex; align-items: center; gap: 12px; text-decoration: none; }
        .logo-icon {
            width: 40px; height: 40px; border-radius: 12px;
            background: linear-gradient(135deg, var(--accent), var(--cyan));
            display: flex; align-items: center; justify-content: center;
            font-weight: 900; font-size: 18px; color: white;
        }
        .logo-text { font-weight: 800; font-size: 22px; letter-spacing: -0.5px; }
        .logo-text span { color: var(--accent-light); }
        .badge-live {
            display: inline-flex; align-items: center; gap: 6px;
            padding: 6px 14px; border-radius: 20px; font-size: 12px; font-weight: 600;
            background: var(--green-glow); color: var(--green); border: 1px solid rgba(16,185,129,0.3);
        }
        .badge-live::before {
            content: ''; width: 7px; height: 7px; border-radius: 50%; background: var(--green);
            animation: pulse-dot 2s infinite;
        }
        @keyframes pulse-dot { 0%, 100% { opacity: 1; } 50% { opacity: 0.3; } }

        /* ===== HERO ===== */
        .hero { text-align: center; padding: 80px 0 60px; }
        .hero h1 {
            font-size: clamp(36px, 5vw, 56px); font-weight: 900;
            letter-spacing: -1.5px; line-height: 1.1; margin-bottom: 20px;
            background: linear-gradient(135deg, #fff 0%, var(--accent-light) 50%, var(--cyan) 100%);
            -webkit-background-clip: text; -webkit-text-fill-color: transparent;
        }
        .hero p { font-size: 18px; color: var(--text-secondary); max-width: 600px; margin: 0 auto 36px; line-height: 1.7; }
        .hero-badges { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }
        .hero-badge {
            padding: 8px 18px; border-radius: 20px; font-size: 13px; font-weight: 500;
            background: var(--bg-card); border: 1px solid var(--border);
            backdrop-filter: blur(10px);
        }
        .hero-badge .icon { margin-right: 6px; }

        /* ===== STATS ===== */
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 16px; margin-bottom: 60px; }
        .stat-card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 24px;
            backdrop-filter: blur(10px);
            transition: all 0.3s ease;
        }
        .stat-card:hover { border-color: var(--accent); transform: translateY(-2px); box-shadow: 0 8px 30px var(--accent-glow); }
        .stat-label { font-size: 13px; color: var(--text-muted); font-weight: 500; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px; }
        .stat-value { font-size: 32px; font-weight: 800; letter-spacing: -1px; }
        .stat-value.green { color: var(--green); }
        .stat-value.accent { color: var(--accent-light); }
        .stat-value.cyan { color: var(--cyan); }
        .stat-value.amber { color: var(--amber); }

        /* ===== SECTIONS ===== */
        .section { margin-bottom: 60px; }
        .section-header { display: flex; align-items: center; gap: 12px; margin-bottom: 24px; }
        .section-header h2 { font-size: 24px; font-weight: 700; letter-spacing: -0.5px; }
        .section-icon {
            width: 36px; height: 36px; border-radius: 10px; display: flex; align-items: center; justify-content: center;
            font-size: 18px;
        }
        .section-icon.purple { background: rgba(99,102,241,0.15); }
        .section-icon.green { background: rgba(16,185,129,0.15); }
        .section-icon.cyan { background: rgba(6,182,212,0.15); }

        /* ===== PRODUCTS GRID ===== */
        .products-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(340px, 1fr)); gap: 16px; }
        .product-card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 24px;
            backdrop-filter: blur(10px); transition: all 0.3s ease;
        }
        .product-card:hover { border-color: var(--accent); transform: translateY(-3px); box-shadow: 0 12px 40px rgba(0,0,0,0.3); }
        .product-top { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px; }
        .product-name { font-size: 17px; font-weight: 700; }
        .product-price {
            font-size: 18px; font-weight: 800; color: var(--green);
            background: var(--green-glow); padding: 4px 12px; border-radius: 8px;
        }
        .product-desc { font-size: 14px; color: var(--text-secondary); line-height: 1.6; margin-bottom: 16px; }
        .product-meta { display: flex; gap: 16px; font-size: 13px; color: var(--text-muted); }
        .product-meta span { display: flex; align-items: center; gap: 4px; }

        /* ===== API ENDPOINTS ===== */
        .endpoints-list { display: flex; flex-direction: column; gap: 8px; }
        .endpoint {
            display: flex; align-items: center; gap: 12px;
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius-sm); padding: 14px 20px;
            backdrop-filter: blur(10px); transition: all 0.2s ease;
            cursor: default;
        }
        .endpoint:hover { border-color: var(--accent); background: rgba(99,102,241,0.05); }
        .method {
            font-size: 11px; font-weight: 700; padding: 4px 10px;
            border-radius: 6px; min-width: 56px; text-align: center;
            letter-spacing: 0.5px;
        }
        .method.get { background: rgba(16,185,129,0.15); color: var(--green); }
        .method.post { background: rgba(99,102,241,0.15); color: var(--accent-light); }
        .method.put { background: rgba(245,158,11,0.15); color: var(--amber); }
        .method.delete { background: rgba(239,68,68,0.15); color: var(--red); }
        .endpoint-path { font-family: 'JetBrains Mono', monospace; font-size: 14px; font-weight: 500; flex: 1; }
        .endpoint-desc { font-size: 13px; color: var(--text-muted); }
        .endpoint-auth {
            font-size: 11px; padding: 3px 8px; border-radius: 5px;
            background: rgba(245,158,11,0.1); color: var(--amber); border: 1px solid rgba(245,158,11,0.2);
        }

        /* ===== API TESTER ===== */
        .tester-card {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 28px; backdrop-filter: blur(10px);
        }
        .tester-row { display: flex; gap: 12px; margin-bottom: 16px; flex-wrap: wrap; }
        .tester-select, .tester-input, .tester-btn {
            font-family: 'Inter', sans-serif; font-size: 14px; border-radius: var(--radius-sm);
            border: 1px solid var(--border); padding: 12px 16px;
            background: var(--bg-secondary); color: var(--text-primary);
            outline: none; transition: border-color 0.2s;
        }
        .tester-select:focus, .tester-input:focus { border-color: var(--accent); }
        .tester-select { min-width: 200px; cursor: pointer; }
        .tester-input { flex: 1; min-width: 250px; }
        .tester-btn {
            background: linear-gradient(135deg, var(--accent), #4f46e5);
            border: none; color: white; font-weight: 600; padding: 12px 28px;
            cursor: pointer; transition: all 0.2s;
        }
        .tester-btn:hover { transform: translateY(-1px); box-shadow: 0 4px 20px var(--accent-glow); }
        .tester-btn:active { transform: translateY(0); }
        .tester-response {
            background: #0d1117; border: 1px solid rgba(99,102,241,0.1);
            border-radius: var(--radius-sm); padding: 20px;
            font-family: 'Courier New', monospace; font-size: 13px;
            color: var(--green); max-height: 400px; overflow: auto;
            white-space: pre-wrap; word-break: break-all;
            line-height: 1.7; min-height: 100px;
        }
        .tester-response::-webkit-scrollbar { width: 6px; }
        .tester-response::-webkit-scrollbar-thumb { background: var(--accent); border-radius: 3px; }
        .tester-status { display: inline-flex; align-items: center; gap: 6px; margin-bottom: 12px; font-size: 13px; font-weight: 600; }
        .tester-status.ok { color: var(--green); }
        .tester-status.err { color: var(--red); }

        /* ===== ARCHITECTURE ===== */
        .arch-flow {
            background: var(--bg-card); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 32px;
            backdrop-filter: blur(10px); text-align: center;
        }
        .flow-steps { display: flex; align-items: center; justify-content: center; gap: 8px; flex-wrap: wrap; padding: 16px 0; }
        .flow-step {
            padding: 12px 20px; border-radius: var(--radius-sm); font-size: 14px; font-weight: 600;
            border: 1px solid var(--border); background: var(--bg-secondary);
        }
        .flow-step.highlight { border-color: var(--accent); color: var(--accent-light); background: rgba(99,102,241,0.08); }
        .flow-arrow { color: var(--text-muted); font-size: 18px; }

        /* ===== FOOTER ===== */
        footer {
            border-top: 1px solid var(--border); padding: 32px 0; text-align: center;
            color: var(--text-muted); font-size: 14px; margin-top: 40px;
        }
        footer a { color: var(--accent-light); text-decoration: none; }
        footer a:hover { text-decoration: underline; }

        /* Loading shimmer */
        .shimmer { position: relative; overflow: hidden; }
        .shimmer::after {
            content: ''; position: absolute; inset: 0;
            background: linear-gradient(90deg, transparent, rgba(99,102,241,0.05), transparent);
            animation: shimmer 2s infinite;
        }
        @keyframes shimmer { 0% { transform: translateX(-100%); } 100% { transform: translateX(100%); } }

        @keyframes fadeUp {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .animate-in { animation: fadeUp 0.6s ease forwards; opacity: 0; }
        .delay-1 { animation-delay: 0.1s; }
        .delay-2 { animation-delay: 0.2s; }
        .delay-3 { animation-delay: 0.3s; }
        .delay-4 { animation-delay: 0.4s; }

        @media (max-width: 768px) {
            .hero { padding: 50px 0 40px; }
            .products-grid { grid-template-columns: 1fr; }
            .endpoint { flex-wrap: wrap; }
            .endpoint-desc { width: 100%; }
            .flow-steps { flex-direction: column; }
            .flow-arrow { transform: rotate(90deg); }
        }
    </style>
</head>
<body>
    <div class="bg-grid"></div>

    <header>
        <div class="container header-inner">
            <a class="logo" href="/">
                <div class="logo-icon">Op</div>
                <div class="logo-text">Op<span>Commerce</span></div>
            </a>
            <div class="badge-live">System Online</div>
        </div>
    </header>

    <main class="container">
        <!-- HERO -->
        <section class="hero animate-in">
            <h1>E-commerce Order<br>Processing API</h1>
            <p>Async order processing with queue workers, intelligent caching, rate limiting, and token-based authentication.</p>
            <div class="hero-badges">
                <div class="hero-badge"><span class="icon">⚡</span> Laravel 12</div>
                <div class="hero-badge"><span class="icon">🔐</span> Sanctum Auth</div>
                <div class="hero-badge"><span class="icon">📦</span> Queue Processing</div>
                <div class="hero-badge"><span class="icon">🗄️</span> Cache Layer</div>
                <div class="hero-badge"><span class="icon">🛡️</span> Rate Limiting</div>
            </div>
        </section>

        <!-- STATS -->
        <section class="stats-grid animate-in delay-1" id="stats-section">
            <div class="stat-card">
                <div class="stat-label">Total Products</div>
                <div class="stat-value accent" id="stat-products">—</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Tests Passed</div>
                <div class="stat-value green">30/30</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">API Endpoints</div>
                <div class="stat-value cyan">10</div>
            </div>
            <div class="stat-card">
                <div class="stat-label">Rate Limit</div>
                <div class="stat-value amber">10/min</div>
            </div>
        </section>

        <!-- LIVE PRODUCTS -->
        <section class="section animate-in delay-2">
            <div class="section-header">
                <div class="section-icon purple">📦</div>
                <h2>Live Products</h2>
            </div>
            <div class="products-grid" id="products-grid">
                <div class="product-card shimmer" style="height:160px;"></div>
                <div class="product-card shimmer" style="height:160px;"></div>
                <div class="product-card shimmer" style="height:160px;"></div>
            </div>
        </section>

        <!-- API ENDPOINTS -->
        <section class="section animate-in delay-3">
            <div class="section-header">
                <div class="section-icon green">🔗</div>
                <h2>API Endpoints</h2>
            </div>
            <div class="endpoints-list">
                <div class="endpoint">
                    <span class="method post">POST</span>
                    <span class="endpoint-path">/api/register</span>
                    <span class="endpoint-desc">Register new user</span>
                </div>
                <div class="endpoint">
                    <span class="method post">POST</span>
                    <span class="endpoint-path">/api/login</span>
                    <span class="endpoint-desc">Login & get token</span>
                </div>
                <div class="endpoint">
                    <span class="method get">GET</span>
                    <span class="endpoint-path">/api/products</span>
                    <span class="endpoint-desc">List products (paginated)</span>
                </div>
                <div class="endpoint">
                    <span class="method get">GET</span>
                    <span class="endpoint-path">/api/products/{id}</span>
                    <span class="endpoint-desc">Product details</span>
                </div>
                <div class="endpoint">
                    <span class="method post">POST</span>
                    <span class="endpoint-path">/api/products</span>
                    <span class="endpoint-desc">Create product</span>
                    <span class="endpoint-auth">🔑 Auth</span>
                </div>
                <div class="endpoint">
                    <span class="method put">PUT</span>
                    <span class="endpoint-path">/api/products/{id}</span>
                    <span class="endpoint-desc">Update product</span>
                    <span class="endpoint-auth">🔑 Auth</span>
                </div>
                <div class="endpoint">
                    <span class="method delete">DEL</span>
                    <span class="endpoint-path">/api/products/{id}</span>
                    <span class="endpoint-desc">Delete product</span>
                    <span class="endpoint-auth">🔑 Auth</span>
                </div>
                <div class="endpoint">
                    <span class="method post">POST</span>
                    <span class="endpoint-path">/api/orders</span>
                    <span class="endpoint-desc">Place order (async)</span>
                    <span class="endpoint-auth">🔑 Auth · ⏱ Rate Limited</span>
                </div>
                <div class="endpoint">
                    <span class="method get">GET</span>
                    <span class="endpoint-path">/api/orders</span>
                    <span class="endpoint-desc">List user orders</span>
                    <span class="endpoint-auth">🔑 Auth</span>
                </div>
                <div class="endpoint">
                    <span class="method get">GET</span>
                    <span class="endpoint-path">/api/orders/{id}</span>
                    <span class="endpoint-desc">Order status (cached)</span>
                    <span class="endpoint-auth">🔑 Auth</span>
                </div>
            </div>
        </section>

        <!-- API TESTER -->
        <section class="section animate-in delay-4">
            <div class="section-header">
                <div class="section-icon cyan">🧪</div>
                <h2>API Tester</h2>
            </div>
            <div class="tester-card">
                <div class="tester-row">
                    <select class="tester-select" id="api-endpoint">
                        <option value="GET|/api/products">GET /api/products</option>
                        <option value="GET|/api/products/1">GET /api/products/1</option>
                        <option value="GET|/api/products/2">GET /api/products/2</option>
                        <option value="GET|/api/products/3">GET /api/products/3</option>
                    </select>
                    <button class="tester-btn" id="api-send" onclick="testApi()">Send Request ⚡</button>
                </div>
                <div class="tester-status" id="api-status"></div>
                <div class="tester-response" id="api-response">// Select an endpoint and click "Send Request" to test the API live.</div>
            </div>
        </section>

        <!-- ARCHITECTURE -->
        <section class="section">
            <div class="section-header">
                <div class="section-icon purple">🏗️</div>
                <h2>Architecture</h2>
            </div>
            <div class="arch-flow">
                <div class="flow-steps">
                    <div class="flow-step">🌐 Client Request</div>
                    <span class="flow-arrow">→</span>
                    <div class="flow-step">🛡️ Rate Limiter</div>
                    <span class="flow-arrow">→</span>
                    <div class="flow-step highlight">⚙️ Controller → Service</div>
                    <span class="flow-arrow">→</span>
                    <div class="flow-step">🗄️ Database</div>
                </div>
                <div class="flow-steps" style="margin-top: 12px;">
                    <div class="flow-step highlight">📤 Queue Job (async)</div>
                    <span class="flow-arrow">→</span>
                    <div class="flow-step">📦 Stock Deduction</div>
                    <span class="flow-arrow">→</span>
                    <div class="flow-step">💾 Cache Update</div>
                    <span class="flow-arrow">→</span>
                    <div class="flow-step">✅ Order Completed</div>
                </div>
            </div>
        </section>
    </main>

    <footer>
        <div class="container">
            <p>Built with ❤️ using <a href="https://laravel.com" target="_blank">Laravel 12</a> · OpCommerce API</p>
        </div>
    </footer>

    <script>
        // Load live products
        async function loadProducts() {
            try {
                const res = await fetch('/api/products');
                const json = await res.json();
                const products = json.data || [];

                document.getElementById('stat-products').textContent = products.length;

                const grid = document.getElementById('products-grid');
                grid.innerHTML = products.map(p => `
                    <div class="product-card">
                        <div class="product-top">
                            <div class="product-name">${p.name}</div>
                            <div class="product-price">৳${Number(p.price).toLocaleString()}</div>
                        </div>
                        <div class="product-desc">${p.description || 'No description'}</div>
                        <div class="product-meta">
                            <span>📦 Stock: ${p.stock}</span>
                            <span>🆔 ID: ${p.id}</span>
                        </div>
                    </div>
                `).join('');
            } catch (e) {
                document.getElementById('products-grid').innerHTML =
                    '<div class="product-card"><div class="product-name" style="color:var(--red)">Failed to load products</div></div>';
            }
        }

        // API Tester
        async function testApi() {
            const sel = document.getElementById('api-endpoint').value;
            const [method, url] = sel.split('|');
            const statusEl = document.getElementById('api-status');
            const responseEl = document.getElementById('api-response');

            statusEl.className = 'tester-status';
            statusEl.textContent = '⏳ Sending...';
            responseEl.textContent = '// Loading...';

            try {
                const start = performance.now();
                const res = await fetch(url, { method, headers: { 'Accept': 'application/json' } });
                const duration = Math.round(performance.now() - start);
                const data = await res.json();

                statusEl.className = `tester-status ${res.ok ? 'ok' : 'err'}`;
                statusEl.textContent = `${res.ok ? '✅' : '❌'} ${res.status} ${res.statusText} · ${duration}ms`;
                responseEl.textContent = JSON.stringify(data, null, 2);
            } catch (e) {
                statusEl.className = 'tester-status err';
                statusEl.textContent = '❌ Network Error';
                responseEl.textContent = e.message;
            }
        }

        loadProducts();
    </script>
</body>
</html>
