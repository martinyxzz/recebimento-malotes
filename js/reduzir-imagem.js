async function reduzirImagem(arquivo, maxLado = 1600, qualidade = 0.75) {
  if (!arquivo || !arquivo.type.startsWith("image/")) return arquivo;

  let origem;
  if (window.createImageBitmap) {
    try {
      origem = await createImageBitmap(arquivo, { imageOrientation: "from-image" });
    } catch (_) {
      origem = null;
    }
  }
  if (!origem) {
    origem = await new Promise((resolve, reject) => {
      const imagem = new Image();
      imagem.onload = () => resolve(imagem);
      imagem.onerror = reject;
      imagem.src = URL.createObjectURL(arquivo);
    });
  }

  const escala = Math.min(1, maxLado / Math.max(origem.width, origem.height));
  const largura = Math.round(origem.width * escala);
  const altura = Math.round(origem.height * escala);
  const canvas = document.createElement("canvas");
  canvas.width = largura;
  canvas.height = altura;
  const contexto = canvas.getContext("2d");
  contexto.fillStyle = "#ffffff";
  contexto.fillRect(0, 0, largura, altura);
  contexto.drawImage(origem, 0, 0, largura, altura);
  if (origem.close) origem.close();

  const blob = await new Promise(resolve => canvas.toBlob(resolve, "image/jpeg", qualidade));
  if (!blob || blob.size >= arquivo.size) return arquivo;
  const nome = arquivo.name.replace(/\.[^.]+$/, "");
  return new File([blob], nome + ".jpg", { type: "image/jpeg", lastModified: Date.now() });
}
