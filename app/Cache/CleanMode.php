<?php

declare(strict_types=1);

namespace Imaginaria\Cache;

/**
 * Режимы очистки кэша.
 *
 * Значения совпадают с прежними константами Zend_Cache::CLEANING_MODE_*,
 * чтобы старые строковые аргументы продолжали работать.
 */
final class CleanMode
{
    public const ALL = 'all';
    public const OLD = 'old';
    public const MATCHING_TAG = 'matchingTag';
    public const MATCHING_ANY_TAG = 'matchingAnyTag';
    public const NOT_MATCHING_TAG = 'notMatchingTag';

    private function __construct()
    {
    }
}
