<?php

declare(strict_types=1);

namespace App\Domain\Users;

/**
 * Portal features a client account can use. Each case is the legacy `users` column name.
 */
enum ClientPermission: string
{
    case CallLogs = 'callLogs';
    case SegmentLog = 'segmentLog';
    case Recordings = 'recordings';
    case Reports = 'reports';
    case OnCall = 'onCall';
    case Agents = 'agents';
    case Dispatch = 'dispatch';

    public function label(): string
    {
        return match ($this) {
            self::CallLogs => 'Call logs & messages',
            self::SegmentLog => 'Call segment logs',
            self::Recordings => 'Recordings',
            self::Reports => 'Reports',
            self::OnCall => 'Manage on-call',
            self::Agents => 'Agents',
            self::Dispatch => 'Dispatch',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::CallLogs => 'View call logs and messages.',
            self::SegmentLog => 'View the per-segment log of each call.',
            self::Recordings => 'Listen to call recordings (requires call logs).',
            self::Reports => 'Run the reports selected below.',
            self::OnCall => 'Maintain on-call lists and schedules.',
            self::Agents => 'See agent information.',
            self::Dispatch => 'Dispatch messages for the call types selected below.',
        };
    }

    /**
     * Pre-selected for new accounts, as in the .NET form.
     *
     * @return list<self>
     */
    public static function defaults(): array
    {
        return [self::CallLogs, self::Recordings, self::OnCall];
    }
}
