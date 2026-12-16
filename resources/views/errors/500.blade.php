<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <script>try{if(localStorage.getItem('theme')==='light')document.documentElement.className='light'}catch(e){}</script>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex,nofollow">
    <title>Server Error (500) | CryptoInfo</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    {{-- No layout and no CSS file here: this page must work when the rest doesn't.
         The colours are those of resources/css/tokens.css. --}}
    <style>
        :root{--canvas:#090d1a;--ink:#f2f5fc;--muted:#a3afcb;--accent:#3a63e8;--hover:#2f55d4;}
        .light{--canvas:#f4f6fc;--ink:#0d1430;--muted:#465172;--accent:#2b57dc;--hover:#1f47bd;}
        body{margin:0;min-height:100vh;box-sizing:border-box;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1.25rem;background:var(--canvas);color:var(--ink);font-family:Inter,-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;text-align:center;padding:1.5rem;}
        .logo{display:flex;align-items:center;justify-content:center;height:2.75rem;width:2.75rem;border-radius:.75rem;background:linear-gradient(to bottom right,#2b7fff,#1447e6);color:#fff;font-weight:700;font-size:.9rem;}
        h1{font-size:clamp(2.5rem,8vw,4rem);font-weight:800;margin:0;letter-spacing:-.02em;}
        p{color:var(--muted);max-width:28rem;margin:0;line-height:1.6;}
        a.btn{margin-top:.5rem;display:inline-flex;border-radius:.5rem;background:var(--accent);color:#fff;padding:.75rem 1.5rem;font-weight:600;font-size:.875rem;text-decoration:none;}
        a.btn:hover{background:var(--hover);}
        a.btn:focus-visible{outline:2px solid var(--ink);outline-offset:2px;}
    </style>
</head>
<body>
    <div class="logo">CI</div>
    <h1>500</h1>
    <p>Something went wrong on our end. Our team has been notified — please try again in a moment.</p>
    <a class="btn" href="{{ url('/') }}">← Back to CryptoInfo</a>
</body>
</html>
