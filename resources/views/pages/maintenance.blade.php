<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ ui_text('Ведутся ремонтные работы') }}</title>
    <style>
        body { display:grid;place-items:center;min-height:100svh;margin:0;background:#f3eadc;color:#362419;font:16px/1.6 Arial,sans-serif }
        main { max-width:42rem;padding:2rem;text-align:center;overflow-wrap:anywhere }
        h1 { margin:.6em 0;font:400 clamp(36px,6vw,72px)/1.07 Georgia,serif;white-space:pre-line }
        p { color:#94502c;text-transform:uppercase;letter-spacing:.18em }
    </style>
</head>
<body><main>
    <p>{{ $settings->get('site_name') }}</p>
    <h1>{{ $message }}</h1>
    <div>{{ ui_text('Пожалуйста, зайдите позже.') }}</div>
</main></body>
</html>
