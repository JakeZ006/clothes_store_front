<script setup>
import { computed } from 'vue';

// How many a customer can still buy, as sent by the server (available_quantity):
// shelf stock minus units already ordered but not yet picked.
const props = defineProps({
    quantity: { type: Number, default: 0 },
});

// At or below this, the label turns amber so shoppers know to be quick.
const LOW_STOCK = 5;

const tone = computed(() => {
    if (props.quantity <= 0) {
        return 'pill-danger';
    }

    return props.quantity <= LOW_STOCK ? 'pill-warning' : 'pill-success';
});
</script>

<template>
    <span class="pill pill-dot stock" :class="tone">
        {{ quantity > 0 ? `${quantity} in stock` : 'Out of stock' }}
    </span>
</template>

<style scoped>
.stock {
    font-size: 0.75rem;
}
</style>
