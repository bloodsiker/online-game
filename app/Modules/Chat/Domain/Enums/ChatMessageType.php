<?php

declare(strict_types=1);

namespace App\Modules\Chat\Domain\Enums;

enum ChatMessageType: string
{
    case Message = 'message';
    case Private = 'private';
    case System = 'system';
    case Mention = 'mention';
    case Information = 'information';
    case PartyInvite = 'party_invite';
    case PartyNotice = 'party_notice';
    case Quest = 'quest';
    case QuestItem = 'quest_item';
    case Loot = 'loot';
    case News = 'news';
    case WorldEvent = 'world_event';
    case Appearance = 'appearance';
    case ClanBoss = 'clan_boss';
    case ClanInvite = 'clan_invite';
    case PlayerTradeInvite = 'player_trade_invite';
    case BossDefeat = 'boss_defeat';
    case Rand = 'rand';
}
