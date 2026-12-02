<?php

declare(strict_types=1);

namespace App\Modules\Referral\Presentation\ViewData;

use App\Modules\Referral\Application\DTOs\ReferralFrameDTO;
use App\Modules\Referral\Application\DTOs\ReferralPageDTO;

final class ReferralPageData
{
    public function make(ReferralPageDTO|ReferralFrameDTO $source, array $tooltips = []): array
    {
        $frame = $source instanceof ReferralFrameDTO;
        $entries = $frame ? $source->referrals : $source->referred;
        $page = [
            'url' => route($frame ? 'who.referrals' : 'referral'),
            'referralUrl' => route('referral'),
            'referred' => array_map(fn ($entry): array => [...get_object_vars($entry), 'infoUrl' => $entry->userId > 0 ? route('info.user', $entry->userId) : null], $entries),
            'tooltips' => $tooltips,
        ];
        if (! $frame) {
            $page['referralLink'] = $source->referralLink;
            $page['invitedByName'] = $source->invitedByName;
            $page['stages'] = array_map(get_object_vars(...), $source->stages);
        }

        return $page;
    }
}
