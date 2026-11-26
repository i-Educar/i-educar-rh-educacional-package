# i-Educar RH Educacional Package

Módulo completo de gestão de RH educacional para i-Educar 2.12+, desenvolvido pela Buriti.

## Versão

**0.2.0** (melhorado e repaginado em novembro/2024)

## Funcionalidades

### ✅ Implementado

#### 1. Servidores (CRUD completo)
- **Listar** servidores ativos com busca por nome/CPF
- **Criar** novo servidor (busca pessoa existente ou cria nova)
- **Ver** ficha funcional completa com lotações, afastamentos e documentos
- **Editar** dados funcionais (nome, CPF, sexo, data nascimento, carga horária)
- **Desativar** servidor (soft delete: ativo=0)

**Impacto**: Cadastro funcional vinculado à pessoa física. Impacta lotação, diário, Educacenso e permissões escolares.

#### 2. Lotações
- **Listar** lotações ativas e encerradas
- **Criar** nova lotação (servidor × escola + cargo, carga, período)
- **Editar** lotação existente
- **Encerrar** lotação (data_saida=hoje, ativo=0)

**Regra**: Sem lotação ativa o servidor não aparece no escopo da escola.

**Impacto**: Vínculo servidor↔escola no ano. Define disponibilidade no diário e frequência.

#### 3. Afastamentos
- **Listar** afastamentos com motivos e datas
- **Criar** novo afastamento (motivo + data saída + retorno opcional)
- **Registrar retorno** em afastamento ativo
- **Excluir** afastamento (ativo=0)

**Regra**: Apenas um afastamento ativo sem retorno por vez.

**Impacto**: Servidor afastado fica sinalizado; indisponível para substituição/lotação temporária.

#### 4. Anexos
- **Upload** de arquivos (PDF, JPG, PNG, DOCX até 10MB)
- **Download** de anexos
- **Excluir** anexos
- Storage em `storage/app/rh-educacional/`

**Uso**: Dossiê digital do servidor (não substitui protocolo da SME).

#### 5. Documentos oficiais
Emissão via `ExportacaoModulo` com cabeçalho institucional e QR:
- Declaração de vínculo funcional
- Comprovante de lotação
- Declaração de afastamento
- Ficha funcional resumida

**Formato**: PDF, CSV ou XLSX (conforme documento).

#### 6. Exportações
- Servidores: CSV, XLSX (até 2000), PDF (até 100)
- Lotações: CSV, XLSX, PDF

#### 7. Interface repaginada
- Menu lateral com Painel, Servidores, Lotações, Afastamentos, Cessões, Documentos, Integrações, Auditoria
- Textos informativos sobre o que cada coisa faz, impacto e regras
- Identidade visual: cor #334155 (buriti-ui)
- Avisos contextuais com `partials/aviso-regra.blade.php`

## Estrutura de pastas

```
src/
├── Http/Controllers/
│   ├── RhController.php          # Painel, integrações, auditoria, exportações
│   ├── ServidorController.php    # CRUD servidores
│   ├── LotacaoController.php     # CRUD lotações
│   ├── AfastamentoController.php # CRUD afastamentos
│   ├── AnexoController.php       # Upload/download anexos
│   └── DocumentoController.php   # Emissão documentos
├── Services/
│   ├── ServidoresService.php     # listar, detalhar, cadastrar, atualizar, desativar
│   ├── LotacoesService.php       # listar, criar, atualizar, encerrar
│   ├── AfastamentosService.php   # listar, criar, registrarRetorno, excluir, motivosOpcoes
│   ├── AnexoRhService.php        # salvar, excluir, obter, listar
│   ├── DocumentoRhService.php    # emitir (vinculo|lotacao|afastamento|ficha)
│   ├── PainelRh.php              # contagens e atalhos
│   ├── CessaoPoC.php             # demo cessões (futuro)
│   └── IntegracaoEducacional.php # mapa integrações
├── Support/
│   ├── Acesso.php                # Escopo escola, permissões
│   ├── Processos.php             # Constantes processos 883000-883012
│   ├── MenuFluxo.php             # Menu lateral grupos
│   ├── NucleoTabela.php          # Helper verificar tabelas
│   └── Identidade.php            # Cor, ícone, nome do módulo
└── Providers/
    └── RhEducacionalServiceProvider.php

resources/views/
├── layout.blade.php
├── painel.blade.php
├── servidores/
│   ├── index.blade.php
│   ├── show.blade.php
│   └── form.blade.php
├── lotacoes/
│   └── index.blade.php
├── afastamentos/
│   └── index.blade.php
├── cessoes.blade.php
├── integracoes.blade.php
├── auditoria.blade.php
└── partials/
    └── aviso-regra.blade.php

database/migrations/
├── 2024_11_26_000001_create_rh_educacional_schema_and_anexo_table.php
└── 2024_11_26_000002_add_afastamentos_documentos_menu.php

routes/
└── web.php  # Rotas RESTful completas
```

## Rotas principais

```
GET     /rh-educacional                             # Painel
GET     /rh-educacional/servidores                   # Lista servidores
GET     /rh-educacional/servidores/create            # Form novo
POST    /rh-educacional/servidores                   # Salvar
GET     /rh-educacional/servidores/{id}              # Ficha servidor
GET     /rh-educacional/servidores/{id}/edit         # Form edição
PUT     /rh-educacional/servidores/{id}              # Atualizar
DELETE  /rh-educacional/servidores/{id}              # Desativar

GET     /rh-educacional/lotacoes                     # Lista lotações
POST    /rh-educacional/lotacoes                     # Criar
PUT     /rh-educacional/lotacoes/{id}                # Atualizar
POST    /rh-educacional/lotacoes/{id}/encerrar       # Encerrar

GET     /rh-educacional/afastamentos                 # Lista afastamentos
POST    /rh-educacional/afastamentos                 # Criar
PUT     /rh-educacional/afastamentos/{id}            # Registrar retorno
DELETE  /rh-educacional/afastamentos/{id}            # Excluir

POST    /rh-educacional/servidores/{id}/anexos       # Upload anexo
DELETE  /rh-educacional/servidores/{id}/anexos/{id}  # Excluir anexo
GET     /rh-educacional/servidores/{id}/anexos/{id}/download # Download

POST    /rh-educacional/servidores/{id}/documentos   # Emitir documento

POST    /rh-educacional/servidores/exportar          # Exportar servidores
POST    /rh-educacional/lotacoes/exportar            # Exportar lotações
```

## Tabelas do núcleo utilizadas

- `pmieducar.servidor` — Cadastro funcional
- `pmieducar.servidor_alocacao` — Lotações (vínculo servidor×escola)
- `pmieducar.servidor_afastamento` — Licenças e afastamentos
- `pmieducar.motivo_afastamento` — Motivos de afastamento
- `pmieducar.escola` — Escolas
- `pmieducar.instituicao` — Instituição
- `cadastro.pessoa` — Pessoa física (nome, cadastro)
- `cadastro.fisica` — Dados físicos (CPF, sexo, data nascimento)
- `cadastro.juridica` — Escola (nome fantasia)

## Nova tabela criada

- `rh_educacional.anexo` — Arquivos anexados (PDF, imagem, docx)

## Processos (menu)

- **883000** — RH educacional (raiz)
- **883001** — Painel RH
- **883002** — Lotações
- **883003** — Cessões e substituições
- **883004** — Cadastro (núcleo i-Educar)
- **883005** — Quadro de horários
- **883006** — Contratações temporárias
- **883007** — Eventos e formação
- **883008** — Integrações educacionais
- **883009** — Auditoria
- **883010** — Unificação de pessoas
- **883011** — ✨ Afastamentos e licenças (NOVO)
- **883012** — ✨ Documentos e declarações (NOVO)

## Instalação e uso

### 1. Rodar migrations

```bash
php artisan migrate --path=packages/buriti/i-educar-rh-educacional-package/database/migrations
```

### 2. Verificar rotas

```bash
php artisan route:list | grep rh-educacional
```

### 3. Testar acesso

- Login com usuário administrador ou escolar
- Acesse: `/rh-educacional`
- Navegue: Servidores → Novo servidor → Preencher → Salvar
- Ficha do servidor: Ver, Editar, Emitir documentos

## Regras de negócio codificadas

- **Escopo**: usuário escolar vê apenas servidores lotados em suas escolas (via `Acesso::escolasDoUsuario()`)
- **Duplicação pessoa**: create busca pessoa existente antes de criar nova
- **Edit servidor**: só campos de `pmieducar.servidor` + pessoa (nome, CPF) se permitido
- **Soft-delete**: ativo=0, data_exclusao=now()
- **Lotação encerrar**: data_saida=hoje, ativo=0
- **Afastamento ativo**: where ativo=1 and data_retorno is null
- **Validação anexo**: PDF/JPG/PNG/DOCX até 10MB
- **Documentos**: emissão com `ExportacaoModulo::download` (QR, cabeçalho)

## Dependências

- Laravel 11+ (compatível 11/12/13)
- PHP 8.3+
- PostgreSQL (schemas pmieducar, cadastro, rh_educacional)
- `buriti/i-educar-exportacao-unificada-package` (para documentos)
- `buriti-ui` views (topo, rodapé, estilos)

## O que NÃO faz

- ❌ Folha de pagamento / eSocial
- ❌ Gestão de contratos ACT (futuro)
- ❌ Ponto eletrônico
- ❌ Substituir telas legadas `educar_servidor_*.php` (convive em paralelo)

## Autor

**Buriti** — 2024

Licença: GPL-2.0-or-later
