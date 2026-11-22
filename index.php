<?php
session_start();

// Demonstração: consumo de um Web Service (ViaCEP) usando PHP e XML.
function consultarEnderecoPorCep(string $cep): array
{
    $cep = preg_replace('/\D/', '', $cep);

    if (strlen($cep) !== 8) {
        return ['ok' => false, 'mensagem' => 'Informe um CEP com exatamente 8 números.', 'dados' => null];
    }

    $url = "https://viacep.com.br/ws/{$cep}/xml/";
    $contexto = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 8,
            'ignore_errors' => true,
            'header' => "User-Agent: Apresentacao-WebServices-ETEC/1.0\r\n"
        ],
        'ssl' => [
            'verify_peer' => true,
            'verify_peer_name' => true
        ]
    ]);

    $resposta = @file_get_contents($url, false, $contexto);
    if ($resposta === false) {
        return ['ok' => false, 'mensagem' => 'Não foi possível conectar ao ViaCEP. Verifique sua internet e tente novamente.', 'dados' => null];
    }

    libxml_use_internal_errors(true);
    $xml = simplexml_load_string($resposta);
    libxml_clear_errors();

    if ($xml === false) {
        return ['ok' => false, 'mensagem' => 'O serviço respondeu, mas não foi possível interpretar o XML recebido.', 'dados' => null];
    }

    if (isset($xml->erro) && (string)$xml->erro === 'true') {
        return ['ok' => false, 'mensagem' => 'CEP não encontrado. Confira o número informado.', 'dados' => null];
    }

    return [
        'ok' => true,
        'mensagem' => 'Endereço localizado! Os campos foram preenchidos com a resposta do Web Service.',
        'dados' => [
            'cep' => (string)($xml->cep ?? ''),
            'logradouro' => (string)($xml->logradouro ?? ''),
            'complemento' => (string)($xml->complemento ?? ''),
            'bairro' => (string)($xml->bairro ?? ''),
            'cidade' => (string)($xml->localidade ?? ''),
            'estado' => (string)($xml->uf ?? '')
        ]
    ];
}

function h(?string $valor): string
{
    return htmlspecialchars($valor ?? '', ENT_QUOTES, 'UTF-8');
}

if (!isset($_SESSION['form_demo'])) {
    $_SESSION['form_demo'] = [
        'nome' => '', 'cep' => '', 'logradouro' => '', 'numero' => '',
        'complemento' => '', 'bairro' => '', 'cidade' => '', 'estado' => ''
    ];
}
if (empty($_SESSION['csrf_demo'])) {
    $_SESSION['csrf_demo'] = bin2hex(random_bytes(24));
}

$cadastro = $_SESSION['form_demo'];
$aviso = null;
$tipoAviso = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['buscar_cep'])) {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($_SESSION['csrf_demo'], $token)) {
        $aviso = 'Não foi possível validar o envio. Atualize a página e tente novamente.';
        $tipoAviso = 'error';
    } else {
        $cadastro['nome'] = trim((string)($_POST['nome'] ?? ''));
        $cadastro['cep'] = trim((string)($_POST['cep'] ?? ''));
        $cadastro['numero'] = trim((string)($_POST['numero'] ?? ''));
        $cadastro['complemento'] = trim((string)($_POST['complemento'] ?? ''));

        $resultado = consultarEnderecoPorCep($cadastro['cep']);
        $aviso = $resultado['mensagem'];
        $tipoAviso = $resultado['ok'] ? 'success' : 'error';

        if ($resultado['ok']) {
            $cadastro = array_merge($cadastro, $resultado['dados']);
        }
        $_SESSION['form_demo'] = $cadastro;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['limpar_demo'])) {
    $_SESSION['form_demo'] = [
        'nome' => '', 'cep' => '', 'logradouro' => '', 'numero' => '',
        'complemento' => '', 'bairro' => '', 'cidade' => '', 'estado' => ''
    ];
    $cadastro = $_SESSION['form_demo'];
    $aviso = 'Demonstração limpa. Faça uma nova consulta quando quiser.';
    $tipoAviso = 'success';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Apresentação interativa sobre Web Services, seus conceitos e uma demonstração prática com PHP e ViaCEP.">
    <title>Web Services | Apresentação técnica</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="reading-progress" id="readingProgress"></div>
<header class="topbar">
    <a class="brand" href="#inicio" aria-label="Ir ao início">
        <span class="brand-mark">WS<span>.</span></span>
        <span class="brand-copy">APRESENTAÇÃO TÉCNICA<small>DESENVOLVIMENTO WEB III</small></span>
    </a>
    <button class="menu-toggle" id="menuToggle" aria-label="Abrir menu" aria-expanded="false">☰</button>
    <nav class="nav" id="mainNav">
        <a href="#conceito">Conceito</a>
        <a href="#funcionamento">Funcionamento</a>
        <a href="#modelos">Modelos</a>
        <a href="#pratica">Na prática</a>
        <a href="#empresa">Na empresa</a>
    </nav>
    <a class="top-cta" href="#pratica">Testar demonstração <span>↗</span></a>
</header>

<main>
    <section class="hero chapter" id="inicio" data-chapter="01">
        <div class="hero-grid"></div>
        <div class="hero-content wrap">
            <div class="eyebrow"><span class="pulse"></span> INTEGRAÇÃO ENTRE SISTEMAS</div>
            <h1>Web Services<span class="accent-dot">.</span><br><em>Sistemas que</em><br><em>conversam.</em></h1>
            <p class="hero-lead">Como aplicações diferentes trocam informações pela internet — e como essa integração pode simplificar processos dentro de uma empresa.</p>
            <div class="hero-actions">
                <a class="button button-primary" href="#conceito">Começar apresentação <span>↓</span></a>
                <a class="text-link" href="#pratica">Ir direto ao exemplo <span>↗</span></a>
            </div>
            <div class="hero-meta"><span>AGENDA 16</span><span class="meta-line"></span><span>WEB SERVICES GRATUITOS</span></div>
        </div>
        <div class="hero-visual" aria-hidden="true">
            <div class="orbit orbit-one"></div><div class="orbit orbit-two"></div>
            <div class="node node-browser"><span class="node-icon">⌘</span><b>APLICAÇÃO</b><small>Solicitação</small></div>
            <div class="node node-api"><span class="node-icon">⇄</span><b>WEB SERVICE</b><small>Integração</small></div>
            <div class="node node-data"><span class="node-icon">{ }</span><b>DADOS XML</b><small>Resposta</small></div>
            <div class="connector c-one"></div><div class="connector c-two"></div>
            <div class="floating-tag tag-http">HTTP / HTTPS</div><div class="floating-tag tag-xml">XML · JSON</div>
            <div class="hero-visual-caption">UMA REQUISIÇÃO. UMA RESPOSTA. NOVAS POSSIBILIDADES.</div>
        </div>
        <div class="scroll-cue"><span></span> ROLE PARA EXPLORAR</div>
    </section>

    <section class="section chapter" id="conceito" data-chapter="02">
        <div class="wrap">
            <div class="section-kicker">01 / ENTENDENDO A BASE</div>
            <div class="section-heading two-col">
                <h2>O que é um<br><span>Web Service?</span></h2>
                <div><p class="section-intro">É uma interface que permite que aplicações se comuniquem por uma rede, trocando informações mesmo quando foram desenvolvidas com linguagens ou tecnologias diferentes.</p><p class="muted">Na prática, um sistema solicita um serviço e outro sistema processa o pedido e devolve uma resposta. O HTTP é um dos principais protocolos usados nessa comunicação.</p></div>
            </div>
            <div class="feature-grid">
                <article class="feature-card"><span class="feature-number">01</span><div class="feature-icon">↗</div><h3>Comunicação</h3><p>Conecta aplicações por meio de uma rede, normalmente utilizando HTTP ou HTTPS.</p></article>
                <article class="feature-card featured"><span class="feature-number">02</span><div class="feature-icon">⇄</div><h3>Integração</h3><p>Permite que sistemas diferentes compartilhem dados sem precisar conhecer toda a implementação um do outro.</p></article>
                <article class="feature-card"><span class="feature-number">03</span><div class="feature-icon">⌘</div><h3>Reutilização</h3><p>Oferece funcionalidades prontas, evitando que cada aplicação tenha de desenvolver tudo do zero.</p></article>
            </div>
            <div class="callout"><span class="callout-icon">i</span><p><strong>Ideia central:</strong> em vez de reconstruir uma funcionalidade, uma aplicação pode consumir um serviço já disponível na internet.</p></div>
        </div>
    </section>

    <section class="section section-dark chapter" id="funcionamento" data-chapter="03">
        <div class="wrap">
            <div class="section-kicker light">02 / COMO A COMUNICAÇÃO ACONTECE</div>
            <div class="section-heading"><h2>Uma conversa<br><span>entre sistemas.</span></h2><p class="section-intro">O serviço recebe uma solicitação, executa uma operação e devolve dados que a aplicação poderá utilizar.</p></div>
            <div class="flow-track">
                <article class="flow-step"><span class="step-index">01</span><div class="flow-icon">▣</div><h3>Cliente</h3><p>O site ou aplicativo precisa de uma informação e inicia a solicitação.</p><span class="step-label">SOLICITA</span></article>
                <div class="flow-arrow">⟶</div>
                <article class="flow-step"><span class="step-index">02</span><div class="flow-icon">⇧</div><h3>Requisição</h3><p>Os dados são enviados pela rede, geralmente por uma requisição HTTP.</p><span class="step-label">ENVIA</span></article>
                <div class="flow-arrow">⟶</div>
                <article class="flow-step"><span class="step-index">03</span><div class="flow-icon">⚙</div><h3>Web Service</h3><p>O serviço recebe o pedido, consulta ou processa as informações.</p><span class="step-label">PROCESSA</span></article>
                <div class="flow-arrow">⟶</div>
                <article class="flow-step"><span class="step-index">04</span><div class="flow-icon">{ }</div><h3>Resposta</h3><p>Os dados retornam em um formato que a aplicação consegue interpretar.</p><span class="step-label">DEVOLVE</span></article>
            </div>
            <div class="code-strip"><span class="code-dot"></span><span>CLIENTE</span><code>GET /ws/01001000/xml/</code><span class="code-response">200 · RESPOSTA XML</span></div>
            <p class="dark-note">A comunicação também pode ocorrer nos dois sentidos: um serviço pode solicitar informações de outro e, em outro momento, atuar como provedor.</p>
        </div>
    </section>

    <section class="section chapter" id="modelos" data-chapter="04">
        <div class="wrap">
            <div class="section-kicker">03 / FORMAS DE IMPLEMENTAR</div>
            <div class="section-heading two-col"><h2>Três abordagens<br><span>importantes.</span></h2><p class="section-intro">SOAP, REST e XML-RPC são formas conhecidas de estruturar a comunicação entre aplicações. Cada uma tem características próprias.</p></div>
            <div class="model-list">
                <article class="model-row"><div class="model-name"><span class="model-symbol">S</span><div><h3>SOAP</h3><small>SIMPLE OBJECT ACCESS PROTOCOL</small></div></div><p>É um protocolo que define a troca de mensagens estruturadas em XML. Pode ser utilizado sobre HTTP e estabelece regras para a comunicação.</p><div class="model-tags"><span>XML</span><span>PADRÃO DEFINIDO</span></div></article>
                <article class="model-row"><div class="model-name"><span class="model-symbol">R</span><div><h3>REST</h3><small>REPRESENTATIONAL STATE TRANSFER</small></div></div><p>É um estilo arquitetural para serviços que utilizam recursos e operações da web. É muito associado ao HTTP e pode trabalhar com JSON, XML e outros formatos.</p><div class="model-tags"><span>HTTP</span><span>JSON / XML</span></div></article>
                <article class="model-row"><div class="model-name"><span class="model-symbol">X</span><div><h3>XML-RPC</h3><small>REMOTE PROCEDURE CALL</small></div></div><p>Permite chamar procedimentos em outro sistema por meio de mensagens XML. Foi pensado para ser simples e facilitar a troca de dados entre plataformas diferentes.</p><div class="model-tags"><span>XML</span><span>CHAMADA REMOTA</span></div></article>
            </div>
            <div class="note-box"><strong>Uma observação técnica:</strong> REST é classificado como um estilo arquitetural, enquanto SOAP é um protocolo. A Agenda 16 apresenta os três como abordagens de Web Services para facilitar a comparação.</div>
        </div>
    </section>

    <section class="section section-tint chapter" id="formatos" data-chapter="05">
        <div class="wrap split-content">
            <div><div class="section-kicker">04 / FORMATO DAS INFORMAÇÕES</div><h2>Os dados precisam<br><span>ter uma estrutura.</span></h2><p class="section-intro">Depois de receber uma resposta, a aplicação precisa interpretar os campos e seus valores. XML é um formato usado para organizar e transportar esses dados.</p><p class="muted">No exemplo da Agenda 16, o ViaCEP devolve informações como logradouro, bairro, cidade e estado dentro de elementos XML.</p></div>
            <div class="xml-card"><div class="window-bar"><span></span><span></span><span></span><small>RESPOSTA.XML</small></div><pre><code><i>&lt;?xml version="1.0"?&gt;</i>
<span>&lt;xmlcep&gt;</span>
  <b>&lt;cep&gt;</b>01001-000<b>&lt;/cep&gt;</b>
  <b>&lt;logradouro&gt;</b>Praça da Sé<b>&lt;/logradouro&gt;</b>
  <b>&lt;bairro&gt;</b>Sé<b>&lt;/bairro&gt;</b>
  <b>&lt;localidade&gt;</b>São Paulo<b>&lt;/localidade&gt;</b>
  <b>&lt;uf&gt;</b>SP<b>&lt;/uf&gt;</b>
<span>&lt;/xmlcep&gt;</span></code></pre><div class="xml-caption"><span class="live-dot"></span> EXEMPLO DE RESPOSTA XML DO VIACEP</div></div>
        </div>
    </section>

    <section class="section chapter" id="pratica" data-chapter="06">
        <div class="wrap">
            <div class="section-kicker">05 / DEMONSTRAÇÃO PRÁTICA COM PHP</div>
            <div class="section-heading two-col"><h2>Vamos testar<br><span>um Web Service?</span></h2><p class="section-intro">Nesta demonstração, o PHP consulta o ViaCEP. Digite um CEP válido e veja como o serviço retorna os dados do endereço em XML.</p></div>
            <div class="demo-layout">
                <div class="demo-panel">
                    <div class="demo-panel-head"><div><span class="live-dot"></span> AMBIENTE DE TESTE</div><span class="demo-badge">PHP + VIACEP</span></div>
                    <form method="post" action="#pratica" class="demo-form" autocomplete="on">
                        <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_demo']) ?>">
                        <label for="nome">Nome do cliente</label>
                        <input id="nome" name="nome" type="text" placeholder="Ex.: Ana Silva" value="<?= h($cadastro['nome']) ?>">
                        <div class="cep-label-row"><label for="cep">CEP para consulta</label><span>8 NÚMEROS</span></div>
                        <div class="cep-entry"><input id="cep" name="cep" type="text" inputmode="numeric" maxlength="9" placeholder="00000-000" value="<?= h($cadastro['cep']) ?>" required><button type="submit" name="buscar_cep" value="1" class="button button-primary">Buscar endereço <span>↗</span></button></div>
                        <?php if ($aviso !== null): ?>
                            <div class="notice <?= $tipoAviso === 'success' ? 'notice-success' : 'notice-error' ?>" role="status"><span><?= $tipoAviso === 'success' ? '✓' : '!' ?></span><?= h($aviso) ?></div>
                        <?php else: ?>
                            <div class="helper-text">Experimente o CEP <button type="button" class="sample-cep" data-cep="01001000">01001-000</button> para visualizar um exemplo conhecido.</div>
                        <?php endif; ?>
                        <div class="form-divider"></div>
                        <div class="form-grid">
                            <div class="field-wide"><label for="logradouro">Logradouro</label><input id="logradouro" name="logradouro" type="text" value="<?= h($cadastro['logradouro']) ?>" placeholder="Rua / Avenida" readonly></div>
                            <div><label for="numero">Número</label><input id="numero" name="numero" type="text" value="<?= h($cadastro['numero']) ?>" placeholder="Nº"></div>
                            <div><label for="complemento">Complemento</label><input id="complemento" name="complemento" type="text" value="<?= h($cadastro['complemento']) ?>" placeholder="Apto, bloco..."></div>
                            <div class="field-wide"><label for="bairro">Bairro</label><input id="bairro" name="bairro" type="text" value="<?= h($cadastro['bairro']) ?>" placeholder="Bairro" readonly></div>
                            <div><label for="cidade">Cidade</label><input id="cidade" name="cidade" type="text" value="<?= h($cadastro['cidade']) ?>" placeholder="Cidade" readonly></div>
                            <div><label for="estado">Estado</label><input id="estado" name="estado" type="text" value="<?= h($cadastro['estado']) ?>" placeholder="UF" readonly></div>
                        </div>
                        <div class="demo-actions"><button class="button button-ghost" type="submit" name="limpar_demo" value="1">Limpar demonstração</button><span>Os dados retornados podem ser revisados antes do cadastro.</span></div>
                    </form>
                </div>
                <aside class="demo-explain">
                    <div class="explain-number">01 — 04</div><h3>O que acontece<br>por trás da tela?</h3>
                    <ol class="explain-steps"><li><b>O formulário</b><span>O usuário informa o CEP e envia os dados pelo método POST.</span></li><li><b>O PHP</b><span>Remove caracteres que não são números e valida os oito dígitos.</span></li><li><b>O ViaCEP</b><span>Recebe uma requisição HTTP e devolve um documento XML.</span></li><li><b>O resultado</b><span>O PHP interpreta o XML e coloca os valores nos campos do formulário.</span></li></ol>
                    <a class="external-link" href="https://viacep.com.br/" target="_blank" rel="noopener noreferrer">Documentação oficial do ViaCEP <span>↗</span></a>
                </aside>
            </div>
            <div class="demo-footnote"><span>ⓘ</span><p><strong>Para executar:</strong> abra o projeto pelo servidor Apache do XAMPP (não abra o arquivo PHP com duplo clique). A consulta depende de conexão com a internet e da extensão SimpleXML do PHP.</p></div>
        </div>
    </section>

    <section class="section section-dark chapter" id="codigo" data-chapter="07">
        <div class="wrap">
            <div class="section-kicker light">06 / TRECHO PRINCIPAL DO CÓDIGO</div>
            <div class="section-heading two-col"><h2>PHP fazendo<br><span>a integração.</span></h2><p class="section-intro">A função abaixo representa o núcleo da consulta: prepara a URL, acessa o serviço e interpreta a resposta XML recebida.</p></div>
            <div class="code-window"><div class="code-window-top"><div><span></span><span></span><span></span></div><label>CONSULTAR-ENDERECO.PHP</label><button type="button" id="copyCode">COPIAR CÓDIGO ⧉</button></div><pre id="phpCode"><code>&lt;?php
function get_endereco($cep) {
    // Mantém somente os números do CEP
    $cep = preg_replace('/[^0-9]/', '', $cep);

    // Monta a URL do Web Service
    $url = "https://viacep.com.br/ws/$cep/xml/";

    // Faz a requisição e recebe o XML
    $resposta = file_get_contents($url);
    $xml = simplexml_load_string($resposta);

    // Retorna os dados para a aplicação
    return $xml;
}

$endereco = get_endereco($_POST['txtCEP']);

echo "Rua: " . $endereco-&gt;logradouro;
echo "Bairro: " . $endereco-&gt;bairro;
echo "Cidade: " . $endereco-&gt;localidade;
echo "Estado: " . $endereco-&gt;uf;
?&gt;</code></pre></div>
            <div class="code-explainer"><div><span>FUNÇÃO</span><b>get_endereco()</b><p>Recebe o CEP como parâmetro e prepara a consulta.</p></div><div><span>REQUISIÇÃO</span><b>file_get_contents()</b><p>Acessa a URL e obtém o conteúdo devolvido pelo serviço.</p></div><div><span>LEITURA XML</span><b>simplexml_load_string()</b><p>Transforma o XML recebido em uma estrutura que o PHP pode acessar.</p></div></div>
            <p class="dark-note">O projeto desta apresentação adiciona validação, tempo limite, tratamento de erros e proteção do formulário. O trecho acima é uma versão didática reduzida para destacar o funcionamento.</p>
        </div>
    </section>

    <section class="section chapter" id="empresa" data-chapter="08">
        <div class="wrap">
            <div class="section-kicker">07 / APLICAÇÃO NO CENÁRIO EMPRESARIAL</div>
            <div class="section-heading two-col"><h2>Como isso ajuda<br><span>a Enlatados Juarez?</span></h2><p class="section-intro">Uma empresa pode integrar seus sistemas para reduzir tarefas manuais, reaproveitar serviços e manter informações circulando entre diferentes áreas.</p></div>
            <div class="business-grid">
                <article class="business-card"><div class="business-icon">▤</div><span>01 / E-COMMERCE</span><h3>Cadastro de entrega</h3><p>Ao informar o CEP, o site pode consultar um Web Service e preencher parte do endereço do cliente.</p></article>
                <article class="business-card"><div class="business-icon">▦</div><span>02 / ESTOQUE</span><h3>Integração de sistemas</h3><p>O sistema de vendas pode consultar a disponibilidade de produtos em um serviço de estoque.</p></article>
                <article class="business-card"><div class="business-icon">◷</div><span>03 / LOGÍSTICA</span><h3>Consulta de informações</h3><p>Uma aplicação pode buscar dados em serviços externos para apoiar etapas de entrega e atendimento.</p></article>
            </div>
            <div class="benefit-band"><div><span>RESULTADO</span><h3>Mais integração.<br>Menos retrabalho.</h3></div><div class="benefit-items"><p><b>↗</b> Processos mais rápidos</p><p><b>↗</b> Reutilização de funcionalidades</p><p><b>↗</b> Comunicação entre tecnologias diferentes</p></div></div>
        </div>
    </section>

    <section class="section section-tint chapter" id="cuidados" data-chapter="09">
        <div class="wrap split-content closing-content">
            <div><div class="section-kicker">08 / USO RESPONSÁVEL</div><h2>Integração também<br><span>exige cuidado.</span></h2><p class="section-intro">Antes de colocar um Web Service em produção, é importante pensar em confiabilidade, segurança e qualidade dos dados.</p></div>
            <div class="check-list"><div><span>✓</span><p><b>Validar as entradas</b><small>Conferir o formato dos dados antes de enviar a requisição.</small></p></div><div><span>✓</span><p><b>Usar HTTPS</b><small>Proteger a comunicação entre a aplicação e o serviço.</small></p></div><div><span>✓</span><p><b>Tratar falhas</b><small>Prever indisponibilidade, demora e dados não encontrados.</small></p></div><div><span>✓</span><p><b>Conferir as respostas</b><small>Interpretar os dados e não presumir que toda consulta será bem-sucedida.</small></p></div></div>
        </div>
    </section>

    <section class="final-section chapter" id="conclusao" data-chapter="10">
        <div class="wrap final-inner"><div class="section-kicker light">CONCLUSÃO</div><h2>Conectar sistemas<br><em>é ampliar possibilidades.</em></h2><p>Web Services tornam possível integrar aplicações, compartilhar informações e construir soluções mais completas. Com PHP e ViaCEP, vimos na prática como uma aplicação pode consumir um serviço externo e utilizar os dados recebidos.</p><div class="final-stamp">FIM DA APRESENTAÇÃO <span>✳</span></div><a href="#inicio" class="button button-primary">Voltar ao início ↑</a></div>
    </section>
</main>
<footer class="footer"><div class="wrap footer-inner"><div class="brand"><span class="brand-mark">WS<span>.</span></span><span class="brand-copy">WEB SERVICES<small>APRESENTAÇÃO TÉCNICA</small></span></div><div class="footer-sources"><span>FONTES DE ESTUDO</span><a href="https://viacep.com.br/" target="_blank" rel="noopener noreferrer">ViaCEP — documentação oficial ↗</a><small>Material didático: Agenda 16 — Web Services Gratuitos (Desenvolvimento Web III).</small></div><a href="#inicio" class="back-top">VOLTAR AO TOPO ↑</a></div></footer>

<script src="assets/app.js"></script>
</body>
</html>
