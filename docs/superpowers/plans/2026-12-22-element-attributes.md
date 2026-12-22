# Стихии атаки и защиты — план реализации

> **Для исполнителя:** обязательный навык — superpowers:subagent-driven-development (рекомендуется) или superpowers:executing-plans. Шаги отмечены флажками (`- [ ]`).

**Цель:** у игроков и монстров появляются шесть стихий. Одна атакующая стихия даёт надбавку к удару, сопротивления срезают эту надбавку. Игрок поднимает стихию, вплавляя у кузнеца камни стихий (+5 за камень) в оружие и доспехи.

**Устройство:**
- Стихия оружия хранится в самом предмете (`items.element`, `items.element_value`), сопротивления доспехов — в таблице `item_element_resists` (часть доспеха может нести несколько стихий, сумма не больше потолка).
- Камень стихии — новый тип предмета `element_stone` со стихией в `share_items.element`. Камень расходуется при вплавлении, в предмет не вставляется.
- Монстр получает атакующую стихию, силу и сопротивления в своей таблице.
- Игрок собирает стихию и сопротивления в `StatSheet` через `PlayerStatService`.
- Надбавка считается в `HitCalculator::hit()` и `MagicHitCalculator::hit()` через новый интерфейс `ElementalCombatant`, поэтому все удары игроков и монстров получают её без правки стратегий.
- Новая вкладка кузнеца «Стихии»: вплавление с шансом и сброс стихии за золото.

**Технологии:** Laravel 11, MySQL 8 на проде, SQLite в тестах (схема создаётся в `setUp` теста), Blade.

## Общие ограничения

- `declare(strict_types=1);`, типы возврата у всех методов, именованные аргументы, `match` вместо `switch`, без подсказки типа `array` в сигнатурах там, где можно описать тип в докблоке.
- Тексты игроку — на русском, переводы в `lang/ru` и `lang/uk`.
- Шесть стихий: огонь, вода, земля, воздух, тьма, свет. Противоположные пары не запрещаются.
- У игрока и у монстра одна атакующая стихия.
- Один камень всегда даёт ровно +5. Крупных камней нет.
- Потолок оружия — 150. Потолок каждой части доспеха — 60 на сумму всех стихий этой части. Стихию получают 9 частей: шлем, наплечники, наручи, нагрудник, поножи, кольчуга, обувь, плащ и щит (`HELMET, SHOULDER, FOREARM, ARMOR, LEGGING, CHAIN_ARMOR, SHOES, CLOAK, SHIELD`). Перчатки и украшения — нет. Потолки — константы в `ElementInfusionRules`, позже оружие расширяется отдельной ступенью камней (не в этом плане).
- Оружие с уже выбранной стихией не принимает камень другой стихии. Сменить стихию можно только сбросом у кузнеца.
- Шанс вплавления: 100%, пока значение до вставки меньше половины потолка; дальше `100 − 60 × (значение − половина + 5) / (потолок − половина)`. Для доспеха значением считается сумма всех стихий части. Неудача: камень пропадает, значение не меняется. Гарантии после серии неудач нет.
- Сброс: стихия и все значения предмета обнуляются, камни не возвращаются, берётся золото.
- Сопротивления: сумма по 9 частям (до 540 по всем стихиям вместе).
- Надбавка: `разница = сила атаки − сопротивление цели по этой стихии`; при `разница ≤ 0` надбавки нет; до 150 — линейно до 40%; от 150 до 300 — от 40% до 70%; выше 300 — 70%. Надбавка считается от урона после брони и сама бронёй не режется. Отражение щитом считается уже от суммы.
- Если в руках два оружия с разными стихиями, атакующей стихией игрока считается стихия с большим значением (при равенстве — левой руки).
- Камни выпадают с монстров и из сундуков через существующие `monster_has_items` и `share_item_has_items`, без нового кода.
- Не коммитить и не выкладывать без просьбы. Прод — только прямым SQL с откатом в `/var/www/eternum-rpg.com/backups/`, id предметов сверять на проде.

## Файлы

```
app/Modules/Share/Domain/Enums/Element.php                         # новая: 6 стихий, label(), color()
app/Modules/Share/Domain/Enums/ShareItemType.php                   # + ELEMENT_STONE
app/Modules/Share/Infrastructure/Persistence/Models/ShareItem.php  # cast element
database/migrations/2026_12_22_130000_add_elements.php             # items, item_element_resists, share_items, monsters

app/Modules/Item/Infrastructure/Persistence/Models/Item.php                # cast element, связь elementResists()
app/Modules/Item/Infrastructure/Persistence/Models/ItemElementResist.php   # новая модель

app/Modules/Battle/Domain/Contracts/ElementalCombatant.php         # новый интерфейс
app/Modules/Battle/Domain/Services/ElementalDamage.php             # чистая формула надбавки
app/Modules/Battle/Application/DTOs/FightHitDTO.php                # + elementalDamage, element
app/Modules/Battle/Application/Services/Combat/HitCalculator.php   # надбавка физики
app/Modules/Battle/Application/Services/Combat/MagicHitCalculator.php  # надбавка магии
app/Modules/Battle/Application/Services/ElementalHitText.php       # пометка в логе
app/Modules/Battle/Application/Services/Combat/AttackService.php   # пометка в логе игрока
app/Modules/Battle/Application/Services/Combat/MonsterAttackService.php # пометка в логе монстра

app/Modules/Player/Domain/DTO/StatSheet.php                        # + ElementalCombatant
app/Modules/Player/Domain/Services/PlayerStatService.php           # сбор стихий с экипировки
app/Modules/Monster/Infrastructure/Persistence/Models/Monster.php  # + ElementalCombatant
app/Modules/Monster/Domain/DTO/MonsterCombatant.php                # + ElementalCombatant (делегирует)

app/Modules/Structure/Blacksmith/Domain/Services/ElementInfusionRules.php   # потолки, шанс, цены
app/Modules/Structure/Blacksmith/Domain/Services/ElementInfusionService.php # вплавление и сброс
app/Modules/Structure/Blacksmith/Application/UseCases/GetElementsPage.php
app/Modules/Structure/Blacksmith/Application/UseCases/InfuseElement.php
app/Modules/Structure/Blacksmith/Application/UseCases/ResetElement.php
app/Modules/Structure/Blacksmith/Presentation/Http/ElementController.php
app/Modules/Structure/Blacksmith/Presentation/Http/Route/web.php   # 3 маршрута
app/Modules/Structure/Blacksmith/Presentation/Views/elements.blade.php
app/Modules/Structure/Blacksmith/Presentation/Views/_tabs.blade.php # вкладка «Стихии»

app/Modules/Item/Application/ItemTooltip/ItemTooltipStatsBuilder.php # строка стихии в подсказке
app/Http/Controllers/Admin/ItemController.php + resources/views/admin/item/info.blade.php       # стихия камня
app/Http/Controllers/Admin/MonsterController.php + resources/views/admin/monster/info.blade.php # стихия монстра

tests/Support/StubCombatant.php                                    # + ElementalCombatant
tests/Unit/Modules/Battle/ElementalDamageTest.php
tests/Unit/Modules/Battle/ElementalHitTest.php
tests/Unit/Modules/Structure/Blacksmith/ElementInfusionRulesTest.php
tests/Feature/Modules/Structure/Blacksmith/ElementInfusionTest.php
tests/Feature/Modules/Player/ElementStatSheetTest.php
```

---

### Задача 1: перечисление стихий, тип камня, миграция

**Files:**
- Create: `app/Modules/Share/Domain/Enums/Element.php`
- Create: `database/migrations/2026_12_22_130000_add_elements.php`
- Create: `app/Modules/Item/Infrastructure/Persistence/Models/ItemElementResist.php`
- Modify: `app/Modules/Share/Domain/Enums/ShareItemType.php`, `ShareItem.php`, `Item.php`, `Monster.php`
- Test: `tests/Unit/Modules/Share/ElementEnumTest.php`

**Interfaces:**
- Produces: `enum Element: string { FIRE='fire'; WATER='water'; EARTH='earth'; AIR='air'; DARK='dark'; LIGHT='light'; label(): string; color(): string }`
- Produces: `ShareItemType::ELEMENT_STONE = 'element_stone'`
- Produces: столбцы `items.element` (string 16, null), `items.element_value` (unsigned smallint, 0); таблица `item_element_resists (id, item_id, element, value, unique(item_id, element))`; `share_items.element` (string 16, null); `monsters.element` (string 16, null), `monsters.element_power` (unsigned smallint, 0), `monsters.element_resists` (json, null).
- Produces: `Item::elementResists(): HasMany`, касты `element` → `Element` на `Item`, `ShareItem`, `Monster`, `element_resists` → `array` на `Monster`.

- [ ] **Шаг 1: тест перечисления**

```php
<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Share;

use App\Modules\Share\Domain\Enums\Element;
use PHPUnit\Framework\TestCase;

final class ElementEnumTest extends TestCase
{
    public function test_six_elements_with_labels_and_colors(): void
    {
        $this->assertSame(['fire', 'water', 'earth', 'air', 'dark', 'light'], array_column(Element::cases(), 'value'));
        foreach (Element::cases() as $element) {
            $this->assertNotSame('', $element->label());
            $this->assertMatchesRegularExpression('/^#[0-9A-F]{6}$/', $element->color());
        }
    }
}
```

- [ ] **Шаг 2: запустить — падает** (`php artisan test tests/Unit/Modules/Share/ElementEnumTest.php`, класс не найден).

- [ ] **Шаг 3: перечисление**

```php
<?php

declare(strict_types=1);

namespace App\Modules\Share\Domain\Enums;

/** Стихия атаки и защиты: оружие и монстр несут одну атакующую, доспехи — сопротивления. */
enum Element: string
{
    case FIRE = 'fire';
    case WATER = 'water';
    case EARTH = 'earth';
    case AIR = 'air';
    case DARK = 'dark';
    case LIGHT = 'light';

    public function label(): string
    {
        return match ($this) {
            self::FIRE => __('Огонь'),
            self::WATER => __('Вода'),
            self::EARTH => __('Земля'),
            self::AIR => __('Воздух'),
            self::DARK => __('Тьма'),
            self::LIGHT => __('Свет'),
        };
    }

    /** Родительный падеж для лога: «+12 урона огнём». */
    public function damageLabel(): string
    {
        return match ($this) {
            self::FIRE => __('огнём'),
            self::WATER => __('водой'),
            self::EARTH => __('землёй'),
            self::AIR => __('воздухом'),
            self::DARK => __('тьмой'),
            self::LIGHT => __('светом'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::FIRE => '#D2491E',
            self::WATER => '#2A7FD4',
            self::EARTH => '#8A6A2E',
            self::AIR => '#4FA89A',
            self::DARK => '#6B3FA0',
            self::LIGHT => '#C9A227',
        };
    }
}
```

- [ ] **Шаг 4: тип камня.** В `ShareItemType` добавить `case ELEMENT_STONE = 'element_stone';`, подпись в `label()`: `self::ELEMENT_STONE => __('Камень стихии'),`, добавить в группу `'main'` рядом с `self::GEM`. Проверить `grep -n "self::GEM" app/Modules/Share/Domain/Enums/ShareItemType.php` — во всех списках, где есть `GEM` и где речь о продаже/передаче/складе, добавить и `ELEMENT_STONE`.

- [ ] **Шаг 5: миграция**

```php
<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('items', function (Blueprint $table): void {
            $table->string('element', 16)->nullable();
            $table->unsignedSmallInteger('element_value')->default(0);
        });

        Schema::create('item_element_resists', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->string('element', 16);
            $table->unsignedSmallInteger('value')->default(0);
            $table->timestamps();
            $table->unique(['item_id', 'element']);
        });

        Schema::table('share_items', function (Blueprint $table): void {
            $table->string('element', 16)->nullable()->comment('Стихия камня стихии');
        });

        Schema::table('monsters', function (Blueprint $table): void {
            $table->string('element', 16)->nullable();
            $table->unsignedSmallInteger('element_power')->default(0);
            $table->json('element_resists')->nullable()->comment('{"fire": 40, "water": 10}');
        });
    }

    public function down(): void
    {
        Schema::table('monsters', function (Blueprint $table): void {
            $table->dropColumn(['element', 'element_power', 'element_resists']);
        });
        Schema::table('share_items', function (Blueprint $table): void {
            $table->dropColumn('element');
        });
        Schema::dropIfExists('item_element_resists');
        Schema::table('items', function (Blueprint $table): void {
            $table->dropColumn(['element', 'element_value']);
        });
    }
};
```

- [ ] **Шаг 6: модели.**

`ItemElementResist`:

```php
<?php

declare(strict_types=1);

namespace App\Modules\Item\Infrastructure\Persistence\Models;

use App\Modules\Share\Domain\Enums\Element;
use Illuminate\Database\Eloquent\Model;

/** Сопротивление стихии на части доспеха. */
class ItemElementResist extends Model
{
    protected $fillable = ['item_id', 'element', 'value'];

    protected $casts = ['element' => Element::class, 'value' => 'integer'];
}
```

В `Item`: в `$casts` добавить `'element' => Element::class, 'element_value' => 'integer'`, метод

```php
/** Сопротивления стихий части доспеха. */
public function elementResists(): HasMany
{
    return $this->hasMany(ItemElementResist::class);
}
```

В `ShareItem` и `Monster` добавить каст `'element' => Element::class`, в `Monster` ещё `'element_resists' => 'array'`, `'element_power' => 'integer'`. Если у модели есть `$fillable`, добавить туда новые столбцы.

- [ ] **Шаг 7: тесты зелёные** (`php artisan test tests/Unit/Modules/Share/ElementEnumTest.php`), `php artisan migrate` локально проходит, `php artisan migrate:rollback --step=1` и снова `migrate` проходят.

---

### Задача 2: формула надбавки

**Files:**
- Create: `app/Modules/Battle/Domain/Services/ElementalDamage.php`
- Test: `tests/Unit/Modules/Battle/ElementalDamageTest.php`

**Interfaces:**
- Produces: `ElementalDamage::bonusPercent(int $difference): float`, `ElementalDamage::bonus(int $damage, int $attackPower, int $targetResist): int`.

- [ ] **Шаг 1: тест**

```php
<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Battle;

use App\Modules\Battle\Domain\Services\ElementalDamage;
use PHPUnit\Framework\TestCase;

final class ElementalDamageTest extends TestCase
{
    public function test_bonus_curve_points(): void
    {
        $this->assertSame(0.0, ElementalDamage::bonusPercent(0));
        $this->assertSame(0.0, ElementalDamage::bonusPercent(-40));
        $this->assertEqualsWithDelta(13.33, ElementalDamage::bonusPercent(50), 0.01);
        $this->assertEqualsWithDelta(26.67, ElementalDamage::bonusPercent(100), 0.01);
        $this->assertSame(40.0, ElementalDamage::bonusPercent(150));
        $this->assertSame(50.0, ElementalDamage::bonusPercent(200));
        $this->assertSame(60.0, ElementalDamage::bonusPercent(250));
        $this->assertSame(70.0, ElementalDamage::bonusPercent(300));
        $this->assertSame(70.0, ElementalDamage::bonusPercent(500));
    }

    public function test_bonus_uses_difference_of_power_and_resist(): void
    {
        $this->assertSame(40, ElementalDamage::bonus(damage: 100, attackPower: 150, targetResist: 0));
        $this->assertSame(0, ElementalDamage::bonus(damage: 100, attackPower: 60, targetResist: 60));
        $this->assertSame(0, ElementalDamage::bonus(damage: 100, attackPower: 30, targetResist: 90));
        $this->assertSame(27, ElementalDamage::bonus(damage: 100, attackPower: 150, targetResist: 50));
        $this->assertSame(0, ElementalDamage::bonus(damage: 0, attackPower: 150, targetResist: 0));
    }
}
```

- [ ] **Шаг 2: запустить — падает.**

- [ ] **Шаг 3: реализация**

```php
<?php

declare(strict_types=1);

namespace App\Modules\Battle\Domain\Services;

/**
 * Надбавка стихии к удару: от разницы «сила атаки − сопротивление цели».
 * До 150 — линейно до 40%, от 150 до 300 — от 40% до 70%, выше — 70%.
 */
final class ElementalDamage
{
    private const FIRST_STEP = 150;

    private const FIRST_PERCENT = 40.0;

    private const SECOND_STEP = 300;

    private const MAX_PERCENT = 70.0;

    public static function bonusPercent(int $difference): float
    {
        if ($difference <= 0) {
            return 0.0;
        }
        if ($difference <= self::FIRST_STEP) {
            return $difference / self::FIRST_STEP * self::FIRST_PERCENT;
        }
        if ($difference >= self::SECOND_STEP) {
            return self::MAX_PERCENT;
        }

        $share = ($difference - self::FIRST_STEP) / (self::SECOND_STEP - self::FIRST_STEP);

        return self::FIRST_PERCENT + $share * (self::MAX_PERCENT - self::FIRST_PERCENT);
    }

    public static function bonus(int $damage, int $attackPower, int $targetResist): int
    {
        if ($damage <= 0) {
            return 0;
        }

        return (int) round($damage * self::bonusPercent($attackPower - $targetResist) / 100);
    }
}
```

- [ ] **Шаг 4: тесты зелёные.**

---

### Задача 3: интерфейс бойца со стихией и надбавка в ударе

**Files:**
- Create: `app/Modules/Battle/Domain/Contracts/ElementalCombatant.php`
- Modify: `FightHitDTO.php`, `HitCalculator.php`, `MagicHitCalculator.php`, `tests/Support/StubCombatant.php`
- Test: `tests/Unit/Modules/Battle/ElementalHitTest.php`

**Interfaces:**
- Consumes: `Element`, `ElementalDamage::bonus()`.
- Produces: `interface ElementalCombatant { elementAttack(): ?Element; elementPower(): int; elementResist(Element $element): int; }`
- Produces: `FightHitDTO::getElementalDamage(): int`, `setElementalDamage(int): self`, `getElement(): ?Element`, `setElement(?Element): self`.
- Produces: `HitCalculator::elementalBonus(FightHitInterface $attacker, FightHitInterface $defender, int $damage, FightHitDTO $dto): int` (public static, используется и в магии).

- [ ] **Шаг 1: интерфейс**

```php
<?php

declare(strict_types=1);

namespace App\Modules\Battle\Domain\Contracts;

use App\Modules\Share\Domain\Enums\Element;

/** Боец со стихией: одна атакующая стихия и сопротивления по каждой. Боец без интерфейса стихий не имеет. */
interface ElementalCombatant
{
    public function elementAttack(): ?Element;

    public function elementPower(): int;

    public function elementResist(Element $element): int;
}
```

- [ ] **Шаг 2: `StubCombatant` реализует `ElementalCombatant`.** Новые параметры конструктора в конце, со значениями по умолчанию, чтобы старые тесты не менялись:

```php
private ?Element $element = null,
private int $elementPower = 0,
/** @var array<string, int> */
private array $elementResists = [],
```

```php
public function elementAttack(): ?Element
{
    return $this->element;
}

public function elementPower(): int
{
    return $this->element === null ? 0 : $this->elementPower;
}

public function elementResist(Element $element): int
{
    return (int) ($this->elementResists[$element->value] ?? 0);
}
```

- [ ] **Шаг 3: тест удара**

```php
<?php

declare(strict_types=1);

namespace Tests\Unit\Modules\Battle;

use App\Modules\Battle\Application\Services\Combat\HitCalculator;
use App\Modules\Battle\Domain\Contracts\RandomizerInterface;
use App\Modules\Share\Domain\Enums\Element;
use Mockery;
use PHPUnit\Framework\TestCase;
use Tests\Support\StubCombatant;

final class ElementalHitTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_fire_attack_adds_bonus_on_top_of_armor_mitigated_damage(): void
    {
        $plain = $this->hit(new StubCombatant, new StubCombatant);
        $fire = $this->hit(new StubCombatant(element: Element::FIRE, elementPower: 150), new StubCombatant);

        $this->assertSame(0, $plain->getElementalDamage());
        $this->assertSame((int) round($plain->getDamage() * 0.4), $fire->getElementalDamage());
        $this->assertSame($plain->getDamage() + $fire->getElementalDamage(), $fire->getDamage());
        $this->assertSame(Element::FIRE, $fire->getElement());
    }

    public function test_matching_resist_cancels_bonus_other_element_resist_does_not(): void
    {
        $attacker = new StubCombatant(element: Element::FIRE, elementPower: 60);

        $this->assertSame(0, $this->hit($attacker, new StubCombatant(elementResists: ['fire' => 60]))->getElementalDamage());
        $this->assertGreaterThan(0, $this->hit($attacker, new StubCombatant(elementResists: ['water' => 60]))->getElementalDamage());
    }

    private function hit(StubCombatant $attacker, StubCombatant $defender): \App\Modules\Battle\Application\DTOs\FightHitDTO
    {
        $random = Mockery::mock(RandomizerInterface::class);
        $random->shouldReceive('between')->andReturn(100);
        $random->shouldReceive('chance')->andReturn(false);

        return (new HitCalculator($random))->hit($attacker, $defender, 100, 100);
    }
}
```

- [ ] **Шаг 4: запустить — падает.**

- [ ] **Шаг 5: `FightHitDTO`.** Добавить поля и методы по образцу `armorAbsorbed`:

```php
private int $elementalDamage = 0;

private ?Element $element = null;

public function getElementalDamage(): int
{
    return $this->elementalDamage;
}

public function setElementalDamage(int $elementalDamage): self
{
    $this->elementalDamage = $elementalDamage;

    return $this;
}

public function getElement(): ?Element
{
    return $this->element;
}

public function setElement(?Element $element): self
{
    $this->element = $element;

    return $this;
}
```

- [ ] **Шаг 6: `HitCalculator`.** Перед `applyShieldBlock` в `hit()`:

```php
$final = max(1, (int) round($final));
$dto->setArmorAbsorbed(max(0, $damage - $final));
$final += self::elementalBonus($attacker, $defender, $final, $dto);

[$final, $reflected, $blocked] = $this->applyShieldBlock($defender, $final);
```

И новый метод:

```php
/**
 * Надбавка стихии атакующего от урона после брони. Сама надбавка бронёй не режется,
 * её срезает только сопротивление цели этой же стихии.
 */
public static function elementalBonus(FightHitInterface $attacker, FightHitInterface $defender, int $damage, FightHitDTO $dto): int
{
    if (! $attacker instanceof ElementalCombatant || ($element = $attacker->elementAttack()) === null) {
        return 0;
    }
    $resist = $defender instanceof ElementalCombatant ? $defender->elementResist($element) : 0;
    $bonus = ElementalDamage::bonus($damage, $attacker->elementPower(), $resist);
    if ($bonus > 0) {
        $dto->setElementalDamage($bonus)->setElement($element);
    }

    return $bonus;
}
```

- [ ] **Шаг 7: `MagicHitCalculator`.** Открыть `hit()`, найти место, где итоговый урон уже уменьшен магическим сопротивлением и записывается в DTO (`setDamage`). Прямо перед этим добавить `$final += HitCalculator::elementalBonus($attacker, $defender, $final, $dto);` (имена переменных взять из метода). Дописать в `tests/Unit/Modules/Battle/MagicHitCalculatorTest.php` тест: атакующий `StubCombatant(intelligence: 50, element: Element::FIRE, elementPower: 150)` наносит на `round(базовый × 0,4)` больше, чем без стихии.

- [ ] **Шаг 8: все тесты боя зелёные** (`php artisan test tests/Unit/Modules/Battle`).

---

### Задача 4: стихии игрока и монстра

**Files:**
- Modify: `StatSheet.php`, `PlayerStatService.php`, `Monster.php`, `MonsterCombatant.php`
- Test: `tests/Feature/Modules/Player/ElementStatSheetTest.php`, дописать `tests/Unit/Modules/Battle/ElementalHitTest.php`

**Interfaces:**
- Consumes: `ElementalCombatant`, `Item::elementResists()`, `items.element`, `monsters.element*`.
- Produces: `StatSheet::$elementAttack (?Element)`, `StatSheet::$elementPower (int)`, `StatSheet::$elementResists (array<string,int>)` и методы интерфейса.

- [ ] **Шаг 1: `StatSheet implements FightHitInterface, ElementalCombatant`.**

```php
public ?Element $elementAttack = null;

public int $elementPower = 0;

/** @var array<string, int> сопротивления по стихиям (ключ — Element::value) */
public array $elementResists = [];

public function elementAttack(): ?Element
{
    return $this->elementAttack;
}

public function elementPower(): int
{
    return $this->elementAttack === null ? 0 : $this->elementPower;
}

public function elementResist(Element $element): int
{
    return (int) ($this->elementResists[$element->value] ?? 0);
}
```

- [ ] **Шаг 2: сбор в `PlayerStatService`.** Найти, где `StatSheet` заполняется после расчёта модификаторов (метод `resolve`/сборка листа). Добавить вызов частного метода, которому передаётся экипировка (`$equip`) и лист:

```php
/**
 * Стихия атаки — с оружия в руках (при двух разных — с большим значением, при равенстве левая рука),
 * сопротивления — сумма по частям из ElementInfusionRules::armorTypes() (8 частей доспеха и щит).
 */
private function applyElements(StatSheet $sheet, object $equip, iterable $equippedItems): void
{
    $weapons = array_filter([$equip->handLeft, $equip->handRight], static fn ($item): bool => $item instanceof Item
        && $item->element !== null && $item->element_value > 0);
    usort($weapons, static fn (Item $a, Item $b): int => $b->element_value <=> $a->element_value);
    $main = $weapons[0] ?? null;
    $sheet->elementAttack = $main?->element;
    $sheet->elementPower = (int) ($main?->element_value ?? 0);

    $resists = [];
    foreach ($equippedItems as $item) {
        foreach ($item->elementResists as $resist) {
            $resists[$resist->element->value] = ($resists[$resist->element->value] ?? 0) + $resist->value;
        }
    }
    $sheet->elementResists = $resists;
}
```

Тип `$equip` заменить на настоящий класс экипировки (посмотреть, что возвращает загрузчик экипировки в `resolve`), `$equippedItems` — та же коллекция `$allSlots`, по которой идёт цикл камней. Связь `elementResists` добавить в eager-load рядом с `gems` и `runes`, иначе будет запрос на каждый предмет.

- [ ] **Шаг 3: `Monster implements ElementalCombatant`** (модель используется в `MonsterAttackService` напрямую):

```php
public function elementAttack(): ?Element
{
    return $this->element_power > 0 ? $this->element : null;
}

public function elementPower(): int
{
    return $this->elementAttack() === null ? 0 : (int) $this->element_power;
}

public function elementResist(Element $element): int
{
    return (int) (($this->element_resists ?? [])[$element->value] ?? 0);
}
```

`MonsterCombatant implements ElementalCombatant` — три метода делегируют `$this->monster`.

- [ ] **Шаг 4: тест листа игрока** — по образцу `tests/Feature/Modules/Structure/Blacksmith/BagRuneTest.php` (схема в `setUp`, SQLite в памяти): игрок с мечом (`element = fire`, `element_value = 80`) в левой руке, топором (`water`, 40) в правой, шлемом с `fire 30` и плащом с `fire 20, dark 10`. Ожидается `elementAttack = FIRE`, `elementPower = 80`, `elementResists = ['fire' => 50, 'dark' => 10]`. Если собрать полный `resolve()` в тесте слишком тяжело (много таблиц), вынести `applyElements` в отдельный публичный класс `PlayerElementSheet` в `Player/Domain/Services` и тестировать его на моделях без БД (`new Item(['element' => 'fire', 'element_value' => 80])` и `setRelation('elementResists', collect([...]))`).

- [ ] **Шаг 5: тест монстра.** В `ElementalHitTest` добавить: `new Monster(['element' => 'fire', 'element_power' => 150, 'element_resists' => ['water' => 40]])` — `elementAttack()` даёт `FIRE`, `elementResist(Element::WATER)` даёт 40, при `element_power = 0` — `null`.

- [ ] **Шаг 6: все тесты боя и игрока зелёные** (`php artisan test tests/Unit/Modules/Battle tests/Feature/Modules/Player`).

---

### Задача 5: пометка стихии в логе боя

**Files:**
- Create: `app/Modules/Battle/Application/Services/ElementalHitText.php`
- Modify: `AttackService.php` (`hitLog`), `MonsterAttackService.php` (рядом с `armorAbsorbedText`)
- Test: `tests/Unit/Modules/Battle/ElementalHitTextTest.php`

**Interfaces:**
- Produces: `ElementalHitText::for(FightHitDTO $hit): string` — пусто или `' <span style="color:#D2491E">(+12 урона огнём)</span>'`.

- [ ] **Шаг 1: тест**

```php
public function test_text_only_when_bonus_present(): void
{
    $this->assertSame('', ElementalHitText::for(new FightHitDTO));

    $hit = (new FightHitDTO)->setElementalDamage(12)->setElement(Element::FIRE);
    $this->assertSame(' <span style="color:#D2491E">(+12 урона огнём)</span>', ElementalHitText::for($hit));
}
```

- [ ] **Шаг 2: реализация**

```php
<?php

declare(strict_types=1);

namespace App\Modules\Battle\Application\Services;

use App\Modules\Battle\Application\DTOs\FightHitDTO;

/** Цветная пометка надбавки стихии в строке лога. Урон уже включён в общий урон удара. */
final class ElementalHitText
{
    public static function for(FightHitDTO $hit): string
    {
        $element = $hit->getElement();
        if ($element === null || $hit->getElementalDamage() <= 0) {
            return '';
        }

        return sprintf(
            ' <span style="color:%s">(%s)</span>',
            $element->color(),
            __('+:n урона :element', ['n' => $hit->getElementalDamage(), 'element' => $element->damageLabel()]),
        );
    }
}
```

- [ ] **Шаг 3: подключение.** В `MonsterAttackService` во всех четырёх местах, где стоит `$this->armorAbsorbedText($hit)`, дописать `.ElementalHitText::for($hit)` сразу после него. В `AttackService::hitLog()` к возвращаемой строке при `! $miss` дописать `.ElementalHitText::for($hit)`. Лог хранится готовым HTML, `BattleLogTranslator::format` не трогаем — проверить, что пометка не попадает внутрь переводимой фразы (смотреть, как сейчас подклеивается `armorAbsorbedText`).

- [ ] **Шаг 4: переводы.** В `lang/uk.json` добавить `"+:n урона :element": "+:n шкоди :element"`, `"огнём": "вогнем"`, `"водой": "водою"`, `"землёй": "землею"`, `"воздухом": "повітрям"`, `"тьмой": "темрявою"`, `"светом": "світлом"`, `"Огонь": "Вогонь"`, `"Вода": "Вода"`, `"Земля": "Земля"`, `"Воздух": "Повітря"`, `"Тьма": "Темрява"`, `"Свет": "Світло"`, `"Камень стихии": "Камінь стихії"`.

- [ ] **Шаг 5: тесты зелёные.**

---

### Задача 6: правила вплавления

**Files:**
- Create: `app/Modules/Structure/Blacksmith/Domain/Services/ElementInfusionRules.php`
- Test: `tests/Unit/Modules/Structure/Blacksmith/ElementInfusionRulesTest.php`

**Interfaces:**
- Produces: константы `STEP = 5`, `WEAPON_CAP = 150`, `ARMOR_CAP = 60`; `capFor(ShareItemType $type): int` (0 — нельзя), `chance(int $current, int $cap): int`, `infuseCost(int $current): int`, `resetCost(int $total): int`.

- [ ] **Шаг 1: тест**

```php
public function test_weapon_chance_table(): void
{
    $expected = [0 => 100, 70 => 100, 75 => 96, 80 => 92, 100 => 76, 110 => 68, 125 => 56, 140 => 44, 145 => 40, 150 => 0];
    foreach ($expected as $current => $chance) {
        $this->assertSame($chance, ElementInfusionRules::chance($current, ElementInfusionRules::WEAPON_CAP), "value {$current}");
    }
}

public function test_armor_chance_table(): void
{
    $expected = [0 => 100, 25 => 100, 30 => 90, 35 => 80, 40 => 70, 45 => 60, 50 => 50, 55 => 40, 60 => 0];
    foreach ($expected as $current => $chance) {
        $this->assertSame($chance, ElementInfusionRules::chance($current, ElementInfusionRules::ARMOR_CAP), "value {$current}");
    }
}

public function test_caps_by_item_type(): void
{
    $this->assertSame(150, ElementInfusionRules::capFor(ShareItemType::WEAPON));
    $this->assertSame(60, ElementInfusionRules::capFor(ShareItemType::HELMET));
    $this->assertSame(60, ElementInfusionRules::capFor(ShareItemType::CLOAK));
    $this->assertSame(0, ElementInfusionRules::capFor(ShareItemType::GLOVES));
    $this->assertSame(60, ElementInfusionRules::capFor(ShareItemType::SHIELD));
    $this->assertSame(0, ElementInfusionRules::capFor(ShareItemType::RING));
}
```

- [ ] **Шаг 2: запустить — падает.**

- [ ] **Шаг 3: реализация**

```php
<?php

declare(strict_types=1);

namespace App\Modules\Structure\Blacksmith\Domain\Services;

use App\Modules\Share\Domain\Enums\ShareItemType;

/**
 * Правила вплавления камней стихий: потолки, шанс и цены.
 * Шанс 100%, пока значение до вставки меньше половины потолка; дальше равными шагами до 40% на последнем камне.
 */
final class ElementInfusionRules
{
    public const STEP = 5;

    public const WEAPON_CAP = 150;

    public const ARMOR_CAP = 60;

    private const MIN_CHANCE = 40;

    /** Золото за попытку: база + за каждые набранные единицы. Цифры балансные, правятся тут. */
    private const INFUSE_BASE_COST = 500;

    private const INFUSE_COST_PER_POINT = 50;

    private const RESET_COST_PER_POINT = 100;

    /**
     * Части со стихией: 8 частей доспеха и щит. Перчатки и украшения стихию не несут.
     *
     * @return list<ShareItemType>
     */
    public static function armorTypes(): array
    {
        return [
            ShareItemType::HELMET,
            ShareItemType::SHOULDER,
            ShareItemType::FOREARM,
            ShareItemType::ARMOR,
            ShareItemType::LEGGING,
            ShareItemType::CHAIN_ARMOR,
            ShareItemType::SHOES,
            ShareItemType::CLOAK,
            ShareItemType::SHIELD,
        ];
    }

    public static function capFor(ShareItemType $type): int
    {
        return match (true) {
            $type === ShareItemType::WEAPON => self::WEAPON_CAP,
            in_array($type, self::armorTypes(), true) => self::ARMOR_CAP,
            default => 0,
        };
    }

    public static function chance(int $current, int $cap): int
    {
        if ($cap <= 0 || $current >= $cap) {
            return 0;
        }
        $half = intdiv($cap, 2);
        if ($current < $half) {
            return 100;
        }

        return (int) round(100 - (100 - self::MIN_CHANCE) * ($current - $half + self::STEP) / ($cap - $half));
    }

    public static function infuseCost(int $current): int
    {
        return self::INFUSE_BASE_COST + $current * self::INFUSE_COST_PER_POINT;
    }

    public static function resetCost(int $total): int
    {
        return $total * self::RESET_COST_PER_POINT;
    }
}
```

- [ ] **Шаг 4: тесты зелёные.**

---

### Задача 7: вплавление и сброс

**Files:**
- Create: `app/Modules/Structure/Blacksmith/Domain/Services/ElementInfusionService.php`
- Test: `tests/Feature/Modules/Structure/Blacksmith/ElementInfusionTest.php`

**Interfaces:**
- Consumes: `ElementInfusionRules`, `RandomizerInterface::chance(float)`, `Backpack`, `Item::elementResists()`, `ShareItem::$element`.
- Produces: `infuse(User $user, Backpack $itemSlot, Backpack $stoneSlot): array{success: bool, message: string}`, `reset(User $user, Item $item): array{success: bool, message: string}`.

- [ ] **Шаг 1: тест** — схема в `setUp` по образцу `BagRuneTest` (таблицы `users`, `share_items` со столбцами `type` и `element`, `items` с `element`/`element_value`, `item_element_resists`, `backpacks`). Случайность — `Mockery::mock(RandomizerInterface::class)`. Случаи:
  1. Меч без стихии + камень огня при `chance → true`: `items.element = fire`, `element_value = 5`, камней в рюкзаке на 1 меньше, золото списано на `infuseCost(0)`.
  2. Меч с огнём 145 + камень огня при `chance → false`: значение 145, камень потрачен, золото списано, сообщение о неудаче. Проверить, что `chance` вызван с `40.0`.
  3. Меч с огнём 40 + камень воды: отказ «У оружия уже стихия Огонь. Сбросьте её у кузнеца.», камень и золото на месте.
  4. Меч с огнём 150: отказ «Достигнут предел стихии», камень на месте.
  5. Шлем с `fire 30` + камень тьмы при `chance → true`: строка `dark 5`, шанс считался от суммы 30 (`90.0`).
  6. Перчатки или кольцо + камень: отказ «В этот предмет стихию вплавить нельзя».
  7. Не хватает золота: отказ, камень на месте.
  8. Сброс меча с огнём 100: `element = null`, `element_value = 0`, списано `resetCost(100)`. Сброс шлема удаляет все строки `item_element_resists`.

- [ ] **Шаг 2: запустить — падает.**

- [ ] **Шаг 3: реализация**

```php
<?php

declare(strict_types=1);

namespace App\Modules\Structure\Blacksmith\Domain\Services;

use App\Modules\Backpack\Domain\Models\Backpack;
use App\Modules\Battle\Domain\Contracts\RandomizerInterface;
use App\Modules\Item\Infrastructure\Persistence\Models\Item;
use App\Modules\Item\Infrastructure\Persistence\Models\ItemElementResist;
use App\Modules\Share\Domain\Enums\ShareItemType;
use App\Modules\User\Infrastructure\Persistence\Models\User;

/** Вплавление камня стихии (+5 с шансом, камень тратится всегда) и сброс стихии предмета. */
final readonly class ElementInfusionService
{
    public function __construct(private RandomizerInterface $random) {}

    /** @return array{success: bool, message: string} */
    public function infuse(User $user, Backpack $itemSlot, Backpack $stoneSlot): array
    {
        $item = $itemSlot->item;
        $stone = $stoneSlot->item->itemInfo;
        if ($stone->type !== ShareItemType::ELEMENT_STONE || $stone->element === null) {
            return ['success' => false, 'message' => __('Это не камень стихии.')];
        }

        $type = $item->itemInfo->type;
        $cap = ElementInfusionRules::capFor($type);
        if ($cap === 0) {
            return ['success' => false, 'message' => __('В этот предмет стихию вплавить нельзя.')];
        }

        $isWeapon = $type === ShareItemType::WEAPON;
        if ($isWeapon && $item->element !== null && $item->element !== $stone->element) {
            return ['success' => false, 'message' => __('У оружия уже стихия :element. Сбросьте её у кузнеца.', ['element' => $item->element->label()])];
        }

        $current = $isWeapon ? (int) $item->element_value : (int) $item->elementResists()->sum('value');
        if ($current >= $cap) {
            return ['success' => false, 'message' => __('Достигнут предел стихии (:cap).', ['cap' => $cap])];
        }

        $cost = ElementInfusionRules::infuseCost($current);
        if ($user->money < $cost) {
            return ['success' => false, 'message' => __('Недостаточно монет. Нужно: :cost', ['cost' => $cost])];
        }

        $user->money -= $cost;
        $user->save();
        $this->consumeOne($stoneSlot);

        $chance = ElementInfusionRules::chance($current, $cap);
        if (! $this->random->chance((float) $chance)) {
            return ['success' => false, 'message' => __('Камень рассыпался, стихия не изменилась (шанс был :chance%).', ['chance' => $chance])];
        }

        if ($isWeapon) {
            $item->element = $stone->element;
            $item->element_value = $current + ElementInfusionRules::STEP;
            $item->save();
            $value = $item->element_value;
        } else {
            $resist = ItemElementResist::query()->firstOrNew(['item_id' => $item->id, 'element' => $stone->element->value]);
            $resist->value = (int) $resist->value + ElementInfusionRules::STEP;
            $resist->save();
            $value = $resist->value;
        }

        return ['success' => true, 'message' => __(':element: :value из :cap.', [
            'element' => $stone->element->label(), 'value' => $value, 'cap' => $cap,
        ])];
    }

    /** @return array{success: bool, message: string} */
    public function reset(User $user, Item $item): array
    {
        $total = (int) $item->element_value + (int) $item->elementResists()->sum('value');
        if ($total === 0) {
            return ['success' => false, 'message' => __('На предмете нет стихии.')];
        }

        $cost = ElementInfusionRules::resetCost($total);
        if ($user->money < $cost) {
            return ['success' => false, 'message' => __('Недостаточно монет. Нужно: :cost', ['cost' => $cost])];
        }

        $user->money -= $cost;
        $user->save();
        $item->element = null;
        $item->element_value = 0;
        $item->save();
        $item->elementResists()->delete();

        return ['success' => true, 'message' => __('Стихия сброшена.')];
    }

    private function consumeOne(Backpack $slot): void
    {
        if ($slot->count > 1) {
            $slot->count -= 1;
            $slot->save();

            return;
        }
        $slot->delete();
        $slot->item->delete();
    }
}
```

`consumeOne` повторяет `GemService` — если там уже есть общий метод расхода из рюкзака (`consumeFromBackpack`), использовать его вместо копии.

- [ ] **Шаг 4: тесты зелёные.**

---

### Задача 8: вкладка кузнеца «Стихии»

**Files:**
- Create: `GetElementsPage.php`, `InfuseElement.php`, `ResetElement.php`, `ElementController.php`, `elements.blade.php`
- Modify: `Route/web.php`, `_tabs.blade.php`
- Test: дописать `tests/Feature/Modules/Structure/Blacksmith/ElementInfusionTest.php` (вызов сценариев через `InfuseElement`/`ResetElement`)

**Interfaces:**
- Consumes: `ElementInfusionService`, `BlacksmithInventoryRepository::findOwnedSlotByTypes()`, `TransactionManager::run()`, `BlacksmithPagePresenter`.
- Produces: маршруты `blacksmith.elements` (GET `/blacksmith/{id}/elements`), `blacksmith.elements.infuse` (POST, `item_id`, `stone_id`), `blacksmith.elements.reset` (POST, `item_id`).

- [ ] **Шаг 1: сценарии.** `InfuseElement` — копия устройства `InsertGem`: найти предмет среди `WEAPON` и `ElementInfusionRules::armorTypes()`, камень среди `ELEMENT_STONE`, вызвать `ElementInfusionService::infuse` внутри `TransactionManager::run`, вернуть `BlacksmithActionResultDTO`. `ResetElement` — то же для `reset`. Для заблокированных строк: внутри транзакции перечитать пользователя с `lockForUpdate()`, как в `OpenHallChest`, чтобы двойной клик не списал золото дважды.

- [ ] **Шаг 2: страница.** `GetElementsPage` по образцу `GetGemsPage`: предметы рюкзака, где `ElementInfusionRules::capFor(type) > 0`; камни стихий рюкзака; для каждого предмета — текущая стихия и значения, потолок, шанс следующего камня, цена попытки и цена сброса (всё через `ElementInfusionRules`).

- [ ] **Шаг 3: контроллер и маршруты.** `ElementController` по образцу `GemController` (`index`, `infuse`, `reset`, ответ JSON или переадресация с `session()->flash('message', ...)`). Маршруты добавить в `Route/web.php` рядом с камнями.

- [ ] **Шаг 4: вид.** `elements.blade.php` по разметке `gems.blade.php`: список предметов, у каждого — строка стихий цветом `Element::color()`, «Шанс: N%», «Цена: N», выбор камня и кнопка «Вплавить», кнопка «Сбросить стихию (N монет)» с подтверждением. Во вкладках `_tabs.blade.php` пункт «Стихии».

- [ ] **Шаг 5: проверка в браузере** (навык `run`): вплавить в меч 2–3 камня, увидеть рост значения и шанса; попробовать камень другой стихии — отказ; сбросить — значение 0, золото списано.

---

### Задача 9: подсказка предмета, герой, админка

**Files:**
- Modify: `ItemTooltipStatsBuilder.php`, `app/Http/Controllers/Admin/ItemController.php`, `resources/views/admin/item/info.blade.php`, `app/Http/Controllers/Admin/MonsterController.php`, `resources/views/admin/monster/info.blade.php`
- Test: дописать тест подсказки, если для `ItemTooltipStatsBuilder` есть тесты (`grep -rl ItemTooltipStatsBuilder tests`)

- [ ] **Шаг 1: подсказка.** В `ItemTooltipStatsBuilder` рядом с выводом `effect_group`: для оружия со стихией — строка «Стихия: Огонь 80 / 150» цветом стихии; для доспеха — строка на каждую запись `elementResists` «Защита: Огонь 30» и итог «/ 60». Для камня стихии — «Вплавление: +5 к стихии Огонь». Связь `elementResists` загрузить там, где подсказки строятся пачкой, чтобы не было запроса на предмет.

- [ ] **Шаг 2: герой.** На странице героя рядом с магическим сопротивлением показать атакующую стихию и сопротивления из `StatSheet` (найти, где выводится `getMagicResistance()` в виде героя).

- [ ] **Шаг 3: админка камня.** На карточке предмета для типа `element_stone` — выпадающий список стихий, сохранение в `share_items.element` (проверка `Rule::in(array_column(Element::cases(), 'value'))`), по образцу формы `effect_group`.

- [ ] **Шаг 4: админка монстра.** В форме монстра (`info.blade.php`, рядом с `magic_resistance`) — список «Стихия атаки», поле «Сила стихии» (0–300) и шесть полей сопротивлений. В `MonsterController` сохранить `element` (или `null`), `element_power`, `element_resists` как массив только с ненулевыми значениями. После сохранения сбросить `MapMonstersCache::flush()`.

- [ ] **Шаг 5: полный прогон** `php artisan test tests/Unit/Modules/Battle tests/Unit/Modules/Structure tests/Feature/Modules/Structure/Blacksmith tests/Feature/Modules/Player` и `php artisan pint`.

---

### Задача 10: контент (после деплоя, только SQL на проде)

- [ ] **Шаг 1:** создать шесть предметов `type = 'element_stone'`: «Камень огня», «Камень воды», «Камень земли», «Камень воздуха», «Камень тьмы», «Камень света» с `element` и картинками. Сначала откат в `backups/`.
- [ ] **Шаг 2:** проставить стихии монстрам по картам (например, «Пепельные Глубины» — огонь) — список и силу согласовать отдельно.
- [ ] **Шаг 3:** выпадение камней — строки в `monster_has_items` и в сундуках; шансы согласовать отдельно. Сбросить `MapMonstersCache`.
- [ ] **Шаг 4:** статья библиотеки о стихиях — после утверждения цифр.

## Отличия реализации от плана

- Надбавка снижена: до 150 — до 25%, до 300 — до 45% (было 40% / 70%), и считается от урона без крита — крит стихию не усиливает.
- Стихия атаки хранится по рукам (`StatSheet::elementByHand`): удар рукой берёт стихию только своего оружия.
- Цены: попытка 30 000 + 1 500 за набранную единицу, сброс 5 000 за единицу.

- Список частей со стихией — `ShareItemType::elementResistTypes()` (8 частей доспеха и щит), а не метод в `ElementInfusionRules`: он нужен и листу игрока, и кузнецу.
- Сбор стихий игрока вынесен в `Player/Domain/Services/PlayerElementSheet` и тестируется без БД (`tests/Unit/Modules/Player/PlayerElementSheetTest.php`). `PlayerEquipmentLoader` грузит `elementResists` одним запросом вместе с камнями и рунами.
- Вкладка кузнеца — Vue-компонент `resources/js/blacksmith/SmithElements.vue` (кузница целиком на Vue); `elements.blade.php` — запасная страница для `?plain=1`.
- Пометка стихии в логе игрока приклеивается к числу урона: фразы заканчиваются на `</p>`.
- Вплавлять и сбрасывать можно только не надетые предметы (как списки камней и рун).
- Камни стихий показываются в рюкзаке в разделе «Камни».

## Самопроверка плана

- Все требования из обсуждения покрыты: 6 стихий (з.1), одна атакующая (з.4), +5 за камень (з.6–7), потолки 150/60 (з.6), запрет смены без сброса (з.7), сброс у кузнеца (з.7–8), шанс по таблице (з.6), надбавка до 40/70% (з.2), дроп без нового кода (з.10).
- Открытые решения: цены попытки и сброса (константы в `ElementInfusionRules`), стихии и сила мобов, шансы выпадения камней.
