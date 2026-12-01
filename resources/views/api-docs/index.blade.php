<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>MBC API Docs</title>
    <link rel="icon" href="{{ asset('favicon-32x32.png') }}">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5.17.14/swagger-ui.css">
    <style>
        body { margin: 0; background: #fff; }
        .topbar-mbc { background: #941e25; color: #fff; padding: 12px 20px; font: 600 16px/1.4 system-ui, sans-serif; }
        .topbar-mbc a { color: #fff; opacity: .85; font-weight: 400; font-size: 14px; margin-left: 16px; }
    </style>
</head>
<body>
    <div class="topbar-mbc">
        MBC API Documentation
        <a href="{{ route('api-docs.spec') }}">openapi.yaml</a>
    </div>
    <div id="swagger-ui"></div>

    <script src="https://cdn.jsdelivr.net/npm/swagger-ui-dist@5.17.14/swagger-ui-bundle.js" crossorigin="anonymous"></script>
    <script>
        window.ui = SwaggerUIBundle({
            url: @json(route('api-docs.spec')),
            dom_id: '#swagger-ui',
            deepLinking: true,
            persistAuthorization: true,   // keep the bearer token across page reloads
            displayRequestDuration: true,
            docExpansion: 'none',
            filter: true,
            tryItOutEnabled: false,
        });
    </script>
</body>
</html>
