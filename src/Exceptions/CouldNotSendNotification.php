<?php

declare(strict_types=1);

namespace NotificationChannels\Telegram\Exceptions;

use Exception;
use GuzzleHttp\Exception\BadResponseException;
use NotificationChannels\Telegram\Enums\FileType;

/**
 * Class CouldNotSendNotification.
 */
final class CouldNotSendNotification extends Exception
{
    /**
     * Thrown when Telegram responds with an error (4xx or 5xx).
     */
    public static function telegramRespondedWithAnError(BadResponseException $exception, ?string $token = null): self
    {
        $response = $exception->getResponse();
        $statusCode = $response->getStatusCode();

        $result = json_decode($response->getBody()->getContents(), true);
        $description = is_array($result) && is_string($result['description'] ?? null)
            ? $result['description']
            : 'no description given';

        // The Guzzle exception is deliberately not chained as "previous":
        // its message contains the request URL, which embeds the bot token
        // (https://api.telegram.org/bot<token>/...), and exception loggers
        // print the whole chain.
        return new self('Telegram responded with an error `'.$statusCode.' - '.self::redactToken($description, $token).'`');
    }

    /**
     * Remove the bot token from a message before it is logged or displayed.
     *
     * Guzzle exception messages contain the full request URL, and the Bot
     * API puts the token in the URL path, so timeouts and connection
     * failures would otherwise leak the token into logs and error reports.
     */
    private static function redactToken(string $message, ?string $token = null): string
    {
        if ($token !== null && $token !== '') {
            $message = str_replace([$token, urlencode($token)], '***', $message);
        }

        // Also catch tokens we were not told about, e.g. in a URL copied
        // into a message by an underlying HTTP client.
        return preg_replace('/bot\d+:[A-Za-z0-9_-]+/', 'bot***', $message) ?? $message;
    }

    /**
     * Thrown when there's no bot token provided.
     */
    public static function telegramBotTokenNotProvided(string $message): self
    {
        return new self($message);
    }

    /**
     * Thrown when we're unable to communicate with Telegram.
     */
    public static function couldNotCommunicateWithTelegram(string $message, ?string $token = null): self
    {
        return new self('The communication with Telegram failed. `'.self::redactToken($message, $token).'`');
    }

    /**
     * Thrown when the file cannot be opened.
     */
    public static function fileAccessFailed(string $file): self
    {
        return new self("Failed to open file: {$file}");
    }

    /**
     * Thrown when the file identifier is invalid (ID or URL).
     */
    public static function invalidFileIdentifier(string $file): self
    {
        return new self("Invalid file identifier: {$file}");
    }

    /**
     * Thrown when the given file type is not supported.
     */
    public static function invalidFileType(string $type): self
    {
        $supported = implode(', ', array_column(FileType::cases(), 'value'));

        return new self("Invalid file type: {$type}. Supported types: {$supported}.");
    }

    /**
     * Thrown when a rich message media identifier is invalid.
     */
    public static function invalidRichMessageMediaId(string $id): self
    {
        return new self("Invalid rich message media identifier: {$id}. It must be 1-64 characters long and contain only letters, digits, underscores and hyphens.");
    }

    /**
     * Thrown when a rich message draft identifier is invalid.
     */
    public static function invalidRichMessageDraftId(int $draftId): self
    {
        return new self("Invalid rich message draft identifier: {$draftId}. It must be a non-zero integer.");
    }

    /**
     * Thrown when a rich message draft is sent without a draft identifier.
     */
    public static function richMessageDraftIdNotProvided(): self
    {
        return new self('You must provide a draft identifier with `draftId()` to send a rich message draft.');
    }
}
