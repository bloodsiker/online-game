<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Library\Infrastructure\Persistence\Models\LibraryArticle;
use App\Modules\Library\Infrastructure\Persistence\Models\LibraryCategory;
use App\Modules\Reputation\Infrastructure\Persistence\Models\Reputation;
use App\Modules\SecretKnowledge\Infrastructure\Persistence\Models\BossKnowledgeManual;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class LibraryJuggernautReputationSeeder extends Seeder
{
    private const SLUG = 'dzhagernauty';

    public function run(): void
    {
        DB::transaction(function (): void {
            if (LibraryArticle::withTrashed()->where('slug', self::SLUG)->exists()) {
                return;
            }

            $category = LibraryCategory::where('slug', 'reputatsii')->firstOrFail();
            $reputation = Reputation::with(['npc', 'tiers'])->where('name->ru', 'Джагернауты')->firstOrFail();
            $article = new LibraryArticle([
                'category_id' => $category->id,
                'slug' => self::SLUG,
                'status' => LibraryArticle::STATUS_PUBLISHED,
                'published_at' => now(),
                'sort_order' => (int) $category->articles()->max('sort_order') + 10,
            ]);

            foreach (['ru', 'uk'] as $locale) {
                $article->setTranslation('title', $locale, $reputation->getTranslation('name', $locale));
                $article->setTranslation('excerpt', $locale, $locale === 'uk'
                    ? 'Як вивчати посібники про босів, здобувати репутацію Джагернаутів та обмінювати трофеї на Іскри.'
                    : 'Как изучать пособия о боссах, получать репутацию Джагернаутов и обменивать трофеи на Искры.');
                $article->setTranslation('content', $locale, $this->content($reputation, $locale));
            }

            foreach (['title', 'excerpt', 'content'] as $field) {
                if (Schema::hasColumn('library_articles', $field.'_legacy')) {
                    $article->setAttribute($field.'_legacy', $article->getTranslation($field, 'ru'));
                }
            }

            $article->save();
            $this->command?->info('Опубликована статья «Джагернауты»: #'.$article->id);
        });
    }

    private function content(Reputation $reputation, string $locale): string
    {
        $uk = $locale === 'uk';
        $intro = $uk
            ? '<p>Вивчайте посібники про босів і перемагайте їх, щоб отримувати трофеї та розвивати репутацію Джагернаутів. Трофеї приймає Вальдор Іклолом.</p>'
            : '<p>Изучайте пособия о боссах и побеждайте их, чтобы получать трофеи и развивать репутацию Джагернаутов. Трофеи принимает Вальдор Клыколом.</p>';
        $intro .= '<p>[[npc:'.$reputation->npc_id.';display:inline]] · №'.$reputation->npc->location_id.'</p>';
        $intro .= '<p>[[reputation:'.$reputation->id.';display:inline]]</p>';
        $progress = $uk
            ? '<p>Віднесіть Ворох таємних знань Мудрому Фінко. Здобувши потрібну кількість Таємних знань, використайте посібник відповідного боса з рюкзака.</p><p>Після перемоги трофей і репутацію отримує гравець, якому дісталася здобич, якщо він вивчив посібник. Якщо здобич дісталася групі, нагороду отримує кожен її учасник, який вивчив посібник і завдав шкоди цьому босу.</p><p>Коли ваша репутація досягає порога боса, за наступні перемоги над ним ви далі отримуєте трофеї.</p>'
            : '<p>Отнесите Ворох тайных знаний Мудрому Финко. Набрав нужное количество Тайных знаний, используйте пособие нужного босса из рюкзака.</p><p>После победы трофей и репутацию получает игрок, которому досталась добыча, если он изучил пособие. Если добыча досталась группе, награду получает каждый её участник, который изучил пособие и нанёс урон этому боссу.</p><p>Когда ваша репутация достигает порога босса, за следующие победы над ним вы продолжаете получать трофеи.</p>';

        $manuals = BossKnowledgeManual::with('monster')->where('reputation_id', $reputation->id)
            ->where('is_active', true)->orderBy('required_knowledge')->get();
        $exchanges = DB::table('reputation_trophy_exchanges')->where('reputation_id', $reputation->id)
            ->orderBy('sort_order')->get()->keyBy('share_item_id');
        $bosses = $this->tableStart($uk
            ? ['Бос', 'Посібник', 'Таємні знання', 'Репутація за перемогу', 'Поріг']
            : ['Босс', 'Пособие', 'Тайные знания', 'Репутация за победу', 'Порог']);
        foreach ($manuals as $manual) {
            $bosses .= '<tr><td><a href="/info/m/catalog/'.$manual->monster_id.'">'.e($manual->monster->getTranslation('name', $locale)).'</a></td>'
                .'<td align="center"><div class="structures">[[item:'.$manual->manual_share_item_id.']]</div></td>'
                .'<td align="center">'.$manual->required_knowledge.'</td><td align="center">+'.$manual->reputation_points.'</td>'
                .'<td align="center">'.($manual->reputation_cap ?? ($uk ? 'Без межі' : 'Без предела')).'</td></tr>';
        }
        $bosses .= '</tbody></table>';

        $trade = $uk
            ? '<p>У діалозі Вальдора відкрийте «Прийом трофеїв». За кожен досягнутий щабель ви отримаєте ще 10% від базової кількості Іскор. Іскри використовують для пробудження рун.</p>'
            : '<p>В диалоге Вальдора откройте «Приём трофеев». Каждая достигнутая ступень добавляет 10% к базовому количеству Искр. Искры используют для пробуждения рун.</p>';
        foreach ($exchanges->pluck('reward_share_item_id')->unique() as $rewardId) {
            $trade .= '<div class="structures">[[item:'.$rewardId.']]</div>';
        }
        $trade .= $this->tableStart($uk ? ['Трофей', 'Іскор за штуку без бонусу'] : ['Трофей', 'Искр за штуку без бонуса']);
        foreach ($exchanges as $exchange) {
            $trade .= '<tr><td align="center"><div class="structures">[[item:'.$exchange->share_item_id.']]</div></td>'
                .'<td align="center">'.$exchange->base_amount.'</td></tr>';
        }
        $trade .= '</tbody></table>';

        $tiers = $this->tableStart($uk ? ['Репутація від', 'Медаль', 'Бонус до обміну'] : ['Репутация от', 'Медаль', 'Бонус к обмену']);
        foreach ($reputation->tiers->sortBy('min_points')->values() as $rank => $tier) {
            $tiers .= '<tr><td align="center">'.$tier->min_points.'</td>'
                .'<td>'.e($tier->getTranslation('medal_name', $locale) ?: '—').'</td>'
                .'<td align="center">+'.($rank * 10).'%</td></tr>';
        }
        $tiers .= '</tbody></table>';

        return $this->frame($reputation->getTranslation('name', $locale), $intro)
            .$this->frame($uk ? 'Як отримати репутацію' : 'Как получить репутацию', $progress)
            .$this->frame($uk ? 'Боси та посібники' : 'Боссы и пособия', $bosses)
            .$this->frame($uk ? 'Обмін трофеїв' : 'Обмен трофеев', $trade)
            .$this->frame($uk ? 'Щаблі й медалі' : 'Ступени и медали', $tiers);
    }

    /** @param list<string> $headers */
    private function tableStart(array $headers): string
    {
        return '<table class="coll brd2-all p10h p4v" width="100%" cellspacing="0" cellpadding="0"><thead><tr class="bg_l">'
            .implode('', array_map(fn (string $header): string => '<th align="center">'.e($header).'</th>', $headers))
            .'</tr></thead><tbody>';
    }

    private function frame(string $title, string $body): string
    {
        return '<table class="library-game-frame" border="0" cellspacing="0" cellpadding="0"><tbody>'
            .'<tr height="22"><td width="20" class="tbl-shp-sml lt"><b></b></td><td class="tbl-shp-sml tt" align="center">'
            .'<table class="library-game-frame__title" border="0" cellspacing="0" cellpadding="0"><tbody><tr height="22">'
            .'<td width="27"><img src="/img/bg/info/tbl-usi_label-left.gif" width="27" height="22" alt=""></td>'
            .'<td class="tbl-usi_label-center" align="center">'.e($title).'</td>'
            .'<td width="27"><img src="/img/bg/info/tbl-usi_label-right.gif" width="27" height="22" alt=""></td></tr></tbody></table>'
            .'</td><td width="20" class="tbl-shp-sml rt"><b></b></td></tr>'
            .'<tr><td class="tbl-shp-sides ls">&nbsp;</td><td class="tbl-usi_bg" style="padding:8px 12px">'.$body.'</td><td class="tbl-shp-sides rs">&nbsp;</td></tr>'
            .'<tr height="18"><td width="20" class="tbl-shp-sml lb"><b></b></td><td class="tbl-shp-sml bb">&nbsp;</td><td width="20" class="tbl-shp-sml rb"><b></b></td></tr>'
            .'</tbody></table>';
    }
}
