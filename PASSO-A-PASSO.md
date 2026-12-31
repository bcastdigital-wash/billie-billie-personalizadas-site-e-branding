# Billie Billie Personalizados — passo a passo

Plano para tirar a marca do papel: domínio, site, Instagram e vendas.
Atualizado em 10/12/2026.

---

## As decisões principais

| Assunto | Decisão | Por quê |
|---|---|---|
| Domínio | **billiebillie.com.br** no **registro.br** | É o órgão oficial do .com.br, é o mais barato (cerca de R$ 40/ano) e não tem intermediário. Precisa de CPF ou CNPJ. |
| Hospedagem | **Hostinger** (que você já paga) | O site é rápido e leve (HTML, CSS e JavaScript), e a Hostinger roda isso muito bem, com SSL (cadeado) grátis e e-mail profissional como contato@billiebillie.com.br. |
| Railway | **Não precisa agora** | O Railway serve para rodar um servidor próprio (back-end) e cobra por uso, a partir de uns US$ 5/mês. Até o checkout automático pode rodar na Hostinger, que aceita PHP. Só pensamos em Railway se um dia o sistema crescer muito. |
| Pagamento | **Mercado Pago** (Pix e cartão) | Sem mensalidade, o cliente confia e tem link de pagamento pronto para usar no WhatsApp. |
| Frete | **Melhor Envio** | Cotação de Correios e transportadoras com desconto, etiqueta pronta e rastreio. Grátis para usar. |
| Atendimento | **WhatsApp Business** | Para caneca personalizada o cliente quer conversar, mandar foto e aprovar a arte. |

---

## Fase 1 — Lançamento (esta semana)

### 1. Registrar o domínio
1. Entre em https://registro.br e pesquise **billiebillie.com.br**.
   (Daqui eu não consigo consultar o registro.br. Se o nome estiver ocupado, boas alternativas são **lojabilliebillie.com.br** ou **billiebillie.store**.)
2. Crie a conta com seu CPF (ou CNPJ, se já tiver MEI) e pague o boleto ou Pix. Escolha 1 ano para começar.
3. **Não** compre domínio pela Hostinger: para .com.br, o registro.br é mais barato e o domínio fica 100% no seu nome.

### 2. Ligar o domínio na Hostinger
1. No painel da Hostinger (hPanel): **Sites → Adicionar site → Usar domínio existente** → digite billiebillie.com.br.
2. A Hostinger mostra dois "servidores DNS" (normalmente `ns1.dns-parking.com` e `ns2.dns-parking.com`; copie os que aparecerem no seu painel).
3. No registro.br: **Meus domínios → billiebillie.com.br → DNS → Alterar servidores DNS** → cole os dois endereços → Salvar.
4. Espere de 2 a 24 horas. Depois, na Hostinger, ative o **SSL grátis** (cadeado).

### 3. Colocar o site no ar
1. Antes de subir, abra `site/config.js` e troque o número do WhatsApp (`whatsapp: "5500000000000"`) pelo número real, no formato 55 + DDD + número.
2. Ajuste os preços em `site/config.js` com o seu custo real (os atuais são exemplos).
3. Na Hostinger: **Arquivos → Gerenciador de Arquivos → public_html** → envie **todo o conteúdo da pasta `site/`** (não a pasta em si: o `index.html` tem que ficar direto dentro de `public_html`).
4. Abra https://billiebillie.com.br no celular e teste: adicionar à sacola, digitar CEP, finalizar pelo WhatsApp.

### 4. Preparar o Instagram (@billiebillie.br)
Tudo pronto em `instagram/INSTAGRAM.md`: foto de perfil, nome, bio, destaques e as legendas dos 9 primeiros posts (imagens em `instagram/posts/`).
- Mude a conta para **Profissional → Empresa** (Configurações → Tipo de conta).
- Coloque o link do site na bio.
- Para agendar os posts, use o **Meta Business Suite** (grátis, no computador ou no app).

> Eu não tenho acesso à sua conta do Instagram por aqui, então não consigo postar sozinho. Eu crio as artes e legendas, e você (ou o Meta Business Suite) publica.

### 5. Montar o fluxo de venda
1. Instale o **WhatsApp Business** no número da loja, com catálogo, mensagem de saudação e resposta rápida com a tabela de preços.
2. Crie a conta no **Mercado Pago** e teste um **link de pagamento** (Seu negócio → Link de pagamento).
3. Crie a conta no **Melhor Envio**, cadastre o endereço de envio e as medidas da caixa da caneca (ex.: 12 × 12 × 12 cm, 500 g; confira com a sua caixa real).

Como fica um pedido na Fase 1:
1. O cliente monta a sacola no site e toca em **Finalizar pelo WhatsApp**.
2. A mensagem chega pronta no seu WhatsApp, com os produtos, o subtotal e o CEP.
3. Você cota o frete no Melhor Envio e manda o link de pagamento do Mercado Pago.
4. Pagou: produz, gera a etiqueta no Melhor Envio e manda o rastreio.

---

## Fase 2 — Checkout automático (quando passar de uns 15 pedidos por semana)

Eu programo no próprio site:
- **Frete calculado na hora** pelo CEP (API do Melhor Envio).
- **Pagamento direto no site** com Pix e cartão (Mercado Pago Checkout Pro).
- **E-mail automático** de pedido recebido e pedido enviado.
- **Painel simples de pedidos.**

Roda na Hostinger com PHP, sem custo extra de servidor. Para isso vou precisar das chaves de acesso (tokens) do Mercado Pago e do Melhor Envio; você cria nos painéis e cadastra de forma segura quando chegarmos lá (nunca cole senha no chat).

Se preferir um painel pronto com estoque, cupons e relatórios sem depender de programação, a alternativa é migrar a loja para a **Nuvemshop** com o nosso visual. Decidimos isso na hora certa.

---

## Fase 3 — Crescer

- Fotos reais das canecas (luz natural, fundo amarelo ou lilás da marca) substituindo as ilustrações do site.
- Instagram Shopping (marcar produtos nos posts), depois que o site estiver no ar com domínio verificado.
- Linha para empresas e eventos (brindes, casamentos, chá de bebê) com página própria.
- Novos produtos: azulejo, copo long drink, squeeze, kit presente.
- Google Meu Negócio e Google Shopping.

---

## Parte burocrática (não pule)

- **MEI ou CNPJ**: um contador confirma qual atividade cobre personalização e venda de canecas. Com CNPJ você emite nota, paga taxas menores e passa mais confiança.
- **Políticas no site**: trocas e devoluções (incluindo o direito de arrependimento de 7 dias nas compras online, previsto no Código de Defesa do Consumidor), privacidade (LGPD, já que você recebe fotos e dados dos clientes) e prazos de produção. Eu escrevo os textos, mas vale um contador ou advogado revisar.
- **Fotos dos clientes**: use em divulgação só com autorização.

---

## O que eu preciso de você

- [ ] Número do WhatsApp da loja
- [ ] Preços de verdade (custo da caneca, tinta, caixa e frete médio)
- [ ] Quais modelos vocês vão ter de fato (branca, alça colorida, mágica, outros?)
- [ ] Fotos reais das canecas, assim que tiver
- [ ] Confirmação de que o domínio foi registrado
- [ ] Prazo real de produção (deixei "até 3 dias úteis" no site)

## Checklist geral

- [ ] Domínio registrado no registro.br
- [ ] DNS apontado para a Hostinger e SSL ativo
- [ ] WhatsApp e preços ajustados em `site/config.js`
- [ ] Site enviado para `public_html` e testado no celular
- [ ] Instagram profissional com foto, bio e link
- [ ] 9 primeiros posts publicados (ou agendados)
- [ ] WhatsApp Business configurado
- [ ] Mercado Pago e Melhor Envio criados e testados
- [ ] E-mail contato@billiebillie.com.br criado na Hostinger
- [ ] MEI ou CNPJ conversado com contador
