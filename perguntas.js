const API_URL = 'perguntas.php';

const form = document.getElementById('form-pergunta');
const campoAcao = document.getElementById('acao');
const campoId = document.getElementById('id');
const selectTipo = document.getElementById('tipo');
const campoEnunciado = document.getElementById('enunciado');
const camposMultipla = document.getElementById('campos-multipla');
const listaOpcoes = document.getElementById('lista-opcoes');
const camposTexto = document.getElementById('campos-texto');
const campoRespostaTexto = document.getElementById('resposta_texto');
const tituloForm = document.getElementById('titulo-form');
const btnSalvar = document.getElementById('btn-salvar');
const btnCancelar = document.getElementById('btn-cancelar');
const mensagemEl = document.getElementById('mensagem');
const tabelaBody = document.getElementById('tabela-perguntas');
const buscaIdInput = document.getElementById('busca-id');
const btnBuscarId = document.getElementById('btn-buscar-id');
const detalhesEl = document.getElementById('detalhes-pergunta');

function renderizarCamposOpcoes(opcoes = ['', '', '', ''], correta = 0) {
    listaOpcoes.innerHTML = '';
    for (let i = 0; i < 4; i++) {
        const checked = Number(correta) === i ? 'checked' : '';
        const valor = opcoes[i] ?? '';
        listaOpcoes.innerHTML += `
            <div>
                <input type="radio" name="correta" value="${i}" ${checked}>
                Opção ${i + 1}:
                <input type="text" class="opcao-input" value="${escaparHtml(valor)}">
            </div>
        `;
    }
    alternarTipoCampos();
}

function alternarTipoCampos() {
    const isMultipla = selectTipo.value === 'multipla_escolha';
    camposMultipla.style.display = isMultipla ? 'block' : 'none';
    camposTexto.style.display = isMultipla ? 'none' : 'block';

    document.querySelectorAll('.opcao-input').forEach(input => {
        input.required = isMultipla;
    });
    campoRespostaTexto.required = !isMultipla;
}

function mostrarMensagem(texto, erro = false) {
    mensagemEl.innerHTML = texto ? `<strong style="color:${erro ? 'red' : 'green'}">${escaparHtml(texto)}</strong>` : '';
}

function escaparHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function resetarFormulario() {
    campoAcao.value = 'criar';
    campoId.value = '';
    campoEnunciado.value = '';
    campoRespostaTexto.value = '';
    tituloForm.textContent = 'Criar Nova Pergunta';
    btnSalvar.textContent = 'Salvar Pergunta';
    btnCancelar.style.display = 'none';
    renderizarCamposOpcoes(['', '', '', ''], 0);
}

function renderizarTabela(perguntas) {
    tabelaBody.innerHTML = '';
    if (!perguntas.length) {
        tabelaBody.innerHTML = '<tr><td colspan="4">Nenhuma pergunta cadastrada.</td></tr>';
        return;
    }

    perguntas.forEach(p => {
        const resumo = escaparHtml(String(p.enunciado).slice(0, 50));
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${p.id}</td>
            <td>${escaparHtml(p.tipo)}</td>
            <td>${resumo}${p.enunciado.length > 50 ? '...' : ''}</td>
            <td>
                <button type="button" onclick="verPergunta(${p.id})">Ver</button> |
                <button type="button" onclick="prepararEdicao(${p.id})">Editar</button> |
                <button type="button" onclick="excluirPergunta(${p.id})">Excluir</button>
            </td>
        `;
        tabelaBody.appendChild(tr);
    });
}

async function carregarPerguntas() {
    const resp = await fetch(API_URL);
    const data = await resp.json();
    if (!resp.ok) {
        mostrarMensagem(data.erro || 'Erro ao carregar perguntas.', true);
        return;
    }
    renderizarTabela(data.perguntas || []);
}

async function verPergunta(id) {
    const resp = await fetch(`${API_URL}?id=${encodeURIComponent(id)}`);
    const data = await resp.json();

    if (!resp.ok) {
        detalhesEl.innerHTML = `<p style="color:red">${escaparHtml(data.erro || 'Não encontrada')}</p>`;
        return;
    }

    const p = data.pergunta;
    let extraHtml = '';
    if (p.tipo === 'multipla_escolha') {
        const itens = (p.opcoes || []).map((op, idx) =>
            `<li>${escaparHtml(op)} ${Number(p.correta) === idx ? '<strong>(Correta)</strong>' : ''}</li>`
        ).join('');
        extraHtml = `<ul>${itens}</ul>`;
    } else {
        extraHtml = `<p><strong>Resposta Esperada:</strong> ${escaparHtml(p.resposta_texto || '')}</p>`;
    }

    detalhesEl.innerHTML = `
        <h4>Detalhes da Pergunta #${p.id}</h4>
        <p><strong>Tipo:</strong> ${escaparHtml(p.tipo)}</p>
        <p><strong>Enunciado:</strong> ${escaparHtml(p.enunciado)}</p>
        ${extraHtml}
        <button type="button" onclick="document.getElementById('detalhes-pergunta').innerHTML = ''">Fechar Detalhes</button>
    `;
}

async function prepararEdicao(id) {
    const resp = await fetch(`${API_URL}?id=${encodeURIComponent(id)}`);
    const data = await resp.json();
    if (!resp.ok) {
        mostrarMensagem(data.erro || 'Erro ao buscar pergunta para edição.', true);
        return;
    }

    const p = data.pergunta;
    campoAcao.value = 'editar';
    campoId.value = p.id;
    selectTipo.value = p.tipo;
    campoEnunciado.value = p.enunciado;
    tituloForm.textContent = `Alterar Pergunta #${p.id}`;
    btnSalvar.textContent = 'Salvar Alterações';
    btnCancelar.style.display = 'inline';

    if (p.tipo === 'multipla_escolha') {
        campoRespostaTexto.value = '';
        renderizarCamposOpcoes(p.opcoes || ['', '', '', ''], p.correta ?? 0);
    } else {
        renderizarCamposOpcoes(['', '', '', ''], 0);
        campoRespostaTexto.value = p.resposta_texto || '';
        alternarTipoCampos();
    }

    window.scrollTo({ top: 0, behavior: 'smooth' });
}

async function excluirPergunta(id) {
    if (!confirm('Excluir pergunta?')) return;

    const resp = await fetch(API_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ acao: 'excluir', id })
    });
    const data = await resp.json();

    if (!resp.ok) {
        mostrarMensagem(data.erro || 'Erro ao excluir pergunta.', true);
        return;
    }

    mostrarMensagem(data.mensagem || 'Pergunta excluída!');
    renderizarTabela(data.perguntas || []);
}

form.addEventListener('submit', async (e) => {
    e.preventDefault();

    const tipo = selectTipo.value;
    const payload = {
        acao: campoAcao.value,
        id: campoId.value ? Number(campoId.value) : null,
        tipo,
        enunciado: campoEnunciado.value.trim()
    };

    if (tipo === 'multipla_escolha') {
        payload.opcoes = Array.from(document.querySelectorAll('.opcao-input')).map(el => el.value.trim());
        const marcada = document.querySelector('input[name="correta"]:checked');
        payload.correta = marcada ? Number(marcada.value) : 0;
    } else {
        payload.resposta_texto = campoRespostaTexto.value.trim();
    }

    const resp = await fetch(API_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });
    const data = await resp.json();

    if (!resp.ok) {
        mostrarMensagem(data.erro || 'Erro ao salvar pergunta.', true);
        return;
    }

    mostrarMensagem(data.mensagem || 'Salvo com sucesso!');
    renderizarTabela(data.perguntas || []);
    resetarFormulario();
});

btnBuscarId.addEventListener('click', () => {
    const id = Number(buscaIdInput.value);
    if (!id) {
        detalhesEl.innerHTML = '<p style="color:red">Informe um ID válido.</p>';
        return;
    }
    verPergunta(id);
});

selectTipo.addEventListener('change', alternarTipoCampos);
btnCancelar.addEventListener('click', resetarFormulario);

// Inicialização a partir de query params do index.html
const params = new URLSearchParams(window.location.search);
renderizarCamposOpcoes();
if (params.get('tipo') === 'texto' || params.get('tipo') === 'multipla_escolha') {
    selectTipo.value = params.get('tipo');
    alternarTipoCampos();
}
if (params.get('modo') === 'editar') {
    mostrarMensagem('Clique em "Editar" na pergunta desejada na lista abaixo.');
}
carregarPerguntas();
