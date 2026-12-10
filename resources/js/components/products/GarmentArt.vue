<script setup>
// A simple drawing of the garment, in its colour, standing in for a product photo.
// The shape is picked from the garment word in the product name (see ProductFactory::GARMENTS).
import { computed, useId } from 'vue';

const props = defineProps({
    name: { type: String, default: '' },
    // A valid CSS colour.
    colour: { type: String, default: null },
});

// Outlines in a 100×100 box. `body` is filled with the colour; `details` are seams drawn over it.
const LONG_SLEEVE_BODY =
    'M31 16 41 12Q50 20 59 12L69 16 79 26Q83 50 86 76L76 78 70 44V88H30V44L24 78 14 76Q17 50 21 26Z';

const SHAPES = {
    tee: {
        body: 'M31 16 41 12Q50 20 59 12L69 16 87 31 79 43 70 38V88H30V38L21 43 13 31Z',
        details: ['M41 12Q50 22 59 12'],
    },
    longSleeve: {
        body: LONG_SLEEVE_BODY,
        details: ['M41 12Q50 22 59 12', 'M30 82H70'],
    },
    hoodie: {
        body: LONG_SLEEVE_BODY,
        details: [
            'M40 13Q40 3 50 3T60 13Q50 24 40 13Z',
            'M46 20V30M54 20V30',
            'M38 62H62L58 76H42Z',
        ],
        // The hood is filled too, so it sits on top of the body.
        fillDetails: [0],
    },
    cardigan: {
        body: LONG_SLEEVE_BODY,
        details: ['M41 12 50 40 59 12', 'M50 40V88', 'M30 82H70'],
    },
    vest: {
        body: 'M36 10H42Q50 28 58 10H64Q64 26 72 32V88H28V32Q36 26 36 10Z',
        details: ['M42 10Q50 28 58 10'],
    },
    jacket: {
        body: 'M31 16 41 12 50 24 59 12 69 16 79 26Q83 50 86 76L76 78 70 44V86H30V44L24 78 14 76Q17 50 21 26Z',
        details: [
            'M41 12 46 32 50 24 54 32 59 12',
            'M50 24V86',
            'M36 62H44M56 62H64',
        ],
    },
    coat: {
        body: 'M31 14 41 10 50 22 59 10 69 14 79 24Q83 50 86 76L76 78 71 44 74 94H26L29 44 24 78 14 76Q17 50 21 24Z',
        details: [
            'M41 10 46 30 50 22 54 30 59 10',
            'M50 22V94',
            'M47 46H47.1M47 58H47.1M47 70H47.1',
        ],
    },
    trousers: {
        body: 'M30 10H70L75 92H56L50 38 44 92H25Z',
        details: ['M30 16H70', 'M50 16V38'],
    },
    shorts: {
        body: 'M27 22H73L78 68 55 70 50 44 45 70 22 68Z',
        details: ['M27 28H73', 'M50 28V44'],
    },
    dress: {
        body: 'M38 8H43Q50 18 57 8H62L63 32Q60 38 65 44L80 92H20L35 44Q40 38 37 32Z',
        details: ['M36 40Q50 45 64 40'],
    },
    skirt: {
        body: 'M33 22H67L82 82Q50 88 18 82Z',
        details: ['M33 28H67'],
    },
};

// Checked in order, so "T-Shirt" and "Sweatshirt" are matched before "Shirt".
const KEYWORDS = [
    ['long sleeve', 'longSleeve'],
    ['t-shirt', 'tee'],
    ['polo', 'tee'],
    ['sweatshirt', 'longSleeve'],
    ['jumper', 'longSleeve'],
    ['shirt', 'longSleeve'],
    ['hoodie', 'hoodie'],
    ['cardigan', 'cardigan'],
    ['vest', 'vest'],
    ['jacket', 'jacket'],
    ['coat', 'coat'],
    ['jeans', 'trousers'],
    ['chinos', 'trousers'],
    ['joggers', 'trousers'],
    ['shorts', 'shorts'],
    ['dress', 'dress'],
    ['skirt', 'skirt'],
];

const shape = computed(() => {
    const name = props.name.toLowerCase();
    const match = KEYWORDS.find(([word]) => name.includes(word));

    return SHAPES[match ? match[1] : 'tee'];
});

// Unique per instance, since many drawings share a page.
const shadeId = `garment-shade-${useId()}`;
</script>

<template>
    <div
        class="garment"
        :class="{ empty: !colour }"
        :style="colour ? { '--garment': colour } : undefined"
        aria-hidden="true"
    >
        <svg v-if="colour" class="garment-svg" viewBox="0 0 100 100">
            <defs>
                <!-- Light from the top left, so the flat shape reads as fabric. -->
                <linearGradient :id="shadeId" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0" stop-color="white" stop-opacity="0.18" />
                    <stop offset="0.55" stop-color="white" stop-opacity="0" />
                    <stop offset="1" stop-color="black" stop-opacity="0.12" />
                </linearGradient>
            </defs>

            <g class="garment-shape">
                <path class="garment-body" :d="shape.body" />
                <path :d="shape.body" :fill="`url(#${shadeId})`" />
                <path
                    v-for="(detail, index) in shape.details"
                    :key="index"
                    class="garment-detail"
                    :class="{ filled: shape.fillDetails?.includes(index) }"
                    :d="detail"
                />
            </g>
        </svg>
    </div>
</template>

<style scoped>
/*
 * The backdrop is a soft pastel of the garment's own hue (black and white give a neutral grey),
 * lighter in the middle like a studio light. --garment-tint-l sets how light: see app.css.
 */
.garment {
    --garment: var(--color-text-subtle);
    display: grid;
    place-items: center;
    width: 100%;
    height: 100%;
    background: radial-gradient(
        circle at 50% 38%,
        oklch(
            from var(--garment) calc(var(--garment-tint-l) + 0.03)
                calc(c * 0.18) h
        ),
        oklch(
                from var(--garment) calc(var(--garment-tint-l) - 0.035)
                    calc(c * 0.4) h
            )
            78%
    );
}
.garment.empty {
    background: var(--color-surface-muted);
}
/* A shadow in the garment's own hue, so it sits on its backdrop rather than floating. */
.garment-svg {
    width: 72%;
    height: 72%;
    overflow: visible;
    filter: drop-shadow(
        0 10px 10px oklch(from var(--garment) 0.3 calc(c * 0.6) h / 0.22)
    );
}
.garment-shape {
    --garment-line: color-mix(in srgb, var(--garment) 68%, var(--garment-edge));
    stroke: var(--garment-line);
    stroke-width: 1.2;
    stroke-linejoin: round;
    stroke-linecap: round;
}
.garment-body,
.garment-detail.filled {
    fill: var(--garment);
}
/* Seams: the garment colour pulled toward mid-lightness, so they show on black and white alike. */
.garment-detail {
    fill: none;
    stroke: oklch(from var(--garment) calc(l + (0.55 - l) * 0.5) c h);
    opacity: 0.85;
}
.garment-detail.filled {
    opacity: 1;
}
</style>
