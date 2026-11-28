(() => {
  "use strict";

  const canvas = document.getElementById("grafico-meta-realizado");
  const fonte = document.getElementById("dados-grafico");
  const estado = document.getElementById("estado-grafico");
  const moldura = document.getElementById("grafico-container");

  if (!canvas || !fonte || !estado || !moldura) return;

  const formatarNumero = new Intl.NumberFormat("pt-BR", {
    maximumFractionDigits: 2,
  });

  function mostrarEstado(mensagem) {
    estado.textContent = mensagem;
    estado.hidden = false;
    canvas.hidden = true;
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
    mostrarEstado(
      "Não foi possível montar o gráfico. Consulte os valores na tabela abaixo.",
    );
    return;
  }

  if (dados.length === 0) {
    mostrarEstado(
      "Nenhum resultado para visualizar. Cadastre dados ou ajuste os filtros.",
    );
    return;
  }

  if (typeof window.Chart !== "function") {
    mostrarEstado(
      "O gráfico não pôde ser carregado. Consulte os valores na tabela abaixo.",
    );
    return;
  }

  // Mantém o gráfico conciso; a tabela continua exibindo todos os resultados.
  dados = dados.slice(0, 12);
  const labels = dados.map((item) => `${item.indicador} · ${item.mes}`);
  const corMeta =
    getComputedStyle(document.documentElement)
      .getPropertyValue("--meta")
      .trim() || "#5265bc";
  const corRealizado =
    getComputedStyle(document.documentElement)
      .getPropertyValue("--realizado")
      .trim() || "#108b7e";
  const prefereMovimentoReduzido = window.matchMedia(
    "(prefers-reduced-motion: reduce)",
  ).matches;

  moldura.style.setProperty(
    "--grafico-altura",
    `${Math.max(280, Math.min(520, dados.length * 36 + 76))}px`,
  );

  const rotulosDeValor = {
    id: "rotulosDeValor",
    afterDatasetsDraw(grafico) {
      const { ctx, chartArea, width } = grafico;
      ctx.save();
      ctx.font = '600 11px system-ui, -apple-system, "Segoe UI", sans-serif';
      ctx.textBaseline = "middle";

      grafico.data.datasets.forEach((conjunto, indice) => {
        if (!grafico.isDatasetVisible(indice)) return;

        const meta = grafico.getDatasetMeta(indice);
        meta.data.forEach((barra, ponto) => {
          const valor = conjunto.data[ponto];
          if (!Number.isFinite(valor) || barra.skip) return;

          const texto = formatarNumero.format(valor);
          const larguraTexto = ctx.measureText(texto).width;
          const { x, y, base } = barra.getProps(["x", "y", "base"], true);
          const larguraBarra = Math.abs(x - base);
          const cabeNaBarra = larguraBarra >= larguraTexto + 18;

          if (cabeNaBarra) {
            ctx.fillStyle = "#ffffff";
            ctx.textAlign = "right";
            ctx.fillText(texto, x - 8, y);
          } else {
            ctx.fillStyle = "#34495f";
            ctx.textAlign = "left";
            const posicao = Math.min(x + 8, width - larguraTexto - 8);
            if (posicao + larguraTexto <= chartArea.right + 48) {
              ctx.fillText(texto, posicao, y);
            }
          }
        });
      });

      ctx.restore();
    },
  };

  try {
    new window.Chart(canvas, {
      type: "bar",
      data: {
        labels,
        datasets: [
          {
            label: "Meta",
            data: dados.map((item) => item.meta),
            backgroundColor: corMeta,
            borderRadius: 6,
            borderSkipped: false,
            maxBarThickness: 17,
            categoryPercentage: 0.72,
            barPercentage: 0.82,
          },
          {
            label: "Realizado",
            data: dados.map((item) => item.realizado),
            backgroundColor: corRealizado,
            borderRadius: 6,
            borderSkipped: false,
            maxBarThickness: 17,
            categoryPercentage: 0.72,
            barPercentage: 0.82,
          },
        ],
      },
      plugins: [rotulosDeValor],
      options: {
        indexAxis: "y",
        responsive: true,
        maintainAspectRatio: false,
        font: {
          family: 'system-ui, -apple-system, "Segoe UI", sans-serif',
        },
        animation: {
          duration: prefereMovimentoReduzido ? 0 : 220,
          easing: "easeOutCubic",
        },
        interaction: {
          mode: "index",
          intersect: false,
        },
        layout: {
          padding: { top: 5, right: 52, bottom: 2, left: 0 },
        },
        plugins: {
          legend: { display: false },
          tooltip: {
            backgroundColor: "#102c40",
            titleFont: { size: 12, weight: "600" },
            bodyFont: { size: 12 },
            padding: 11,
            cornerRadius: 9,
            displayColors: true,
            boxPadding: 4,
            callbacks: {
              label(contexto) {
                return `${contexto.dataset.label}: ${formatarNumero.format(contexto.parsed.x)}`;
              },
            },
          },
        },
        scales: {
          x: {
            position: "top",
            beginAtZero: true,
            grace: "16%",
            border: { display: false },
            grid: { color: "rgba(91, 111, 132, 0.12)" },
            ticks: {
              maxTicksLimit: 5,
              color: "#708196",
              font: { size: 10 },
              callback(valor) {
                return formatarNumero.format(valor);
              },
            },
          },
          y: {
            border: { display: false },
            grid: { display: false },
            ticks: {
              autoSkip: false,
              color: "#354b61",
              padding: 8,
              font: { size: 11, weight: "500" },
              callback(_valor, indice) {
                const rotulo = labels[indice] || "";
                return rotulo.length > 34
                  ? `${rotulo.slice(0, 31)}…`
                  : rotulo;
              },
            },
          },
        },
      },
    });

    estado.hidden = true;
    canvas.hidden = false;
  } catch (_erro) {
    mostrarEstado(
      "O gráfico não pôde ser exibido. Consulte os valores na tabela abaixo.",
    );
  }
})();
