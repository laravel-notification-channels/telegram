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

        // The Guzzle exception message and its request URI contain the bot
        // token (`/bot<token>/...`), so it must not be chained as previous
        // when a token is known: logging the chain would leak the token.
        $previous = $token === null || $token === '' ? $exception : null;

        return new self(
            'Telegram responded with an error `'.$statusCode.' - '.self::redactToken($description, $token).'`',
            0,
            $previous
        );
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
     * Hide the bot token in a message. Transport errors embed the request
     * URL, which carries the token as `/bot<token>/...`.
     */
    private static function redactToken(string $message, ?string $token): string
    {
        if ($token !== null && $token !== '') {
            $message = str_replace($token, '***', $message);
        }

        return preg_replace('#(/bot)[^/\s\'"]+#', '$1***', $message) ?? $message;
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
