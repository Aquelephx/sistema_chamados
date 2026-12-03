/**
 * Fotos do chamado (câmera + galeria).
 *
 * Como funciona:
 *  - Os <input> de câmera/galeria NÃO são enviados ao servidor (não têm "name").
 *  - Cada foto escolhida é redimensionada/comprimida no navegador (JPEG, lado máx. 1600px),
 *    já respeitando a orientação EXIF (foto tirada em pé não sai deitada),
 *    e guardada numa lista. Fotos de câmera de celular (5–12 MB) deixam de estourar o
 *    limite do servidor.
 *  - A lista inteira é copiada para um <input type="file" name="fotos[]"> de saída (saidaId),
 *    que é o único que vai no POST. Assim dá para tirar várias fotos seguidas
 *    (antes cada nova foto da câmera substituía a anterior).
 *
 * config: { inputSelector, saidaId, containerId, contadorId, maxFotos }
 */
function initFotoPreviews(config) {
    var maxFotos = config.maxFotos || 5;
    var LADO_MAX = 1600;
    var QUALIDADE = 0.82;
    var LIMITE_SERVIDOR = 5 * 1024 * 1024;

    var inputs = Array.prototype.slice.call(document.querySelectorAll(config.inputSelector));
    var container = document.getElementById(config.containerId);
    var contador = document.getElementById(config.contadorId);
    var saida = document.getElementById(config.saidaId);

    if (!container || !saida || inputs.length === 0) return;

    var fotos = [];      // { file, url }
    var pendentes = 0;   // fotos ainda sendo processadas
    var enviarAoTerminar = false;

    function carregarImagem(file) {
        return new Promise(function (resolve, reject) {
            var url = URL.createObjectURL(file);
            var img = new Image();
            img.onload = function () { URL.revokeObjectURL(url); resolve(img); };
            img.onerror = function () { URL.revokeObjectURL(url); reject(new Error('imagem ilegível')); };
            img.src = url;
        });
    }

    function nomeJpg(file) {
        var base = (file.name || 'foto').replace(/\.[^.]*$/, '') || 'foto';
        return base + '-' + Date.now() + Math.floor(Math.random() * 1000) + '.jpg';
    }

    // Reduz e converte para JPEG. Se o navegador não conseguir decodificar, devolve o original
    // (o servidor valida de qualquer jeito).
    async function comprimir(file) {
        try {
            var origem;
            if (window.createImageBitmap) {
                try { origem = await createImageBitmap(file, { imageOrientation: 'from-image' }); }
                catch (e) { origem = await carregarImagem(file); }
            } else {
                origem = await carregarImagem(file);
            }
            var w = origem.width, h = origem.height;
            var esc = Math.min(1, LADO_MAX / Math.max(w, h));
            var canvas = document.createElement('canvas');
            canvas.width = Math.max(1, Math.round(w * esc));
            canvas.height = Math.max(1, Math.round(h * esc));
            var ctx = canvas.getContext('2d');
            ctx.fillStyle = '#fff'; // PNG transparente não vira preto no JPEG
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(origem, 0, 0, canvas.width, canvas.height);
            if (origem.close) origem.close();

            var blob = await new Promise(function (res) { canvas.toBlob(res, 'image/jpeg', QUALIDADE); });
            if (!blob) return file;
            return new File([blob], nomeJpg(file), { type: 'image/jpeg', lastModified: Date.now() });
        } catch (e) {
            return file;
        }
    }

    function sincronizarSaida() {
        var dt = new DataTransfer();
        fotos.forEach(function (f) { dt.items.add(f.file); });
        saida.files = dt.files;
    }

    function render() {
        container.innerHTML = '';
        fotos.forEach(function (foto, i) {
            var div = document.createElement('div');
            div.className = 'foto-preview-item';

            var img = document.createElement('img');
            img.src = foto.url;
            img.alt = 'Foto ' + (i + 1);

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'foto-remove';
            btn.innerHTML = '&times;';
            btn.title = 'Remover foto';
            btn.setAttribute('aria-label', 'Remover foto ' + (i + 1));
            btn.addEventListener('click', function (e) {
                e.preventDefault();
                e.stopPropagation();
                URL.revokeObjectURL(foto.url);
                fotos.splice(fotos.indexOf(foto), 1);
                sincronizarSaida();
                render();
            });

            div.appendChild(img);
            div.appendChild(btn);
            container.appendChild(div);
        });

        if (contador) {
            var texto = fotos.length > 0 ? fotos.length + ' foto(s) selecionada(s)' : '';
            if (pendentes > 0) texto += (texto ? ' · ' : '') + 'processando ' + pendentes + '…';
            contador.classList.toggle('ativo', texto !== '');
            contador.textContent = texto;
        }
    }

    async function adicionar(arquivos) {
        var lista = Array.prototype.slice.call(arquivos);
        var vagas = maxFotos - fotos.length - pendentes;
        if (lista.length > vagas) {
            alert('Máximo de ' + maxFotos + ' fotos. As excedentes foram ignoradas.');
            lista = lista.slice(0, Math.max(0, vagas));
        }
        if (lista.length === 0) return;

        pendentes += lista.length;
        render();

        for (var i = 0; i < lista.length; i++) {
            var pronto = await comprimir(lista[i]);
            pendentes--;
            if (pronto.size > LIMITE_SERVIDOR) {
                alert('A foto "' + (lista[i].name || 'foto') + '" é maior que 5 MB e não pôde ser reduzida. Escolha outra.');
            } else {
                fotos.push({ file: pronto, url: URL.createObjectURL(pronto) });
            }
        }

        sincronizarSaida();
        render();

        if (pendentes === 0 && enviarAoTerminar) {
            enviarAoTerminar = false;
            if (saida.form) saida.form.requestSubmit();
        }
    }

    inputs.forEach(function (inp) {
        inp.addEventListener('change', function () {
            var escolhidos = Array.prototype.slice.call(inp.files || []);
            // Zera o input: permite tirar/escolher a MESMA foto de novo e a próxima da câmera.
            inp.value = '';
            adicionar(escolhidos);
        });
    });

    // Não deixa o formulário seguir com foto ainda sendo processada (iria sem ela).
    if (saida.form) {
        saida.form.addEventListener('submit', function (e) {
            if (pendentes > 0) {
                e.preventDefault();
                enviarAoTerminar = true;
            }
        });
    }
}
