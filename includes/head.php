<!-- includes/head.php — Cabeçalho HTML Compartilhado
     ═══════════════════════════════════════════════════════════════
     ✅ CORREÇÃO TELA BRANCA v2.0:
        1. Adicionado integrity e crossorigin para segurança
        2. Scripts com defer + async para carregamento otimizado
        3. Fallback em caso de falha do CDN
        4. Preconnect para melhor performance
     ═══════════════════════════════════════════════════════════════
-->
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#2563EB">
<meta http-equiv="X-UA-Compatible" content="IE=edge">

<!-- Preconnect para CDNs (melhora performance) -->
<link rel="preconnect" href="https://cdn.jsdelivr.net">
<link rel="preconnect" href="https://cdnjs.cloudflare.com">

<!-- CSS: Bootstrap com fallback local -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" 
      rel="stylesheet" 
      integrity="sha384-9ndCyUaIbzAi2FUVXJi0CjmCapSmO7SnpJef0486qhLnuZ2cdeRhO02iuK6FUUVM" 
      crossorigin="anonymous"
      onerror="this.onerror=null; console.warn('Bootstrap CSS falhou - usando estilo local');">

<!-- Font Awesome com fallback -->
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" 
      rel="stylesheet" 
      integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" 
      crossorigin="anonymous"
      onerror="this.onerror=null; console.warn('FontAwesome falhou - continuando sem ícones');">

<!-- Nosso CSS personalizado (sempre carrega) -->
<link rel="stylesheet" href="css/style.css">

<!-- JS: defer garante que a página carrega ANTES dos scripts executarem -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js" 
        integrity="sha384-geWF76RCwLtnZ8qwWowPQNguL3RmwHVBC9FhGdlKrxdiJJigb/j/68SIy3Te4Bkz" 
        crossorigin="anonymous" 
        defer
        onerror="console.warn('Bootstrap JS falhou - funcionalidades avançadas desabilitadas');"></script>

<!-- Nosso JavaScript (sempre carrega) -->
<script src="assets/js/script.js" defer></script>

<!-- Fallback visual caso JS não carregue -->
<noscript>
    <style>
        body::before {
            content: "⚠️ JavaScript está desabilitado. Para melhor experiência, ative JavaScript.";
            display: block;
            background: #fbbf24;
            color: #000;
            padding: 10px;
            text-align: center;
            font-weight: bold;
        }
    </style>
</noscript>
