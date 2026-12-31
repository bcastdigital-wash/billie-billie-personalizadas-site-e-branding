# Reels "Da ideia à caneca": kit de produção

Formato: vertical 9:16 (1080 × 1920), cerca de 30 s. Tudo em MP4, PNG ou JPG.

**A história:** um pedido de exemplo, do começo ao fim. Uma pessoa manda a foto do cachorro e uma frase. Isso vira arte exclusiva, que vira a caneca e chega embalada para presente.

O pedido é um **exemplo** de como funciona. A narração diz "imagina…" e não apresenta o pedido como de um cliente real.

**Ferramentas:**
- Nano Banana ou ChatGPT para as imagens.
- Veo para o avatar falando.
- MiniMax/Hailuo para animar as imagens.
- ElevenLabs para a narração.

Os prompts estão em inglês, porque esses modelos costumam obedecer melhor assim. As falas ficam em português.

---

## Etapa 1: imagens (Nano Banana ou ChatGPT)

Gere na ordem. Cada imagem usa a anterior como referência, para manter tudo igual.

**IMG1: a apresentadora (base de todas as cenas)**

✅ Aprovada: avental vinho, camiseta creme, coque, estúdio amarelo. Use essa imagem como referência em tudo.
```
Photorealistic portrait of a friendly Brazilian woman, about 27, curly dark hair in a loose bun, plain mustard-yellow t-shirt, warm genuine smile, standing in a bright minimal studio: soft pastel-yellow wall, a plum-colored shelf with white ceramic mugs behind her, soft daylight. Chest-up framing, centered, looking at the camera, empty space above her head. Vertical 9:16, natural skin texture, no text, no logos.
```

**IMG2: a "foto do cliente" (o pet)**

✅ Aprovada: Shih Tzu com lacinho amarelo no sofá cinza.
```
Casual smartphone photo of a fluffy caramel-and-white mixed-breed dog lying on a gray sofa, head tilted, looking at the camera, warm home light, slightly imperfect amateur framing. Vertical 9:16, no text.
```

**IMG3: a arte da caneca** (anexe a IMG2)
```
Turn the Shih Tzu from the attached photo into a cute flat vector cartoon illustration for a mug print: keep her long caramel-and-white fur, big dark eyes and the yellow bow on her head, add a tiny golden crown next to the bow, lying in the same pose. Thick plum (#3F0941) outlines, flat colors (caramel, cream white, coral #FC4436, sunny yellow #FEE33F), centered on a pure white background. Hand-lettered Portuguese phrase above her, spelled exactly: "A verdadeira dona da casa". Clean, print-ready artwork, no mug, no mockup.
```
Confira se a frase saiu escrita certinha. A IA às vezes erra letras.

**IMG4: o mockup** (anexe a IMG3 e, se quiser, a foto de uma caneca da loja)
```
Product photo of a glossy white ceramic 325 ml mug with the attached illustration printed on the front, sitting on a light wooden table, pastel-yellow background, soft daylight, gentle shadow, shallow depth of field. Vertical 9:16, no extra text.
```

**IMG5: a apresentadora com a caneca pronta** (anexe a IMG1 e a IMG4)
```
The same woman from the first image, same messy bun, cream knit t-shirt, wine-colored apron with leather straps, same yellow studio with the plum shelf, holding the mug from the second image with both hands near her chest so the printed dog is clearly visible, smiling, next to an open kraft gift box with yellow tissue paper. Chest-up, vertical 9:16, no text.
```

---

## Etapa 2: vídeos

> Versão final: os 6 clipes no Veo, 8 s cada, primeiro quadro = a imagem indicada. Na fala do V5 o "325 ml" saiu da fala (a IA costuma ler número errado) e entra como texto na tela.

Em todos os vídeos:
- Escreva "no music, no subtitles, no on-screen text", porque a música e as legendas eu coloco depois.
- Deixe meio segundo parado no começo e no fim.

| Clipe | Ferramenta | Imagem de partida | Duração |
|---|---|---|---|
| V1 | Veo | IMG1 | 6–8 s |
| V2 | Hailuo | IMG2 | 5 s |
| V3 | Hailuo (primeiro e último quadro) | IMG2 → IMG3 | 6 s |
| V4 | Hailuo | IMG4 (aprovada) | 6 s |
| V5 | Veo | IMG5 | 8 s |
| V6 | Veo | IMG5 (ou IMG1) | 6 s |

**V1: abertura (Veo, com fala)**
```
The woman lifts her chin from her hand, looks into the camera, excited, and says in Brazilian Portuguese: "Quer ver como uma ideia vira caneca aqui na Billie Billie? Vem comigo!" Then she makes a playful "come with me" gesture. Static medium shot, soft natural light. No music, no subtitles, no on-screen text.
```

**V2: a foto do pet chegando (Hailuo)**
```
The Shih Tzu blinks, tilts her head curiously, her long ears and fur sway softly, a little nose twitch. Subtle handheld smartphone camera movement, cozy home light.
```

**V3: a foto vira arte (Hailuo, primeiro quadro IMG2, último quadro IMG3)**
```
Smooth magical transformation: the real dog photo morphs into the flat cartoon illustration, with small sparkles and paint strokes sweeping across the frame. Camera static.
```

**V4: o mockup girando (Hailuo)**
```
Slow cinematic push-in toward the mug with a gentle 20-degree arc to the right, soft light glints moving across the glossy ceramic, leaves in the background sway slightly. The printed design and lettering stay sharp and unchanged. Product commercial style.
```

**V5: qualidade e entrega (Veo, com fala)**
```
The woman holds the mug toward the camera and says warmly in Brazilian Portuguese: "Cerâmica de qualidade, estampa na frente e no verso, embalada pra presentear e enviada pra todo o Brasil." She turns the mug slightly to show it; the printed design on the mug stays sharp and unchanged. Static medium shot. No music, no subtitles, no on-screen text.
```

**V6: chamada final (Veo, com fala)**
```
The woman smiles at the camera and says warmly in Brazilian Portuguese: "Manda a sua ideia pelo WhatsApp!" Then she points down with her index finger toward the bottom of the frame and says with enthusiasm: "Acesse o nosso site!" She keeps pointing down for a moment, then looks back at the camera and finishes with a wink. If the mug is visible, its printed design stays sharp and unchanged. Static medium shot. No music, no subtitles, no on-screen text.
```

---

## Etapa 3: narração (ElevenLabs)

Estas falas cobrem os clipes V2, V3 e V4, em que a apresentadora não aparece. Use uma voz feminina brasileira, animada e jovem, parecida com a voz que o Veo gerou. Gere cada fala em um arquivo MP3 separado.

1. (sobre V2) "Imagina: você manda a foto do seu pet e uma frase…"
2. (sobre V3) "…a gente transforma em uma arte exclusiva…"
3. (sobre V4) "…e te mostra a caneca pronta antes de produzir. Você só aprova!"

**Para a voz ficar igual em tudo (opcional):** o Veo cria a própria voz. Para a apresentadora ter exatamente a mesma voz da narração:
1. Você me manda os clipes do Veo.
2. Eu separo o áudio de cada um.
3. Você passa esses áudios no **Voice Changer** da ElevenLabs, com a mesma voz da narração.
4. Eu coloco o áudio novo de volta no vídeo. A boca continua sincronizada, porque o tempo da fala não muda.

---

## Etapa 4: o que eu faço na edição

- **Montagem:** V1 → V2 → V3 → V4 → V5 → V6, cerca de 30 s.
- **Por cima de V2:** uma moldura de conversa no WhatsApp com a foto chegando, mais o balão "A verdadeira dona da casa 👑".
- **Por cima de V4:** um selo "APROVADO ✓" com "ding".
- **Legendas animadas:** palavras-chave em amarelo e coral.
- **Títulos:** "DA IDEIA À CANECA", "325 ml", "frente e verso", "envio para todo o Brasil".
- **Efeitos sonoros:** pop, whoosh, brilho na transformação e "ding" no aprovado.
- **Música de fundo:** baixinha e livre de direitos. Outra opção é escolher uma música em alta no próprio Instagram na hora de postar.
- **Tela final:** logo, "Peça seu orçamento", o WhatsApp e @billiebillie.br.

## O que me mandar

- Os 6 clipes (V1 a V6).
- As 3 narrações em MP3.
- As imagens IMG3 (a arte) e IMG4 (o mockup), em boa resolução, para usar em telas paradas.

## Na hora de postar

- Ative o "Rótulo de IA" no Instagram, porque o vídeo usa imagens e vídeos gerados por IA.
- Legenda sugerida:

> Da ideia à caneca! 🐶☕ Você manda a foto, a frase ou aquela piada interna, a gente cria a arte exclusiva e te mostra antes de produzir. Cerâmica 325 ml, estampa frente e verso, envio para todo o Brasil. Peça seu orçamento pelo WhatsApp (link na bio). #canecapersonalizada #presentepersonalizado #canecadepet #billiebillie
