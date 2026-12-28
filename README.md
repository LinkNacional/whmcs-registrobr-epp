# Módulo Registro.br para WHMCS — registro de domínios .br via EPP

Módulo **registrar** (registrador) para **WHMCS 9+ / PHP 8.3+** que integra a registro e o gerenciamento de domínios **.br** diretamente com o **Registro.br (NIC.br)** usando o protocolo **EPP** (Extensible Provisioning Protocol) e **RDAP** para consulta de disponibilidade.

> Fork mantido pela [LinkNacional](https://github.com/LinkNacional) a partir do repositório oficial [registrobr/whmcs-registrobr-epp](https://github.com/registrobr/whmcs-registrobr-epp). Enquanto os PRs no upstream não são revisados, as correções e releases são publicados aqui: [Releases do fork](https://github.com/LinkNacional/whmcs-registrobr-epp/releases).

- Release atual: [v8-lkn.2](https://github.com/LinkNacional/whmcs-registrobr-epp/releases/tag/v8-lkn.2)
- Roadmap e estado das pendências: [issue #6](https://github.com/LinkNacional/whmcs-registrobr-epp/issues/6)

---

## Sumário

- [Visão geral](#visão-geral)
- [Recursos](#recursos)
- [Requisitos](#requisitos)
- [Instalação](#instalação)
- [Configuração no WHMCS](#configuração-no-whmcs)
- [TLDs suportados e preços](#tlds-suportados-e-preços)
- [Campos adicionais (CPF/CNPJ)](#campos-adicionais-cpfcnpj)
- [Como funciona o registro de domínio](#como-funciona-o-registro-de-domínio)
- [Monitoramento de saldo e alertas](#monitoramento-de-saldo-e-alertas)
- [EPP Poll e tickets automáticos](#epp-poll-e-tickets-automáticos)
- [Hooks registrados](#hooks-registrados)
- [Correções incluídas neste fork](#correções-incluídas-neste-fork)
- [Solução de problemas](#solução-de-problemas)
- [Contribuindo](#contribuindo)
- [Licença e marcas](#licença-e-marcas)

---

## Visão geral

Com este módulo o WHMCS passa a registrar, renovar, consultar e excluir domínios **.br** sem sair do painel. A comunicação é feita direto com o EPP do Registro.br usando certificado `.pem` e credenciais de provedor (Provider ID + senha), tanto em **produção** (`epp.registro.br`) quanto em **homologação/OT&E** (`beta.registro.br`).

Além do ciclo de vida do domínio, o módulo cobre:

- consulta de disponibilidade via **RDAP**;
- gerenciamento de **nameservers** (incluindo os automáticos `*.auto.dns.br`);
- gerenciamento de **contatos** (titular/organização `brorg` e contatos técnicos);
- processamento de **EPP Poll** pelo cron do WHMCS, com criação opcional de tickets;
- **monitoramento de saldo** de créditos do provedor via EPP Poll, com widget no dashboard e alertas de saldo baixo;
- campos adicionais de **CPF/CNPJ** por TLD, com máscara no carrinho.

---

## Recursos

### Ciclo de vida do domínio
- **Registro (`RegisterDomain`)**: cria o domínio via EPP, com dados do titular/organização (`brorg:create`), contatos e nameservers.
- **Renovação (`RenewDomain`)**: renova pelo período (`regperiod`) do pedido de renovação no WHMCS.
- **Exclusão (`RequestDelete`)**: solicita exclusão do domínio no Registro.br.
- **Sincronização (`Sync`)**: consulta o domínio no EPP (`domain:info`) e atualiza status/vencimento no WHMCS.
- **Status pendentes (EPP 1001)**: quando o Registro.br devolve `1001` (criação pendente, aguardando pagamento/liberação), o módulo trata como **`pendingCreate`** e **não** marca o domínio como ativo — grava notas no domínio, no cliente e no pedido.
- **Proteção de provedor**: alterações de contato só são permitidas no domínio quando o provedor logado é o provedor designado do domínio.

### Disponibilidade
- Consulta via **RDAP** (`https://rdap.registro.br/domain/` e `https://rdap.beta.registro.br/domain/` em TestMode Beta).
- Regras: `404` → disponível; `200` com `nameservers` → registrado; `200` sem `nameservers` → reservado; outro retorno → desconhecido.
- Fallback via `DomainWhois` do WHMCS (whois.json) para TLDs não-BR da lista.

### Nameservers
- Leitura e gravação de nameservers no EPP (`domain:info` / `domain:update`).
- Suporte ao DNS automático do Registro.br (`*.auto.dns.br`).
- Opção **Hide Registro.br Auto DNS** para esconder os nameservers automáticos no painel do cliente.

### Contatos
- Preenchimento dos dados do contato a partir do bloco de **organização (`brorg:info`)**, com fallback campo a campo quando o `contact:info` voltar vazio (endereço, estado, CEP, telefone e e-mail).
- Envio de **CPF/CNPJ no formato canônico** exigido pelo EPP (CPF numérico; CNPJ numérico e **CNPJ alfanumérico** do novo formato).
- Validação de CPF/CNPJ (`isCpfValid.php`, `isCnpjValid.php`), incluindo CNPJ alfanumérico (12 posições `[0-9A-Z]` + 2 DVs).

### Operação e suporte
- **EPP Poll** processado no hook `AfterCronJob` (sem cron extra): consome a fila de mensagens do Registro.br.
- **Tickets automáticos** a partir das mensagens de poll (configurável), com opção de disparar os e-mails de ticket do WHMCS.
- **Monitor de saldo**: lê `creditBalance`/`depositValue` das mensagens de poll, calcula estado `OK`/`LOW`/`EMPTY` com base no limite configurado, detecta crédito insuficiente (EPP 2104) e exibe widget no dashboard do admin.
- **Alerta de saldo baixo** com código Pix Copia e Cola configurável e QR Code opcional (API externa).
- **Sincronização de TLDs** com widget de status no dashboard.

### Interface e idioma
- Mensagens em **English** ou **Portuguese** (configurável).
- Máscara dinâmica de CPF/CNPJ no carrinho (`cart.php?a=confdomains`).

---

## Requisitos

| Item | Requisito |
|---|---|
| WHMCS | **9+** (testado em WHMCS 9.1.x) |
| PHP | **8.3+** |
| ionCube | Loader conforme exigido pelo WHMCS |
| SSL/TLS | Comunicação de saída para `epp.registro.br` e `beta.registro.br` |
| Firewall | Liberar **TCP 443** e **TCP 700** para `registro.br`, `epp.registro.br` e `beta.registro.br` |
| Relógio | Servidor com data/hora sincronizadas (NTP recomendado) |
| Ambiente | Recomendado VPS/dedicado (o módulo usa EPP/certificado e o processo de instalação pode precisar de shell) |

Credenciais necessárias: **Provider ID** numérico e **senha EPP** (fornecidos pelo Registro.br), além do **certificado `.pem` de produção** e sua **passphrase**.

---

## Instalação

### Opção 1 — pacote do release (recomendado)

1. Baixe o zip em [Releases do fork](https://github.com/LinkNacional/whmcs-registrobr-epp/releases).
2. Faça **backup** da pasta atual do módulo:
   ```sh
   cp -a /caminho/do/whmcs/modules/registrars/registrobr /caminho/do/whmcs/modules/registrars/registrobr.bak-$(date +%Y%m%d)
   ```
3. Extraia o conteúdo do zip na **raiz do WHMCS** (o pacote já contém `modules/registrars/registrobr/...`).
4. Ajuste permissões conforme o padrão do seu servidor (mesmo dono do restante do WHMCS).
5. Limpe o cache de templates do WHMCS (`templates_c`).
6. Valide a sintaxe com o PHP do site:
   ```sh
   php -l modules/registrars/registrobr/registrobr.php
   ```
7. Siga para a [Configuração no WHMCS](#configuração-no-whmcs).

### Opção 2 — a partir do código-fonte

```sh
git clone https://github.com/LinkNacional/whmcs-registrobr-epp.git
cp -a whmcs/modules/registrars/registrobr /caminho/do/whmcs/modules/registrars/
cd /caminho/do/whmcs/modules/registrars/registrobr && sudo ./install.sh
```

O `install.sh` gera/atualiza `resources/domains/whois.json` e `resources/domains/additionalfields.php` do WHMCS.

> **Atenção ao `install.sh`:** ele apenas **acrescenta** conteúdo (`>>`) nesses dois arquivos. Se você já tem entradas `.br` no `whois.json` ou já rodou o instalador antes, revise o arquivo para não deixar entradas duplicadas e faça backup antes. (Pendência registrada na issue #89 do milestone.)
>
> O `whois.json` gerado usa hoje o endpoint antigo `avail/raw` do Registro.br; a consulta de disponibilidade pelo **Lookup Provider** já usa RDAP e não depende desse arquivo. A migração do `whois.json` para RDAP está no [roadmap (issue #6)](https://github.com/LinkNacional/whmcs-registrobr-epp/issues/6).

---

## Configuração no WHMCS

Acesse **Admin → Setup → Registrars** (ou *Sysadmin → Registrar Registrars*), localize **Registro.br**, clique em **Configure** e preencha:

### Credenciais e ambiente
| Campo | Descrição |
|---|---|
| **ProdUsername** | Provider ID numérico de **produção** |
| **ProdPassword** | Senha EPP de **produção** |
| **ProdCertificate** | Caminho absoluto do certificado `.pem` de produção no servidor |
| **ProdPassphrase** | Passphrase do certificado de produção |
| **BetaUsername** | Provider ID numérico do **Beta (OT&E)** |
| **BetaPassword** | Senha EPP do Beta (OT&E) |
| **TestMode** | `Beta` → conecta em `beta.registro.br`; `Prod` → conecta em `epp.registro.br` |

> Senhas, usuário e passphrase podem conter `&`, `<`, `>`, aspas etc. — o módulo decodifica as entidades HTML que o WHMCS entrega nesses campos.

### Preços e TLDs
| Campo | Descrição |
|---|---|
| **firstyearprice** | Preço do 1º ano do registro (padrão `40.00`) |
| **renewalprice** | Preço da renovação/anos adicionais (padrão `40.00`) |
| **ReprovisionTLDs** | `Yes` força reprovisionar os TLDs `.br` no WHMCS (necessário para atualizar preços); `Unconfigured` / `No` mantém |

### Contatos e tickets
| Campo | Descrição |
|---|---|
| **TechC** | Handle do contato técnico usado em novos registros (vazio → usa o titular) |
| **TechDept** | Departamento de suporte usado como técnico |
| **FinanceDept** | Departamento de suporte financeiro |
| **PollTicketsEnabled** | `Yes` cria tickets de suporte a partir das mensagens de EPP Poll |
| **PollTicketsEmailEnabled** | `Yes` envia os e-mails de ticket gerados pelo poll |
| **Language** | `English` ou `Portuguese` (idioma das mensagens do módulo) |
| **HideAutoDNS** | `Yes` esconde os nameservers automáticos `*.auto.dns.br` no painel do cliente |

### Monitoramento de saldo
| Campo | Descrição |
|---|---|
| **MonitorBalance** | Ativa alertas de saldo via Poll e falhas de registro no widget do dashboard |
| **BalanceWarningLimit** | Limite (R$) para considerar **SALDO BAIXO**; use o mesmo valor de *Limite máximo para aviso de crédito* do painel do Registro.br (padrão `300`) |
| **PixCopiaCola** | Código Pix Copia e Cola do Registro.br exibido no dashboard quando o saldo estiver baixo |
| **PixQRCodeExternal** | `Yes` desenha o QR Code via API externa; desmarcado (mais seguro) exibe apenas o botão **Copiar** |

Depois de salvar, rode o cron do WHMCS uma vez e confirme no dashboard o widget **Registro.br** (status de TLDs e saldo).

---

## TLDs suportados e preços

O módulo mantém a lista de TLDs `.br` em `TLDs.php`, dividida em:

- **Genéricos (CPF ou CNPJ)**: `.com.br`, `.net.br`, `.app.br`, `.dev.br`, `.eco.br`, `.log.br`, `.art.br`, `.ong.br`, `.tec.br` e diversos `.br` geográficos (`.rio.br`, `.sp` regionais etc.).
- **Somente CPF**: `.blog.br`, `.flog.br`, `.vlog.br`, `.wiki.br`, `.adm.br`, `.adv.br`, `.arq.br`, `.ato.br`, `.bib.br`, `.bio.br`, `.bmd.br`, `.cim.br`, `.cng.br`, `.cnt.br`, `.coz.br`, `.des.br`, `.det.br`, `.ecn.br`, `.enf.br`, `.eng.br`, `.eti.br`, `.fnd.br`, `.fot.br`, `.fst.br`, `.geo.br`, `.ggf.br`, `.jor.br`, `.lel.br`, `.mat.br`, `.med.br`, `.mus.br`, `.not.br`, `.ntr.br`, `.odo.br`, `.ppg.br`, `.pro.br`, `.psc.br`, `.qsl.br`, `.rep.br`, `.slg.br`, `.taxi.br`, `.teo.br`, `.trd.br`, `.vet.br`, `.zlg.br`.
- **Somente CNPJ**: `.agr.br`, `.esp.br`, `.etc.br`, `.far.br`, `.imb.br`, `.ind.br`, `.inf.br`, `.radio.br`, `.rec.br`, `.srv.br`, `.tmp.br`, `.tur.br`, `.tv.br`.

TLDs com exigência de documentação/eligibilidade (`.br`, `.am.br`, `.coop.br`, `.fm.br`, `.g12.br`, `.gov.br`, `.mil.br`, `.org.br`, `.psi.br`, `.b.br`, `.def.br`, `.jus.br`, `.leg.br`, `.mp.br`, `.tc.br`) e `.emp.br` (exige MoU) e `.nom.br` (restrição de duplo ponto) **não** entram na lista automática.

---

## Campos adicionais (CPF/CNPJ)

O arquivo `additionalfields.php` adiciona, por TLD, o campo de documento exigido no checkout:

- TLDs genéricos → **CPF ou CNPJ**
- TLDs exclusivos de pessoa física → **CPF**
- TLDs exclusivos de pessoa jurídica → **CNPJ**

No carrinho (`cart.php?a=confdomains`), um hook aplica a **máscara** `NNN.NNN.NNN-NN` (CPF) ou `NN.NNN.NNN/NNNN-NN` (CNPJ) conforme o número de dígitos digitado.

### Data de nascimento (CPF)
O Registro.br exige a **data de nascimento do titular** na criação de domínios quando o documento é **CPF** (`<brdomain:organization>CPF AAAA-MM-DD</brdomain:organization>`). O módulo adiciona o campo **Data de nascimento** (formato `DD/MM/AAAA`):

- TLDs **só CPF** e genéricos: campo aparece no carrinho; no genérico ele só é exigido quando o documento digitado tem 11 dígitos (CPF). TLDs de CNPJ não pedem data.
- No `cart.php?a=confdomains`, o hook do módulo mostra/exige o campo quando o CPF é digitado, aplica a máscara `DD/MM/AAAA` e o esconde quando é CNPJ.
- Sem data válida com CPF, o registro é bloqueado antes de chamar o EPP com a mensagem `birthdaterequired`.

> Em WHMCS 9, os campos adicionais do domínio são lidos de `resources/domains/additionalfields.php` (arquivo de override — não editar `dist.additionalfields.php`). Se o seu WHMCS já tem os campos `.br` definidos no `dist` e você não quer rodar o `install.sh` inteiro (duplicaria os campos de CPF/CNPJ), adicione apenas o campo **Data de nascimento** no override para os TLDs de CPF e genéricos.

Quando o EPP devolver `organization` como `CPF AAAA-MM-DD` (ex.: em `domain:info`/`brorg:info`), o módulo separa documento e data antes de validar/mascarar (não quebra a tela de contatos).

---

## Como funciona o registro de domínio

1. O cliente informa o domínio, o **CPF/CNPJ** e a **data de nascimento** (quando CPF) no carrinho.
2. Na ativação do pedido, o WHMCS chama o módulo (`RegisterDomain`).
3. O módulo autentica no EPP, consulta/cria a **organização** (`brorg:info` / `brorg:create`), associa os contatos e envia `domain:create` com os nameservers (e, para CPF, `<brdomain:organization>CPF AAAA-MM-DD</brdomain:organization>`).
4. Se o Registro.br responder `1000` → domínio registrado normalmente.
5. Se responder **`1001`** (pendente) → o domínio fica como **`pendingCreate`**, com notas no domínio, no cliente e no pedido; o WHMCS **não** considera o domínio ativo até a confirmação (que chega pelo EPP Poll).
6. Mensagens do Registro.br (confirmações, pendências, crédito) chegam pela fila **EPP Poll**, processada pelo cron do WHMCS no hook `AfterCronJob`, e podem virar **tickets de suporte**.

---

## Monitoramento de saldo e alertas

- O EPP Poll do Registro.br traz o saldo de créditos (`creditBalance`) e depósitos (`depositValue`).
- O módulo grava o saldo e a data da leitura e calcula o estado:
  - **OK**: saldo ≥ limite configurado
  - **LOW**: saldo abaixo de `BalanceWarningLimit`
  - **EMPTY**: sem créditos (inclui resposta EPP **2104** — crédito insuficiente)
- O widget do dashboard mostra o estado, o saldo atualizado e permite copiar o **Pix Copia e Cola** (com QR Code opcional).
- Falhas recentes de registro/renovação por falta de crédito também aparecem no widget.

> O `BalanceWarningLimit` deve ser o mesmo valor configurado no painel do Registro.br em *Limite máximo para aviso de crédito*.

---

## EPP Poll e tickets automáticos

- Execução: hook **`AfterCronJob`** — roda junto com o cron padrão do WHMCS, não é necessário cron adicional.
- Consome todas as mensagens da fila do provedor (até `1300` = fila vazia) e registra em log de módulo (`logModuleCall`).
- Para cada mensagem relevante, cria ticket no departamento configurado (quando `PollTicketsEnabled = Yes`) e pode enviar o e-mail de ticket (`PollTicketsEmailEnabled`).
- **Dica:** em produção, mantenha o *Module Log* habilitado em **Setup → System Settings → Logging** para diagnóstico — o módulo usa `logModuleCall` (com as senhas do módulo ocultadas) para registrar poll, erros de login e falhas de cobrança.

---

## Hooks registrados

| Hook | Função |
|---|---|
| `AdminHomeWidgets` | Adiciona o widget do Registro.br (status de TLDs/saldo) no dashboard do admin |
| `AfterCronJob` | Processa a fila **EPP Poll** (tickets, saldo, notificações) |
| `ClientAreaFooterOutput` | Aplica a máscara de CPF/CNPJ em `cart.php?a=confdomains` |

---

## Correções incluídas neste fork

Resumo do que está no release [v8-lkn.2](https://github.com/LinkNacional/whmcs-registrobr-epp/releases/tag/v8-lkn.2) (base `c31040b`):
- **Data de nascimento para CPF**: `RegisterDomain` exige a data (DD/MM/AAAA) e envia `<brdomain:organization>CPF AAAA-MM-DD</brdomain:organization>`; bloqueia antes do EPP quando CPF sem data válida; `GetContactDetails`/`SaveContactDetails` separam documento e data de `organization`.
- **CNPJ alfanumérico**: `isCnpjValid` aceita o novo formato (12 posições `[0-9A-Z]` + 2 DVs numéricos, cálculo `ord()-48`), `isCpfValid` rejeita letras, helpers de documento preservam letras no `contactIDDigits`.
- **Limpeza**: removido código legado não usado (`taxpayerID` do poll, `validateCPF`/`validateCNPJ`).

Resumo do que já estava no release [v8-lkn.1](https://github.com/LinkNacional/whmcs-registrobr-epp/releases/tag/v8-lkn.1) (base `f6db48f`):

- **Credenciais com caracteres especiais (upstream #99)**: `html_entity_decode` em `ProdPassphrase`, `ProdPassword`, `ProdUsername`, `BetaPassword`, `BetaUsername` e `_registrobr_Selector()` — resolve falha do tipo `bad decrypt` / erro de autenticação EPP com `&`, `<`, `>`, aspas.
- **EPP 1001 ≠ sucesso**: criação pendente tratada como `pendingCreate`, com notas em domínio/cliente/pedido.
- **Monitoramento de saldo via EPP Poll**: leitura de `creditBalance`/`depositValue`, estado `OK`/`LOW`/`EMPTY`, detecção de `2104`, widget no dashboard e recálculo pelo limite configurado no WHMCS.
- **Contatos .br**: prefill pelo bloco da organização (`brorg`) e guarda de provedor no save.
- **Correções pontuais**: BOM em `isCnpjValid.php`, remoção de chamada fatal `_registrobr_getTickets`, CPF/CNPJ em formato canônico.

Itens ainda pendentes do milestone 2 do upstream estão listados na [issue #6](https://github.com/LinkNacional/whmcs-registrobr-epp/issues/6) — sem prazo definido; o módulo **já pode ser usado em produção**.

---

## Solução de problemas

**Domínio .br com CPF ficou pendente / erro de data de nascimento**
O Registro.br passou a exigir a data de nascimento do titular do CPF na criação do domínio. Verifique se o campo **Data de nascimento** está disponível no checkout (em WHMCS 9: `resources/domains/additionalfields.php`) e se o pedido foi feito após a atualização para esta versão do módulo. Pedidos anteriores à atualização não têm a data gravada; os valores do perfil do cliente não são usados automaticamente.

**`bad decrypt` ou falha de login EPP com senha contendo `&`, `<`, `>`**
Atualize para o release `v8-lkn.1` ou mais recente (correção do upstream #99).

**Domínio ficou `pendingCreate` e o cliente está aguardando**
Verifique o saldo de créditos do provedor no painel do Registro.br e o ticket gerado pelo poll. Criações `1001` só são concluídas quando o pagamento/ticket é processado no Registro.br; o módulo não marca o domínio como ativo antes disso.

**Erro 2104 (crédito insuficiente)**
Recarregue o saldo do provedor no Registro.br e reprocesse a operação. Ative `MonitorBalance` para ser avisado antes.

**Erro de conexão EPP**
Confirme: `TestMode` correto (`Prod`/`Beta`), portas TCP 443 e 700 liberadas para `epp.registro.br` / `beta.registro.br`, relógio do servidor sincronizado e certificado/passphrase corretos (caminho absoluto em `ProdCertificate`).

**Disponibilidade retorna `unknown`**
Verifique se o domínio tem TLD na lista de suportados, se a consulta RDAP está liberada (HTTPS de saída) e, para TLDs fora do `.br`, se o `whois.json` está configurado.

**Ticket de poll duplicado ou ausente**
Revise `PollTicketsEnabled`, `PollTicketsEmailEnabled`, o departamento configurado e se o cron do WHMCS está rodando. O processamento ocorre no `AfterCronJob`.

**Tela de contatos vazia na edição do domínio**
Atualize para `v8-lkn.1` (prefill pelo bloco `brorg`).

---

## Contribuindo

- **Bugs em produção**: abra uma issue no fork com versão do WHMCS/PHP, trecho do log (module log) e passo a passo para reproduzir.
- **Pull requests**: envie contra a branch `master` do fork, um item por PR, com cenário de teste descrito. Preferencialmente rode `php -l` nos arquivos alterados.
- **PRs no upstream**: o repositório oficial [registrobr/whmcs-registrobr-epp](https://github.com/registrobr/whmcs-registrobr-epp) segue como referência; correções também são propostas lá (PR #101) para o caso de o projeto ser retomado.

---

## Licença e marcas

- **Licença**: GNU General Public License v3.0 (`LICENSE`).
- Este módulo é fornecido **sem garantias**; use por sua conta e risco.
- **NIC.br**, **Registro.br** e o logo do Registro.br são marcas do NIC.br. O uso desses nomes neste projeto é descritivo (fair use) e **não** implica endosso do NIC.br/Registro.br.

## Créditos

- NIC.br / Registro.br — autores originais do módulo.
- Todos os contribuidores listados em [graphs/contributors](https://github.com/registrobr/whmcs-registrobr-epp/graphs/contributors).
- [LinkNacional](https://www.linknacional.com) — manutenção do fork, correções e releases.
