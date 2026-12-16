<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\CallMessages;
use App\Application\DTOs\Calls\CallMessage;
use App\Exceptions\CallLogUnavailableException;
use App\Models\Site;
use DateTimeImmutable;
use Psr\Log\LoggerInterface;
use stdClass;
use Throwable;

/**
 * Message details from the site's live OpenAnswer database (.NET Views/Calls/ViewMessage).
 */
final readonly class OpenAnswerCallMessages implements CallMessages
{
    public function __construct(
        private OpenAnswerDatabase $openAnswer,
        private LoggerInterface $logger,
    ) {}

    public function find(Site $site, int $messageId): ?CallMessage
    {
        try {
            $db = $this->openAnswer->for($site);
            $message = $db->table('ccact_messages')->where('id', $messageId)->first(['id', 'call_id', 'created', 'calltype']);

            if (! $message instanceof stdClass) {
                return null;
            }

            $account = $db->table('ccact_call_logs as c')
                ->leftJoin('ccact_accounts as a', 'a.id', '=', 'c.account_id')
                ->where('c.id', $message->call_id)
                ->first(['c.account_id', 'a.account_num']);

            $deliveries = $db->table('ccact_messages_delivery')->where('message_id', $messageId)->orderBy('delivered_time')
                ->get(['delivered_time', 'delivery_name', 'delivery_contact_label'])
                ->map(static fn(stdClass $row): array => [
                    'time' => self::time($row->delivered_time),
                    'name' => self::text($row->delivery_name),
                    'contact' => self::text($row->delivery_contact_label),
                ])->values()->all();

            $fields = $db->table('ccact_messages_prompts')->where('message_id', $messageId)->orderBy('sort')
                ->get(['caption', 'value'])
                ->map(static fn(stdClass $row): array => ['caption' => self::text($row->caption), 'value' => self::text($row->value)])
                ->values()->all();
        } catch (Throwable $e) {
            $this->logger->error('Could not read message {id} of site {site}: {message}', ['id' => $messageId, 'site' => $site->id, 'message' => $e->getMessage()]);

            throw new CallLogUnavailableException('Could not read the message.', previous: $e);
        }

        return new CallMessage(
            id: $messageId,
            accountNumber: $account instanceof stdClass ? self::text($account->account_num) : '',
            accountId: $account instanceof stdClass ? (int) self::text($account->account_id) : 0,
            takenAt: self::time($message->created),
            callType: self::text($message->calltype),
            deliveries: array_values($deliveries),
            fields: array_values($fields),
        );
    }

    private static function time(mixed $value): ?DateTimeImmutable
    {
        $value = self::text($value);

        return $value === '' || str_starts_with($value, '0000') ? null : new DateTimeImmutable($value);
    }

    private static function text(mixed $value): string
    {
        return is_scalar($value) ? trim((string) $value) : '';
    }
}
