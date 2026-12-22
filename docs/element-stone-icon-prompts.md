# Камни стихий — промпты картинок

Образ по мотивам камней атрибутов Lineage 2: одна серия одинаковых по форме камней — гладкий тёмный овальный
камень-галька величиной с ладонь, в его толщу врезан крупный светящийся знак стихии, камень окутан мягкой аурой
того же цвета. Камни различаются только знаком и цветом, поэтому в 60×60 читаются по знаку.
Знаки выдуманные (не копия Lineage 2): простой крупный символ, понятный с первого взгляда.

Стиль иконки из `docs/god-treasury-icon-prompts.md`: рисованная иконка MMORPG, предмет на 85–90 % холста,
белая обводка с угасающим свечением, прозрачный фон, 1024×1024.

Цвет свечения — как в игре (`Element::color()`): огонь `#D2491E`, вода `#2A7FD4`, земля `#8A6A2E`,
воздух `#4FA89A`, тьма `#6B3FA0`, свет `#9C7A00` (тёплое золото, чтобы не сливался со светлым фоном).

Куда класть: через админку в `share_items.image` каждого камня (тип «Камень стихии»).

Общая часть (в каждом промпте одинакова, чтобы камни вышли одной серией):
`a smooth rounded oval stone the size of a palm, dark charcoal-grey polished surface with subtle natural texture, upright egg-like shape, a large glowing elemental sigil carved deep into its front face`

---

## 1. Камень огня

Знак: три языка пламени, сходящиеся в один, внизу короткая черта.

```text
Fantasy MMORPG inventory icon, item: elemental fire attribute stone — a smooth rounded oval stone the size of a palm, dark charcoal-grey polished surface with subtle natural texture, upright egg-like shape, a large glowing elemental sigil carved deep into its front face: three tongues of flame rising and merging into one tall flame above a short horizontal stroke, the carved lines blazing with molten orange-red light (#D2491E) as if lava fills them, small embers drift up from the stone, a soft red-orange aura surrounds the whole stone. Classic hand-painted fantasy MMORPG inventory art, crisp contours, rich volumetric shading, strong silhouette readable at 60×60 pixels. Large centered close-up: the item occupies about 85–90% of the canvas, shown alone. Add a bright white outline around the outer silhouette and a soft white outer glow fading into full transparency. No text, no frame, no scenery, no background objects, no shadow. Fully transparent background with a true alpha channel. PNG, square 1:1, 1024×1024.
```

## 2. Камень воды

Знак: капля, внутри которой три волнистые линии.

```text
Fantasy MMORPG inventory icon, item: elemental water attribute stone — a smooth rounded oval stone the size of a palm, dark charcoal-grey polished surface with subtle natural texture, upright egg-like shape, a large glowing elemental sigil carved deep into its front face: a big teardrop outline with three gentle wavy lines inside it, the carved lines shining with clear deep blue light (#2A7FD4) like flowing water, tiny water droplets sparkle on the stone surface, a soft cool blue aura surrounds the whole stone. Classic hand-painted fantasy MMORPG inventory art, crisp contours, rich volumetric shading, strong silhouette readable at 60×60 pixels. Large centered close-up: the item occupies about 85–90% of the canvas, shown alone. Add a bright white outline around the outer silhouette and a soft white outer glow fading into full transparency. No text, no frame, no scenery, no background objects, no shadow. Fully transparent background with a true alpha channel. PNG, square 1:1, 1024×1024.
```

## 3. Камень земли

Знак: гора-треугольник с корнями, уходящими вниз, и ростком на вершине.

```text
Fantasy MMORPG inventory icon, item: elemental earth attribute stone — a smooth rounded oval stone the size of a palm, dark charcoal-grey polished surface with subtle natural texture, upright egg-like shape, a large glowing elemental sigil carved deep into its front face: a solid mountain triangle with branching roots spreading downward and a tiny sprout on its peak, the carved lines glowing with warm amber-brown and golden light (#8A6A2E), a few small pebbles and specks of soil float around it, a soft earthy brown-gold aura surrounds the whole stone. Classic hand-painted fantasy MMORPG inventory art, crisp contours, rich volumetric shading, strong silhouette readable at 60×60 pixels. Large centered close-up: the item occupies about 85–90% of the canvas, shown alone. Add a bright white outline around the outer silhouette and a soft white outer glow fading into full transparency. No text, no frame, no scenery, no background objects, no shadow. Fully transparent background with a true alpha channel. PNG, square 1:1, 1024×1024.
```

## 4. Камень воздуха

Знак: спираль вихря, от которой отходят три изогнутых потока.

```text
Fantasy MMORPG inventory icon, item: elemental air attribute stone — a smooth rounded oval stone the size of a palm, dark charcoal-grey polished surface with subtle natural texture, upright egg-like shape, a large glowing elemental sigil carved deep into its front face: a swirling vortex spiral with three curved wind streams sweeping out of it, the carved lines glowing with bright sea-green turquoise light (#4FA89A), thin translucent ribbons of wind curl around the stone, a soft airy turquoise aura surrounds the whole stone. Classic hand-painted fantasy MMORPG inventory art, crisp contours, rich volumetric shading, strong silhouette readable at 60×60 pixels. Large centered close-up: the item occupies about 85–90% of the canvas, shown alone. Add a bright white outline around the outer silhouette and a soft white outer glow fading into full transparency. No text, no frame, no scenery, no background objects, no shadow. Fully transparent background with a true alpha channel. PNG, square 1:1, 1024×1024.
```

## 5. Камень тьмы

Знак: узкий серп луны, обнимающий закрытое око, от которого стекают тени.

```text
Fantasy MMORPG inventory icon, item: elemental shadow attribute stone — a smooth rounded oval stone the size of a palm, dark charcoal-grey polished surface with subtle natural texture, upright egg-like shape, a large glowing elemental sigil carved deep into its front face: a thin crescent moon cradling a closed eye, with short shadowy drips flowing down from it, the carved lines glowing with deep violet-purple light (#6B3FA0), faint dark smoke curls from the edges and tiny cold sparkles glimmer like stars, a soft deep purple aura surrounds the whole stone. Classic hand-painted fantasy MMORPG inventory art, crisp contours, rich volumetric shading, strong silhouette readable at 60×60 pixels. Large centered close-up: the item occupies about 85–90% of the canvas, shown alone. Add a bright white outline around the outer silhouette and a soft white outer glow fading into full transparency. No text, no frame, no scenery, no background objects, no shadow. Fully transparent background with a true alpha channel. PNG, square 1:1, 1024×1024.
```

## 6. Камень света

Знак: солнце-круг с восемью лучами и маленькой звездой в центре.

```text
Fantasy MMORPG inventory icon, item: elemental light attribute stone — a smooth rounded oval stone the size of a palm, dark charcoal-grey polished surface with subtle natural texture, upright egg-like shape, a large glowing elemental sigil carved deep into its front face: a sun circle with eight straight rays and a small four-pointed star in its center, the carved lines radiating rich deep golden light (#9C7A00) with bright pale-gold highlights so it stays visible on a light parchment background, tiny motes of golden light float around, a soft warm golden aura surrounds the whole stone. Classic hand-painted fantasy MMORPG inventory art, crisp contours, rich volumetric shading, strong silhouette readable at 60×60 pixels. Large centered close-up: the item occupies about 85–90% of the canvas, shown alone. Add a bright white outline around the outer silhouette and a soft white outer glow fading into full transparency. No text, no frame, no scenery, no background objects, no shadow. Fully transparent background with a true alpha channel. PNG, square 1:1, 1024×1024.
```
