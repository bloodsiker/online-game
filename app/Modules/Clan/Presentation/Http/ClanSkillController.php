<?php

declare(strict_types=1);

namespace App\Modules\Clan\Presentation\Http;

use App\Http\Controllers\Controller;
use App\Modules\Clan\Application\UseCases\GetClanSkillsPage;
use App\Modules\Clan\Presentation\ViewData\ClanPage;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

class ClanSkillController extends Controller
{
    public function __construct(
        protected readonly GetClanSkillsPage $getClanSkillsPage,
        private readonly ClanPage $clanPage,
    ) {}

    public function index(): mixed
    {
        try {
            $page = $this->getClanSkillsPage->execute(Auth::user());
        } catch (RuntimeException $e) {
            return $this->clanPage->unavailable($e->getMessage());
        }

        return $this->clanPage->respond('skills', [
            'clan' => $page->clan,
            'definitions' => $page->definitions,
            'learnedMap' => $page->learnedMap,
        ]);
    }
}
