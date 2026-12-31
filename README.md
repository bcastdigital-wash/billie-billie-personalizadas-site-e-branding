# Billie Billie Personalizados

Site, CRM, marca e conteúdo do Instagram da Billie Billie Personalizados (Londrina-PR).
Comece por **PASSO-A-PASSO.md**.

> **Repositório público.** Ficam de fora (veja `.gitignore`): a pasta `produtos/` com as artes abertas e as fichas de produção,
> `crm/dados/` (custos, insumos e pedidos), a configuração privada do servidor (`billie-privado/`, senhas e chaves),
> as fotos de clientes da galeria e os arquivos gerados (`build/`).

```
billiebillie/
├── PASSO-A-PASSO.md        plano completo: domínio, hospedagem, vendas, checklist
├── VIDEO-JORNADA.md        roteiro e formato do vídeo animado da seção sob encomenda
├── marca/
│   ├── GUIA-DA-MARCA.md    cores, fontes, uso da logo, jeito de falar
│   └── logo/               logo original (PDF) + versões em SVG e PNG
├── site/                   o site pronto (é isso que vai para a Hostinger, em public_html)
│   ├── index.html
│   ├── config.js           <- banners do carrossel, canecas, preços e WhatsApp: edite aqui
│   ├── styles.css / fonts.css / app.js / mug.js
│   ├── anim.js / story.js  animações (rolagem, física, jornada da caneca)
│   └── assets/
│       └── canecas/        <- coloque aqui os mockups das canecas (PNG 1200x1200, fundo transparente)
└── instagram/
    ├── INSTAGRAM.md        bio, destaques, legendas e rotina de posts
    ├── posts/              9 primeiros posts (1080 × 1350)
    └── fonte-posts.html    arquivo que gera as imagens dos posts
```

Para ver o site no computador: abra `site/index.html` no navegador.
