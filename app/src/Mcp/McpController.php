<?php

namespace App\Mcp;

use SilverStripe\Control\Controller;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\Environment;
use SilverStripe\SiteConfig\SiteConfig;
use SilverStripe\Versioned\Versioned;
use Throwable;

/**
 * MCP-Server (Model Context Protocol) für die Datenpflege mit Claude: Webseiten auslesen und daraus
 * Portfolio-Einträge, Teammitglieder und Mitglieder des Kollektivs anlegen bzw. ändern.
 *
 * Endpunkt: POST /_mcp (Streamable HTTP, zustandslos, Antworten als JSON).
 * Zugriff nur mit „Authorization: Bearer <Token>“: Token aus CMS → Claude-Zugang (App\\Admin\\McpAdmin) oder CL_MCP_TOKEN
 * aus der .env. Ist keiner von beiden gesetzt, ist der Endpunkt abgeschaltet (404).
 * Die Werkzeuge selbst stehen in McpTools.
 *
 */
class McpController extends Controller
{
    private const PROTOCOL_VERSIONS = ['2025-06-18', '2025-03-26', '2024-11-05'];

    private static $allowed_actions = ['index'];

    private static $url_handlers = [
        '' => 'index',
    ];

    public function index(HTTPRequest $request): HTTPResponse
    {
        // Gültig: Token aus dem CMS (CMS → Claude-Zugang, gespeichert als Hash) oder CL_MCP_TOKEN aus der .env
        $envToken = (string) Environment::getEnv('CL_MCP_TOKEN');
        $hash = (string) SiteConfig::current_site_config()->McpTokenHash;
        if ($envToken === '' && $hash === '') {
            return $this->plain(404, 'Not found');
        }

        $auth = (string) $request->getHeader('Authorization');
        $given = preg_match('/^Bearer\s+(\S+)$/i', $auth, $m) ? $m[1] : '';
        $valid = $given !== '' && (
            ($envToken !== '' && hash_equals($envToken, $given))
            || ($hash !== '' && hash_equals($hash, hash('sha256', $given)))
        );
        if (!$valid) {
            return $this->plain(401, 'Unauthorized')->addHeader('WWW-Authenticate', 'Bearer');
        }

        if (!$request->isPOST()) {
            // Kein Server-Sent-Events-Kanal: der Server schickt nie von sich aus Nachrichten
            return $this->plain(405, 'Method not allowed')->addHeader('Allow', 'POST');
        }

        $payload = json_decode((string) $request->getBody(), true);
        if (!is_array($payload)) {
            return $this->json($this->error(null, -32700, 'Parse error'));
        }

        // Alles im Entwurfsmodus lesen und schreiben – veröffentlicht wird nur auf ausdrücklichen Wunsch
        $result = Versioned::withVersionedMode(function () use ($payload) {
            Versioned::set_stage(Versioned::DRAFT);
            if (array_is_list($payload)) {
                return array_values(array_filter(array_map(fn($msg) => $this->handle($msg), $payload)));
            }
            return $this->handle($payload);
        });

        if ($result === null || $result === []) {
            return HTTPResponse::create('', 202); // nur Benachrichtigungen, keine Antwort nötig
        }
        return $this->json($result);
    }

    private function handle(mixed $msg): ?array
    {
        if (!is_array($msg) || ($msg['jsonrpc'] ?? null) !== '2.0' || !isset($msg['method'])) {
            return $this->error($msg['id'] ?? null, -32600, 'Invalid Request');
        }
        $id = $msg['id'] ?? null;
        $isNotification = !array_key_exists('id', $msg);
        $params = is_array($msg['params'] ?? null) ? $msg['params'] : [];

        try {
            $result = match ($msg['method']) {
                'initialize' => $this->initialize($params),
                'ping' => (object) [],
                'tools/list' => ['tools' => McpTools::definitions()],
                'tools/call' => $this->callTool($params),
                'resources/list' => ['resources' => []],
                'prompts/list' => ['prompts' => []],
                default => null,
            };
        } catch (Throwable $e) {
            return $isNotification ? null : $this->error($id, -32603, 'Internal error: ' . $e->getMessage());
        }

        if ($isNotification) {
            return null;
        }
        if ($result === null) {
            return $this->error($id, -32601, 'Method not found: ' . $msg['method']);
        }
        return ['jsonrpc' => '2.0', 'id' => $id, 'result' => $result];
    }

    private function initialize(array $params): array
    {
        $requested = (string) ($params['protocolVersion'] ?? '');
        return [
            'protocolVersion' => in_array($requested, self::PROTOCOL_VERSIONS, true) ? $requested : self::PROTOCOL_VERSIONS[0],
            'capabilities' => ['tools' => (object) []],
            'serverInfo' => ['name' => 'creative-lighthouse', 'title' => 'Creative Lighthouse CMS', 'version' => '1.0.0'],
            'instructions' => McpTools::INSTRUCTIONS,
        ];
    }

    private function callTool(array $params): array
    {
        $name = (string) ($params['name'] ?? '');
        $args = is_array($params['arguments'] ?? null) ? $params['arguments'] : [];

        try {
            $data = McpTools::create()->call($name, $args);
            $isError = false;
        } catch (McpToolException $e) {
            $data = ['error' => $e->getMessage()];
            $isError = true;
        }

        return [
            'content' => [[
                'type' => 'text',
                'text' => json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
            ]],
            'isError' => $isError,
        ];
    }

    private function error(mixed $id, int $code, string $message): array
    {
        return ['jsonrpc' => '2.0', 'id' => $id, 'error' => ['code' => $code, 'message' => $message]];
    }

    private function json(array $data): HTTPResponse
    {
        return HTTPResponse::create(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE), 200)
            ->addHeader('Content-Type', 'application/json');
    }

    private function plain(int $status, string $body): HTTPResponse
    {
        return HTTPResponse::create($body, $status)->addHeader('Content-Type', 'text/plain');
    }
}
