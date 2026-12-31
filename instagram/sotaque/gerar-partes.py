# Gera fonte-sotaque-p2/p3/p4.html (carrosséis 1080x1350 das partes 2, 3 e 4)
import json, re, html
J="/tmp/claude-0/s/352354989417/scratchpad/sot2/json/s%02d.json"
def novo(i):
    d=json.load(open(J%i)); return (d["nome"],d["regiao"],d["verso"],f"fotos2/f{i:02d}.jpg",f"fotos2/t{i:02d}.jpg",d["id"])
VEI=("Véi!","Brasília","Véi: em Brasília todo mundo é véi, até quem é novo!","fotos/f09.jpg","fotos/t09.jpg","caneca-vei")
UAI=("Uai, Sô!","Minas Gerais","Uai: pergunta, resposta e ponto final. Tudo numa palavra só!","fotos/f10.jpg","fotos/t10.jpg","caneca-uai-so")
PARTES={
 2:("Parte 2 · Norte","Lá no Norte<br>é assim, <span>mano!</span>",[novo(i) for i in (11,17,13,21,24,23)]),
 3:("Parte 3 · Nordeste","O Nordeste<br>fala com <span>gosto!</span>",[novo(i) for i in (12,27,28,18,22,25,19)]),
 4:("Parte 4 · Centro-Oeste, Sudeste e Sul","Do cerrado ao litoral,<br><span>cada um no seu sotaque.</span>",[VEI,novo(16),novo(26),novo(15),UAI,novo(20),novo(14)]),
}
CSS=open("fonte-sotaque.html").read().split("<style>")[1].split("</style>")[0]
CSS+='''
.mosaic.n6{grid-template-columns:repeat(3,1fr);gap:20px}
.mosaic.n7{display:flex;flex-wrap:wrap;justify-content:center;gap:18px}
.mosaic.n7 figure{width:calc((100% - 3*18px)/4);aspect-ratio:3/4.3}
.mosaic.n6 figcaption{font-size:28px}
.mosaic.n7 figcaption{font-size:24px}
h1 span{color:#fff}
.shelf.s6 img,.shelf.s7 img{width:270px}
'''
esc=lambda s: html.escape(s, quote=False)
def verso_html(v):
    if ":" in v:
        w,r=v.split(":",1); return f"<b>{esc(w)}:</b>{esc(r)}"
    return esc(v)
for n,(kick,head,P) in PARTES.items():
    tiles="".join(f'<figure><img src="{p[4]}"><figcaption>{esc(p[0])}</figcaption></figure>' for p in P)
    sl=[f'''<section class="post" id="p{n}-01" style="background:var(--p);color:var(--y)">
 <span class="kicker">Sotaque Brasileiro · {esc(kick.split(" · ",1)[1])}</span>
 <h1 style="font-size:{ {2:104,3:112,4:84}[n] }px">{head}</h1>
 <div class="mosaic n{len(P)}">{tiles}</div>
 <div class="foot" style="color:#fff"><span>Parte {n} · agora com todos os estados</span><span class="arrow">Arrasta →</span></div>
</section>''']
    pan=["var(--y)","var(--c)","var(--l)"]; ink=["var(--p)","#fff","var(--p)"]
    for k,p in enumerate(P):
        sl.append(f'''<section class="post" id="p{n}-{k+2:02d}" style="background:{pan[k%3]};color:{ink[k%3]}">
 <img class="ph" src="{p[3]}">
 <span class="tag">{esc(p[1])}</span>
 <div class="panel"><h2 style="font-size:{132 if len(p[0])<12 else 108 if len(p[0])<17 else 88}px">{esc(p[0])}</h2><p>{verso_html(p[2])}</p></div>
 <div class="foot"><span>@billiebillie.br</span><span>Sotaque Brasileiro</span></div>
</section>''')
    mugs="".join(f'<img src="../../site/assets/canecas/{p[5]}-frente.webp" style="--r:{(k%4-1.5)*4}deg">' for k,p in enumerate(P))
    sl.append(f'''<section class="post" id="p{n}-{len(P)+2:02d}" style="background:var(--y)">
 <span class="kicker">Todos os estados</span>
 <h1 style="font-size:104px">Achou o<br>seu sotaque?</h1>
 <p style="margin-top:30px">Agora são 28 canecas, uma para cada estado do Brasil e o DF. Marca aqui quem fala exatamente assim!</p>
 <div class="shelf s{len(P)}">{mugs}</div>
 <div class="price"><span>Frente e verso · 325 ml</span><b>R$ 29,90 no Pix</b></div>
 <div class="foot"><span>Link na bio</span><span>billiebillie.com.br</span></div>
</section>''')
    open(f"fonte-sotaque-p{n}.html","w").write(f'''<!DOCTYPE html><html lang="pt-BR"><head><meta charset="utf-8"><title>Carrossel Sotaque Brasileiro · Parte {n}</title>
<link rel="stylesheet" href="../../site/fonts.css"><style>{CSS}</style></head><body>
{"".join(sl)}
</body></html>''')
    print(n,len(sl))
