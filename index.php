<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

function respond(int $status, array $body): void
{
    http_response_code($status);
    echo json_encode($body, JSON_UNESCAPED_UNICODE);
    exit;
}

function buscarCep(string $cep): array
{
    $cepLimpo = preg_replace('/\D/', '', $cep); 

    if (strlen($cepLimpo) !== 8) {
        throw new InvalidArgumentException('CEP inválido. Use o formato 00000-000.');
    }

    $url = "https://viacep.com.br/ws/{$cepLimpo}/json/";

    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 5,          
        CURLOPT_FAILONERROR => false,
    ]);

    $resposta = curl_exec($ch);
    $erroCurl = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    if ($erroCurl) {
        throw new RuntimeException("Falha ao consultar serviço externo: {$erroCurl}");
    }

    if ($httpCode !== 200) {
        throw new RuntimeException("Serviço de CEP retornou status {$httpCode}");
    }

    $dados = json_decode($resposta, true);

    if (!is_array($dados) || isset($dados['erro'])) {
        throw new InvalidArgumentException('CEP não encontrado.');
    }

    return [
        'cep' => $dados['cep'] ?? $cepLimpo,
        'logradouro' => $dados['logradouro'] ?? '',
        'bairro' => $dados['bairro'] ?? '',
        'cidade' => $dados['localidade'] ?? '',
        'estado' => $dados['uf'] ?? '',
    ];
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
        respond(405, ['erro' => 'Método não permitido']);
    }

    $uri = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
    $segmentos = explode('/', $uri);

    if (($segmentos[0] ?? '') !== 'cep' || empty($segmentos[1])) {
        respond(404, ['erro' => 'Use /cep/{numero-do-cep}']);
    }

    $endereco = buscarCep($segmentos[1]);
    respond(200, ['sucesso' => true, 'endereco' => $endereco]);

} catch (InvalidArgumentException $e) {
    respond(400, ['erro' => $e->getMessage()]);
} catch (RuntimeException $e) {
    respond(502, ['erro' => $e->getMessage()]);
} catch (Throwable $e) {
    respond(500, ['erro' => 'Falha interna no servidor']);
}