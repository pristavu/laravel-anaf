<?php

declare(strict_types=1);

namespace Pristavu\Anaf\Commands;

use Illuminate\Console\Command;
use Pristavu\Anaf\Anaf;
use Pristavu\Anaf\Dto\Efactura\Message;
use Pristavu\Anaf\Enums\MessageType;
use Pristavu\Anaf\Models\AccessToken;
use Pristavu\Anaf\Responses\Efactura\ErrorResponse;
use Pristavu\Anaf\Support\Validate;
use Throwable;

final class MessagesCommand extends Command
{
    protected $signature = 'anaf:messages
        {cif : The CIF to list messages for}
        {--days=60 : Number of days to look back (1-60)}
        {--type= : Filter by message type (sent, received, error, message)}
        {--token= : OAuth2 access token}
        {--user= : Load the access token stored for this user id (access_tokens table)}
        {--test : Use the ANAF sandbox}';

    protected $description = 'List eFactura messages for a CIF (debugging helper)';

    public function handle(Anaf $anaf): int
    {
        $cif = $this->argument('cif');

        if (! is_string($cif) && ! is_int($cif)) {
            $this->error('The provided CIF is invalid.');

            return self::INVALID;
        }

        if (! Validate::cif($cif)) {
            $this->error('The provided CIF is invalid.');

            return self::INVALID;
        }

        $type = $this->resolveType();

        if ($type === false) {
            $this->error('Invalid --type. Allowed: '.implode(', ', array_map(fn (MessageType $case): string => mb_strtolower($case->name), MessageType::cases())));

            return self::INVALID;
        }

        $token = $this->resolveToken();

        if ($token === null) {
            $this->error('Provide an access token via --token or --user.');

            return self::INVALID;
        }

        $connector = $anaf->eFactura($token);

        if ($this->option('test')) {
            $connector->inTestMode();
        }

        try {
            $response = $connector->messages((int) preg_replace('/\D/', '', (string) $cif), (int) $this->option('days'), $type);
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        if ($response instanceof ErrorResponse) {
            $this->error($response->error);

            return self::FAILURE;
        }

        $this->table(
            ['Created at', 'Type', 'Upload id', 'Download id', 'Description'],
            $response->messages->map(fn (Message $message): array => [
                $message->created_at->format('Y-m-d H:i'),
                $message->type->name,
                $message->upload_id,
                $message->download_id,
                $message->description,
            ])->all(),
        );

        $this->info(sprintf('%d message(s).', $response->messages->count()));

        return self::SUCCESS;
    }

    private function resolveType(): MessageType|null|false
    {
        $option = $this->option('type');

        if (! is_string($option) || $option === '') {
            return null;
        }

        foreach (MessageType::cases() as $case) {
            if (mb_strtolower($case->name) === mb_strtolower($option)) {
                return $case;
            }
        }

        return false;
    }

    private function resolveToken(): string|AccessToken|null
    {
        $token = $this->option('token');

        if (is_string($token) && $token !== '') {
            return $token;
        }

        $user = $this->option('user');

        if (! is_string($user) || $user === '') {
            return null;
        }

        return AccessToken::query()->where('user_id', (int) $user)->latest('id')->first();
    }
}
