<?php

namespace App\Http\Middleware;

use App\Http\Controllers\AgentController;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HtmlResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * For the homepage: gives Markdown to whoever asks for it, says where the
 * other files for agents are, and leaves the indentation of the HTML out.
 */
class AgentReady
{
    private const LINKS = [
        '</llms.txt>; rel="describedby"; type="text/plain"',
        '</index.md>; rel="alternate"; type="text/markdown"',
        '</.well-known/mcp/server-card.json>; rel="service-desc"; type="application/json"',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $wantsMarkdown = $request->query->count() === 0 && $request->prefers(['text/html', 'text/markdown']) === 'text/markdown';

        $response = $wantsMarkdown ? app()->call([app(AgentController::class), 'home']) : $next($request);

        $response->headers->set('Link', implode(', ', self::LINKS));
        // Caches must not give one version to those who asked for the other.
        $response->setVary('Accept', false);

        // One character in seven was indentation. Pages with preformatted text are left alone.
        if (! $wantsMarkdown && $response instanceof HtmlResponse && ! preg_match('/<(pre|textarea)\b/i', $html = (string) $response->getContent())) {
            $response->setContent(preg_replace('/[ \t\r]*\n[ \t\r\n]*/', "\n", $html));
        }

        return $response;
    }
}
