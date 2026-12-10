<script setup>
import { Head } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppHeader from '@/components/AppHeader.vue';
import OrderLookup from '@/components/packing/OrderLookup.vue';
import OrderToPack from '@/components/packing/OrderToPack.vue';
import PackedNotice from '@/components/packing/PackedNotice.vue';
import ReadyOrdersList from '@/components/packing/ReadyOrdersList.vue';

defineProps({
    // [{ id, reference, customer_name, units, pigeonhole }], oldest paid first.
    ready: { type: Array, required: true },
    // The looked-up order, from App\Services\Packing::prepare(), or null.
    order: { type: Object, default: null },
    // Why the lookup was refused: unknown ID, not ready, already packed…
    error: { type: String, default: null },
    // An already-packed order's label URL, to print again.
    reprint: { type: String, default: null },
    // { id, packaging, weight, label_url }: the order just packed, or null.
    packed: { type: Object, default: null },
});

// The list's Open buttons go through the lookup box, as if the ID had been scanned.
const lookup = ref(null);
</script>

<template>
    <Head title="Packing" />

    <!-- One screen high: the header, scan box and order fill the viewport, and long lists scroll
         inside their own boxes rather than the page growing. -->
    <div class="screen">
        <AppHeader />

        <main class="page packing">
            <header>
                <h1 class="page-title">Packing</h1>
                <p class="page-subtitle">
                    Scan an order to see its garments, weight and packaging.
                </p>
            </header>

            <PackedNotice v-if="packed" :packed="packed" />

            <!-- Side by side on a wide screen: on the left, the scan box and what's waiting to
                 be packed; on the right, the order in hand. -->
            <div class="columns">
                <div class="queue">
                    <OrderLookup ref="lookup" />

                    <section class="ready" aria-labelledby="ready-heading">
                        <h2 id="ready-heading" class="section-title">
                            Ready to pack
                            <span class="muted count"
                                >({{ ready.length }})</span
                            >
                        </h2>
                        <div class="ready-scroll">
                            <ReadyOrdersList
                                :orders="ready"
                                :current="order?.id ?? null"
                                @open="(id) => lookup.open(id)"
                            />
                        </div>
                    </section>
                </div>

                <OrderToPack :order="order" :error="error" :reprint="reprint" />
            </div>
        </main>
    </div>
</template>

<style scoped>
/* The page is exactly the viewport's height (dvh: not hidden behind a phone's browser bars). */
.screen {
    display: flex;
    flex-direction: column;
    height: 100vh;
    height: 100dvh;
}
.packing {
    display: flex;
    flex: 1;
    flex-direction: column;
    gap: 24px;
    width: 100%;
    max-width: 1200px;
    min-height: 0;
    overflow-y: auto; /* only if the screen is too short even for the fixed parts */
}
.packing > :is(header, section) {
    flex-shrink: 0;
    max-width: 900px;
}
/* The columns take the rest of the screen; what's in them scrolls inside its own box. */
.columns {
    display: grid;
    flex: 1;
    grid-template-columns: minmax(0, 1fr) minmax(0, 2fr);
    grid-template-rows: minmax(0, 1fr);
    gap: 24px;
    min-height: 360px;
}
/* Left column: the scan box stays its size, and the list under it takes the rest and scrolls. */
.queue {
    display: flex;
    flex-direction: column;
    gap: 20px;
    min-height: 0;
}
.queue > :first-child {
    flex-shrink: 0;
}
.ready {
    display: flex;
    flex: 1;
    flex-direction: column;
    min-height: 0;
}
.ready-scroll {
    flex: 1;
    min-height: 0;
    overflow-y: auto;
    overscroll-behavior: contain;
}
.count {
    font-size: 0.875rem;
    font-weight: 600;
}

/* Narrow screens stack the columns, so the page scrolls as normal again and each list is
   capped at its own height instead. */
@media (max-width: 900px) {
    .screen {
        height: auto;
    }
    .packing {
        overflow: visible;
    }
    .columns {
        grid-template-columns: minmax(0, 1fr);
        grid-template-rows: none;
        min-height: 0;
    }
    .ready-scroll {
        max-height: 420px;
    }
}
</style>
