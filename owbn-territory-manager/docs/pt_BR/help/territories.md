# Territórios

O registro de territórios, com o lugar, o detentor e as crônicas ou escritórios ligados a cada um.

## Quem pode usar

Administradores do site, e o Coordenador de Membership, os subcoordenadores e a equipe de Membership.

## Como chegar

wp-admin em chronicles.owbn.net → **OWBN Territory** → **All Territories** (a tela se chama **Territories**).

## A tela

- **Add New Territory** ao lado do título.
- **Search Territories** - procura nos títulos, na região, no local e no detalhe, em **Owner** e nos slugs ligados.
- Uma linha por território: o título, depois **Countries**, **Region**, **Location**, **Detail**, **Owner** e **Slugs** (as crônicas e escritórios ligados). Clique em **Region**, **Location** ou **Owner** para ordenar por eles.
- Clique num título para abri-lo, veja [Editar um território](territory-edit.md).
- **Bulk actions** → **Edit** muda as crônicas e escritórios ligados de todos os territórios marcados.

## Tarefas comuns

### Achar um território

1. Digite um lugar, um detentor ou um slug na caixa de busca.
2. Clique em **Search Territories**.

### Passar vários territórios a um novo detentor

1. Marque os territórios.
2. Escolha **Edit** em **Bulk actions** e clique em **Apply**.
3. Escolha as novas crônicas ou escritórios, e marque **Replace existing slugs (uncheck to skip)**.
4. Clique em **Update**.

## Bom saber

- A edição em massa substitui os vínculos de todos os territórios marcados; ela não acrescenta um aos vínculos que já existem. Para isso, use [Editar um território](territory-edit.md).
- As edições em massa ficam registradas no **Change History** de cada território.
- A edição em massa não muda o nome em **Owner**. Atualize-o em cada território.

## Solução de problemas

- **A edição em massa não mudou nada.** **Replace existing slugs (uncheck to skip)** não estava marcado.
- **Um território não aparece na busca.** Procure por uma palavra, não pelo título inteiro: "Riverside" em vez de "United States > Ohio > Riverside".

## Relacionados

- [Editar um território](territory-edit.md)
- [Import / Export](import-export.md)
- [Visão geral do OWBN Territory Manager](../overview.md)
