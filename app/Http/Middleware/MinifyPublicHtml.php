<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class MinifyPublicHtml
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $contentType = (string) $response->headers->get('Content-Type');

        // Only process successful HTML responses
        if (str_contains($contentType, 'text/html')) {
            $content = $response->getContent();
            if (is_string($content) && !empty($content)) {
                $response->setContent($this->minify($content));
            }
        }

        return $response;
    }

    protected function minify(string $html): string
    {
        $placeholders = [];
        $i = 0;

        // 1. Protect script tags and safely transform inline single-line comments // into /* */
        $html = preg_replace_callback('/<script\b[^>]*>(.*?)<\/script>/is', function ($matches) use (&$placeholders, &$i) {
            $key = "___MINIFY_SCRIPT_{$i}___";
            $i++;
            $script = $matches[1];
            // Convert single line comments to block comments if they don't look like URLs
            $script = preg_replace_callback('/(?<!:)\/\/(.*)$/m', function ($m) {
                return '/*' . str_replace('*/', '* /', $m[1]) . '*/';
            }, $script);
            $placeholders[$key] = str_replace($matches[1], $script, $matches[0]);
            return $key;
        }, $html);

        // 2. Protect pre and textarea contents
        $html = preg_replace_callback('/<(pre|textarea)\b[^>]*>.*?<\/\1>/is', function ($matches) use (&$placeholders, &$i) {
            $key = "___MINIFY_BLOCK_{$i}___";
            $i++;
            $placeholders[$key] = $matches[0];
            return $key;
        }, $html);

        // 3. Remove standard HTML comments
        $html = preg_replace('/<!--(?!\s*(?:\[if [^\]]+]|<!|>))(?:(?!-->).)*-->/s', '', $html);

        // 4. Convert all newlines and carriage returns to space
        $html = str_replace(["\r\n", "\r", "\n", "\t"], ' ', $html);

        // 5. Remove whitespace between HTML tags
        $html = preg_replace('/>\s+</', '><', $html);

        // 6. Collapse multiple consecutive spaces
        $html = preg_replace('/\s{2,}/u', ' ', $html);

        // 7. Restore protected blocks
        if (!empty($placeholders)) {
            $html = strtr($html, $placeholders);
        }

        // 8. Final guarantee: strip any remaining newlines so the entire document is strictly 1 single line
        $html = str_replace(["\r\n", "\r", "\n"], ' ', $html);

        return trim($html);
    }
}
