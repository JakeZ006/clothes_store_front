<script setup>
// The list of lines in a cart or order: swatch image, maker, name, colour, size and line total.
// Each line is { key, href, manufacturer, name, colour, size, detail, total, item }: href (may be
// null) links the name, detail is the text after the size (e.g. "£20.00 each"), and item is
// handed back to the slots. Fill the quantity and actions slots (cart) for a roomier layout
// with the controls beside each line.
import { Link } from '@inertiajs/vue3';
import { computed, useSlots } from 'vue';
import GarmentArt from '@/components/products/GarmentArt.vue';

defineProps({
    lines: { type: Array, required: true },
    // Link the swatch image to the product too, not just the name.
    linkImages: { type: Boolean, default: false },
});

const slots = useSlots();
const editable = computed(() => !!(slots.quantity || slots.actions));
</script>

<template>
    <ul class="lines" :class="{ editable }">
        <li v-for="line in lines" :key="line.key" class="line">
            <Link
                v-if="linkImages && line.href"
                :href="line.href"
                class="line-image"
            >
                <GarmentArt :name="line.name" :colour="line.colour" />
                <span class="sr-only">{{ line.name }}</span>
            </Link>
            <span v-else class="line-image" aria-hidden="true">
                <GarmentArt :name="line.name" :colour="line.colour" />
            </span>

            <div class="line-info">
                <p class="eyebrow">{{ line.manufacturer }}</p>
                <Link
                    v-if="line.href"
                    :href="line.href"
                    class="line-name accent-link"
                    >{{ line.name }}</Link
                >
                <p v-else class="line-name">{{ line.name }}</p>
                <p class="line-meta">
                    <span class="colour-label">
                        <span
                            class="swatch"
                            :style="{ backgroundColor: line.colour }"
                        ></span>
                        {{ line.colour }}
                    </span>
                    · Size {{ line.size }} · {{ line.detail }}
                </p>
            </div>

            <div v-if="slots.quantity" class="line-quantity">
                <slot name="quantity" :item="line.item" />
            </div>

            <p class="line-total">£{{ line.total }}</p>

            <div v-if="slots.actions" class="line-actions">
                <slot name="actions" :item="line.item" />
            </div>
        </li>
    </ul>
</template>

<style scoped>
.lines {
    display: flex;
    flex-direction: column;
    border-top: 1px solid var(--color-border);
}
.line {
    display: grid;
    grid-template-columns: 64px 1fr auto;
    align-items: center;
    column-gap: 16px;
    padding: 14px 0;
    border-bottom: 1px solid var(--color-border);
}
.line-image {
    display: block;
    aspect-ratio: 1;
    overflow: hidden;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-control);
}
.line-info {
    min-width: 0;
}
.line-name {
    font-weight: 600;
}
.line-meta {
    margin-top: 2px;
    font-size: 0.875rem;
    color: var(--color-text-secondary);
}
.line-total {
    font-weight: 700;
    text-align: right;
}

/* With controls: bigger image, quantity beside the total, actions underneath. */
.editable .line {
    grid-template-columns: 80px 1fr auto auto;
    grid-template-areas:
        'image info quantity total'
        'image info actions  actions';
    padding: 16px 0;
}
.editable .line-image {
    grid-area: image;
}
.editable .line-info {
    grid-area: info;
}
.line-quantity {
    grid-area: quantity;
    display: flex;
}
.editable .line-total {
    grid-area: total;
    min-width: 72px;
}
.line-actions {
    grid-area: actions;
    justify-self: end;
    display: flex;
}
</style>
