<script setup>
import PackForm from '@/components/packing/PackForm.vue';
import { shortReference } from '@/lib/picking';
import { grams } from '@/lib/packing';

// One order to pack: packaging and expected weight in large text, the weigh-and-pack form, then
// its garments and address. A refused lookup shows its reason in the same place.
defineProps({
    // From App\Services\Packing::prepare(), or null.
    order: { type: Object, default: null },
    error: { type: String, default: null },
    // An already-packed order's label URL, to print again.
    reprint: { type: String, default: null },
});
</script>

<template>
    <section v-if="error" class="panel panel-raised slot" aria-live="polite">
        <p class="eyebrow danger">Can't pack that</p>
        <p class="error" role="alert">{{ error }}</p>
        <a
            v-if="reprint"
            :href="reprint"
            target="_blank"
            rel="noopener"
            class="btn btn-outline reprint"
            >Print label again</a
        >
    </section>

    <section
        v-else-if="order"
        class="panel panel-raised order"
        aria-labelledby="order-heading"
    >
        <header>
            <h2 id="order-heading" class="order-title">Order {{ order.id }}</h2>
            <p class="muted">
                <span :title="order.reference">{{
                    shortReference(order.reference)
                }}</span>
                · {{ order.customer_name }} ·
                {{
                    order.pigeonhole
                        ? `From ${order.pigeonhole}`
                        : 'From the packing bench'
                }}
            </p>
        </header>

        <div class="headline">
            <div>
                <p class="eyebrow">Packaging</p>
                <p v-if="order.packaging" class="big">
                    {{ order.packaging.name }}
                </p>
                <p v-else class="big danger">Nothing fits</p>
                <p v-if="order.packaging" class="muted small">
                    Holds {{ order.packaging.max_units }} ·
                    {{ grams(order.packaging.max_weight) }}
                </p>
                <p v-else class="danger small">
                    Too big for any packaging: split the parcel.
                </p>
            </div>
            <div>
                <p class="eyebrow">Expected weight</p>
                <p class="big">{{ grams(order.expected_weight) }}</p>
                <p class="muted small">
                    {{ order.unit_count }}
                    {{ order.unit_count === 1 ? 'garment' : 'garments' }}
                    <template v-if="order.unknown_weight_units">
                        · weight unknown for
                        {{ order.unknown_weight_units }}</template
                    >
                </p>
            </div>
        </div>

        <!-- Keyed by order, so a fresh form (and focus on the weight box) for each order. The
             cards go inside it, between the fields and the Pack button at the bottom. -->
        <PackForm :key="order.id" :order="order">
            <!-- Two equal cards side by side: what goes in the parcel, and where it's going.
                 Each keeps its title in place and scrolls its content once it's full. -->
            <div class="cards">
                <section class="card" aria-labelledby="garments-heading">
                    <h3 id="garments-heading" class="sub-title">Garments</h3>
                    <div class="card-body">
                        <ul class="units">
                            <li
                                v-for="unit in order.units"
                                :key="unit.id"
                                class="unit"
                            >
                                <span class="unit-id">{{ unit.id }}</span>
                                <span class="unit-name">
                                    {{ unit.product_name }}
                                    <span class="muted"
                                        >({{ unit.colour }},
                                        {{ unit.size }})</span
                                    >
                                </span>
                                <span class="muted">{{
                                    grams(unit.weight)
                                }}</span>
                            </li>
                        </ul>
                    </div>
                </section>

                <section class="card" aria-labelledby="address-heading">
                    <h3 id="address-heading" class="sub-title">Deliver to</h3>
                    <div class="card-body">
                        <address class="address">
                            <span class="address-name">{{
                                order.customer_name
                            }}</span>
                            <span
                                v-for="line in order.address_lines"
                                :key="line"
                                >{{ line }}</span
                            >
                        </address>
                    </div>
                </section>
            </div>
        </PackForm>
    </section>

    <section v-else class="panel panel-raised slot">
        <p class="muted waiting">
            Scan or type an order ID, or open one from the list.
        </p>
    </section>
</template>

<style scoped>
/* The error and empty states: their natural height, not the column's. */
.slot {
    display: flex;
    flex-direction: column;
    align-self: start;
    justify-content: center;
    gap: 12px;
    min-height: 200px;
}
/* Fills its column's height; the form inside takes whatever the header and headline leave. */
.order {
    display: flex;
    flex-direction: column;
    gap: 20px;
    height: 100%;
    min-height: 0;
}
.order-title {
    font-size: 1.25rem;
    font-weight: 800;
}
.headline {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}
.big {
    font-size: 1.75rem;
    font-weight: 800;
    line-height: 1.1;
    font-variant-numeric: tabular-nums;
}
.small {
    font-size: 0.875rem;
}
.danger {
    color: var(--color-danger);
}
.error {
    color: var(--color-danger);
    font-size: 1.5rem;
    font-weight: 700;
}
.reprint {
    align-self: flex-start;
}
.waiting {
    font-size: 1.125rem;
}
/* Equal columns, both as tall as the space between the fields and the Pack button allows:
   never taller, so the page stays one screen high. */
.cards {
    display: grid;
    flex: 1;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    grid-template-rows: minmax(0, 1fr);
    gap: 16px;
    min-height: 140px; /* on a short screen, still room for a few rows; the page scrolls instead */
}
.card {
    display: flex;
    flex-direction: column;
    min-width: 0;
    min-height: 0;
    border: 1px solid var(--color-border);
    border-radius: var(--radius-card);
    background-color: var(--color-surface);
    overflow: hidden;
}
/* The title stays put, with a subtle line under it; only the content below scrolls. */
.sub-title {
    flex-shrink: 0;
    padding: 12px 16px 10px;
    border-bottom: 1px solid var(--color-border);
    font-weight: 700;
}
.card-body {
    flex: 1;
    min-height: 0;
    padding: 4px 16px 12px;
    overflow-y: auto;
    overscroll-behavior: contain;
}
.units {
    display: flex;
    flex-direction: column;
}
.unit {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 8px 0;
    border-bottom: 1px solid var(--color-border);
}
.unit:last-child {
    border-bottom: none;
    padding-bottom: 0;
}
.unit-id {
    min-width: 48px;
    font-weight: 800;
    font-variant-numeric: tabular-nums;
}
.unit-name {
    flex: 1;
    min-width: 0;
}
.address {
    display: flex;
    flex-direction: column;
    font-style: normal;
    line-height: 1.5;
}
.address-name {
    font-weight: 600;
}

/* Stacked layout (the page scrolls normally): the cards keep a fixed cap instead. */
@media (max-width: 900px) {
    .order {
        height: auto;
    }
    .cards {
        flex: none;
        grid-template-rows: none;
        min-height: 0;
    }
    .card {
        max-height: 320px;
    }
}

@media (max-width: 640px) {
    .headline,
    .cards {
        grid-template-columns: minmax(0, 1fr);
    }
}
</style>
