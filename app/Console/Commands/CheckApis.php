<?php

namespace App\Console\Commands;

use App\Services\CryptoApiService;
use App\Services\GlobalMarketService;
use App\Services\GroqClient;
use App\Services\IntegrationMonitor;
use App\Services\NewsApiService;
use App\Services\OpenAiClient;
use Closure;
use Dotenv\Dotenv;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

#[Signature('app:check-apis {--only= : Comma-separated: coingecko, alternative-me, rss, binance, groq, openai}')]
#[Description('Call every external API for real, one by one, and say what to fix. The Groq and OpenAI tests use a few hundred tokens')]
class CheckApis extends Command
{
    private const BINANCE = 'stream.binance.com:9443';

    public function handle(
        CryptoApiService $coinGecko,
        GlobalMarketService $market,
        NewsApiService $feeds,
        GroqClient $groq,
        OpenAiClient $openAi,
    ): int {
        // Each returns what it received, or throws with the reason it failed.
        $checks = [
            'coingecko' => ['CoinGecko' => fn (): string => $this->coinGecko($coinGecko)],
            'alternative-me' => ['Alternative.me' => fn (): string => $this->fearGreed($market)],
            'rss' => $this->feedChecks($feeds),
            'binance' => ['Binance WebSocket' => fn (): string => $this->binance()],
            'groq' => [
                'Groq — writer' => fn (): string => $this->groq($groq, GroqClient::WRITER),
                'Groq — fact checker' => fn (): string => $this->groq($groq, GroqClient::REVIEWER),
            ],
            'openai' => ['OpenAI' => fn (): string => $this->openAi($openAi)],
        ];

        if ($only = $this->option('only')) {
            $checks = array_intersect_key($checks, array_flip(array_map('trim', explode(',', $only))));
        }

        $rows = [];
        $failed = 0;

        foreach (array_merge([], ...array_values($checks)) as $label => $check) {
            $this->output->write("{$label}… ");
            $started = microtime(true);

            try {
                $result = ['<info>OK</info>', $check()];
            } catch (Throwable $e) {
                $failed++;
                $result = ['<error>FAILED</error>', IntegrationMonitor::redact($e->getMessage())];
            }

            $this->output->writeln($result[0]);
            $rows[] = [$label, $result[0], round(microtime(true) - $started, 1).' s', $result[1]];
        }

        $this->newLine();
        $this->table(['Service', 'Result', 'Time', 'Details'], array_map(
            fn (array $row): array => [...array_slice($row, 0, 3), wordwrap($row[3], 90)],
            $rows
        ));

        foreach (['GROQ_API_KEY' => config('services.groq.api_key'), 'OPENAI_API_KEY' => config('openai.api_key')] as $variable => $inUse) {
            if ($this->isNotTheOneInEnvFile($variable, $inUse)) {
                $this->warn("{$variable}: the key in use is not the one in .env. ".(app()->configurationIsCached()
                    ? 'Run php artisan config:cache again.'
                    : 'This computer has an environment variable of the same name, which takes precedence.'));
            }
        }

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function coinGecko(CryptoApiService $api): string
    {
        $coins = $api->fetchMarkets(page: 1, perPage: 5);

        if ($coins === []) {
            throw $this->recordedFailure('coingecko');
        }

        return count($coins).' coins received, '.$coins[0]['name'].' at $'.number_format((float) $coins[0]['current_price'], 2)
            .(filled(config('services.coingecko.api_key')) ? '' : '. No COINGECKO_API_KEY: works, with a lower limit of calls per minute');
    }

    private function fearGreed(GlobalMarketService $market): string
    {
        $reading = $market->readFearGreed();

        if ($reading === null) {
            throw $this->recordedFailure('alternative-me');
        }

        return "Fear & Greed Index: {$reading['fng_value']} ({$reading['fng_classification']})";
    }

    /** @return array<string, Closure(): string> */
    private function feedChecks(NewsApiService $feeds): array
    {
        // One request per feed, when the first of them is checked.
        $result = null;

        return collect((array) config('news.feeds'))
            ->mapWithKeys(fn (string $url, string $source): array => ["{$source} RSS" => function () use ($feeds, $source, &$result): string {
                $result ??= $feeds->fetch();

                if (isset($result['errors'][$source])) {
                    throw new \RuntimeException($result['errors'][$source]);
                }

                $items = collect($result['items'])->where('source', $source);

                return $items->count().' items, newest: '.Str::limit((string) $items->first()['title'], 60)." ({$items->first()['published_at']})";
            }])
            ->all();
    }

    /**
     * The live prices are read by the visitor's browser, not by this
     * server: a failure here only says that Binance can't be reached from
     * this machine.
     */
    private function binance(): string
    {
        $socket = @stream_socket_client('ssl://'.self::BINANCE, $code, $error, 10);

        if ($socket === false) {
            throw new \RuntimeException("No connection to Binance from this machine: {$error}");
        }

        stream_set_timeout($socket, 10);
        fwrite($socket, implode("\r\n", [
            'GET /ws/btcusdt@ticker HTTP/1.1',
            'Host: '.self::BINANCE,
            'Upgrade: websocket',
            'Connection: Upgrade',
            'Sec-WebSocket-Key: '.base64_encode(random_bytes(16)),
            'Sec-WebSocket-Version: 13',
            '', '',
        ]));

        $status = trim((string) fgets($socket));

        while (($line = fgets($socket)) !== false && trim($line) !== '') {
            // Skip the remaining response headers.
        }

        // First message: a text frame, two bytes of header plus two of
        // length, then JSON. "c" is the last price.
        $message = str_contains($status, ' 101 ') ? (string) fread($socket, 2048) : '';
        fclose($socket);

        if (! preg_match('/"c":"([\d.]+)"/', $message, $match)) {
            throw new \RuntimeException("Binance answered “{$status}” without sending a price.");
        }

        return 'Connected, live BTC/USDT price: $'.number_format((float) $match[1], 2);
    }

    private function groq(GroqClient $groq, string $role): string
    {
        if (! $groq->isConfigured()) {
            throw new \RuntimeException('GROQ_API_KEY is not set.');
        }

        $answer = $groq->chat(
            'You are testing a connection. Reply with a JSON object.',
            'Reply with {"status": "ok"}.',
            200,
            30,
            role: $role,
        );

        if (! is_array(json_decode((string) data_get($answer, 'choices.0.message.content'), true))) {
            throw new \RuntimeException('Groq answered, but not with the JSON it was asked for.');
        }

        return 'Model '.data_get($answer, 'model').' answered, '.data_get($answer, 'usage.total_tokens').' tokens';
    }

    private function openAi(OpenAiClient $openAi): string
    {
        // chat() calls the API even when an earlier refusal paused it.
        $answer = $openAi->chat('You are testing a connection.', 'Reply with the single word OK.', 200);

        return 'Model '.config('openai.model').' answered: '.Str::limit($answer, 40);
    }

    private function recordedFailure(string $integration): Throwable
    {
        return new \RuntimeException(IntegrationMonitor::statuses()[$integration]['message'] ?? 'No answer.');
    }

    private function isNotTheOneInEnvFile(string $variable, ?string $inUse): bool
    {
        try {
            $file = Dotenv::parse((string) @file_get_contents(app()->environmentFilePath()));
        } catch (Throwable) {
            return false;
        }

        return isset($file[$variable]) && $file[$variable] !== (string) $inUse;
    }
}
