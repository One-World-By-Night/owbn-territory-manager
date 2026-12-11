# Configurações do Territory Manager

Os padrões de país que o importador usa, e os lugares extras que toda lista de países oferece.

## Quem pode usar

Administradores do site, e o Coordenador de Membership, os subcoordenadores e a equipe de Membership. Só os administradores do site veem **Proposer roles** e **Approver roles**.

## Como chegar

wp-admin → **OWBN Territory** → **Settings**.

## A tela

- Uma nota dizendo que os outros sites leem os territórios pelo gateway do OWBN Core; os administradores do site também veem **Go to OWBN Client Settings**.
- **Import Defaults**
  - **Default Country** - dado a uma linha importada sem país.
  - **Unknown Country Code** - dado a um nome de país importado que não combina com nenhum país.
- **Territory changes**
  - **Proposer roles** - os papéis do AccessSchema, um por linha, que podem propor mudanças. Vazio significa a equipe e os subcoordenadores de Membership, que também são aprovadores e por isso mudam os territórios direto.
  - **Approver roles** - os papéis que podem aprová-las, além dos administradores do site. Vazio significa o Coordenador de Membership, os subcoordenadores e a equipe de Membership.
  - **Email for waiting changes** - para onde vai o aviso quando uma mudança espera. Vazio usa o endereço do próprio escritório de Membership.
- **Custom Country / Location Entries** - lugares que não são países, como Virtual ou Online, cada um com **Code** e **Name**. **+ Add Entry** acrescenta um; **Remove** tira um. Eles aparecem em toda lista de países.
- **Save Changes**.

## Tarefas comuns

### Acrescentar um lugar que não é país

1. Em **Custom Country / Location Entries**, clique em **+ Add Entry**.
2. Dê um **Code** curto, como `VR`, e um **Name**, como Virtual.
3. Clique em **Save Changes**.

## Bom saber

- **Worldwide** (`WW`) e **Custom/Other** (`ZZ`) estão sempre lá.
- Tirar uma entrada própria deixa os territórios que a usam mostrando só o código, em vez de um nome.

## Solução de problemas

- **Sem a página Settings.** Ela é para os administradores do site e o escritório de Membership.

## Relacionados

- [Import / Export](import-export.md)
- [Editar um território](territory-edit.md)
- [Visão geral do OWBN Territory Manager](../overview.md)
