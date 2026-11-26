# ROADMAP — RH educacional

> Pacote: `buriti/i-educar-rh-educacional-package` · TR **5.1 + 5.11 + 5.15** (shell) · Onda **8**  
> Motor de domínio: `i-educar-servidor-educacional-package` · Núcleo: `educar_servidor_*` (preservado)

## Visão

Shell SME que congrega servidores, lotação, quadro de horários e contratações sem substituir o cadastro clássico do i-Educar.

## Fases

### F0 · Shell PoC (entregue)

- Pacote + menu ACL + CatalogoModulos
- Painel, lotações, cessões, integrações
- Redirects para horário / ACT / eventos / núcleo

### F1 · Persistência PoC

- Schema `rh_educacional` ou reuso de alocação do core com write-back controlado
- `PocRegistro` alinhado a ACT/eventos

### F2 · Relatórios TR 5.1.10–5.1.25

- Via exportação unificada 4.x

### F3 · Avaliação / licenças 5.1.33+

## Cobertura

Fonte: [`REQUISITOS-TR.md`](./REQUISITOS-TR.md) + matriz mestre.
