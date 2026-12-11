# Solução de problemas do Territory Manager

Soluções para o que mais dá errado com os territórios: importações, países, vínculos e o diretório.

## Quem pode usar

Administradores do site e o escritório de Membership, menos as entradas do diretório, que são para qualquer pessoa.

## Como chegar

A maioria das soluções começa em wp-admin em chronicles.owbn.net → **OWBN Territory**.

## A tela

A maioria das soluções usa a própria tela do território, [Editar um território](territory-edit.md), e [Import / Export](import-export.md).

## Tarefas comuns

### Descobrir quem mudou um território

1. Abra o território.
2. Leia o **Change History** na lateral: cada mudança, quem a fez e quando.

### Conferir um arquivo antes de importar

1. Em **Import / Export**, marque **Dry run (validate without importing)**.
2. Importe o arquivo e leia os resultados.

## Bom saber

- O importador só atualiza um território quando país, região, local e detalhe combinam; senão, ele cria um novo.
- Os outros sites da OWbN guardam uma cópia dos territórios por até uma hora.

## Solução de problemas

- **Linked Slugs é uma caixa de texto simples.** Este site não tem dados de crônicas e coordenadores para procurar. Digite os slugs separados por vírgulas, ou ligue os dados em **OWBN Core** → **Settings**.
- **Uma importação criou duplicatas.** O país, a região, o local ou o detalhe delas diferia por uma letra. Corrija o arquivo e apague as duplicatas.
- **Os países entraram como Custom/Other.** O importador não reconheceu os nomes; corrija em cada território.
- **A edição em massa não mudou nada.** Marque **Replace existing slugs (uncheck to skip)**.
- **Uma mudança não aparece em outro site da OWbN.** Aquele site ainda tem a cópia antiga; o administrador dele pode clicar em **Refresh All Cache** em **OWBN Core** → **Settings**.
- **O diretório diz "The territories could not be loaded."** Recarregue a página. Se continuar falhando, fale com a equipe de Web.
- **Sem o menu OWBN Territory.** Ele é para os administradores do site e o escritório de Membership. Se você é da equipe de Membership e não o vê, peça à equipe Web para conferir o seu papel.

## Relacionados

- [Editar um território](territory-edit.md)
- [Import / Export](import-export.md)
- [O diretório de territórios](directory.md)
- [Visão geral do OWBN Territory Manager](../overview.md)
