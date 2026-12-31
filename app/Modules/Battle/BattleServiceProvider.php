<?php

declare(strict_types=1);

namespace App\Modules\Battle;

use App\Modules\Battle\Domain\Contracts\HomepageBossBattlesReader;
use App\Modules\Battle\Domain\Contracts\MonsterDropLogWriter;
use App\Modules\Battle\Domain\Contracts\RandomizerInterface;
use App\Modules\Battle\Infrastructure\MtRandomizer;
use App\Modules\Battle\Infrastructure\Persistence\EloquentHomepageBossBattlesReader;
use App\Modules\Battle\Infrastructure\Persistence\EloquentMonsterDropLogWriter;
use App\Modules\Battle\Presentation\Console\CompactBattleLogsCommand;
use App\Modules\Battle\Presentation\Console\SimulateBattleTriangle;
use App\Modules\Battle\Presentation\Console\SimulateGearTiers;
use App\Modules\Battle\Presentation\Console\SimulateLevelingEconomy;
use App\Modules\Battle\Presentation\Console\SimulatePveEncounter;
use App\Modules\Battle\Presentation\Console\SimulatePveRoster;
use App\Modules\Battle\Presentation\Console\SimulateRealPlayers;
use App\Modules\Battle\Presentation\Console\TickMonsterDotsCommand;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class BattleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(HomepageBossBattlesReader::class, EloquentHomepageBossBattlesReader::class);
        $this->app->bind(RandomizerInterface::class, MtRandomizer::class);
        $this->app->bind(MonsterDropLogWriter::class, EloquentMonsterDropLogWriter::class);
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/Presentation/Views', 'battle');

        Route::middleware(['web'])
            ->group(__DIR__.'/Presentation/Http/Route/web.php');

        if ($this->app->runningInConsole()) {
            $this->commands([CompactBattleLogsCommand::class, SimulateBattleTriangle::class, SimulatePveEncounter::class, SimulatePveRoster::class, SimulateLevelingEconomy::class, SimulateGearTiers::class, SimulateRealPlayers::class, TickMonsterDotsCommand::class]);
        }
    }
}
