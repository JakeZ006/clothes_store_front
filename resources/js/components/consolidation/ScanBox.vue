<script setup>
import { useForm } from '@inertiajs/vue3';
import { computed, nextTick, ref } from 'vue';
import ScanField from '@/components/ScanField.vue';
import consolidationRoutes from '@/routes/consolidation';

// Consolidation's scan box: scan a unit in. It empties and keeps focus after every scan, so the
// next garment can be scanned straight away.
const form = useForm({ unit_id: '' });
const field = ref(null);

function submit(unitId) {
    if (form.processing || unitId === '') {
        return;
    }

    form.transform(() => ({ unit_id: unitId })).post(
        consolidationRoutes.scan.url(),
        {
            preserveScroll: true,
            onFinish: () => {
                form.reset('unit_id');
                nextTick(() => field.value?.focus());
            },
        },
    );
}

// Scan a unit without typing, e.g. from the Scan button on the pick list below.
const scan = (unitId) => submit(String(unitId));

// processing: a scan is in flight (exposed refs unwrap, so the page reads it reactively).
defineExpose({ scan, processing: computed(() => form.processing) });
</script>

<template>
    <ScanField
        id="unit-scan"
        ref="field"
        v-model="form.unit_id"
        label="Scan a unit"
        placeholder="Unit ID"
        hint="Scan the garment's barcode, or type its ID and press Enter."
        button="Scan"
        :busy="form.processing"
        @submit="submit"
    />
</template>
