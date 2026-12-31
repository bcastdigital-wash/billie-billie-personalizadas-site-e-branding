# Gera fonte-profissoes-p1.html e -p2.html (carrosséis 1080x1350, 10 fotos cada) a partir das canecas do site
import html, json, os, re, subprocess
from PIL import Image
AQUI = os.path.dirname(os.path.abspath(__file__))
SITE = os.path.abspath(os.path.join(AQUI, "../../site"))
esc = lambda s: html.escape(s, quote=False)

# lê as canecas de Profissões do config.js do site (nome, frase, preço no Pix)
cfg = json.loads(subprocess.run(["node", "-e", f'global.window={{}};require("{SITE}/config.js");console.log(JSON.stringify(window.BILLIE_CONFIG.produtos.filter(p=>p.col==="profissoes")))'],
                                capture_output=True, text=True, check=True).stdout)
P = {p["id"].replace("caneca-", ""): p for p in cfg}
FRASE = {k: p["desc"].replace(" Com o seu nome no crachá.", "") for k, p in P.items()}
PIX = min(p["precoPix"] for p in cfg)
NUM = {k: int(p["sku"][-3:]) for k, p in P.items()}

PARTES = {
 1: ("Saúde, educação e bem-estar", "Sua profissão<br>na caneca.<br><span>Seu nome<br>no crachá.</span>",
     ["professora", "enfermeira", "medica", "dentista", "psicologa", "fisioterapeuta", "personal-trainer", "instrutora-de-pilates"]),
 2: ("Escritório, oficina e estrada", "Cada profissão<br>tem a sua.<br><span>Qual é a sua?</span>",
     ["advogado", "engenheiro", "contador", "programador", "cabeleireira", "mecanico", "motorista-de-app", "caminhoneiro"]),
}

os.makedirs(f"{AQUI}/fotos", exist_ok=True)
SRC = "/tmp/claude-0/s/352354989417/scratchpad/pro_in/Canecas Profissões/Personagens"
for k in P:
    out = f"{AQUI}/fotos/{k}.jpg"
    if not os.path.exists(out):
        im = Image.open(f"{SRC}/personagem-{NUM[k]:02d}-{k}.jpg").convert("RGB")
        im = im.resize((1080, round(im.height * 1080 / im.width)), Image.LANCZOS); im.save(out, quality=90)

CSS = '''
:root{--y:#FEE33F;--yl:#FFF5B8;--p:#3F0941;--c:#FC4436;--l:#F3E8F3}
body{margin:0;background:#bbb;display:flex;flex-wrap:wrap;gap:20px;padding:20px;font-family:"Montserrat"}
.post{width:1080px;height:1350px;position:relative;overflow:hidden;color:var(--p);display:flex;flex-direction:column;padding:84px 80px;box-sizing:border-box}
h1,h2{font-family:"Rubik";font-weight:800;letter-spacing:-.035em;line-height:.98;margin:0}
h1{font-size:104px} h1 span{color:#fff} p{margin:0;font-size:38px;line-height:1.3;font-weight:500}
.kicker{align-self:flex-start;background:var(--y);color:var(--p);font-weight:700;font-size:28px;padding:13px 28px;border-radius:999px;margin-bottom:34px}
.mosaic{display:grid;grid-template-columns:repeat(4,1fr);gap:16px;margin-top:auto;margin-bottom:96px}
.mosaic figure{margin:0;position:relative;border-radius:22px;overflow:hidden;aspect-ratio:4/5}
.mosaic img{width:100%;height:100%;object-fit:cover;object-position:50% 25%;display:block}
.mosaic figcaption{position:absolute;left:8px;right:8px;bottom:8px;text-align:center;background:var(--y);color:var(--p);font:800 21px/1.05 "Rubik";padding:8px 4px;border-radius:18px;letter-spacing:-.01em}
.mosaic figure:nth-child(even) figcaption{background:var(--c);color:#fff}
.foot{position:absolute;left:80px;right:80px;bottom:54px;display:flex;justify-content:space-between;font-weight:700;font-size:27px}
.arrow{background:var(--c);color:#fff;padding:12px 26px;border-radius:999px;margin-top:-12px}
.ph{position:absolute;left:0;top:0;width:1080px;height:900px;object-fit:cover;object-position:50% 22%;border-radius:0 0 56px 56px}
.tag{position:absolute;top:48px;left:48px;background:var(--p);color:var(--y);font-weight:700;font-size:28px;padding:13px 28px;border-radius:999px}
.verso{position:absolute;right:48px;top:560px;width:310px;height:310px;border:8px solid #fff;border-radius:50%;background:#fff;box-shadow:0 18px 40px rgb(63 9 65/.28);display:grid;place-items:center;overflow:hidden}
.verso img{width:300px;margin-top:-4px}
.vlabel{position:absolute;left:869px;top:858px;transform:translateX(-50%);background:var(--p);color:var(--y);font:700 24px "Montserrat";padding:9px 22px;border-radius:999px;white-space:nowrap;box-shadow:0 6px 16px rgb(63 9 65/.25)}
.panel{position:absolute;left:80px;right:80px;top:930px}
.panel h2{transform:rotate(-2deg);transform-origin:left;margin-bottom:24px}
.panel p{font-size:40px;line-height:1.22;font-weight:700}
.panel small{display:block;margin-top:14px;font-size:28px;font-weight:500;opacity:.85}
.shelf{display:grid;grid-template-columns:repeat(4,1fr);justify-items:center;margin:26px -30px 0}
.shelf img{width:240px;margin:-26px -10px -22px;rotate:var(--r);filter:drop-shadow(0 16px 16px rgb(63 9 65/.2))}
.steps{display:grid;gap:10px;margin-top:22px}
.steps p{font-size:32px;font-weight:600}
.steps b{display:inline-grid;place-items:center;width:46px;height:46px;border-radius:50%;background:var(--p);color:var(--y);font:800 26px "Rubik";margin-right:14px}
.price{margin-top:auto;white-space:nowrap;margin-bottom:84px;display:flex;justify-content:space-between;align-items:center;background:var(--p);color:#fff;border-radius:999px;padding:24px 40px;font-weight:600;font-size:28px}
.price b{font:800 44px "Rubik";color:var(--y);letter-spacing:-.02em}
'''
brl = lambda v: f"R$ {v:.2f}".replace(".", ",")
pan = ["var(--y)", "var(--l)", "var(--c)"]; ink = ["var(--p)", "var(--p)", "#fff"]
for n, (grupo, head, ks) in PARTES.items():
    tiles = "".join(f'<figure><img src="fotos/{k}.jpg"><figcaption>{esc(P[k]["nome"])}</figcaption></figure>' for k in ks)
    sl = [f'''<section class="post" id="p{n}-01" style="background:var(--p);color:var(--y)">
 <span class="kicker">Nova coleção · Profissões</span>
 <h1>{head}</h1>
 <div class="mosaic">{tiles}</div>
 <div class="foot" style="color:#fff"><span>Parte {n} de 2 · {esc(grupo)}</span><span class="arrow">Arrasta →</span></div>
</section>''']
    for i, k in enumerate(ks):
        nome = P[k]["nome"]; fs = 132 if len(nome) < 11 else 104 if len(nome) < 17 else 84
        sl.append(f'''<section class="post" id="p{n}-{i+2:02d}" style="background:{pan[i%3]};color:{ink[i%3]}">
 <img class="ph" src="fotos/{k}.jpg">
 <span class="tag">Profissões</span>
 <div class="verso"><img src="../../site/assets/canecas/caneca-{k}-frente.webp"></div><span class="vlabel">Na frente</span>
 <div class="panel"><h2 style="font-size:{fs}px">{esc(nome)}</h2><p>“{esc(FRASE[k])}”</p><small>Verso com uniforme e o seu nome no crachá</small></div>
 <div class="foot"><span>@billiebillie.br</span><span>Coleção Profissões</span></div>
</section>''')
    mugs = "".join(f'<img src="../../site/assets/canecas/caneca-{k}-frente.webp" style="--r:{((i%4)-1.5)*3:.1f}deg">' for i, k in enumerate(ks))
    sl.append(f'''<section class="post" id="p{n}-10" style="background:var(--y)">
 <span class="kicker" style="background:var(--p);color:var(--y)">Personalizada com o seu nome</span>
 <h1 style="font-size:92px">Coloque o seu<br>nome no crachá.</h1>
 <div class="steps"><p><b>1</b>Escolha a profissão no site</p><p><b>2</b>Escreva o nome do crachá</p><p><b>3</b>A gente produz e envia</p></div>
 <div class="shelf">{mugs}</div>
 <div class="price"><span>16 profissões · 325 ml</span><b>{brl(PIX)} no Pix</b></div>
 <div class="foot"><span>Link na bio</span><span>billiebillie.com.br</span></div>
</section>''')
    open(f"{AQUI}/fonte-profissoes-p{n}.html", "w").write(f'''<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><title>Carrossel Profissões · Parte {n}</title>
<link rel="stylesheet" href="../../site/fonts.css"><style>{CSS}</style></head><body>
{"".join(sl)}
</body></html>''')
    print(n, len(sl), "fotos")
