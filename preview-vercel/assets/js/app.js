(() => {
  "use strict";

  const categories = [
    { name: "Eletricistas", slug: "eletricistas", icon: "ϟ" },
    { name: "Encanadores", slug: "encanadores", icon: "⌁" },
    { name: "Pedreiros", slug: "pedreiros", icon: "▦" },
    { name: "Diaristas", slug: "diaristas", icon: "✦" },
    { name: "Informática", slug: "informatica", icon: "⌘" },
    { name: "Montadores", slug: "montadores", icon: "⚒" },
    { name: "Pintores", slug: "pintores", icon: "◒" },
    { name: "Jardineiros", slug: "jardineiros", icon: "❋" },
    { name: "Mecânicos", slug: "mecanicos", icon: "⚙" },
    { name: "Fretes", slug: "fretes", icon: "⇢" },
    { name: "Chaveiros", slug: "chaveiros", icon: "⚿" },
    { name: "Ar-condicionado", slug: "ar-condicionado", icon: "❄" }
  ];

  const professionals = [
    { id: "p1", name: "Marina Costa", role: "Eletricista residencial", category: "eletricistas", city: "Campinas", region: "Cambuí e região", rating: 4.9, reviews: 28, description: "Instalações, manutenção e pequenos reparos elétricos residenciais. Atendimento com hora marcada.", featured: true, initials: "MC", hue: "#d9e8ff" },
    { id: "p2", name: "Rafael Nunes", role: "Encanador", category: "encanadores", city: "Campinas", region: "Taquaral e região", rating: 4.8, reviews: 19, description: "Reparos hidráulicos, instalação de torneiras e manutenção preventiva para sua casa.", featured: true, initials: "RN", hue: "#d9f0e7" },
    { id: "p3", name: "Joana Martins", role: "Diarista", category: "diaristas", city: "Valinhos", region: "Centro e bairros próximos", rating: 5.0, reviews: 16, description: "Organização e limpeza residencial cuidadosa, com atenção aos detalhes e à sua rotina.", featured: true, initials: "JM", hue: "#f5e3d8" },
    { id: "p4", name: "Diego Almeida", role: "Montador de móveis", category: "montadores", city: "Campinas", region: "Barão Geraldo e região", rating: 4.8, reviews: 22, description: "Montagem e desmontagem de móveis residenciais com capricho e pontualidade.", featured: false, initials: "DA", hue: "#e5ddfa" },
    { id: "p5", name: "Paula Ribeiro", role: "Técnica de informática", category: "informatica", city: "Valinhos", region: "Atendimento em domicílio", rating: 4.9, reviews: 14, description: "Suporte para computadores, configuração de rede e orientação para uso seguro.", featured: false, initials: "PR", hue: "#f8e6bf" },
    { id: "p6", name: "André Ferreira", role: "Pintor residencial", category: "pintores", city: "Campinas", region: "Sousas e região", rating: 4.7, reviews: 12, description: "Pintura interna, preparação de paredes e pequenos acabamentos residenciais.", featured: false, initials: "AF", hue: "#d9edf1" }
  ];

  const professionalMenu = [
    ["Dashboard", "pro-dashboard"], ["Meu perfil", "pro-profile"], ["Serviços", "pro-services"],
    ["Categorias e especialidades", "pro-categories"], ["Avaliações", "pro-reviews"]
  ];
  const adminMenu = [
    ["Dashboard", "admin-dashboard"], ["Profissionais", "admin-professionals"], ["Usuários", "admin-users"],
    ["Categorias", "admin-categories"], ["Avaliações", "admin-reviews"], ["Configurações", "admin-settings"]
  ];

  const route = new URLSearchParams(location.search);
  const page = route.get("p") || "home";
  const esc = (value) => String(value ?? "").replace(/[&<>"']/g, (char) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[char]));
  const href = (name, extra = {}) => {
    const params = new URLSearchParams({ p: name, ...extra });
    return `./index.html?${params.toString()}`;
  };
  const icon = (name) => {
    const paths = {
      search: '<circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path>',
      pin: '<path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"></path><circle cx="12" cy="10" r="2.5"></circle>',
      arrow: '<path d="M5 12h14M13 6l6 6-6 6"></path>',
      star: '<path d="m12 3 2.8 5.7 6.2.9-4.5 4.4 1.1 6.2-5.6-3-5.6 3 1.1-6.2L3 9.6l6.2-.9L12 3Z"></path>',
      shield: '<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"></path><path d="m9 12 2 2 4-4"></path>',
      user: '<path d="M20 21a8 8 0 0 0-16 0"></path><circle cx="12" cy="8" r="4"></circle>',
      tools: '<path d="m14.7 6.3 3 3-9.4 9.4a2.1 2.1 0 0 1-3-3l9.4-9.4Z"></path><path d="m16 4 4 4M5 4l5 5M4 5l5 5"></path>',
      check: '<path d="m5 12 4 4L19 6"></path>',
      menu: '<path d="M4 7h16M4 12h16M4 17h16"></path>',
      close: '<path d="m6 6 12 12M18 6 6 18"></path>',
      clock: '<circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path>',
      heart: '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"></path>'
    };
    return `<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">${paths[name] || paths.tools}</svg>`;
  };
  const portrait = (person, className = "") => {
    const colors = [person.hue, "#fff"];
    return `<svg class="${className}" viewBox="0 0 360 190" role="img" aria-label="Ilustração demonstrativa de ${esc(person.name)}" xmlns="http://www.w3.org/2000/svg"><defs><linearGradient id="bg${person.id}" x1="0" y1="0" x2="1" y2="1"><stop stop-color="${colors[0]}"/><stop offset="1" stop-color="${colors[1]}"/></linearGradient></defs><rect width="360" height="190" fill="url(#bg${person.id})"/><circle cx="292" cy="28" r="56" fill="#fff" opacity=".32"/><circle cx="42" cy="168" r="80" fill="#fff" opacity=".24"/><path d="M101 190c9-52 35-77 79-77s70 25 79 77" fill="#175cd3" opacity=".88"/><path d="M147 117h66v30c-19 20-47 20-66 0z" fill="#d99672"/><ellipse cx="180" cy="77" rx="45" ry="51" fill="#e7ae89"/><path d="M135 74c-2-36 17-57 48-57 37 0 52 24 45 64l-12-19c-23 4-42-5-57-17-4 14-12 25-24 29z" fill="#303345"/><circle cx="164" cy="79" r="3" fill="#263044"/><circle cx="198" cy="79" r="3" fill="#263044"/><path d="M169 99q11 8 22 0" fill="none" stroke="#9c574c" stroke-width="3" stroke-linecap="round"/><rect x="18" y="18" width="42" height="42" rx="14" fill="#fff" opacity=".88"/><text x="39" y="45" text-anchor="middle" font-family="DM Sans, sans-serif" font-size="13" font-weight="800" fill="#175cd3">${esc(person.initials)}</text></svg>`;
  };
  const proCard = (person) => `<article class="professional-card" data-professional="${esc(person.id)}">
    <a class="professional-card-link" href="${href("profile", { id: person.id })}" aria-label="Ver perfil demonstrativo de ${esc(person.name)}">
      <div class="professional-card-cover">${portrait(person)}<span class="demo-chip">Demonstração</span></div>
      <div class="professional-card-body">
        <div class="professional-card-heading"><h3>${esc(person.name)}</h3><span class="rating-badge">${icon("star")} ${person.rating.toFixed(1).replace(".", ",")}</span></div>
        <p class="professional-card-category">${esc(person.role)}</p>
        <p class="professional-card-description">${esc(person.description)}</p>
        <div class="professional-meta"><span>${icon("pin")} ${esc(person.region)}, ${esc(person.city)}</span><span>${person.reviews} avaliações demo</span></div>
      </div>
    </a>
    <div class="card-action-row"><a class="card-whatsapp" href="${href("profile", { id: person.id })}#contact">${icon("arrow")} Ver perfil e contato</a></div>
  </article>`;
  const header = () => `<header class="site-header" data-header><div class="container header-inner">
    <a class="brand" href="${href("home")}" aria-label="Prestadores Locais, página inicial"><span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span></span><span class="brand-name">Prestadores Locais</span></a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-navigation" data-nav-toggle aria-label="Abrir menu">${icon("menu")}</button>
    <nav class="primary-nav" id="primary-navigation" data-nav aria-label="Navegação principal">
      <a href="${href("professionals")}">Encontrar profissional</a><a href="${href("categories")}">Categorias</a><a href="${href("register-pro")}">Sou profissional</a>
      <div class="mobile-nav-actions"><a class="button button-ghost" href="${href("login")}">Entrar</a><a class="button button-primary" href="${href("register")}">Criar conta</a></div>
    </nav>
    <div class="header-actions"><a class="button button-ghost" href="${href("login")}">Entrar</a><a class="button button-primary button-small" href="${href("register")}">Criar conta</a></div>
  </div></header>`;
  const footer = () => `<footer class="site-footer"><div class="container footer-grid">
    <div class="footer-brand"><a class="brand brand-light" href="${href("home")}"><span class="brand-mark"><span></span><span></span><span></span></span><span class="brand-name">Prestadores Locais</span></a><p>Conectando moradores a profissionais locais confiáveis.</p><span class="demo-chip">Prévia visual demonstrativa</span></div>
    <div><h2>Explorar</h2><a href="${href("professionals")}">Profissionais</a><a href="${href("categories")}">Categorias</a><a href="${href("register-pro")}">Cadastrar serviço</a></div>
    <div><h2>Para profissionais</h2><a href="${href("register-pro")}">Criar perfil</a><a href="${href("pro-dashboard")}">Prévia do painel</a></div>
    <div><h2>Área de demonstração</h2><a href="${href("admin-dashboard")}">Painel administrativo demo</a><a href="${href("login")}">Acessar login demonstrativo</a></div>
  </div><div class="container footer-bottom"><p>© 2026 Prestadores Locais · Conteúdo exclusivamente demonstrativo</p></div></footer>`;
  const sectionHeader = (title, text, link) => `<div class="section-header"><div><h2>${title}</h2><p>${text}</p></div>${link || ""}</div>`;
  const categoryCards = (items = categories) => `<div class="category-grid">${items.map((item) => `<a class="category-card" href="${href("category", { slug: item.slug })}"><span class="category-icon"><span class="category-glyph">${item.icon}</span></span><strong>${esc(item.name)}</strong></a>`).join("")}</div>`;
  const emptyState = (title, text, action = "") => `<div class="empty-state"><div class="empty-state-inner"><span class="empty-state-icon">${icon("search")}</span><h3>${title}</h3><p>${text}</p>${action}</div></div>`;

  const homePage = () => `<section class="hero"><div class="container hero-grid">
    <div class="hero-copy"><p class="eyebrow"><span class="eyebrow-dot"></span> Serviços locais perto de você</p><h1>Encontre o profissional certo para <span>cada necessidade.</span></h1>
      <p class="hero-lead">Pesquise serviços, compare perfis aprovados e converse diretamente com profissionais da sua região.</p>
      <form class="search-panel" action="./index.html" method="get" role="search"><input type="hidden" name="p" value="professionals"><label class="search-field">${icon("search")}<input type="search" name="q" placeholder="O que você precisa?" aria-label="O que você procura?"></label><label class="search-field search-field-location">${icon("pin")}<input type="text" name="cidade" placeholder="Sua cidade" aria-label="Cidade"></label><button class="search-submit" type="submit" aria-label="Pesquisar">${icon("arrow")}</button></form>
      <div class="hero-proof"><span class="proof-icon">${icon("shield")}</span><span><strong>Perfis em avaliação</strong><br>Prévia demonstrativa, sem dados reais</span></div></div>
    <div class="hero-visual" aria-hidden="true"><div class="hero-photo">${portrait(professionals[0])}</div><div class="hero-status-card"><span class="status-avatar">${icon("check")}</span><span class="status-copy"><strong>Profissionais locais</strong><span>Visualização demonstrativa</span></span></div><div class="hero-rating-card">${icon("star")}<strong>Perfis de demonstração</strong></div></div>
  </div></section>
  <section class="section" id="categorias"><div class="container">${sectionHeader("Explore por categoria","Encontre rapidamente o tipo de serviço que você precisa.",`<a class="section-link" href="${href("categories")}">Ver todas ${icon("arrow")}</a>`)}${categoryCards(categories.slice(0,6))}</div></section>
  <section class="section section-alt"><div class="container">${sectionHeader("Profissionais em destaque","Perfis ilustrativos para demonstrar os componentes da plataforma.",`<a class="section-link" href="${href("professionals")}">Ver todos ${icon("arrow")}</a>`)}<div class="professional-grid">${professionals.filter((x) => x.featured).map(proCard).join("")}</div></div></section>
  <section class="section"><div class="container">${sectionHeader("Mais bem avaliados","Classificação de exemplo — não representa avaliações reais.")}<div class="professional-grid">${professionals.slice(1,4).sort((a,b) => b.rating-a.rating).map(proCard).join("")}</div></div></section>
  <section class="section section-alt"><div class="container"><h2 class="section-heading">Como funciona</h2><div class="how-grid"><article class="how-card"><span class="how-number">1</span><h3>Pesquise o serviço</h3><p>Escolha uma categoria ou descreva o que você precisa.</p></article><article class="how-card"><span class="how-number">2</span><h3>Compare perfis</h3><p>Confira a apresentação e a região de atendimento.</p></article><article class="how-card"><span class="how-number">3</span><h3>Inicie uma conversa</h3><p>Na plataforma real, o contato seguirá as opções públicas do perfil.</p></article></div></div></section>
  <section class="trust-strip"><div class="container trust-grid"><div class="trust-item">${icon("shield")}<span><strong>Perfis moderados</strong><span>Fluxo representado visualmente</span></span></div><div class="trust-item">${icon("star")}<span><strong>Avaliações transparentes</strong><span>Exemplos sinalizados como demo</span></span></div><div class="trust-item">${icon("pin")}<span><strong>Atendimento local</strong><span>Dados inteiramente fictícios</span></span></div></div></section>
  <section class="cta-section"><div class="container"><div class="cta-panel"><div class="cta-copy"><h2>É profissional e quer receber novos contatos?</h2><p>Visualize como será a jornada de criação de perfil. Este formulário não cria uma conta real.</p></div><a class="button button-light" href="${href("register-pro")}">Ver cadastro profissional ${icon("arrow")}</a></div></div></section>`;

  const filteredProfessionals = () => {
    const q = (route.get("q") || "").trim().toLocaleLowerCase("pt-BR");
    const city = (route.get("cidade") || "").trim().toLocaleLowerCase("pt-BR");
    const cat = route.get("categoria") || "";
    let rows = professionals.filter((item) => (!q || `${item.name} ${item.role} ${item.description}`.toLocaleLowerCase("pt-BR").includes(q)) && (!city || item.city.toLocaleLowerCase("pt-BR").includes(city)) && (!cat || item.category === cat));
    const sort = route.get("ordem") || "avaliacao";
    if (sort === "nome") rows.sort((a,b) => a.name.localeCompare(b.name, "pt-BR"));
    else if (sort === "mais-avaliados") rows.sort((a,b) => b.reviews-a.reviews);
    else rows.sort((a,b) => b.rating-a.rating || b.reviews-a.reviews);
    return rows;
  };
  const professionalsPage = () => {
    const rows = filteredProfessionals();
    const currentPage = Math.max(1, Number(route.get("pg")) || 1);
    const perPage = 3;
    const pages = Math.max(1, Math.ceil(rows.length / perPage));
    const shown = rows.slice((currentPage - 1) * perPage, currentPage * perPage);
    return `<section class="section"><div class="container"><div class="page-intro"><p class="eyebrow">Encontre por região e serviço</p><h1>Encontrar profissionais</h1><p>Resultados de exemplo para visualizar busca, filtros e ordenação.</p></div>
      <form class="search-filters" action="./index.html" method="get"><input type="hidden" name="p" value="professionals"><label><span>Nome ou serviço</span><span class="filter-input">${icon("search")}<input type="search" name="q" value="${esc(route.get("q") || "")}" placeholder="Ex.: eletricista"></span></label>
      <label><span>Cidade</span><span class="filter-input">${icon("pin")}<input name="cidade" value="${esc(route.get("cidade") || "")}" placeholder="Sua cidade"></span></label>
      <label><span>Categoria</span><select name="categoria"><option value="">Todas as categorias</option>${categories.map((x) => `<option value="${x.slug}" ${route.get("categoria") === x.slug ? "selected" : ""}>${esc(x.name)}</option>`).join("")}</select></label>
      <label><span>Ordenar por</span><select name="ordem"><option value="avaliacao" ${(!route.get("ordem") || route.get("ordem") === "avaliacao") ? "selected" : ""}>Melhor avaliação</option><option value="mais-avaliados" ${route.get("ordem") === "mais-avaliados" ? "selected" : ""}>Mais avaliados</option><option value="nome" ${route.get("ordem") === "nome" ? "selected" : ""}>Nome A–Z</option></select></label>
      <button class="button button-primary" type="submit">Pesquisar</button><a class="button button-ghost" href="${href("professionals")}">Limpar filtros</a></form>
      <div class="list-controls"><p class="results-count">${rows.length} perfil(is) demonstrativo(s)</p><span class="demo-chip">Resultados fictícios</span></div>
      <div class="professional-grid demo-results">${shown.length ? shown.map(proCard).join("") : emptyState("Nenhum resultado encontrado","Tente outra categoria, cidade ou termo de busca.")}</div>
      ${pages > 1 ? `<nav class="pagination" aria-label="Paginação demonstrativa">${Array.from({length: pages}, (_,i) => { const params = new URLSearchParams(location.search); params.set("p", "professionals"); params.set("pg", String(i + 1)); return `<a class="${currentPage === i+1 ? "is-active" : ""}" href="./index.html?${params.toString()}" ${currentPage === i+1 ? 'aria-current="page"' : ""}>${i+1}</a>`; }).join("")}</nav>` : ""}</div></section>`;
  };

  const categoryPage = () => {
    const slug = route.get("slug") || "eletricistas";
    const category = categories.find((item) => item.slug === slug) || categories[0];
    const rows = professionals.filter((item) => item.category === category.slug);
    return `<section class="section"><div class="container"><div class="page-intro"><p class="eyebrow">Categoria demonstrativa</p><h1>${esc(category.name)}</h1><p>Profissionais de exemplo vinculados a esta categoria.</p></div>
      <div class="demo-note"><strong>Demonstração:</strong> estes perfis são fictícios e não representam prestadores cadastrados.</div><p class="results-count">${rows.length} perfil(is) de demonstração</p>
      <div class="professional-grid demo-results">${rows.length ? rows.map(proCard).join("") : emptyState("Nenhum perfil de demonstração nesta categoria","Selecione outra categoria para visualizar cartões de exemplo.",`<a class="button button-primary" href="${href("categories")}">Ver categorias</a>`)}</div></div></section>`;
  };

  const profilePage = () => {
    const person = professionals.find((x) => x.id === route.get("id")) || professionals[0];
    const cat = categories.find((x) => x.slug === person.category) || categories[0];
    return `<section class="section"><div class="container"><p class="eyebrow">Perfil público · Demonstração</p><div class="profile-layout"><div class="profile-main">
      <div class="profile-hero"><div class="profile-avatar">${portrait(person)}</div><div><span class="demo-chip">Perfil fictício</span><h1>${esc(person.name)}</h1><p class="profile-categories">${esc(person.role)} · ${esc(cat.name)}</p><p class="profile-location">${icon("pin")} ${esc(person.region)}, ${esc(person.city)}</p></div></div>
      <section class="profile-section"><h2>Sobre</h2><p>${esc(person.description)} Este conteúdo é ilustrativo e não corresponde a um cadastro real.</p></section>
      <section class="profile-section"><h2>Serviços demonstrativos</h2><div class="service-list"><article class="service-item"><div><h3>${esc(person.role)} residencial</h3><p>Descrição de exemplo para apresentar a lista de serviços e informações do perfil.</p></div><strong>Consultar valor</strong></article><article class="service-item"><div><h3>Avaliação técnica</h3><p>Atendimento sujeito à disponibilidade informada em um perfil real.</p></div><strong>Consultar valor</strong></article></div></section>
      <section class="profile-section"><h2>Portfólio</h2><p class="profile-muted">Imagens de trabalhos reais aparecerão aqui após serem cadastradas e autorizadas. Esta prévia não inventa um portfólio.</p></section>
      <section class="profile-section"><h2>Avaliações demonstrativas</h2><div class="review-list"><article class="review-item"><div class="review-heading"><strong>Exemplo de avaliação</strong><span>★★★★★</span></div><p>Área ilustrativa para avaliações aprovadas; o texto não é de um cliente real.</p><time>Conteúdo fictício</time></article></div></section></div>
      <aside class="profile-sidebar" id="contact"><div class="profile-rating">${icon("star")}<strong>${person.rating.toFixed(1).replace(".", ",")}</strong><span>${person.reviews} avaliações demo</span></div><span class="availability"><span></span> Disponibilidade ilustrativa</span><div class="demo-note" style="margin:16px 0">Contato real desativado nesta prévia.</div><button class="button button-primary profile-whatsapp" type="button" data-toast="Contato externo desativado: este é um perfil fictício.">Ver opção de contato</button></aside>
      </div></div></section>`;
  };

  const categoriesPage = () => `<section class="section"><div class="container"><div class="page-intro"><p class="eyebrow">Explore serviços</p><h1>Categorias</h1><p>Escolha uma categoria para ver perfis demonstrativos relacionados.</p></div>${categoryCards()}</div></section>`;

  const authPage = (type) => {
    const data = {
      login: { title: "Acesse sua conta", eyebrow: "Bem-vindo de volta", intro: "Entre para continuar na plataforma.", icon: "shield", submit: "Entrar" },
      register: { title: "Crie sua conta", eyebrow: "Comece por aqui", intro: "Encontre serviços ou apresente seu trabalho para a comunidade.", icon: "user", submit: "Criar conta" },
      "register-pro": { title: "Cadastre seu serviço", eyebrow: "Para profissionais", intro: "Apresente seu trabalho para moradores da sua região.", icon: "tools", submit: "Criar conta profissional" },
      recover: { title: "Esqueceu sua senha?", eyebrow: "Recuperação segura", intro: "Informe o e-mail da conta para visualizar o fluxo de recuperação.", icon: "shield", submit: "Enviar instruções" }
    }[type];
    const recovering = type === "recover";
    const registering = type === "register" || type === "register-pro";
    const isPro = type === "register-pro";
    return `<section class="auth-page"><div class="auth-container ${!registering ? "auth-container-narrow" : ""}"><section class="auth-card">
      <div class="auth-heading"><span class="auth-icon">${icon(data.icon)}</span><p class="eyebrow">${data.eyebrow}</p><h1>${data.title}</h1><p>${data.intro}</p></div>
      <form class="auth-form demo-form" data-demo-form>
        ${registering ? `<label for="register-role">Quero me cadastrar como</label><select id="register-role" name="role"><option value="resident" ${!isPro ? "selected" : ""}>Morador</option><option value="professional" ${isPro ? "selected" : ""}>Prestador de serviços</option></select>` : ""}
        ${registering ? `<label for="auth-name">Nome completo</label><input id="auth-name" name="name" autocomplete="name" minlength="2" maxlength="120" required placeholder="Seu nome">` : ""}
        <label for="auth-email">E-mail</label><input id="auth-email" name="email" type="email" autocomplete="email" maxlength="190" required placeholder="voce@exemplo.com">
        ${registering ? `<label for="auth-phone">Telefone com DDD</label><input id="auth-phone" name="phone" type="tel" autocomplete="tel" required placeholder="(11) 99999-9999">` : ""}
        ${!recovering ? `${!registering ? `<div class="label-row"><label for="auth-password">Senha</label>${type === "login" ? `<a href="${href("recover")}">Esqueci minha senha</a>` : ""}</div>` : `<label for="auth-password">Senha</label>`}<input id="auth-password" name="password" type="password" ${registering ? "minlength=\"12\" autocomplete=\"new-password\"" : "autocomplete=\"current-password\""} required ${registering ? 'aria-describedby="password-hint"' : ""}>
          ${registering ? `<small class="field-hint" id="password-hint">Use pelo menos 12 caracteres.</small><label for="auth-confirm">Confirme a senha</label><input id="auth-confirm" type="password" minlength="12" required data-match="#auth-password" autocomplete="new-password">` : ""}` : ""}
        ${registering ? `<label class="checkline"><input type="checkbox" required> Li e aceito os termos demonstrativos.</label>` : ""}
        <button class="button button-primary auth-submit" type="submit">${data.submit}</button>
      </form>
      <div class="demo-note auth-demo-note"><p><strong>Somente demonstração:</strong> este formulário valida campos no navegador, mas não envia dados, autentica ou cria contas.</p></div>
      <p class="auth-bottom">${type === "login" ? `Ainda não tem conta? <a href="${href("register")}">Criar conta</a>` : type === "recover" ? `<a href="${href("login")}">Voltar para entrar</a>` : `Já tem cadastro? <a href="${href("login")}">Entrar</a>`}</p>
      ${type === "register" ? `<p class="auth-bottom"><a href="${href("register-pro")}">Quero me cadastrar como profissional</a></p>` : ""}
    </section></div></section>`;
  };

  const panelSidebar = (menu, active, label) => `<aside class="panel-sidebar-nav"><p>${label}</p><nav>${menu.map(([title, target]) => `<a class="${target === active ? "is-active" : ""}" href="${href(target)}">${title}</a>`).join("")}</nav></aside>`;
  const stats = (items) => `<div class="panel-stats">${items.map(([num,label,ico]) => `<article><span>${icon(ico)}</span><div><strong>${num}</strong><small>${label}</small></div></article>`).join("")}</div>`;
  const demoRows = (items) => `<div class="admin-table">${items.map((item, index) => `<article class="admin-row"><div><h2>${esc(item[0])}</h2><p>${esc(item[1])}</p></div><span class="status-badge ${index === 0 ? "status-approved" : ""}">${esc(item[2] || "Demonstração")}</span><div class="admin-actions"><button class="button button-small button-ghost" type="button" data-modal-title="Ação demonstrativa" data-modal-text="Nenhuma alteração será salva. Este botão apenas mostra o comportamento visual da ação.">${index === 0 ? "Ver detalhes" : "Gerenciar"}</button></div></article>`).join("")}</div>`;
  const proDashboard = (active) => {
    const title = professionalMenu.find((x) => x[1] === active)?.[0] || "Painel profissional";
    let content = "";
    if (active === "pro-dashboard") content = `${stats([["24","Visualizações do perfil","user"],["8","Contatos demonstrativos","heart"],["4,9","Avaliação de exemplo","star"]])}<article class="panel-card"><span class="status-badge status-approved">Perfil aprovado · exemplo</span><h2>Bem-vinda, Marina</h2><p>Este painel apresenta uma amostra visual das ferramentas disponíveis para profissionais. Nenhuma métrica é real.</p><p style="margin-top:16px"><a class="button button-primary button-small" href="${href("pro-profile")}">Completar perfil</a></p></article><article class="panel-card"><h2>Próximos passos</h2><p>Revise suas informações, mantenha serviços atualizados e acompanhe avaliações recebidas.</p></article>`;
    else if (active === "pro-profile") content = `<form class="panel-form demo-form" data-demo-form><label>Nome profissional<input required value="Marina Costa"></label><label>Descrição<textarea rows="4">Instalações e manutenção elétrica residencial.</textarea></label><div class="panel-form-grid"><label>Telefone<input type="tel" value="(19) 90000-0000"></label><label>WhatsApp<input type="tel" value="(19) 90000-0000"></label></div><div class="panel-form-grid"><label>Cidade<input value="Campinas"></label><label>UF<input value="SP"></label></div><label>Regiões atendidas<textarea rows="2">Cambuí e região</textarea></label><button class="button button-primary" type="submit">Salvar perfil demonstrativo</button></form>`;
    else if (active === "pro-services") content = `<article class="panel-card panel-service-form"><h2>Adicionar serviço</h2><form class="panel-form demo-form" data-demo-form><label>Nome do serviço<input required placeholder="Ex.: Instalação elétrica"></label><label>Descrição<textarea rows="2" placeholder="Descreva o serviço"></textarea></label><div class="panel-form-grid"><label>Preço (opcional)<input placeholder="A combinar"></label><label>Disponibilidade<select><option>Ativo</option><option>Inativo</option></select></label></div><button class="button button-primary" type="submit">Adicionar (demonstração)</button></form></article>${demoRows([["Instalação de luminárias","Serviço residencial · preço a combinar","Ativo"],["Manutenção elétrica","Visita técnica demonstrativa","Ativo"]])}`;
    else if (active === "pro-categories") content = `<form class="panel-form demo-form" data-demo-form><p>Selecione categorias e especialidades de exemplo.</p><fieldset class="category-checks"><legend>Categorias</legend>${categories.slice(0,6).map((c,i) => `<label><input type="checkbox" ${i===0?"checked":""}> ${esc(c.name)}</label>`).join("")}</fieldset><button class="button button-primary" type="submit">Salvar seleção demonstrativa</button></form>`;
    else content = `<div class="panel-rating-summary">${icon("star")}<strong>4,9</strong><span>média fictícia<br>4 avaliações exemplo</span></div>${demoRows([["Avaliação demonstrativa","Comentário ilustrativo, não publicado por cliente real.","5,0"],["Avaliação de exemplo","Conteúdo criado somente para apresentar a interface.","4,8"]])}`;
    return `<main class="panel-page"><div class="container panel-layout">${panelSidebar(professionalMenu,active,"Área profissional")}<section class="panel-content"><div class="section-header"><div><p class="eyebrow">Área profissional · Demonstração</p><h1 class="section-heading">${title}</h1></div><span class="demo-chip">Dados fictícios</span></div><div class="demo-note" style="margin-bottom:18px"><strong>Modo de demonstração:</strong> não conectado ao banco; informações e ações não são persistidas.</div>${content}</section></div></main>`;
  };
  const adminDashboard = (active) => {
    const labels = Object.fromEntries(adminMenu.map(([label, target]) => [target, label]));
    let content;
    if (active === "admin-dashboard") content = `${stats([["128","Usuários demo","user"],["42","Profissionais demo","tools"],["6","Pendentes demo","clock"],["86","Avaliações demo","star"]])}<article class="panel-card"><h2>Visão geral</h2><p>Indicadores fictícios para demonstrar o dashboard administrativo.</p><div style="margin-top:18px">${demoRows([["Novos cadastros","Este resumo é apenas visual.","Hoje"],["Perfis aguardando revisão","Exemplo de fila de moderação.","6 pendentes"]])}</div></article>`;
    else if (active === "admin-professionals") content = `${stats([["42","Total demonstrativo","tools"],["6","Aguardando revisão","clock"]])}<div class="search-filters"><label><span>Buscar perfil</span><span class="filter-input">${icon("search")}<input data-filter-input placeholder="Nome ou categoria"></span></label><label><span>Status</span><select><option>Todos os status</option><option>Pendente</option><option>Aprovado</option><option>Suspenso</option></select></label><button class="button button-primary" type="button" data-toast="Filtros aplicados apenas visualmente.">Filtrar</button></div><div style="margin-top:18px" data-filter-list>${demoRows([["Marina Costa","Eletricista · Campinas","Aprovado"],["Rafael Nunes","Encanador · Campinas","Pendente"],["Joana Martins","Diarista · Valinhos","Aprovado"]])}</div>`;
    else if (active === "admin-users") content = `${stats([["128","Usuários demonstrativos","user"]])}${demoRows([["Conta de morador (demo)","morador@exemplo.invalid","Morador"],["Conta profissional (demo)","profissional@exemplo.invalid","Profissional"]])}`;
    else if (active === "admin-categories") content = `<article class="panel-card"><h2>Nova categoria</h2><form class="panel-form demo-form" data-demo-form><label>Nome<input required placeholder="Nome da categoria"></label><label>Ícone<select>${categories.slice(0,5).map((c) => `<option>${esc(c.name)}</option>`).join("")}</select></label><button class="button button-primary" type="submit">Adicionar (demonstração)</button></form></article><div style="margin-top:18px">${demoRows(categories.slice(0,4).map((c) => [c.name, "Categoria ilustrativa", "Ativa"]))}</div>`;
    else if (active === "admin-reviews") content = `${stats([["86","Avaliações ilustrativas","star"]])}${demoRows([["Avaliação de exemplo","Conteúdo fictício aguardando moderação.","Pendente"],["Avaliação demonstrativa","Não enviada por usuário real.","Aprovada"]])}`;
    else content = `<article class="panel-card"><h2>Configurações da plataforma</h2><form class="panel-form demo-form" data-demo-form><label>Nome da plataforma<input value="Prestadores Locais"></label><label>Descrição pública<textarea rows="3">Conectando moradores a profissionais locais confiáveis.</textarea></label><label>E-mail de contato<input type="email" value="contato@exemplo.invalid"></label><button class="button button-primary" type="submit">Salvar (demonstração)</button></form></article>`;
    return `<main class="panel-page"><div class="container panel-layout">${panelSidebar(adminMenu,active,"Administração")}<section class="panel-content"><div class="section-header"><div><p class="eyebrow">Área administrativa · Demonstração</p><h1 class="section-heading">${labels[active]}</h1></div><span class="demo-chip">Dados fictícios</span></div><div class="demo-note" style="margin-bottom:18px"><strong>Modo de demonstração:</strong> esta tela não acessa usuários nem altera configurações reais.</div>${content}</section></div></main>`;
  };

  const pageTitles = {
    home: "Início", professionals: "Encontrar profissionais", categories: "Categorias", category: "Categoria", profile: "Perfil profissional",
    login: "Entrar", register: "Cadastro de morador", "register-pro": "Cadastro profissional", recover: "Recuperar senha",
    "pro-dashboard": "Painel profissional", "pro-profile": "Meu perfil", "pro-services": "Serviços", "pro-categories": "Categorias e especialidades", "pro-reviews": "Avaliações",
    "admin-dashboard": "Painel administrativo", "admin-professionals": "Gestão de profissionais", "admin-users": "Gestão de usuários", "admin-categories": "Gestão de categorias", "admin-reviews": "Gestão de avaliações", "admin-settings": "Configurações"
  };

  const pageMap = {
    home: homePage, professionals: professionalsPage, categories: categoriesPage, category: categoryPage, profile: profilePage,
    login: () => authPage("login"), register: () => authPage("register"), "register-pro": () => authPage("register-pro"), recover: () => authPage("recover"),
    "pro-dashboard": () => proDashboard(page), "pro-profile": () => proDashboard(page), "pro-services": () => proDashboard(page), "pro-categories": () => proDashboard(page), "pro-reviews": () => proDashboard(page),
    "admin-dashboard": () => adminDashboard(page), "admin-professionals": () => adminDashboard(page), "admin-users": () => adminDashboard(page), "admin-categories": () => adminDashboard(page), "admin-reviews": () => adminDashboard(page), "admin-settings": () => adminDashboard(page)
  };
  document.title = `${pageTitles[page] || pageTitles.home} | Prestadores Locais — Prévia demonstrativa`;
  document.getElementById("site-header").innerHTML = header();
  document.getElementById("app-main").innerHTML = (pageMap[page] || pageMap.home)();
  document.getElementById("site-footer").innerHTML = footer();

  const navToggle = document.querySelector("[data-nav-toggle]");
  const nav = document.querySelector("[data-nav]");
  if (navToggle && nav) {
    navToggle.addEventListener("click", () => {
      const open = navToggle.getAttribute("aria-expanded") === "true";
      navToggle.setAttribute("aria-expanded", String(!open));
      navToggle.setAttribute("aria-label", open ? "Abrir menu" : "Fechar menu");
      nav.classList.toggle("is-open", !open);
      document.body.classList.toggle("nav-open", !open);
    });
    nav.querySelectorAll("a").forEach((link) => link.addEventListener("click", () => {
      navToggle.setAttribute("aria-expanded", "false");
      nav.classList.remove("is-open");
      document.body.classList.remove("nav-open");
    }));
  }

  let toastTimer;
  const toast = (message) => {
    const element = document.getElementById("toast");
    element.textContent = message;
    element.classList.add("is-visible");
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => element.classList.remove("is-visible"), 3600);
  };
  document.querySelectorAll("[data-toast]").forEach((button) => button.addEventListener("click", () => toast(button.dataset.toast)));
  document.querySelectorAll("[data-demo-form]").forEach((form) => form.addEventListener("submit", (event) => {
    event.preventDefault();
    const password = form.querySelector("#auth-password");
    const confirmation = form.querySelector("#auth-confirm");
    if (password && confirmation && password.value !== confirmation.value) {
      confirmation.setCustomValidity("As senhas não coincidem.");
      confirmation.reportValidity();
      return;
    }
    if (confirmation) confirmation.setCustomValidity("");
    const submit = form.querySelector('[type="submit"]');
    if (submit) {
      const original = submit.textContent;
      submit.disabled = true;
      submit.textContent = "Aguarde...";
      submit.setAttribute("aria-busy", "true");
      setTimeout(() => { submit.disabled = false; submit.textContent = original; submit.removeAttribute("aria-busy"); toast("Validação demonstrativa concluída. Nenhum dado foi enviado ou salvo."); }, 500);
    } else toast("Validação demonstrativa concluída. Nenhum dado foi enviado ou salvo.");
  }));
  const pass = document.querySelector("#auth-password");
  const confirmation = document.querySelector("#auth-confirm");
  if (pass && confirmation) {
    const validate = () => confirmation.setCustomValidity(confirmation.value && confirmation.value !== pass.value ? "As senhas não coincidem." : "");
    pass.addEventListener("input", validate);
    confirmation.addEventListener("input", validate);
  }
  document.querySelectorAll("[data-modal-title]").forEach((button) => button.addEventListener("click", () => {
    const root = document.getElementById("modal-root");
    root.innerHTML = `<div class="modal-backdrop" role="presentation"><section class="modal-card" role="dialog" aria-modal="true" aria-labelledby="modal-title"><button class="modal-close" type="button" aria-label="Fechar">×</button><h2 id="modal-title">${esc(button.dataset.modalTitle)}</h2><p>${esc(button.dataset.modalText)}</p><div class="modal-actions"><button class="button button-ghost" type="button" data-close-modal>Fechar</button><button class="button button-primary" type="button" data-close-modal>Entendi</button></div></section></div>`;
    root.querySelectorAll("[data-close-modal],.modal-close").forEach((element) => element.addEventListener("click", () => { root.innerHTML = ""; }));
    root.querySelector(".modal-backdrop").addEventListener("click", (event) => { if (event.target === event.currentTarget) root.innerHTML = ""; });
    root.querySelector(".modal-close").focus();
  }));
  const filterInput = document.querySelector("[data-filter-input]");
  if (filterInput) filterInput.addEventListener("input", () => {
    const query = filterInput.value.toLocaleLowerCase("pt-BR");
    document.querySelectorAll("[data-filter-list] .admin-row").forEach((row) => { row.hidden = !row.textContent.toLocaleLowerCase("pt-BR").includes(query); });
  });
})();
