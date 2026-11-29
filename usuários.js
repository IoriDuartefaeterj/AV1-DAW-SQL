const API_USUARIOS = 'usuários.php';

const formUsuario = document.getElementById('form-usuario');
const campoAcao = document.getElementById('acao');
const campoId = document.getElementById('id');
const campoNome = document.getElementById('nome');
const campoEmail = document.getElementById('email');
const btnSalvar = document.getElementById('btn-salvar');
const btnCancelar = document.getElementById('btn-cancelar');
const mensagemEl = document.getElementById('mensagem');
const tabelaBody = document.getElementById('tabela-usuarios');

function escaparHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function mostrarMensagem(texto, erro = false) {
    mensagemEl.innerHTML = texto
        ? `<strong style="color:${erro ? 'red' : 'green'}">${escaparHtml(texto)}</strong>`
        : '';
}

function resetarForm() {
    campoAcao.value = 'criar';
    campoId.value = '';
    campoNome.value = '';
    campoEmail.value = '';
    btnSalvar.textContent = 'Cadastrar';
    btnCancelar.style.display = 'none';
}

function renderizarUsuarios(usuarios) {
    tabelaBody.innerHTML = '';
    if (!usuarios.length) {
        tabelaBody.innerHTML = '<tr><td colspan="4">Nenhum usuário cadastrado.</td></tr>';
        return;
    }

    usuarios.forEach(u => {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>${u.id}</td>
            <td>${escaparHtml(u.nome)}</td>
            <td>${escaparHtml(u.email)}</td>
            <td>
                <button type="button" onclick="editarUsuario(${u.id})">Editar</button> |
                <button type="button" onclick="excluirUsuario(${u.id})">Excluir</button>
            </td>
        `;
        tabelaBody.appendChild(tr);
    });
}

async function carregarUsuarios() {
    const resp = await fetch(API_USUARIOS);
    const data = await resp.json();
    if (!resp.ok) {
        mostrarMensagem(data.erro || 'Erro ao carregar usuários.', true);
        return;
    }
    renderizarUsuarios(data.usuarios || []);
}

async function editarUsuario(id) {
    const resp = await fetch(`${API_USUARIOS}?id=${encodeURIComponent(id)}`);
    const data = await resp.json();
    if (!resp.ok) {
        mostrarMensagem(data.erro || 'Usuário não encontrado.', true);
        return;
    }

    const u = data.usuario;
    campoAcao.value = 'editar';
    campoId.value = u.id;
    campoNome.value = u.nome;
    campoEmail.value = u.email;
    btnSalvar.textContent = 'Atualizar';
    btnCancelar.style.display = 'inline';
}

async function excluirUsuario(id) {
    if (!confirm('Deseja excluir?')) return;

    const resp = await fetch(API_USUARIOS, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ acao: 'excluir', id })
    });
    const data = await resp.json();

    if (!resp.ok) {
        mostrarMensagem(data.erro || 'Erro ao excluir usuário.', true);
        return;
    }

    mostrarMensagem(data.mensagem || 'Usuário excluído!');
    renderizarUsuarios(data.usuarios || []);
}

formUsuario.addEventListener('submit', async (e) => {
    e.preventDefault();

    const payload = {
        acao: campoAcao.value,
        id: campoId.value ? Number(campoId.value) : null,
        nome: campoNome.value.trim(),
        email: campoEmail.value.trim()
    };

    const resp = await fetch(API_USUARIOS, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
    });
    const data = await resp.json();

    if (!resp.ok) {
        mostrarMensagem(data.erro || 'Erro ao salvar usuário.', true);
        return;
    }

    mostrarMensagem(data.mensagem || 'Salvo com sucesso!');
    renderizarUsuarios(data.usuarios || []);
    resetarForm();
});

btnCancelar.addEventListener('click', resetarForm);
carregarUsuarios();
