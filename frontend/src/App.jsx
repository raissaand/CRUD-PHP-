import { useEffect, useMemo, useState } from 'react'
import './index.css'

const API_BASE = import.meta.env.VITE_API_BASE ?? 'http://localhost/modelo/index.php'

async function api(path, options) {
  const url = `${API_BASE}${path}`
  const res = await fetch(url, {
    headers: { 'Content-Type': 'application/json', ...(options?.headers ?? {}) },
    ...options,
  })

  const contentType = res.headers.get('content-type') ?? ''
  const text = await res.text()

  let json = null
  if (text && contentType.includes('application/json')) {
    json = JSON.parse(text)
  } else if (text) {
    // Se vier HTML (erro 404/500 do backend), dá uma mensagem clara
    const prefix = text.slice(0, 120).replace(/\s+/g, ' ')
    throw new Error(
      `Resposta não-JSON da API (${res.status}). Verifique API_BASE/rotas. URL: ${url}. Início: ${prefix}`,
    )
  }

  if (!res.ok) {
    const msg = json?.mensagem ?? `Erro HTTP ${res.status}`
    throw new Error(msg)
  }

  if (json && json.sucesso === false) {
    throw new Error(json.mensagem ?? 'Falha na requisição')
  }

  return json
}

export default function App() {
  const [atividades, setAtividades] = useState([])
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState(null)

  const [buscaId, setBuscaId] = useState('')
  const [editingId, setEditingId] = useState(null) // null => criando
  const [form, setForm] = useState({ nome: '', descricao: '', projeto_id: '' })
  const isEdit = editingId !== null

  const filtered = useMemo(() => {
    const q = buscaId.trim()
    if (!q) return atividades
    return atividades.filter((a) => String(a.id) === q)
  }, [atividades, buscaId])

  async function carregar() {
    setLoading(true)
    setError(null)
    try {
      const r = await api('/atividades')
      setAtividades(r?.dados ?? [])
    } catch (e) {
      setError(e.message)
    } finally {
      setLoading(false)
    }
  }

  useEffect(() => {
    carregar()
  }, [])

  function novo() {
    setEditingId(null)
    setForm({ nome: '', descricao: '', projeto_id: '' })
  }

  function editar(a) {
    setEditingId(a.id)
    setForm({
      nome: a.nome ?? '',
      descricao: a.descricao ?? '',
      projeto_id: a.projeto_id ?? '',
    })
  }

  async function salvar(e) {
    e.preventDefault()
    setError(null)
    const payload = {
      nome: form.nome?.trim() || null,
      descricao: form.descricao?.trim(),
      projeto_id: Number(form.projeto_id),
    }

    try {
      if (isEdit) {
        await api(`/atividades/${editingId}`, {
          method: 'PUT',
          body: JSON.stringify(payload),
        })
      } else {
        await api('/atividades', { method: 'POST', body: JSON.stringify(payload) })
      }
      // Se houver filtro por ID, garante que a lista mostre o registro atualizado/criado.
      setBuscaId('')
      novo()
      await carregar()
    } catch (e2) {
      setError(e2.message)
    }
  }

  async function excluir(id) {
    setError(null)
    if (!confirm(`Excluir atividade ${id}?`)) return
    try {
      await api(`/atividades/${id}`, { method: 'DELETE' })
      setBuscaId('')
      await carregar()
    } catch (e) {
      setError(e.message)
    }
  }

  async function buscarPorId() {
    setError(null)
    const q = buscaId.trim()
    if (!q) return carregar()
    try {
      const r = await api(`/atividades/buscar?id=${encodeURIComponent(q)}`)
      const dado = r?.dados
      setAtividades(dado ? [dado] : [])
    } catch (e) {
      setError(e.message)
    }
  }

  return (
    <div className="container">
      <h1>Atividades</h1>

      <div className="row">
        <input
          className="input"
          value={buscaId}
          onChange={(e) => setBuscaId(e.target.value)}
          placeholder="Buscar por ID (ex.: 1)"
          inputMode="numeric"
        />
        <button className="btn" onClick={buscarPorId} disabled={loading}>
          Buscar
        </button>
        <button
          className="btn btnLight"
          onClick={() => {
            setBuscaId('')
            carregar()
          }}
          disabled={loading}
        >
          Limpar
        </button>
        <button className="btn btnLight" onClick={carregar} disabled={loading}>
          Recarregar
        </button>
      </div>

      {error ? <div className="error">{error}</div> : null}

      <div className="panel">
        <h2>{isEdit ? `Editando #${editingId}` : 'Nova atividade'}</h2>
        <form onSubmit={salvar} className="form">
          <input
            className="input"
            value={form.nome}
            onChange={(e) => setForm((s) => ({ ...s, nome: e.target.value }))}
            placeholder="Nome (opcional)"
          />
          <input
            className="input"
            value={form.descricao}
            onChange={(e) => setForm((s) => ({ ...s, descricao: e.target.value }))}
            placeholder="Descrição"
            required
          />
          <input
            className="input"
            value={form.projeto_id}
            onChange={(e) => setForm((s) => ({ ...s, projeto_id: e.target.value }))}
            placeholder="Projeto ID (ex.: 1)"
            inputMode="numeric"
            required
          />
          <div className="row">
            <button className="btn" type="submit" disabled={loading}>
              {isEdit ? 'Salvar' : 'Criar'}
            </button>
            <button className="btn btnLight" type="button" onClick={novo} disabled={loading}>
              Cancelar
            </button>
          </div>
        </form>
      </div>

      <div className="panel">
        <h2>Listagem</h2>
        {loading ? <div className="muted">Carregando…</div> : null}
        <table className="table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Nome</th>
              <th>Descrição</th>
              <th>Projeto</th>
              <th>Ações</th>
            </tr>
          </thead>
          <tbody>
            {filtered.map((a) => (
              <tr key={a.id}>
                <td>{a.id}</td>
                <td>{a.nome ?? '-'}</td>
                <td>{a.descricao}</td>
                <td>{a.projeto_nome ?? '-'}</td>
                <td className="actions">
                  <button className="btn btnLight" onClick={() => editar(a)}>
                    Editar
                  </button>
                  <button className="btn btnDanger" onClick={() => excluir(a.id)}>
                    Excluir
                  </button>
                </td>
              </tr>
            ))}
            {!loading && filtered.length === 0 ? (
              <tr>
                <td colSpan="5" className="muted">
                  Nenhuma atividade encontrada.
                </td>
              </tr>
            ) : null}
          </tbody>
        </table>
      </div>

      <div className="muted">
        API base: <code>{API_BASE}</code>
      </div>
    </div>
  )
}
