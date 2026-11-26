# Onda 8 — RH educacional (STATUS no pacote)

**Estado:** shell PoC alinhado ao `PADRAO-PACOTE-2.12.md` (2026-11-25)

## Evidências

| Item | Onde |
| --- | --- |
| Rotas | `/rh-educacional`, `/lotacoes`, `/cessoes`, `/integracoes` |
| Demo | `php artisan rh:demo` |
| Testes | `php packages/buriti/i-educar-rh-educacional-package/tests/run.php` |
| Menu | processos `883000–883009` |
| Catálogo | `CatalogoModulos` id `servidor` → `admin_url=/rh-educacional` |
| Núcleo | submenu Cadastro → `educar_servidor_lst.php` |

## Revisões de conformidade

- Layout com `buriti-ui::topo` / `rodape` / `estilos`
- `Schema` PG via `NucleoTabela` (não `hasTable('pmieducar.*')`)
- `PublicModuleRegistry` wired com `aparecer_na_home=false` (SME)
- Docs: EPIC, ROADMAP, TODO, REQUISITOS-TR, README
