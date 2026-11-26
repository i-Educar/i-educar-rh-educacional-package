# TODO — RH educacional

> Pacote: `buriti/i-educar-rh-educacional-package` · Onda 8

## Onda 8 (shell)

- [x] Pacote padrão 2.12 (composer, provider, middleware, Identidade/Processos/MenuFluxo)
- [x] Menu ACL Cadastros/Operação/Relatórios/Auditoria
- [x] CatalogoModulos Servidores → `/rh-educacional`
- [x] Preservar `educar_servidor_*`
- [x] `rh:demo` + `tests/run.php`
- [x] Layout `buriti-ui` (topo/rodapé/estilos)
- [x] Detecção PG via `to_regclass` (`NucleoTabela`)

## Backlog

- [ ] Write-back de lotação/cessão (sem apagar core)
- [ ] Relatórios 5.1.10–5.1.25 via exportação unificada
- [ ] ACL por escola / tipo usuário no `Acesso::permiteMenu`
- [ ] `PocRegistro` + schema próprio se necessário
- [ ] Entrada em `packages/plug-and-play.json` / tenants
