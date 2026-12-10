<script setup>
import { router, usePage } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';
import ScanField from '@/components/ScanField.vue';
import packingRoutes from '@/routes/packing';

// Packing's scan box: open an order. It empties after each lookup; if no order opened (e.g. an
// unknown ID) it keeps focus, otherwise the order's weight box takes it.
const page = usePage();
const value = ref('');
const field = ref(null);
const busy = ref(false);

function open(orderId) {
    const order = String(orderId).trim();

    if (busy.value || order === '') {
        return;
    }

    router.get(
        packingRoutes.index.url({ query: { order } }),
        {},
        {
            preserveScroll: true,
            onStart: () => (busy.value = true),
            onFinish: () => {
                busy.value = false;
                value.value = '';

                if (!page.props.order) {
                    nextTick(() => field.value?.focus());
                }
            },
        },
    );
}

// Open an order without typing, e.g. from the Ready to pack list.
defineExpose({ open });
</script>

<template>
    <ScanField
        id="order-lookup"
        ref="field"
        v-model="value"
        label="Scan an order"
        placeholder="Order ID"
        hint="Scan the order's barcode, or type its ID and press Enter."
        button="Open"
        :busy="busy"
        @submit="open"
    />
</template>
