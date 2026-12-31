# Carrossel Squeezes de esportes (Instagram @billiebillie.br): 7 fotos 1080x1350
# Mesmo visual do carrossel Jiu-Jitsu (usa o CSS de ../jiu-jitsu/gerar.py). Gera fonte-esportes.html.
import html, os, re
from PIL import Image
import numpy as np
AQUI = os.path.dirname(os.path.abspath(__file__))
SITE = os.path.abspath(os.path.join(AQUI, "../../site"))
esc = lambda s: html.escape(s, quote=False)
CSS = re.search(r"CSS = '''(.*?)'''", open(f"{AQUI}/../jiu-jitsu/gerar.py").read(), re.S).group(1)

# slug, título, etiqueta, frase, linha de apoio, lado do cartão (oposto ao squeeze na foto)
ESP = [
    ("beach-tennis", "Beach Tennis", "Squeeze Beach Tennis", "Na areia, eu sou feliz!", "Raquetes e sol na frente · seu nome no verso", "right"),
    ("academia-disciplina", "Disciplina", "Squeeze Academia", "Disciplina supera a motivação.", "“Foco, força, constância” e o seu nome no verso", "right"),
    ("academia-mais-forte", "Mais Forte", "Squeeze Academia", "Mais forte a cada dia.", "“Eu sou minha prioridade” e o seu nome no verso", "right"),
    ("muay-thai", "Muay Thai", "Squeeze Muay Thai", "A arte das oito armas no seu treino.", "Luvas na frente · seu nome e “muay thai” em tailandês no verso", "right"),
    ("skate", "Skate", "Squeeze Skate", "Sem medo de tentar.", "Shape com pantera na frente · seu nome em grafite no verso", "right"),
]

os.makedirs(f"{AQUI}/img", exist_ok=True)
for slug, *_ in ESP:
    for lado in ("frente", "verso"):
        im = Image.open(f"{SITE}/assets/squeezes/squeeze-{slug}-{lado}.webp").convert("RGBA")
        a = np.array(im)[:, :, 3]; ys, xs = np.where(a > 10)
        im.crop((xs.min(), ys.min(), xs.max() + 1, ys.max() + 1)).save(f"{AQUI}/img/{slug}-{lado}.png")
    Image.open(f"{SITE}/assets/squeezes/squeeze-{slug}-uso.webp").convert("RGB").resize((1080, 1080), Image.LANCZOS).save(f"{AQUI}/img/{slug}-uso.jpg", quality=92)

pan = ["var(--y)", "var(--l)", "var(--c)", "var(--y)", "var(--l)"]
ink = ["var(--p)", "var(--p)", "#fff", "var(--p)", "var(--p)"]
row = "".join(f'<figure><img src="img/{s}-{"verso" if k % 2 else "frente"}.png">{"<span class=nm>Seu nome aqui</span>" if k == 1 else ""}</figure>' for k, (s, *_) in enumerate(ESP))
sl = [f'''<section class="post" id="esp-01" style="background:var(--p);color:var(--y)">
 <span class="kicker">Lançamento · Squeezes</span>
 <h1>Seu esporte<br>tem squeeze.<br><span>Com o seu nome.</span></h1>
 <p class="sub">Beach tennis, academia, muay thai e skate.</p>
 <div class="row">{row}</div>
 <div class="foot" style="color:#fff"><span>@billiebillie.br</span><span class="arrow">Arrasta →</span></div>
</section>''']
for i, (slug, tit, tag, frase, apoio, lado) in enumerate(ESP):
    sl.append(f'''<section class="post" id="esp-{i+2:02d}" style="background:{pan[i]};color:{ink[i]}">
 <img class="ph" src="img/{slug}-uso.jpg">
 <span class="tag">{esc(tag)}</span>
 <div class="card {lado}"><img src="img/{slug}-verso.png"><span class="clabel">No verso</span></div>
 <div class="panel"><h2>{esc(tit)}</h2><p>“{esc(frase)}”</p><small>{esc(apoio)}</small></div>
 <div class="foot"><span>@billiebillie.br</span><span>{i+1} de 5 esportes</span></div>
</section>''')
sl.append(f'''<section class="post" id="esp-07" style="background:var(--y)">
 <span class="kicker" style="background:var(--p);color:var(--y)">Personalizado com o seu nome</span>
 <h1 style="font-size:92px">Escolha o esporte.<br>Coloque o nome.</h1>
 <div class="steps"><p><b>1</b>Escolha o seu squeeze no site</p><p><b>2</b>Escreva o nome que vai no verso</p><p><b>3</b>A gente produz e envia</p></div>
 <div class="shelf">{"".join(f'<img src="img/{s}-verso.png">' for s, *_ in ESP)}</div>
 <div class="price"><span>Alumínio 750 ml · estampa 360°</span><b>R$ 54,90 no Pix</b></div>
 <div class="foot"><span>Link na bio</span><span>billiebillie.com.br</span></div>
</section>''')
open(f"{AQUI}/fonte-esportes.html", "w").write(f'''<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><title>Carrossel Squeezes de esportes</title>
<link rel="stylesheet" href="../../site/fonts.css"><style>{CSS}</style></head><body>
{"".join(sl)}
</body></html>''')
print(len(sl), "fotos")
