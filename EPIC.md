# EPIC — RH educacional (Onda 8 · TR 5.1 + 5.11 + 5.15)

## Objetivo

Shell **RH / Servidores** no padrão Buriti: congrega quadro de horários, contratações temporárias, eventos e PoC de lotação/cessão, sem apagar nem sobrescrever `educar_servidor_*` do núcleo.

## Escopo PoC

- Pacote `buriti/i-educar-rh-educacional-package` (`/rh-educacional`)
- Catálogo: card **Servidores** → `/rh-educacional`
- Menu raiz Servidores (process 71) → `/rh-educacional`
- Submenus: Painel, Lotações, Cessões, Cadastro (núcleo), Horário, ACT, Eventos, Integrações
- Leitura de lotação do core quando `servidor_alocacao` existir; demo se vazio

## Fora de escopo (ainda)

- Substituir CRUD clássico de servidores
- Folha de pagamento / eSocial
- Write-back de lotação no pmieducar (somente leitura + PoC)

## Integrações

| Módulo | Papel |
|--------|--------|
| Core `educar_servidor_*` | Cadastro canônico (preservado) |
| Horário automático | Submenu RH |
| Contratações (ACT) | Submenu RH |
| Eventos e formação | Submenu RH |
| Turmas | Docentes × quadro |
| Motor `servidor-educacional` | DTOs Lotacao/Vinculo |
| i-Diário | Sync via 2.12 |

## Processos

`883000`–`883008`
