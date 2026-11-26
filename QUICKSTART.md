# Quickstart — RH Educacional v0.2

## Instalação rápida (30 segundos)

```bash
# 1. Rodar migrations (cria schema rh_educacional + tabela anexo + menus)
cd /home/jadergabriel/i-educar
php artisan migrate --path=packages/buriti/i-educar-rh-educacional-package/database/migrations

# 2. Verificar rotas
php artisan route:list | grep rh-educacional
# Deve mostrar 25+ rotas

# 3. Pronto! Acesse: http://localhost/rh-educacional
```

## Primeiro uso (1 minuto)

1. **Login** como admin ou usuário escolar
2. Acesse **`/rh-educacional`** → Painel RH
3. Clique **"Servidores"** → Lista servidores
4. Clique **"Novo servidor"** → Formulário
5. Preencha:
   - Buscar pessoa existente OU criar nova
   - Escola (lotação inicial)
   - Cargo (ex: "Professor")
   - Carga horária (ex: 40)
6. **Salvar** → Ver ficha funcional
7. **Emitir documentos** → Download PDF

✅ **Pronto!** Servidor cadastrado, lotado e com documentos oficiais.

## Estrutura (5 módulos principais)

| Módulo | URL | O que faz |
|--------|-----|-----------|
| **Servidores** | `/rh-educacional/servidores` | CRUD cadastro funcional |
| **Lotações** | `/rh-educacional/lotacoes` | Vínculo servidor×escola |
| **Afastamentos** | `/rh-educacional/afastamentos` | Licenças e afastamentos |
| **Documentos** | (via ficha servidor) | Emitir PDF oficial |
| **Anexos** | (via ficha servidor) | Upload/download arquivos |

## Fluxo típico (caso de uso)

```
1. Cadastrar servidor
   ↓
2. Criar lotação na escola
   ↓
3. [Opcional] Registrar afastamento
   ↓
4. [Opcional] Anexar documentos (contrato, atestado)
   ↓
5. Emitir declarações oficiais (vínculo, lotação, ficha)
```

## Regras importantes

⚠️ **Lotação**: sem lotação ativa, servidor não aparece no escopo da escola  
⚠️ **Afastamento**: só um ativo sem retorno por vez  
⚠️ **Escopo**: usuário escolar vê apenas servidores das suas escolas  
⚠️ **Desativar**: marca ativo=0 (não apaga do banco)

## Documentos disponíveis

| Documento | O que contém |
|-----------|--------------|
| **Declaração de vínculo** | Atesta servidor ativo na rede |
| **Comprovante de lotação** | Lista lotações ativas do servidor |
| **Declaração de afastamento** | Histórico de licenças |
| **Ficha funcional** | Dados + lotações + afastamentos completo |

Todos em **PDF** com cabeçalho institucional e QR code (via ExportacaoModulo).

## Problemas comuns

### "Tabela não existe"
```bash
php artisan migrate --path=packages/buriti/i-educar-rh-educacional-package/database/migrations
```

### "Class not found"
```bash
composer dump-autoload
```

### "Nenhum servidor listado"
Usuário escolar → verificar se tem lotações ativas com escolas do usuário:
```sql
SELECT * FROM pmieducar.servidor_alocacao 
WHERE ativo = 1 AND ref_cod_escola IN (/* escolas do usuário */);
```

## Docs completas

- **README.md** — arquitetura, tabelas, dependências
- **CHANGELOG.md** — histórico de mudanças
- **TESTES.md** — checklist de testes (20 itens)
- **STATUS.md** — resumo executivo

## Suporte

📧 **Buriti** — GPL-2.0-or-later  
🗓️ Versão 0.2.0 — 26/11/2024
