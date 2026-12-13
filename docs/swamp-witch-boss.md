# Сумрачная Трясина и Омут Ведьмы: босс

Новая ветка: переход с Пепельных Предгорий → **Сумрачная Трясина** (болото) → **Омут Ведьмы** (логово босса).
Картинка боса 1:1 (квадрат).

## Ведьма Омута

**Название:** ru «Ведьма Омута» / uk «Відьма Виру». Уровень 75, тип «гуманоид», HP 30000, броня 300, урон 230–330, респаун 30–36 ч.

**Описание (ru):** Древняя ведьма, поселившаяся в самом глубоком омуте Сумрачной Трясины. Её хижина стоит на костях тех, кто искал дорогу домой. Болотный туман, яд и проклятия — её дыхание: всякий, кто услышит шёпот ведьмы, теряет голос, зрение и силу.

**Описание (uk):** Давня відьма, що оселилася в найглибшому вирі Присмеркової Трясовини. Її хатина стоїть на кістках тих, хто шукав дорогу додому. Болотяний туман, отрута й прокляття — її подих: кожен, хто почує шепіт відьми, втрачає голос, зір і силу.

**Механики** (все — `mass_debuff` на всех героев боя, повторяются по cooldown):

| Механика | Ход старта | Эффект | Повтор |
|---|---|---|---|
| Проклятие немоты | 3 | Безмолвие 40 сек (заклинания запрещены) | каждые 28 ходов |
| Болотный туман | 6 | Ослепление: промах 25% у воинов и магов, 45 сек | каждые 24 хода |
| Яд топи | 9 | Яд снимает **40% максимума HP** каждого героя за 80 сек (8 тиков по 5%) | каждые 22 хода |
| Ослабление | 12 | «Болотная порча» 60 сек: урон оружия и магии −25%, броня и защита от магии −15% | каждые 30 ходов |

Эффект «Болотная порча» — запись в `effects` (`witch_swamp_blight`, баф со `stat_modifiers`), накладывается механикой `mass_debuff` через `effect_id`.

### Промпт картинки (1:1)

```text
Epic fantasy boss illustration, painterly semi-realistic digital painting, the Swamp Witch: an ancient gaunt witch standing waist-deep in a dark twilight bog, in front of her crooked hut built on stilts of bleached bones. Her face is hidden under a hooded cloak of rotten moss and torn black rags, only glowing pale-green eyes and a long hooked chin visible; long thin fingers with claw-like nails raised, weaving a swirl of sickly green poison mist and violet curse runes in the air around her hands. A gnarled staff topped with a skull and hanging charms of bones, feathers and glowing swamp lights in her other hand. Around her: twisted dead trees, hanging moss, floating will-o-wisps, drowned skeletons half-sunk in black water, a bubbling cauldron on the shore, thick low fog crawling over the water. Heroic low-angle composition, the witch dominating the frame, dramatic rim lighting in toxic green and cold violet, deep shadows, menacing atmosphere, highly detailed, cinematic, square 1:1 composition, full-bleed with no border, no frame, no text, no UI.
```
