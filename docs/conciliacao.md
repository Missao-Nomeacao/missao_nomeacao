# Conciliação de edital

Teste em que o aluno compara o concurso atual com até três novos e recebe uma orientação: continuar, conciliar, fazer um depois do outro ou mudar.

- **Admin:** `/admin/conciliacao` (base de editais) e `/admin/conciliacao/resultados` (link dos alunos e resultados).
- **Aluno:** página estática no repositório do site (`public/conciliacao-de-editais`), em `https://missaonomeacao.com.br/conciliacao-de-editais/`. Não tem login: o link leva o código, enviado no cabeçalho `X-Conciliacao-Codigo` para `GET /api/conciliacao` e `POST /api/conciliacao/resultados`. Sem código definido, o teste fica fechado.
- **Dados:** `conciliacao_editais` (um JSON por cargo) e `conciliacao_resultados`. Regras e código ficam em `configuracoes` (`conciliacao.regras`, `conciliacao.codigo`).
- **Tela:** `public/conciliacao-app/conciliacao.js`, sem build. O mesmo arquivo é copiado para o site. As regras de decisão estão em `avalia()` e o texto em `relatorio()`.

A base entra por planilha da Tutory (.xlsx) ou pelo arquivo .json do protótipo. **Não commite esse arquivo:** o conteúdo das planilhas é material da mentoria. No servidor não há leitura de PDF por IA; o cruzamento de uma planilha nova usa os temas já cadastrados e a semelhança do texto.
