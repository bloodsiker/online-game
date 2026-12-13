# Иконки механик боссов («Умения» на /info/m/catalog/{id})

Секция «Умения» уже отображается на странице монстра (`monster::info-partials.abilities`,
`$kind='skill'`) — она берёт `boss_mechanics.image`, а если он пуст, падает
на `BossMechanicType::iconUrl()` → `public/img/boss-mechanics/{type}.png`,
один файл на тип (общий для всех боссов, как `img/passives/*.png`). Файлов
пока нет — показывается общая заглушка `effects-unavailable.png`.

`BossMechanicType` — 15 типов. Первые 6 ниже уже реально навешаны на
Костяного Скорпиона/Азазеля (id 350/351), остальные 9 пока ни на ком не
стоят, но иконка общая на тип — есть смысл закрыть все сразу, а не
по одной при каждом новом боссе.

Стиль — по образцу уже загруженных иконок пассивок (`public/img/passives/vampirism.png`
и соседние): глянцевая 3D-подобная игровая RPG-иконка умения, символ в
центре с чёткими бликами, яркое радиальное магическое свечение/лучи от
центра, квадратная композиция. Единственное отличие от пассивок — фон:
у пассивок синий, у умений боссов — **светло-зелёный**, такой же яркий и
переливающийся, без тёмных/чёрных тонов (не приглушённый и не тёмный).

## aoe_attack — Массовая атака

```text
Glossy 3D-style RPG skill icon, a jagged orange-red explosive shockwave ring bursting outward from the center, sharp glossy highlights on the ring's edge, radiant orange-yellow glow rays bursting outward behind it, small debris/spark particles caught in the blast. Light green background, bright and shimmering with an iridescent glow radiating from the center outward (same vivid, luminous brightness as the blue background used for passives — just green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## enrage — Ярость

```text
Glossy 3D-style RPG skill icon, a clenched glossy crimson-red fist wrapped in jagged cracking veins that glow hot orange from within, sharp specular highlights on the knuckles, radiant red-orange glow rays bursting outward behind it. Light green background, bright and shimmering with an iridescent glow radiating from the center outward (same vivid, luminous brightness as the blue background used for passives — just green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## shield — Щит

```text
Glossy 3D-style RPG skill icon, a glossy blue-and-gold round shield viewed face-on, ornate rim with a glowing cyan magical emblem at its center, sharp specular highlights on the metal, radiant blue-white glow rays bursting outward behind it. Light green background, bright and shimmering with an iridescent glow radiating from the center outward (same vivid, luminous brightness as the blue background used for passives — just green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## life_drain — Вампиризм (механика босса)

```text
Glossy 3D-style RPG skill icon, a glossy dark-violet skull with a single large blood-red teardrop suspended above its open jaw, sharp specular highlights, thin spectral tendrils of dark-red energy swirling toward the skull, radiant violet-red glow rays bursting outward behind it. Light green background, bright and shimmering with an iridescent glow radiating from the center outward (same vivid, luminous brightness as the blue background used for passives — just green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## summon_minions — Вызов миньонов

```text
Glossy 3D-style RPG skill icon, a glowing purple-green magical summoning circle with jagged runic symbols, three small dark humanoid silhouettes rising out of it with glossy highlighted edges, radiant purple-green glow rays bursting outward behind it. Light green background, bright and shimmering with an iridescent glow radiating from the center outward (same vivid, luminous brightness as the blue background used for passives — just green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## death_explosion — Взрыв при смерти

```text
Glossy 3D-style RPG skill icon, a glossy bone-white skull silhouette at the center, surrounded by a bold stylized magical energy burst of jagged dark-red and black graphic shapes radiating outward like a shockwave ring, sharp specular highlights on the skull's smooth surface, radiant red-black glow rays bursting outward behind it. Light green background, bright and shimmering with an iridescent glow radiating from the center outward (same vivid, luminous brightness as the blue background used for passives — just green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## regeneration — Регенерация

```text
Glossy 3D-style RPG skill icon, a glossy emerald-green crystal shaped like a closing wound or budding leaf, pulsing with soft inner light, sharp specular highlights, a few small healing sparkle particles swirling around it, radiant green glow rays bursting outward behind it. Light green background, bright and shimmering with an iridescent glow radiating from the center outward (same vivid, luminous brightness as the blue background used for passives — just green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## teleport — Телепортация

```text
Glossy 3D-style RPG skill icon, a glossy violet-blue swirling portal ring made of jagged crystalline shards, a bright white-violet point of light at its center, sharp specular highlights on the shard edges, radiant violet glow rays bursting outward behind it. Light green background, bright and shimmering with an iridescent glow radiating from the center outward (same vivid, luminous brightness as the blue background used for passives — just green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## buff_self — Усиление

```text
Glossy 3D-style RPG skill icon, a glossy golden upward-pointing arrow wrapped in ascending ribbons of bright light, sharp specular highlights on the metal, small golden sparkle particles rising around it, radiant gold-white glow rays bursting outward behind it. Light green background, bright and shimmering with an iridescent glow radiating from the center outward (same vivid, luminous brightness as the blue background used for passives — just green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## debuff_player — Ослабление игрока

```text
Glossy 3D-style RPG skill icon, a glossy sickly dark-green downward-pointing arrow wrapped in withering thorned vines, sharp specular highlights, small toxic dripping particles around it, radiant dark-green glow rays bursting outward behind it. Light green background, bright and shimmering with an iridescent glow radiating from the center outward (same vivid, luminous brightness as the blue background used for passives — just green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## reflect_damage — Отражение урона

```text
Glossy 3D-style RPG skill icon, a glossy silver mirror shard angled to catch light, a sharp jagged crack running across its glassy surface with a bright white-blue reflection glinting off it, sharp specular highlights, radiant silver-blue glow rays bursting outward behind it. Light green background, bright and shimmering with an iridescent glow radiating from the center outward (same vivid, luminous brightness as the blue background used for passives — just green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## immunity — Иммунитет

```text
Glossy 3D-style RPG skill icon, a glossy translucent white-gold hexagonal barrier dome with faint glowing runic lines across its surface, sharp specular highlights, soft holy light radiating from within, radiant white-gold glow rays bursting outward behind it. Light green background, bright and shimmering with an iridescent glow radiating from the center outward (same vivid, luminous brightness as the blue background used for passives — just green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## berserk — Берсерк

```text
Glossy 3D-style RPG skill icon, a glossy dark-red battle axe with cracked glowing orange veins running through its blade, dripping with aggressive energy, sharp specular highlights on the metal, radiant red-orange glow rays bursting outward behind it. Light green background, bright and shimmering with an iridescent glow radiating from the center outward (same vivid, luminous brightness as the blue background used for passives — just green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## mirror_image — Зеркальное отражение

```text
Glossy 3D-style RPG skill icon, three overlapping glossy translucent violet silhouettes of the same humanoid figure fanned out side by side, each with a thin glowing outline, sharp specular highlights, radiant violet glow rays bursting outward behind it. Light green background, bright and shimmering with an iridescent glow radiating from the center outward (same vivid, luminous brightness as the blue background used for passives — just green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## damage_to_heal — Конвертация урона в лечение

```text
Glossy 3D-style RPG skill icon, a glossy crystal orb split exactly in half, one half glowing dark crimson-red like raw damage, the other half glowing soft emerald-green like healing energy, a bright dividing line of light between them, sharp specular highlights, radiant red-green glow rays bursting outward behind it. Light green background, bright and shimmering with an iridescent glow radiating from the center outward (same vivid, luminous brightness as the blue background used for passives — just green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## dispel_players — Развеивание чар

```text
Glossy 3D-style RPG skill icon, a glossy translucent violet-and-gold magic rune sigil at the center shattering apart into floating crystalline shards, a sweeping silver-white wind swirl cutting through it and scattering fading sparkles of the broken enchantment outward, sharp specular highlights on the shard edges, radiant violet-white glow rays bursting outward behind it. Rich deeply saturated emerald-green background, intense and full-color rather than pale, with an iridescent glow radiating from a brighter green center outward to deeper green edges (same luminous style as the blue background used for passives — just a strong saturated green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## revive — Воскрешение

```text
Glossy 3D-style RPG skill icon, a glossy bone-white skull rising upward out of a cracked stone grave slab, wrapped in a spiraling column of radiant golden-white resurrection light, a glowing golden phoenix-like ankh rune hovering above it, sharp specular highlights on the skull and stone edges, small ember-like golden sparkles drifting upward, radiant gold-white glow rays bursting outward behind it. Rich deeply saturated emerald-green background, intense and full-color rather than pale, with an iridescent glow radiating from a brighter green center outward to deeper green edges (same luminous style as the blue background used for passives — just a strong saturated green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## mass_curse — Массовое проклятие (способность типа mass_debuff)

```text
Glossy 3D-style RPG skill icon, a glossy sinister purple eye-shaped curse sigil hovering at the center, its glowing magenta pupil dripping thick violet ooze, three twisting tendrils of dark-purple cursed smoke spiraling outward from it and each coiling into a small glowing hex rune, sharp specular highlights on the sigil's polished edges, tiny toxic-violet sparks drifting around it, radiant purple-magenta glow rays bursting outward behind it. Rich deeply saturated emerald-green background, intense and full-color rather than pale, with an iridescent glow radiating from a brighter green center outward to deeper green edges (same luminous style as the blue background used for passives — just a strong saturated green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## mass_blind — Массовое ослепление (способность типа mass_debuff)

```text
Glossy 3D-style RPG skill icon, three glossy stylized eyes arranged in a triangle, each tightly bound and covered by a glowing pale-gold blindfold band, a blinding white-gold starburst flash erupting from the center between them with sharp light rays slicing across the eyes, sharp specular highlights on the eyelids and bands, tiny dazzling white sparkles, radiant white-gold glow rays bursting outward behind it. Rich deeply saturated emerald-green background, intense and full-color rather than pale, with an iridescent glow radiating from a brighter green center outward to deeper green edges (same luminous style as the blue background used for passives — just a strong saturated green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## mass_silence — Массовое безмолвие (способность типа mass_debuff)

```text
Glossy 3D-style RPG skill icon, three glossy stylized open mouths arranged in a triangle, each sealed shut by a glowing icy-blue rune lock stitched across the lips, a cracked glowing blue magic seal sigil at the center with faint frozen sound waves dissolving into frost particles around it, sharp specular highlights on the seals and lips, radiant cold blue-white glow rays bursting outward behind it. Rich deeply saturated emerald-green background, intense and full-color rather than pale, with an iridescent glow radiating from a brighter green center outward to deeper green edges (same luminous style as the blue background used for passives — just a strong saturated green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## mass_debuff — Массовый дебафф (иконка типа механики)

```text
Glossy 3D-style RPG skill icon, a glossy downward-pointing crimson-violet arrow at the center cracking a small golden shield emblem beneath it, three smaller downward arrows splitting off from it and fanning outward in different directions, thin swirls of sickly purple weakening mist trailing from the arrows, sharp specular highlights on the arrows' polished edges, radiant red-violet glow rays bursting outward behind it. Rich deeply saturated emerald-green background, intense and full-color rather than pale, with an iridescent glow radiating from a brighter green center outward to deeper green edges (same luminous style as the blue background used for passives — just a strong saturated green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## mass_stun — Массовое оглушение (способность типа mass_debuff)

```text
Glossy 3D-style RPG skill icon, a heavy glossy golden-bronze war hammer slamming down at the center into a cracked ground disc, a bright yellow shockwave ring bursting outward from the impact, three small spinning rings of glowing yellow stars and tiny dizzy swirls orbiting around it, sharp specular highlights on the hammer's metal, radiant yellow-white glow rays bursting outward behind it. Rich deeply saturated emerald-green background, intense and full-color rather than pale, with an iridescent glow radiating from a brighter green center outward to deeper green edges (same luminous style as the blue background used for passives — just a strong saturated green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## mass_paralysis — Массовый паралич (способность типа mass_debuff)

```text
Glossy 3D-style RPG skill icon, three glossy stylized humanoid silhouettes arranged in a triangle, frozen mid-motion and wrapped in crackling electric-cyan chains of lightning that bind them rigidly in place, a glowing cyan lightning sigil at the center connecting them, sharp specular highlights on the silhouettes and arcs, tiny crackling electric sparks, radiant cyan-white glow rays bursting outward behind it. Rich deeply saturated emerald-green background, intense and full-color rather than pale, with an iridescent glow radiating from a brighter green center outward to deeper green edges (same luminous style as the blue background used for passives — just a strong saturated green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## mass_poison — Массовое отравление (способность типа mass_debuff)

```text
Glossy 3D-style RPG skill icon, a glossy cracked glass flask shattering at the center and splashing thick bubbling toxic-yellow venom outward in three dripping streams, each stream ending in a small glowing poison droplet with a tiny skull reflection, swirls of sickly yellow-purple toxic vapor rising around it, sharp specular highlights on the glass shards and liquid, radiant yellow-purple glow rays bursting outward behind it. Rich deeply saturated emerald-green background, intense and full-color rather than pale, with an iridescent glow radiating from a brighter green center outward to deeper green edges (same luminous style as the blue background used for passives — just a strong saturated green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## mass_bleed — Массовое кровотечение (способность типа mass_debuff)

```text
Glossy 3D-style RPG skill icon, three glossy curved crimson claw slashes crossing at the center, each slash dripping large glossy blood-red droplets that scatter outward in three directions, a glowing scarlet blood-drop sigil at the heart of the slashes, sharp specular highlights on the blood drops and slash edges, radiant deep-red glow rays bursting outward behind it. Rich deeply saturated emerald-green background, intense and full-color rather than pale, with an iridescent glow radiating from a brighter green center outward to deeper green edges (same luminous style as the blue background used for passives — just a strong saturated green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## mass_burn — Массовый поджог (способность типа mass_debuff)

```text
Glossy 3D-style RPG skill icon, a glossy flaming orange-red fire sigil at the center erupting into three curling tongues of fire that spread outward in different directions, each ending in a small burning ember fireball, swirling hot sparks and drifting ash flakes around it, sharp specular highlights on the flame edges, radiant orange-yellow glow rays bursting outward behind it. Rich deeply saturated emerald-green background, intense and full-color rather than pale, with an iridescent glow radiating from a brighter green center outward to deeper green edges (same luminous style as the blue background used for passives — just a strong saturated green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```

## immunity — Иммунитет (вариант 2, насыщенный фон; для способности вроде «Покров тумана»)

```text
Glossy 3D-style RPG skill icon, a glossy translucent golden-white crystal dome barrier enclosing a small glowing radiant core at the center, its faceted hexagonal surface shimmering with light, several broken sword tips and spent arrows shattering and bouncing harmlessly off the dome's surface in bright white sparks, sharp specular highlights on the crystal facets, radiant gold-white glow rays bursting outward behind it. Rich deeply saturated emerald-green background, intense and full-color rather than pale, with an iridescent glow radiating from a brighter green center outward to deeper green edges (same luminous style as the blue background used for passives — just a strong saturated green instead of blue), no dark tones, no black or navy anywhere in the background, square icon composition, no text, no watermark, no border.
```
