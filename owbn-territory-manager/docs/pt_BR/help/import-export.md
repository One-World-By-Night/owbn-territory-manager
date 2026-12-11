# Import / Export

Trazer territórios de um arquivo, ou levá-los para fora como planilha.

## Quem pode usar

Administradores do site, e o Coordenador de Membership, os subcoordenadores e a equipe de Membership.

## Como chegar

wp-admin em chronicles.owbn.net → **OWBN Territory** → **Import / Export**.

## A tela

**Import Territories**

- **File** - um CSV com as colunas Country, Region, Location, Detail, Description, Owner, Slug, UpdateDate e UpdateUser, ou uma exportação JSON do antigo site em Drupal.
- **Slug behavior on update** - quando uma linha combina com um território que já existe: **Merge slugs with existing (default)** soma os slugs da linha aos vínculos dele, **Replace slugs entirely** os substitui.
- **Dry run (validate without importing)** - confere o arquivo e relata o que aconteceria, sem mudar nada.
- **Import Territories**.
- Os resultados: **Total**, **Created**, **Updated**, **Skipped**, **Errors** e **Warnings**, com o problema de cada linha.
- **Expected Formats** - as colunas do CSV e os campos do JSON.

**Export Territories**

- **Filter by Slug(s)** - slugs separados por vírgula, ou padrões como `coordinator/**`.
- **Export All** ou **Export Slug(s)** - baixa um CSV no formato da importação.

## Tarefas comuns

### Importar um arquivo

1. Escolha o **File**.
2. Escolha o **Slug behavior on update**.
3. Marque **Dry run (validate without importing)** e clique em **Import Territories**.
4. Leia os resultados. Corrija o arquivo se algo foi pulado ou saiu errado.
5. Desmarque **Dry run (validate without importing)** e importe de novo.

### Exportar os territórios de uma crônica

1. Digite o slug dela em **Filter by Slug(s)**.
2. Clique em **Export Slug(s)**.

## Bom saber

- Uma linha combina com um território existente quando país, região, local e detalhe são todos iguais. A combinação atualiza a descrição, o detentor, os vínculos e as datas desse território; o resto vira território novo.
- Uma linha sem país, região ou local é pulada.
- Um nome de país que o importador não conhece vira o **Unknown Country Code** das [Configurações do Territory Manager](settings.md), com um aviso.
- As atualizações feitas por uma importação ficam registradas no **Change History** de cada território, em nome de quem a rodou.

## Solução de problemas

- **"Unsupported file type: … Use CSV or JSON."** Salve a planilha como CSV.
- **Muitas linhas puladas.** Elas não têm dados de lugar. O teste (dry run) as lista pelo número da linha.
- **Os países entraram como Custom/Other.** Os nomes não foram reconhecidos. Corrija no arquivo, ou em cada território depois.

## Relacionados

- [Territórios](territories.md)
- [Configurações do Territory Manager](settings.md)
- [Solução de problemas do Territory Manager](troubleshooting.md)
