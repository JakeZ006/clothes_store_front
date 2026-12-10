<script setup>
import { computed } from 'vue';
import GarmentArt from '@/components/products/GarmentArt.vue';

// How a product being added will look in the shop, updating as the form is filled in.
// Empty values show placeholders.
const props = defineProps({
    name: { type: String, required: true },
    size: { type: String, required: true },
    // A valid CSS colour, or null while there isn't one yet.
    colour: { type: String, default: null },
    manufacturer: { type: String, required: true },
    material: { type: String, required: true },
    // As typed: may be empty or not a number.
    price: { type: [String, Number], required: true },
});

const price = computed(() =>
    props.price === '' || Number.isNaN(Number(props.price))
        ? '0.00'
        : Number(props.price).toFixed(2),
);
</script>

<template>
    <aside class="preview" aria-label="Preview">
        <p class="preview-heading">Preview</p>
        <article class="preview-card">
            <div class="preview-image" :class="{ empty: !colour }">
                <GarmentArt v-if="colour" :name="name" :colour="colour" />
                <span v-else class="preview-hint"> Choose a colour </span>
                <span v-if="size.trim()" class="badge">{{ size }}</span>
            </div>

            <div class="preview-info">
                <p class="eyebrow">
                    {{ manufacturer || 'Manufacturer' }}
                </p>
                <h2 class="preview-name" :class="{ placeholder: !name.trim() }">
                    {{ name.trim() || 'Product name' }}
                </h2>
                <div class="preview-details">
                    <span class="colour-label">
                        <span
                            v-if="colour"
                            class="swatch"
                            :style="{ backgroundColor: colour }"
                        ></span>
                        {{ colour ?? 'Colour' }}
                    </span>
                    <span aria-hidden="true">·</span>
                    <span>{{ material || 'Material' }}</span>
                </div>
                <p class="preview-price">£{{ price }}</p>
            </div>
        </article>
    </aside>
</template>

<style scoped>
/* Stays in view while scrolling the form; the top offset clears the sticky navbar. */
.preview {
    position: sticky;
    top: 88px;
}
.preview-heading {
    margin-bottom: 8px;
    font-size: 0.875rem;
    font-weight: 600;
    color: var(--color-text-muted);
}
/* Matches ProductCard on the product list. */
.preview-card {
    overflow: hidden;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-card);
    background-color: var(--color-surface);
    box-shadow: var(--shadow-xs);
}
.preview-image {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    aspect-ratio: 1;
    overflow: hidden;
    border-bottom: 1px solid var(--color-border);
}
/* No colour yet: a dashed placeholder instead. */
.preview-image.empty {
    background-color: var(--color-surface-muted);
    background-image: repeating-linear-gradient(
        45deg,
        transparent 0 10px,
        var(--color-surface-hover) 10px 20px
    );
}
.preview-hint {
    font-size: 0.875rem;
    color: var(--color-text-subtle);
}
.preview-info {
    display: flex;
    flex-direction: column;
    gap: 4px;
    padding: 12px 14px 14px;
}
.preview-name {
    font-size: 1rem;
    font-weight: 600;
    line-height: 1.3;
    overflow-wrap: anywhere;
}
.preview-name.placeholder {
    color: var(--color-text-subtle);
}
.preview-details {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 6px;
    font-size: 0.875rem;
    color: var(--color-text-secondary);
}
.preview-price {
    margin-top: 8px;
    font-size: 1.125rem;
    font-weight: 700;
}

/* Below the form on narrow screens (AddProducts stacks its layout at the same width). */
@media (max-width: 900px) {
    .preview {
        position: static;
        max-width: 280px;
    }
}

@media (prefers-reduced-motion: reduce) {
    .preview-image {
        transition: none;
    }
}
</style>
