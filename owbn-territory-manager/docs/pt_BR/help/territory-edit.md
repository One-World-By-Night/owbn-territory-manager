# Editar um território

Um território: o lugar, quem o detém, as crônicas ou escritórios a que está ligado e como foi aprovado.

## Quem pode usar

Administradores do site, e o Coordenador de Membership, os subcoordenadores e a equipe de Membership.

## Como chegar

wp-admin em chronicles.owbn.net → **OWBN Territory** → **All Territories** → clique no território, ou em **Add New Territory**.

## A tela

- **Title** - deixado vazio num território novo, ele é preenchido com os países, a região e o local ao salvar, como "United States > Ohio > Riverside".
- O editor sob o título - os detalhes da aprovação: como e quando o território foi aprovado. O diretório os mostra a todos.
- **Territory Details**, abaixo do editor. Se estiver recolhido, clique em **Meta Boxes** no pé da tela.
  - **Countries** - um ou mais. **Worldwide** é para um território que não se prende a um país.
  - **Region** - um estado, província ou área.
  - **Location** - uma cidade, condado ou lugar com nome.
  - **Detail** - algo mais estreito, como um bairro ou um prédio.
  - **Owner** - o nome do detentor como aparece no diretório: a crônica ou o escritório.
  - **Linked Slugs** - as crônicas e escritórios a que o território pertence. Digite para procurar.
- **Change History**, na barra lateral à direita - cada mudança no lugar, no detentor ou nos vínculos, da mais nova para a mais antiga, com quem fez e quando.
- **Revisions** - versões anteriores do título e dos detalhes da aprovação.

## Tarefas comuns

### Acrescentar um território

1. Clique em **Add New Territory**.
2. Preencha **Countries**, **Region** e **Location**, e **Detail** se precisar.
3. Preencha **Owner** e escolha os **Linked Slugs**.
4. Escreva os detalhes da aprovação no editor.
5. Clique em **Publish**.

### Passar um território a outra crônica

1. Mude **Owner** e **Linked Slugs**.
2. Acrescente aos detalhes da aprovação uma linha dizendo quando e como ele mudou de mãos.
3. Clique em **Update**.

## Bom saber

- Um território é identificado pelo país, região, local e detalhe juntos; dois territórios não devem ter os quatro iguais.
- O **Change History** guarda as últimas 50 mudanças de um território.
- Os detalhes da aprovação são públicos.

## Solução de problemas

- **Linked Slugs é uma caixa de texto simples.** Este site não tem dados de crônicas e coordenadores para procurar. Digite os slugs separados por vírgulas, ou ligue os dados em **OWBN Core** → **Settings**.
- **Um país não está na lista.** Acrescente-o em **Custom Country / Location Entries** nas [Configurações do Territory Manager](settings.md).

## Relacionados

- [Territórios](territories.md)
- [O diretório de territórios](directory.md)
- [Solução de problemas do Territory Manager](troubleshooting.md)
