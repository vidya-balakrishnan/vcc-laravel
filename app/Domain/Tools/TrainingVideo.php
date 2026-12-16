<?php

declare(strict_types=1);

namespace App\Domain\Tools;

/**
 * The training videos offered under Tools (.NET Views/Tools/Videos, files in VCC/_Videos).
 */
enum TrainingVideo: string
{
    case Motion = 'motion';
    case AgentTraining = 'agent-training';
    case OpenAnswer = 'open-answer';
    case PortalReporting = 'portal-reporting';
    case MessageMinders = 'message-minders';
    case TextChannels = 'text-channels';

    public function title(): string
    {
        return match ($this) {
            self::Motion => 'XCally Motion',
            self::AgentTraining => 'Agent training',
            self::OpenAnswer => 'OpenAnswer',
            self::PortalReporting => 'VCC Portal reporting',
            self::MessageMinders => 'Message minders',
            self::TextChannels => 'Text-based channels',
        };
    }

    public function fileName(): string
    {
        return match ($this) {
            self::Motion => 'Motion.webm',
            self::AgentTraining => 'Motion_Phone_Bar.webm',
            self::OpenAnswer => 'OpenAnswer.webm',
            self::PortalReporting => 'VCC_Portal_Reporting.webm',
            self::MessageMinders => 'Message_Minders.webm',
            self::TextChannels => 'Text_Based_Channels.webm',
        };
    }
}
