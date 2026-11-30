# Kanban integrado — Scriptcase

Branch de trabalho: `feature/kanban-integrado`

## Arquivo inicial

`scriptcase/kanban/AtividadeKanban_onExecute.php` contém uma implementação inicial para colar no evento **onExecute** da aplicação Kanban Scriptcase.

## O que foi integrado

- SELECT de Categoria, GC/Responsável, Hotel e Intervalos de Dias enviado pelo usuário.
- Categoria selecionada automaticamente na primeira carga.
- Filtros combinados por AND.
- Regras de intervalo por ID (1: 0–2, 2: 3–4, 3: 5–6, 4: 7–400 dias).
- Consulta de status/colunas por categoria.
- Permissões originais por grupo, incluindo a restrição de grupo 4.
- Layout compacto com filtros, legenda do termômetro, colunas horizontais e cards.
- Abertura do cadastro da atividade em modal iframe.
- Ações de mover status e editar título enviadas para a própria aplicação (POST), sem chamar `AtividadeKanban_ajax`.

## Pendências para validar no ambiente Scriptcase

1. Validar os nomes/formatos de macros globais e variáveis no evento da aplicação.
2. Testar queries, principalmente os joins de Hotel/AtividadeProduto e os totais das colunas.
3. Confirmar se a atualização direta de `Atividade.status` e `Atividade.titulo` é compatível com as regras de auditoria/trigger existentes.
4. Implementar a inclusão de novas atividades. O fluxo antigo delegava essa operação a `AtividadeKanban_ajax`; o schema e os campos obrigatórios para inserir uma atividade não foram fornecidos, então não foi inventada uma inserção.
5. Testar drag-and-drop, filtros, modal, edição e permissões com usuários de cada grupo.

Este é o primeiro commit de implementação e deve ser tratado como versão de desenvolvimento, não como código validado em produção.
