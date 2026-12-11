# Territory Changes

Proponha mudanças em territórios sem poder fazê-las você mesmo, e aprove ou rejeite o que outros propõem.

## Quem pode usar

Aprovadores: o Coordenador de Membership, os subcoordenadores e a equipe de Membership (ou os papéis listados em Approver roles nas [Configurações do Territory Manager](settings.md)), e os administradores do site. Proponentes: quem tem um papel listado em Proposer roles e não é aprovador. Administradores e aprovadores mudam os territórios direto em [Editar um território](territory-edit.md) e [Import / Export](import-export.md); não precisam propor.

## Como chegar

wp-admin em chronicles.owbn.net → **Territory Changes**. Os aprovadores veem um número ao lado, com as mudanças esperando.

## A tela

**Para proponentes**

- **Propose a change** - procure um território e clique em **Propose an edit or removal**, ou em **Add a new territory**.
- **Import / Export** - **Download every territory as CSV**, ou envie um arquivo CSV ou JSON e clique em **Preview the import**.
- **My proposals** - tudo o que você enviou, com o status e, se não foi aprovado, o motivo. **Withdraw** retira o que ainda está esperando.

**Para aprovadores**

- **Pending changes** - um cartão por mudança: quem propôs, a nota, e o que mudaria. Uma edição mostra **Now** ao lado de **Proposed** para cada campo que toca. **Approve** ou **Reject**, com uma nota opcional.
- **Decided** - o que foi aprovado ou rejeitado, por quem e por quê.

## Tarefas comuns

### Propor uma edição

1. Procure o território em **Propose a change** e clique em **Propose an edit or removal**.
2. Mude os campos. Escreva o motivo em **Why (optional)**.
3. Clique em **Propose this edit**. Nada muda até um aprovador aprovar, e você recebe um e-mail com a decisão.

### Propor a remoção de um território

1. Abra o território como acima e desça até **Propose removing this territory**.
2. Escreva o motivo e clique em **Propose removal**.

### Propor um território novo

1. Clique em **Add a new territory** e preencha país, região, local e dono.
2. Deixe **Title** vazio para ele ser montado a partir do lugar, ou escreva o seu.
3. Clique em **Propose this territory**.

### Propor uma importação

1. Abra **Import / Export**, escolha o arquivo e o comportamento dos slugs, e clique em **Preview the import**.
2. Leia o que seria criado e atualizado, e os erros ou avisos. Corrija o arquivo se houver erros.
3. Clique em **Send for approval**.

### Aprovar ou rejeitar uma mudança

1. Abra **Pending changes** e leia o cartão.
2. Clique em **Approve** para a mudança valer, ou em **Reject** (escreva uma nota para dizer o motivo).

## Bom saber

- Um território aceita uma proposta sua esperando por vez. Retire-a, ou espere a decisão, antes de propor outra mudança para o mesmo território.
- Uma edição aprovada muda só os campos que o proponente mudou. Se alguém mudou outro campo nesse meio tempo, essa mudança fica, e o cartão avisa quando um campo mudou depois da proposta.
- Uma mudança aprovada aparece no **Change History** do território em nome do proponente, com quem aprovou.
- Uma remoção aprovada move o território para a lixeira, de onde um administrador ainda pode restaurá-lo.
- Uma importação é aplicada exatamente como a prévia mostrou, quando é aprovada.
- Mudanças esperando enviam e-mail ao endereço do escritório de Membership, ou ao endereço definido nas [Configurações do Territory Manager](settings.md). As decisões vão por e-mail ao proponente.

## Solução de problemas

- **Sem o menu Territory Changes.** Você não tem papel de proponente nem de aprovador. Fale com a equipe Web.
- **"That territory is no longer there."** Ela foi removida depois da proposta. Rejeite a proposta.
- **Aprovar um acréscimo falha com "already exists".** Um território com o mesmo país, região, local e detalhe foi criado nesse meio tempo. Rejeite, ou proponha uma edição no que já existe.

## Relacionados

- [Editar um território](territory-edit.md)
- [Import / Export](import-export.md)
- [Configurações do Territory Manager](settings.md)
