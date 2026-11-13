(() => {
  "use strict";

  const alvo = document.getElementById("grafico-meta-realizado");
  const fonte = document.getElementById("dados-grafico");
  if (!alvo || !fonte) return;

  const NS = "http://www.w3.org/2000/svg";
  const formatar = new Intl.NumberFormat("pt-BR", {
    maximumFractionDigits: 2,
  });

  function elemento(nome, atributos = {}, texto = null) {
    const no = document.createElementNS(NS, nome);
    for (const [chave, valor] of Object.entries(atributos)) {
      no.setAttribute(chave, String(valor));
    }
    if (texto !== null) no.textContent = String(texto);
    return no;
  }

  function mensagem(texto) {
    const p = document.createElement("p");
    p.className = "muted";
    p.textContent = texto;
    alvo.replaceChildren(p);
  }

  let dados;
  try {
    dados = JSON.parse(fonte.textContent || "[]");
    if (!Array.isArray(dados)) throw new Error("Formato inválido");

    dados = dados.filter(
      (item) =>
        item !== null &&
        typeof item.indicador === "string" &&
        typeof item.mes === "string" &&
        typeof item.meta === "number" &&
        typeof item.realizado === "number" &&
        Number.isFinite(item.meta) &&
        Number.isFinite(item.realizado) &&
        item.meta >= 0 &&
        item.realizado >= 0,
    );
  } catch (_erro) {
    mensagem(
      "Não foi possível exibir o gráfico. Consulte a tabela de resultados abaixo.",
    );
    return;
  }

  if (dados.length === 0) {
    mensagem(
      "Nenhum resultado para visualizar. Cadastre dados ou altere os filtros.",
    );
    return;
  }

  // O servidor envia no máximo 12 linhas, mas impomos o limite também aqui.
  dados = dados.slice(0, 12);

  const largura = 1030;
  const inicioBarras = 262;
  const larguraBarras = 635;
  const topo = 44;
  const alturaLinha = 49;
  const altura = topo + dados.length * alturaLinha + 28;
  const maiorValor = Math.max(
    1,
    ...dados.flatMap((d) => [d.meta, d.realizado]),
  );
  // 14% de folga para exibir os números fora das barras sem cortes.
  const maximo = maiorValor * 1.14;

  const svg = elemento("svg", {
    viewBox: `0 0 ${largura} ${altura}`,
    width: "100%",
    height: altura,
    role: "img",
    "aria-labelledby": "titulo-svg descricao-svg",
    class: "grafico-svg",
  });
  svg.appendChild(
    elemento("title", { id: "titulo-svg" }, "Gráfico Meta versus Realizado"),
  );
  svg.appendChild(
    elemento(
      "desc",
      { id: "descricao-svg" },
      `Comparação entre metas e resultados de ${dados.length} registro(s). ` +
        "Os valores exatos estão na tabela HTML logo abaixo.",
    ),
  );

  for (let passo = 0; passo <= 4; passo += 1) {
    const x = inicioBarras + (larguraBarras * passo) / 4;
    svg.appendChild(
      elemento("line", {
        x1: x,
        y1: topo - 8,
        x2: x,
        y2: altura - 27,
        class: "grafico-grade",
      }),
    );
    svg.appendChild(
      elemento(
        "text",
        {
          x,
          y: topo - 18,
          "text-anchor": "middle",
          class: "grafico-marcacao",
        },
        formatar.format((maximo * passo) / 4),
      ),
    );
  }

  dados.forEach((dado, indice) => {
    const y = topo + indice * alturaLinha;
    const rotulo = `${dado.indicador} · ${dado.mes}`;
    const curto = rotulo.length > 35 ? rotulo.slice(0, 32) + "…" : rotulo;

    const texto = elemento(
      "text",
      {
        x: 8,
        y: y + 25,
        class: "grafico-rotulo",
      },
      curto,
    );
    texto.appendChild(elemento("title", {}, rotulo));
    svg.appendChild(texto);

    const pares = [
      { valor: dado.meta, tipo: "Meta", classe: "barra-meta", posicao: y + 9 },
      {
        valor: dado.realizado,
        tipo: "Realizado",
        classe: "barra-realizado",
        posicao: y + 27,
      },
    ];

    for (const par of pares) {
      const comprimento = (par.valor / maximo) * larguraBarras;
      const barra = elemento("rect", {
        x: inicioBarras,
        y: par.posicao,
        width: Math.max(comprimento, 0),
        height: 12,
        rx: 3,
        class: par.classe,
      });
      barra.appendChild(
        elemento(
          "title",
          {},
          `${rotulo} — ${par.tipo}: ${formatar.format(par.valor)}`,
        ),
      );
      svg.appendChild(barra);

      const posicaoValor = Math.min(
        inicioBarras + comprimento + 8,
        largura - 10,
      );
      svg.appendChild(
        elemento(
          "text",
          {
            x: posicaoValor,
            y: par.posicao + 10,
            class: "grafico-valor",
          },
          formatar.format(par.valor),
        ),
      );
    }

    svg.appendChild(
      elemento("line", {
        x1: 8,
        y1: y + alturaLinha - 2,
        x2: largura - 8,
        y2: y + alturaLinha - 2,
        class: "grafico-separador",
      }),
    );
  });

  alvo.replaceChildren(svg);
})();
