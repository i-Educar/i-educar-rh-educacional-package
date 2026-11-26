# Guia de Testes — RH Educacional v0.2

## Pré-requisitos

1. Rodar migrations:
```bash
php artisan migrate --path=packages/buriti/i-educar-rh-educacional-package/database/migrations
```

2. Verificar rotas:
```bash
php artisan route:list | grep rh-educacional
```

3. Login: usuário administrador ou com permissão nas escolas

## Checklist de testes funcionais

### ✅ 1. Painel RH
- [ ] Acessar `/rh-educacional`
- [ ] Verificar KPIs: Servidores, Escolas, Fonte
- [ ] Verificar atalhos funcionam
- [ ] Ler seção "O que cada função faz" — textos claros e informativos

### ✅ 2. Servidores — Listar
- [ ] Acessar `/rh-educacional/servidores`
- [ ] Ver lista de servidores (mínimo: ID, Nome, Matrícula, Cargo, Escola, Carga)
- [ ] Buscar por nome → resultado filtra
- [ ] Botão "Novo servidor" presente (se tiver permissão gravar)
- [ ] Botões exportar CSV/XLSX/PDF presentes

### ✅ 3. Servidores — Criar
- [ ] Clicar "Novo servidor"
- [ ] **Modo buscar pessoa**: digitar nome/CPF → ver resultados
- [ ] Selecionar pessoa existente → campos preenchem
- [ ] **Modo criar**: preencher nome, CPF, sexo, data nascimento
- [ ] Preencher lotação inicial: escola, cargo, carga horária, data admissão
- [ ] Salvar → redireciona para lista com mensagem "ok"
- [ ] Verificar servidor aparece na lista

### ✅ 4. Servidores — Ver ficha
- [ ] Clicar "Ver" em um servidor
- [ ] Ver dados funcionais: nome, CPF, carga horária, situação
- [ ] Ver tabela de lotações (se houver)
- [ ] Ver tabela de afastamentos (se houver)
- [ ] Ver seção "Documentos disponíveis" com 4 botões

### ✅ 5. Servidores — Editar
- [ ] Na ficha, clicar "Editar"
- [ ] Alterar nome, CPF ou carga horária
- [ ] Salvar → volta para ficha com mensagem "ok"
- [ ] Verificar alteração refletiu

### ✅ 6. Servidores — Desativar
- [ ] Na ficha, clicar "Desativar"
- [ ] Confirmar → redireciona para lista
- [ ] Verificar servidor some da lista (ativo=0)

### ✅ 7. Lotações — Listar
- [ ] Acessar `/rh-educacional/lotacoes`
- [ ] Ver lista: Servidor, Escola, Cargo, Início, Fim, Carga, Status
- [ ] Ler aviso informativo sobre lotações (topo)
- [ ] Botão "Nova lotação" presente (se permissão)

### ✅ 8. Lotações — Criar
- [ ] Clicar "Nova lotação"
- [ ] Selecionar servidor e escola
- [ ] Preencher: cargo, matrícula, carga horária, data admissão
- [ ] Preencher opcionais: ano, período, hora inicial/final
- [ ] Salvar → volta para lista com mensagem "ok"
- [ ] Verificar lotação aparece na lista com status "Ativa"

### ✅ 9. Lotações — Encerrar
- [ ] Em lotação ativa, clicar "Encerrar"
- [ ] Confirmar → lotação marca fim=hoje, status "Encerrada"
- [ ] Verificar badge mudou para "Encerrada"

### ✅ 10. Afastamentos — Listar
- [ ] Acessar `/rh-educacional/afastamentos`
- [ ] Ver lista: Servidor, Motivo, Data saída, Data retorno, Status
- [ ] Ler avisos informativos (topo) — impacto e regra
- [ ] Botão "Registrar afastamento" presente

### ✅ 11. Afastamentos — Criar
- [ ] Clicar "Registrar afastamento"
- [ ] Selecionar servidor e motivo
- [ ] Preencher data de saída
- [ ] Deixar retorno em branco
- [ ] Salvar → afastamento aparece com status "Afastado"
- [ ] Tentar criar 2º afastamento para mesmo servidor sem retorno → erro "já existe um afastamento ativo"

### ✅ 12. Afastamentos — Registrar retorno
- [ ] Em afastamento ativo, clicar "Registrar retorno"
- [ ] Preencher data de retorno
- [ ] Salvar → status muda para "Concluído"
- [ ] Data de retorno aparece na tabela

### ✅ 13. Afastamentos — Excluir
- [ ] Clicar ícone lixeira em um afastamento
- [ ] Confirmar → afastamento some (ativo=0)

### ✅ 14. Documentos — Emitir
Na ficha do servidor:
- [ ] Clicar "Declaração de vínculo" → download PDF
- [ ] Clicar "Comprovante de lotação" → download PDF com lotações
- [ ] Clicar "Declaração de afastamento" → download PDF com afastamentos
- [ ] Clicar "Ficha funcional resumida" → download PDF completo
- [ ] Verificar PDFs têm cabeçalho institucional, QR code (se módulo exportação habilitado)

### ✅ 15. Anexos (na ficha do servidor)
**Nota**: esta funcionalidade requer implementação de UI na view show.blade.php. Se ainda não estiver visível:
- [ ] Verificar que `AnexoRhService` existe
- [ ] Rota POST `/rh-educacional/servidores/{id}/anexos` está registrada
- [ ] Tabela `rh_educacional.anexo` foi criada pela migration

### ✅ 16. Exportações
- [ ] Servidores → Exportar CSV → download funciona
- [ ] Servidores → Exportar XLSX → download funciona
- [ ] Servidores → Exportar PDF (até 100) → download funciona
- [ ] Lotações → Exportar PDF → download funciona

### ✅ 17. Menu lateral
- [ ] Menu mostra: Painel, Servidores, Lotações, Afastamentos, Cessões, Documentos, Integrações, Auditoria
- [ ] Item ativo destaca com borda lateral e cor
- [ ] Todos os links funcionam

### ✅ 18. Regras de negócio
- [ ] **Escopo escola**: usuário escolar só vê servidores lotados em suas escolas
- [ ] **Duplicação pessoa**: criar servidor com pessoa já cadastrada → usa a existente
- [ ] **Soft-delete servidor**: desativar → ativo=0, ainda existe no banco
- [ ] **Encerrar lotação**: data_saida=hoje, ativo=0
- [ ] **Afastamento único**: só um ativo sem retorno por servidor

### ✅ 19. Textos informativos
- [ ] Painel: seção "O que cada função faz" presente e clara
- [ ] Servidores: aviso sobre impacto no diário/Educacenso
- [ ] Lotações: aviso sobre regras de ano letivo
- [ ] Afastamentos: aviso sobre impacto e regra de um único ativo

### ✅ 20. Responsividade
- [ ] Testar em mobile: menu lateral esconde (se CSS correto)
- [ ] Tabelas têm scroll horizontal
- [ ] Modais adaptam a tela pequena

## Testes de integração (smoke)

### Database
```sql
-- Verificar servidor criado
SELECT * FROM pmieducar.servidor WHERE ativo = 1 ORDER BY cod_servidor DESC LIMIT 5;

-- Verificar lotações
SELECT * FROM pmieducar.servidor_alocacao WHERE ativo = 1 ORDER BY data_cadastro DESC LIMIT 5;

-- Verificar afastamentos
SELECT * FROM pmieducar.servidor_afastamento WHERE ativo = 1 ORDER BY data_saida DESC LIMIT 5;

-- Verificar anexos
SELECT * FROM rh_educacional.anexo ORDER BY created_at DESC LIMIT 5;
```

### Logs
```bash
# Verificar erros PHP
tail -f storage/logs/laravel.log | grep -i "error\|exception"

# Verificar erros SQL
tail -f storage/logs/laravel.log | grep -i "SQLSTATE"
```

## Resultado esperado

✅ **PASSA** se:
- Todos os CRUDs funcionam sem erro 500
- Mensagens de sucesso/erro aparecem corretamente
- Dados salvam no banco (verificar SQL acima)
- Exportações geram arquivos válidos
- Documentos PDF baixam com conteúdo correto
- Textos informativos estão presentes e claros
- Menu lateral funciona e destaca item ativo

❌ **FALHA** se:
- Erro 500 em qualquer rota
- Formulário salva mas não redireciona
- Dados não aparecem no banco
- Exportação gera arquivo vazio ou corrompido
- Menu não destaca item ativo
- Textos informativos ausentes ou confusos

## Problemas conhecidos e soluções

### "Class not found" ao acessar rotas
**Solução**: rodar `composer dump-autoload` na raiz do i-Educar

### "Table rh_educacional.anexo doesn't exist"
**Solução**: rodar migration:
```bash
php artisan migrate --path=packages/buriti/i-educar-rh-educacional-package/database/migrations
```

### Exportação PDF trava
**Solução**: limite de 100 registros em PDF. Use CSV/XLSX para listas grandes.

### Usuário escolar não vê nenhum servidor
**Solução**: verificar se tem lotações ativas com escolas do usuário:
```sql
SELECT * FROM pmieducar.servidor_alocacao 
WHERE ativo = 1 AND ref_cod_escola IN (/* escolas do usuário */);
```

### Busca de pessoas não funciona
**Solução**: verificar rota `/rh-educacional/servidores-pessoas` retorna JSON:
```bash
curl -H "Accept: application/json" "http://localhost/rh-educacional/servidores-pessoas?q=Maria"
```

## Contato

Problemas não listados: reportar com:
- URL da rota
- Erro exato (mensagem + stack trace)
- Dados de entrada (se aplicável)
- Resultado esperado vs obtido
