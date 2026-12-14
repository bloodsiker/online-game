.item-upgrade-slot[data-upgrade-frame]::after {
    content: '';
    position: absolute;
    inset: 0;
    z-index: 1;
    pointer-events: none;
    box-shadow:
        inset 0 0 0 1px var(--upgrade-edge),
        inset 0 0 var(--upgrade-glow-size, 5px) var(--upgrade-glow);
    box-shadow:
        inset 0 0 0 1px var(--upgrade-edge),
        inset 0 0 var(--upgrade-glow-size, 5px) var(--upgrade-glow),
        inset 0 0 12px 2px color-mix(in srgb, var(--upgrade-glow) 42%, transparent);
}
.item-upgrade-slot[data-upgrade-frame="green"] { --upgrade-edge: #65c43c; --upgrade-glow: #65c43c99; }
.item-upgrade-slot[data-upgrade-frame="blue"] { --upgrade-edge: #429cf3; --upgrade-glow: #429cf399; }
.item-upgrade-slot[data-upgrade-frame="purple"] { --upgrade-edge: #b378ec; --upgrade-glow: #b378ec99; }
.item-upgrade-slot[data-upgrade-frame="red"] { --upgrade-edge: #ef5144; --upgrade-glow: #ef5144b3; }
.item-upgrade-slot[data-upgrade-frame="orange"] { --upgrade-edge: #ff9c37; --upgrade-glow: #ff9c37d9; --upgrade-glow-size: 7px; }
