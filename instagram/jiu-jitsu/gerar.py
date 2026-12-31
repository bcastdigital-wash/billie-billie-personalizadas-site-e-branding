# Carrossel Squeeze Jiu-Jitsu (Instagram @billiebillie.br): 7 fotos 1080x1350
# Gera fonte-jiu-jitsu.html e os JPEGs jj-01..07.jpg a partir das imagens do site.
import html, os
from PIL import Image
import numpy as np
AQUI = os.path.dirname(os.path.abspath(__file__))
SITE = os.path.abspath(os.path.join(AQUI, "../../site"))
esc = lambda s: html.escape(s, quote=False)

FAIXAS = [  # cor, nome, frase, lado do cartão (oposto ao squeeze na foto)
    ("branca", "Faixa Branca", "Todo faixa-preta um dia foi faixa-branca.", "right"),
    ("azul", "Faixa Azul", "A primeira graduação a gente nunca esquece.", "left"),
    ("roxa", "Faixa Roxa", "Metade do caminho, o dobro de técnica.", "right"),
    ("marrom", "Faixa Marrom", "Quase lá: a preta já está na mira.", "right"),
    ("preta", "Faixa Preta", "Anos de tatame amarrados na cintura.", "right"),
]

# recortes justos dos squeezes (frente e verso) e fotos em uso
os.makedirs(f"{AQUI}/img", exist_ok=True)
for cor, *_ in FAIXAS:
    for lado in ("frente", "verso"):
        im = Image.open(f"{SITE}/assets/squeezes/squeeze-jiu-jitsu-{cor}-{lado}.webp").convert("RGBA")
        a = np.array(im)[:, :, 3]; ys, xs = np.where(a > 10)
        im.crop((xs.min(), ys.min(), xs.max() + 1, ys.max() + 1)).save(f"{AQUI}/img/{cor}-{lado}.png")
    Image.open(f"{SITE}/assets/squeezes/squeeze-jiu-jitsu-{cor}-uso.webp").convert("RGB").resize((1080, 1080), Image.LANCZOS).save(f"{AQUI}/img/{cor}-uso.jpg", quality=92)

CSS = '''
:root{--y:#FEE33F;--p:#3F0941;--c:#FC4436;--l:#F3E8F3}
body{margin:0;background:#bbb;display:flex;flex-wrap:wrap;gap:20px;padding:20px;font-family:"Montserrat"}
.post{width:1080px;height:1350px;position:relative;overflow:hidden;color:var(--p);display:flex;flex-direction:column;padding:84px 80px;box-sizing:border-box}
h1,h2{font-family:"Rubik";font-weight:800;letter-spacing:-.035em;line-height:.98;margin:0}
h1{font-size:108px} h1 span{color:#fff} p{margin:0;font-size:38px;line-height:1.3;font-weight:500}
.kicker{align-self:flex-start;background:var(--y);color:var(--p);font-weight:700;font-size:28px;padding:13px 28px;border-radius:999px;margin-bottom:34px}
.foot{position:absolute;left:80px;right:80px;bottom:54px;display:flex;justify-content:space-between;font-weight:700;font-size:27px}
.arrow{background:var(--c);color:#fff;padding:12px 26px;border-radius:999px;margin-top:-12px}
.row{position:absolute;left:40px;right:40px;bottom:150px;display:flex;justify-content:center;align-items:flex-end;gap:6px}
.row figure{margin:0;position:relative;display:flex}
.row img{height:500px;filter:drop-shadow(0 22px 22px rgb(0 0 0/.35))}
.row figure:nth-child(2) img,.row figure:nth-child(4) img{height:530px}.row figure:nth-child(3) img{height:530px}
.nm{position:absolute;top:-78px;left:50%;transform:translateX(-50%) rotate(-4deg);background:var(--c);color:#fff;font:800 26px/1 "Rubik";padding:13px 22px;border-radius:999px;white-space:nowrap;box-shadow:0 8px 18px rgb(0 0 0/.3)}
.nm:after{content:"";position:absolute;left:50%;bottom:-12px;margin-left:-12px;border:12px solid transparent;border-bottom:0;border-top-color:var(--c)}
.sub{font-size:36px;font-weight:600;color:#fff;margin-top:28px;max-width:820px}
.ph{position:absolute;left:0;top:0;width:1080px;height:900px;object-fit:cover;object-position:50% 20%;border-radius:0 0 56px 56px}
.tag{position:absolute;top:48px;left:48px;background:var(--p);color:var(--y);font-weight:700;font-size:28px;padding:13px 28px;border-radius:999px}
.card{position:absolute;top:470px;width:250px;height:440px;background:#fff;border-radius:34px;box-shadow:0 18px 40px rgb(63 9 65/.3);display:grid;place-items:center}
.card img{height:396px}
.card.right{right:48px}.card.left{left:48px}
.clabel{position:absolute;bottom:-22px;left:50%;transform:translateX(-50%);background:var(--p);color:var(--y);font:700 24px "Montserrat";padding:9px 22px;border-radius:999px;white-space:nowrap}
.panel{position:absolute;left:80px;right:80px;top:930px}
.panel h2{font-size:116px;transform:rotate(-2deg);transform-origin:left;margin-bottom:24px}
.panel p{font-size:40px;line-height:1.2;font-weight:700}
.panel small{display:block;margin-top:14px;font-size:26px;font-weight:500;opacity:.85}
.steps{display:grid;gap:10px;margin-top:26px}
.steps p{font-size:32px;font-weight:600}
.steps b{display:inline-grid;place-items:center;width:46px;height:46px;border-radius:50%;background:var(--p);color:var(--y);font:800 26px "Rubik";margin-right:14px}
.shelf{display:flex;justify-content:center;align-items:flex-end;gap:14px;margin-top:auto;margin-bottom:34px}
.shelf img{height:430px;filter:drop-shadow(0 16px 16px rgb(63 9 65/.25))}
.price{white-space:nowrap;margin-bottom:84px;display:flex;justify-content:space-between;align-items:center;background:var(--p);color:#fff;border-radius:999px;padding:24px 40px;font-weight:600;font-size:28px}
.price b{font:800 44px "Rubik";color:var(--y);letter-spacing:-.02em}
'''
pan = ["var(--y)", "var(--l)", "var(--c)", "var(--y)", "var(--l)"]
ink = ["var(--p)", "var(--p)", "#fff", "var(--p)", "var(--p)"]

sl = [f'''<section class="post" id="jj-01" style="background:var(--p);color:var(--y)">
 <span class="kicker">Lançamento · Squeeze Jiu-Jitsu</span>
 <h1>Seu kimono<br>vai junto<br><span>pro treino.</span></h1>
 <p class="sub">Com a sua faixa e o seu nome.</p>
 <div class="row">{"".join(f'<figure><img src="img/{c}-{"verso" if k % 2 else "frente"}.png">{'<span class="nm">Seu nome aqui</span>' if k == 1 else ""}</figure>' for k, (c, *_) in enumerate(FAIXAS))}</div>
 <div class="foot" style="color:#fff"><span>@billiebillie.br</span><span class="arrow">Arrasta →</span></div>
</section>''']
for i, (cor, nome, frase, lado) in enumerate(FAIXAS):
    sl.append(f'''<section class="post" id="jj-{i+2:02d}" style="background:{pan[i]};color:{ink[i]}">
 <img class="ph" src="img/{cor}-uso.jpg">
 <span class="tag">Squeeze Jiu-Jitsu</span>
 <div class="card {lado}"><img src="img/{cor}-verso.png"><span class="clabel">No verso</span></div>
 <div class="panel"><h2>{esc(nome)}</h2><p>“{esc(frase)}”</p><small>Kimono na frente · seu nome e “jiu-jitsu” em kanji no verso</small></div>
 <div class="foot"><span>@billiebillie.br</span><span>{i+1} de 5 faixas</span></div>
</section>''')
sl.append(f'''<section class="post" id="jj-07" style="background:var(--y)">
 <span class="kicker" style="background:var(--p);color:var(--y)">Personalizado com o seu nome</span>
 <h1 style="font-size:96px">Escolha a faixa.<br>Coloque o nome.</h1>
 <div class="steps"><p><b>1</b>Escolha a sua faixa no site</p><p><b>2</b>Escreva o nome que vai no verso</p><p><b>3</b>A gente produz e envia</p></div>
 <div class="shelf">{"".join(f'<img src="img/{c}-verso.png">' for c, *_ in FAIXAS)}</div>
 <div class="price"><span>Alumínio 750 ml · estampa 360°</span><b>R$ 54,90 no Pix</b></div>
 <div class="foot"><span>Link na bio</span><span>billiebillie.com.br</span></div>
</section>''')
open(f"{AQUI}/fonte-jiu-jitsu.html", "w").write(f'''<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><title>Carrossel Squeeze Jiu-Jitsu</title>
<link rel="stylesheet" href="../../site/fonts.css"><style>{CSS}</style></head><body>
{"".join(sl)}
</body></html>''')
print(len(sl), "fotos")
