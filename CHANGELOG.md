# Changelog

## [0.2.0] - 2024-11-26

### ✨ Adicionado
- **CRUD completo de Servidores**: create, show, edit, update, destroy (desativar)
- **CRUD de Lotações**: criar, editar, encerrar lotações servidor×escola
- **CRUD de Afastamentos**: criar, registrar retorno, excluir
- **Sistema de Anexos**: upload, download e exclusão de arquivos (PDF, imagem, DOCX)
- **Emissão de Documentos oficiais**:
  - Declaração de vínculo funcional
  - Comprovante de lotação
  - Declaração de afastamento
  - Ficha funcional resumida
- **Novos processos de menu**: 883011 (Afastamentos) e 883012 (Documentos)
- **Views repaginadas**:
  - `servidores/index.blade.php` — lista com ações Ver/Editar
  - `servidores/show.blade.php` — ficha completa com abas: Dados, Lotações, Afastamentos, Documentos
  - `servidores/form.blade.php` — formulário criar/editar com busca de pessoa
  - `lotacoes/index.blade.php` — lista + modal criar/editar
  - `afastamentos/index.blade.php` — lista + modais criar/registrar retorno
- **Textos informativos** em todas as telas:
  - O que cada função faz
  - Regras de negócio
  - Impactos no sistema
- **Componente reutilizável**: `partials/aviso-regra.blade.php`
- **Migrations**:
  - Schema `rh_educacional` + tabela `anexo`
  - Menus Afastamentos e Documentos

### 🔧 Alterado
- **ServidoresService** expandido: `detalhar()`, `atualizar()`, `desativar()`
- **LotacaoPoC** substituído por **LotacoesService** completo
- **MenuFluxo** atualizado: Afastamentos e Documentos no menu lateral
- **Processos** expandido: constantes 883011 e 883012
- **Routes** reorganizadas: RESTful com resource routes
- **Layout** melhorado: menu mais claro, ajuda contextual
- **Painel** repaginado: KPIs + cards informativos + "O que cada função faz"

### 🐛 Corrigido
- Validação de escopo escola em todos os CRUDs
- Soft-delete: ativo=0 + data_exclusao em servidor
- Regra afastamento: apenas um ativo sem retorno por vez
- Storage path anexos corrigido

### 📦 Serviços criados
- `LotacoesService` — CRUD lotações
- `AfastamentosService` — CRUD afastamentos + motivos
- `AnexoRhService` — gerenciamento anexos
- `DocumentoRhService` — emissão documentos oficiais

### 🎨 Controllers criados
- `ServidorController` — CRUD RESTful servidores
- `LotacaoController` — CRUD lotações
- `AfastamentoController` — CRUD afastamentos
- `AnexoController` — upload/download anexos
- `DocumentoController` — emissão documentos

## [0.1.0] - 2024

### ✨ Inicial (PoC)
- Único controller: `RhController.php`
- Servidores: list + create (modal)
- Lotações: só leitura
- Cessões: demo
- Views: layout, painel, servidores, lotacoes, cessoes, integracoes, auditoria
- Usa núcleo: `pmieducar.servidor`, `servidor_alocacao`, `cadastro.pessoa/fisica`
- Export já usa `ExportacaoModulo`
- Catálogo id `servidor`, processos 883000–883010
- Layout Identidade COR #334155, buriti-ui

### ⚠️ Limitações v0.1
- SEM show/edit/update/delete servidores
- SEM criar/editar lotações
- SEM afastamentos
- SEM anexos
- SEM documentos oficiais
- SEM textos informativos
